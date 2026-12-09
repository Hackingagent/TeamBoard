<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    /**
     * Simulated current signed-in user ID (falls back to Staff #1 until Auth is wired).
     */
    private function currentUserId(): int
    {
        return (int) (auth()->id() ?? 1);
    }

    /**
     * Display the shared documents library (with files dropdown, Draft/Published & My Uploads filters).
     */
    public function index(Request $request): View
    {
        $categories = $this->categories();
        $documents = $this->sampleDocuments();

        if ($search = trim((string) $request->query('search', ''))) {
            $needle = mb_strtolower($search);
            $documents = $documents->filter(function (object $doc) use ($needle): bool {
                $fileNames = collect($doc->files)->pluck('name')->implode(' ');

                return str_contains(mb_strtolower($doc->title), $needle)
                    || str_contains(mb_strtolower($doc->uploader->name), $needle)
                    || str_contains(mb_strtolower($doc->category), $needle)
                    || str_contains(mb_strtolower($fileNames), $needle);
            })->values();
        }

        return view('documents.index', [
            'documents' => $documents,
            'categories' => $categories,
            'currentUserId' => $this->currentUserId(),
        ]);
    }

    /**
     * Display a single document with full details, target audience ("Shared With"), and downloadable files.
     */
    public function show(int $id): View
    {
        $document = $this->sampleDocuments()->firstWhere('id', $id);

        if (! $document) {
            abort(404);
        }

        return view('documents.show', [
            'document' => $document,
        ]);
    }

    /**
     * Show the multi-file document upload form with checkbox-revealed sharing sections.
     */
    public function create(): View
    {
        return view('documents.create', [
            'categories' => $this->categories(),
            'departments' => DirectoryController::sampleDepartments(),
            'roles' => DirectoryController::availableRoles(),
            'staff' => DirectoryController::sampleEmployees(),
        ]);
    }

    /**
     * Validate and store a new multi-file document (Published or Draft).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'status' => ['required', 'in:published,draft'],
            'description' => ['nullable', 'string', 'max:1000'],
            'share_scope' => ['required', 'in:all,targeted'],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['integer'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'in:employee,manager,admin,hr,it_support'],
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['integer'],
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

        $fileCount = count($validated['documents']);
        $fileLabel = $fileCount === 1 ? '1 file' : "{$fileCount} files";
        $statusLabel = $validated['status'] === 'draft' ? 'saved as Draft' : 'published';

        return redirect()
            ->route('documents.index')
            ->with('success', "Document \"{$validated['title']}\" ({$fileLabel}) {$statusLabel}.");
    }

    /**
     * Show the edit form for an existing document (update metadata, remove files, add more files, edit audience).
     */
    public function edit(int $id): View
    {
        $document = $this->sampleDocuments()->firstWhere('id', $id);

        if (! $document) {
            abort(404);
        }

        return view('documents.edit', [
            'document' => $document,
            'categories' => $this->categories(),
            'departments' => DirectoryController::sampleDepartments(),
            'roles' => DirectoryController::availableRoles(),
            'staff' => DirectoryController::sampleEmployees(),
        ]);
    }

    /**
     * Validate and update an existing document (title, category, status, audience, remove files, add new files).
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'status' => ['required', 'in:published,draft'],
            'description' => ['nullable', 'string', 'max:1000'],
            'share_scope' => ['required', 'in:all,targeted'],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['integer'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'in:employee,manager,admin,hr,it_support'],
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['integer'],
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

        $removedCount = count($validated['remove_file_ids'] ?? []);
        $addedCount = count($validated['documents'] ?? []);
        $details = [];
        if ($addedCount > 0) {
            $details[] = "+{$addedCount} file(s) added";
        }
        if ($removedCount > 0) {
            $details[] = "{$removedCount} file(s) removed";
        }
        $suffix = $details ? ' ('.implode(', ', $details).')' : '';

        return redirect()
            ->route('documents.show', $id)
            ->with('success', "Document \"{$validated['title']}\" updated{$suffix}.");
    }

    /**
     * Download a specific attached file (or primary file) of a shared document.
     */
    public function download(int $id, ?int $fileId = null): StreamedResponse|RedirectResponse
    {
        $document = $this->sampleDocuments()->firstWhere('id', $id);

        if (! $document) {
            return redirect()
                ->route('documents.index')
                ->with('error', 'The requested document could not be found.');
        }

        $files = collect($document->files);
        $file = $fileId ? $files->firstWhere('id', $fileId) : $files->first();

        if (! $file) {
            return redirect()
                ->route('documents.index')
                ->with('error', 'The requested file attachment could not be found.');
        }

        return response()->streamDownload(function () use ($document, $file): void {
            echo "TeamBoard Shared Document Attachment\n";
            echo "Document: {$document->title}\n";
            echo "File: {$file->name}\n";
            echo "Status: {$document->status}\n";
            echo "Category: {$document->category}\n";
            echo "Uploader: {$document->uploader->name}\n";
            echo 'Shared With: '.implode(', ', $document->audience_labels)."\n";
        }, $file->name);
    }

    /**
     * Delete a single attached file from a document.
     */
    public function destroyFile(int $id, int $fileId): RedirectResponse
    {
        $document = $this->sampleDocuments()->firstWhere('id', $id);
        $file = $document ? collect($document->files)->firstWhere('id', $fileId) : null;
        $name = $file?->name ?? "File #{$fileId}";

        return redirect()
            ->back()
            ->with('success', "Attachment \"{$name}\" removed from document.");
    }

    /**
     * Delete a shared document and its attached files.
     */
    public function destroy(int $id): RedirectResponse
    {
        $document = $this->sampleDocuments()->firstWhere('id', $id);
        $title = $document?->title ?? "Document #{$id}";

        return redirect()
            ->route('documents.index')
            ->with('success', "\"{$title}\" and its attachments have been deleted.");
    }

    /**
     * Available document categories.
     *
     * @return array<int, string>
     */
    private function categories(): array
    {
        return ['Policies', 'Forms', 'Handbooks', 'Reports', 'Templates'];
    }

    /**
     * Sample multi-file documents with Draft/Published status, uploader_id, and targeted sharing metadata.
     *
     * @return Collection<int, object>
     */
    private function sampleDocuments(): Collection
    {
        return collect([
            (object) [
                'id' => 1,
                'title' => 'Employee Code of Conduct & Compliance Pack',
                'description' => 'Updated workplace standards, ethics handbook, and sign-off acknowledgement form for all staff.',
                'category' => 'Policies',
                'status' => 'published',
                'uploader_id' => 1,
                'share_scope' => 'all',
                'department_ids' => [],
                'roles' => [],
                'staff_ids' => [],
                'audience_labels' => ['Company-Wide'],
                'uploader' => (object) ['id' => 1, 'name' => 'Claudine Mbah'],
                'created_at' => Carbon::now()->subDays(2),
                'files' => [
                    (object) ['id' => 101, 'name' => 'code-of-conduct-2026.pdf', 'file_type' => 'pdf', 'file_size' => 2457600, 'formatted_size' => '2.34 MB'],
                    (object) ['id' => 102, 'name' => 'acknowledgement-form.docx', 'file_type' => 'docx', 'file_size' => 245760, 'formatted_size' => '0.23 MB'],
                ],
                'total_size' => '2.57 MB',
            ],
            (object) [
                'id' => 2,
                'title' => 'Q4 Budget & Expense Reconciliation Bundle',
                'description' => 'Departmental budget workbook, summary slides, and receipt guidelines.',
                'category' => 'Reports',
                'status' => 'published',
                'uploader_id' => 3,
                'share_scope' => 'targeted',
                'department_ids' => [3],
                'roles' => ['manager', 'admin'],
                'staff_ids' => [],
                'audience_labels' => ['Dept: Finance', 'Role: Manager', 'Role: Admin'],
                'uploader' => (object) ['id' => 3, 'name' => 'Nadine Fosso'],
                'created_at' => Carbon::now()->subDays(5),
                'files' => [
                    (object) ['id' => 201, 'name' => 'q4-budget-tracker.xlsx', 'file_type' => 'xlsx', 'file_size' => 1153433, 'formatted_size' => '1.10 MB'],
                    (object) ['id' => 202, 'name' => 'q4-finance-briefing.pptx', 'file_type' => 'pptx', 'file_size' => 2621440, 'formatted_size' => '2.50 MB'],
                    (object) ['id' => 203, 'name' => 'expense-policy-notes.pdf', 'file_type' => 'pdf', 'file_size' => 524288, 'formatted_size' => '0.50 MB'],
                ],
                'total_size' => '4.10 MB',
            ],
            (object) [
                'id' => 3,
                'title' => '2027 Remote Work Policy (Draft)',
                'description' => 'Working draft of hybrid work scheduling guidelines awaiting leadership review.',
                'category' => 'Policies',
                'status' => 'draft',
                'uploader_id' => 1,
                'share_scope' => 'targeted',
                'department_ids' => [2],
                'roles' => ['hr', 'admin'],
                'staff_ids' => [2],
                'audience_labels' => ['Dept: Human Resources', 'Role: HR Officer', 'Role: Admin', 'Staff: Samuel Ngwa'],
                'uploader' => (object) ['id' => 1, 'name' => 'Claudine Mbah'],
                'created_at' => Carbon::now()->subDay(),
                'files' => [
                    (object) ['id' => 301, 'name' => 'remote-work-policy-draft-v2.docx', 'file_type' => 'docx', 'file_size' => 512000, 'formatted_size' => '0.49 MB'],
                ],
                'total_size' => '0.49 MB',
            ],
            (object) [
                'id' => 4,
                'title' => 'Server Security & Backup Runbook',
                'description' => 'Internal server hardening checklist and automated backup recovery steps.',
                'category' => 'Templates',
                'status' => 'published',
                'uploader_id' => 6,
                'share_scope' => 'targeted',
                'department_ids' => [1, 4],
                'roles' => ['it_support'],
                'staff_ids' => [2],
                'audience_labels' => ['Dept: Engineering', 'Dept: IT Support', 'Role: IT Support', 'Staff: Samuel Ngwa'],
                'uploader' => (object) ['id' => 6, 'name' => 'Jean-Paul Eyenga'],
                'created_at' => Carbon::now()->subDays(11),
                'files' => [
                    (object) ['id' => 401, 'name' => 'server-hardening-runbook.pdf', 'file_type' => 'pdf', 'file_size' => 1572864, 'formatted_size' => '1.50 MB'],
                    (object) ['id' => 402, 'name' => 'backup-schedule-diagram.png', 'file_type' => 'png', 'file_size' => 838860, 'formatted_size' => '0.80 MB'],
                ],
                'total_size' => '2.30 MB',
            ],
            (object) [
                'id' => 5,
                'title' => 'Annual Leave & Travel Request Forms',
                'description' => 'Downloadable HR leave application and official travel authorization templates.',
                'category' => 'Forms',
                'status' => 'published',
                'uploader_id' => 1,
                'share_scope' => 'all',
                'department_ids' => [],
                'roles' => [],
                'staff_ids' => [],
                'audience_labels' => ['Company-Wide'],
                'uploader' => (object) ['id' => 1, 'name' => 'Claudine Mbah'],
                'created_at' => Carbon::now()->subDays(15),
                'files' => [
                    (object) ['id' => 501, 'name' => 'annual-leave-form.docx', 'file_type' => 'docx', 'file_size' => 389120, 'formatted_size' => '0.37 MB'],
                    (object) ['id' => 502, 'name' => 'travel-authorization-form.docx', 'file_type' => 'docx', 'file_size' => 312000, 'formatted_size' => '0.30 MB'],
                ],
                'total_size' => '0.67 MB',
            ],
        ]);
    }
}
