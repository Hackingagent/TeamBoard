<?php

namespace App\Http\Controllers;

use App\Mail\DocumentSharedMail;
use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentFile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $user->loadMissing(['roles', 'departments']);
        $query = trim((string) $request->query('search', ''));

        $documents = Document::with([
            'uploader',
            'files',
            'targetDepartments',
            'targetRoles',
            'targetUsers',
            'viewers' => fn ($q) => $q->where('users.id', $user->id),
        ])
            ->visibleTo($user)
            ->when($query !== '', function ($q) use ($query): void {
                $q->where(function ($sub) use ($query): void {
                    $sub->where('title', 'like', "%{$query}%")
                        ->orWhere('category', 'like', "%{$query}%")
                        ->orWhereHas('uploader', fn ($u) => $u->where('name', 'like', "%{$query}%"))
                        ->orWhereHas('files', fn ($f) => $f->where('original_name', 'like', "%{$query}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('documents.index', [
            'documents' => $documents,
            'categories' => $this->categories(),
            'currentUserId' => $user->id,
        ]);
    }

    public function show(Request $request, int $id): View
    {
        $user = $request->user();
        $user->loadMissing(['roles', 'departments']);

        $document = Document::with(['uploader', 'files', 'targetDepartments', 'targetRoles', 'targetUsers'])->findOrFail($id);

        if (! $document->isVisibleTo($user)) {
            ActivityLog::record('security.access_denied', "Denied viewing restricted document #{$document->id}.", $document);
            abort(403, 'You do not have permission to view this document.');
        }

        $document->recordView($user);
        $document->load('viewers');

        $notViewedRecipients = collect();
        if ($document->canBeManagedBy($user)) {
            $viewerIds = $document->viewers->pluck('id')->all();
            $notViewedRecipients = $document->resolveRecipients($document->uploader_id)
                ->reject(fn (User $u): bool => in_array($u->id, $viewerIds, true))
                ->values();
        }

        return view('documents.show', [
            'document' => $document,
            'notViewedRecipients' => $notViewedRecipients,
        ]);
    }

    public function create(): View
    {
        return view('documents.create', [
            'categories' => $this->categories(),
            'departments' => Department::orderBy('name')->get(),
            'roles' => User::availableRoles(),
            'staff' => User::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'status' => ['required', 'in:published,draft'],
            'description' => ['nullable', 'string', 'max:1000'],
            'share_scope' => ['required', 'in:all,targeted'],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['integer', 'exists:departments,id'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'in:employee,manager,admin,hr,it_support'],
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['integer', 'exists:users,id'],
            'documents' => ['required', 'array', 'min:1'],
            'documents.*' => ['file', 'mimes:pdf,docx,xlsx,pptx,png,jpg,jpeg', 'max:10240'],
        ]);

        if ($validated['share_scope'] === 'targeted') {
            $hasTarget = ! empty($validated['department_ids'])
                || ! empty($validated['roles'])
                || ! empty($validated['staff_ids']);

            if (! $hasTarget) {
                return back()
                    ->withErrors(['share_scope' => 'Check at least one audience section and select a department, role, or staff member.'])
                    ->withInput();
            }
        }

        $document = Document::create([
            'title' => $validated['title'],
            'category' => $validated['category'],
            'status' => $validated['status'],
            'description' => $validated['description'] ?? null,
            'uploader_id' => $user->id,
            'share_scope' => $validated['share_scope'],
        ]);

        $document->syncTargets(
            $validated['department_ids'] ?? [],
            $validated['roles'] ?? [],
            $validated['staff_ids'] ?? []
        );

        foreach ($request->file('documents', []) as $uploadedFile) {
            $storedPath = $uploadedFile->store("documents/{$document->id}", 'local');
            DocumentFile::create([
                'document_id' => $document->id,
                'original_name' => $uploadedFile->getClientOriginalName(),
                'stored_path' => $storedPath,
                'file_type' => strtolower($uploadedFile->getClientOriginalExtension()),
                'file_size' => (int) $uploadedFile->getSize(),
            ]);
        }

        $document->load(['uploader', 'files', 'targetDepartments', 'targetRoles', 'targetUsers']);
        $notifiedCount = 0;

        if ($document->status === 'published') {
            $notifiedCount = $this->notifyRecipients($document);
        }

        ActivityLog::record(
            'document.created',
            "Uploaded document \"{$document->title}\" ({$document->files->count()} file(s), status: {$document->status}).",
            $document,
            ['file_count' => $document->files->count(), 'status' => $document->status, 'notified' => $notifiedCount]
        );

        $statusLabel = $document->status === 'draft'
            ? 'saved as Draft'
            : "published and emailed to {$notifiedCount} recipient(s)";

        return redirect()
            ->route('documents.index')
            ->with('success', "Document \"{$document->title}\" {$statusLabel}.");
    }

    public function edit(Request $request, int $id): View
    {
        $document = Document::with(['files', 'targetDepartments', 'targetRoles', 'targetUsers'])->findOrFail($id);

        if (! $document->canBeManagedBy($request->user())) {
            ActivityLog::record('security.access_denied', "Denied editing document #{$document->id}.", $document);
            abort(403, 'Only the uploader or an Administrator can edit this document.');
        }

        return view('documents.edit', [
            'document' => $document,
            'categories' => $this->categories(),
            'departments' => Department::orderBy('name')->get(),
            'roles' => User::availableRoles(),
            'staff' => User::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $document = Document::with(['files', 'targetDepartments', 'targetRoles', 'targetUsers'])->findOrFail($id);

        if (! $document->canBeManagedBy($request->user())) {
            ActivityLog::record('security.access_denied', "Denied updating document #{$document->id}.", $document);
            abort(403, 'Only the uploader or an Administrator can update this document.');
        }

        $wasDraft = $document->status === 'draft';

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'status' => ['required', 'in:published,draft'],
            'description' => ['nullable', 'string', 'max:1000'],
            'share_scope' => ['required', 'in:all,targeted'],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['integer', 'exists:departments,id'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'in:employee,manager,admin,hr,it_support'],
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['integer', 'exists:users,id'],
            'remove_file_ids' => ['nullable', 'array'],
            'remove_file_ids.*' => ['integer'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['file', 'mimes:pdf,docx,xlsx,pptx,png,jpg,jpeg', 'max:10240'],
        ]);

        if ($validated['share_scope'] === 'targeted') {
            $hasTarget = ! empty($validated['department_ids'])
                || ! empty($validated['roles'])
                || ! empty($validated['staff_ids']);

            if (! $hasTarget) {
                return back()
                    ->withErrors(['share_scope' => 'Check at least one audience section and select a department, role, or staff member.'])
                    ->withInput();
            }
        }

        $document->update([
            'title' => $validated['title'],
            'category' => $validated['category'],
            'status' => $validated['status'],
            'description' => $validated['description'] ?? null,
            'share_scope' => $validated['share_scope'],
        ]);

        $document->syncTargets(
            $validated['department_ids'] ?? [],
            $validated['roles'] ?? [],
            $validated['staff_ids'] ?? []
        );

        $removeIds = $validated['remove_file_ids'] ?? [];
        if ($removeIds !== []) {
            $toRemove = $document->files()->whereIn('id', $removeIds)->get();
            foreach ($toRemove as $file) {
                Storage::disk('local')->delete($file->stored_path);
                $file->delete();
            }
        }

        foreach ($request->file('documents', []) as $uploadedFile) {
            $storedPath = $uploadedFile->store("documents/{$document->id}", 'local');
            DocumentFile::create([
                'document_id' => $document->id,
                'original_name' => $uploadedFile->getClientOriginalName(),
                'stored_path' => $storedPath,
                'file_type' => strtolower($uploadedFile->getClientOriginalExtension()),
                'file_size' => (int) $uploadedFile->getSize(),
            ]);
        }

        $document->load(['uploader', 'files', 'targetDepartments', 'targetRoles', 'targetUsers']);
        if ($wasDraft && $document->status === 'published') {
            $this->notifyRecipients($document);
        }

        ActivityLog::record(
            'document.updated',
            "Updated document \"{$document->title}\" (status: {$document->status}).",
            $document,
            ['removed_files' => count($removeIds), 'added_files' => count($request->file('documents', []))]
        );

        return redirect()
            ->route('documents.show', $document->id)
            ->with('success', "Document \"{$document->title}\" updated.");
    }

    public function download(Request $request, int $id, ?int $fileId = null): StreamedResponse|RedirectResponse
    {
        $user = $request->user();
        $user->loadMissing(['roles', 'departments']);

        $document = Document::with(['files', 'targetDepartments', 'targetRoles', 'targetUsers'])->findOrFail($id);

        if (! $document->isVisibleTo($user)) {
            ActivityLog::record('security.access_denied', "Denied downloading restricted document #{$document->id}.", $document);
            abort(403, 'You do not have permission to download this document.');
        }

        $document->recordView($user);

        $file = $fileId
            ? $document->files->firstWhere('id', $fileId)
            : $document->files->first();

        if (! $file) {
            return redirect()
                ->route('documents.show', $document->id)
                ->with('error', 'The requested file attachment could not be found.');
        }

        ActivityLog::record(
            'document.downloaded',
            "Downloaded \"{$file->original_name}\" from \"{$document->title}\".",
            $document,
            ['file_id' => $file->id, 'file_name' => $file->original_name]
        );

        if (Storage::disk('local')->exists($file->stored_path)) {
            return Storage::disk('local')->download($file->stored_path, $file->original_name);
        }

        return response()->streamDownload(function () use ($document, $file): void {
            echo "TeamBoard Document: {$document->title}\nFile: {$file->original_name}\n";
        }, $file->original_name);
    }

    public function destroyFile(Request $request, int $id, int $fileId): RedirectResponse
    {
        $document = Document::findOrFail($id);

        if (! $document->canBeManagedBy($request->user())) {
            ActivityLog::record('security.access_denied', "Denied removing file #{$fileId} from document #{$document->id}.", $document);
            abort(403, 'Only the uploader or an Administrator can remove files from this document.');
        }

        $file = $document->files()->findOrFail($fileId);
        $name = $file->original_name;

        Storage::disk('local')->delete($file->stored_path);
        $file->delete();

        ActivityLog::record('document.file_deleted', "Removed attachment \"{$name}\" from \"{$document->title}\".", $document);

        return redirect()->back()->with('success', "Attachment \"{$name}\" removed.");
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $document = Document::with('files')->findOrFail($id);

        if (! $document->canBeManagedBy($request->user())) {
            ActivityLog::record('security.access_denied', "Denied deleting document #{$document->id}.", $document);
            abort(403, 'Only the uploader or an Administrator can delete this document.');
        }

        $title = $document->title;
        foreach ($document->files as $file) {
            Storage::disk('local')->delete($file->stored_path);
        }
        $document->delete();

        ActivityLog::record('document.deleted', "Deleted document \"{$title}\" and its attachments.", null, ['document_id' => $id, 'title' => $title]);

        return redirect()
            ->route('documents.index')
            ->with('success', "\"{$title}\" and its attachments have been deleted.");
    }

    private function notifyRecipients(Document $document): int
    {
        $recipients = $document->resolveRecipients($document->uploader_id);
        $sent = 0;

        foreach ($recipients as $recipient) {
            try {
                Mail::to($recipient->email)->send(new DocumentSharedMail($document));
                $sent++;
            } catch (\Throwable $e) {
                Log::warning('Failed to send DocumentSharedMail', [
                    'document_id' => $document->id,
                    'recipient' => $recipient->email,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $sent;
    }

    /**
     * @return array<int, string>
     */
    private function categories(): array
    {
        return ['Policies', 'Forms', 'Handbooks', 'Reports', 'Templates'];
    }
}
