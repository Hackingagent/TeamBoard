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
     * Display the shared documents library (multi-file documents + targeted sharing).
     */
    public function index(Request $request): View
    {
        $categories = $this->categories();
        $documents = $this->sampleDocuments();

        if ($search = trim((string) $request->query('search', ''))) {
            $needle = mb_strtolower($search);
            $documents = $documents->filter(function (object $doc) use ($needle): bool {
                $fileNames = collect($doc->files)->pluck('name')->implode(' ');
                $audience = implode(' ', $doc->audience_labels ?? []);

                return str_contains(mb_strtolower($doc->title), $needle)
                    || str_contains(mb_strtolower($doc->uploader->name), $needle)
                    || str_contains(mb_strtolower($doc->category), $needle)
                    || str_contains(mb_strtolower($fileNames), $needle)
                    || str_contains(mb_strtolower($audience), $needle);
            })->values();
        }

        return view('documents.index', [
            'documents' => $documents,
            'categories' => $categories,
        ]);
    }

    /**
     * Show the multi-file document upload form with department, role, and staff sharing options.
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
     * Validate and handle uploading a document with one or more files and sharing targets.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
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
                    ->withErrors(['share_scope' => 'Select at least one department, role, or staff member to share with.'])
                    ->withInput();
            }
        }

        $fileCount = count($validated['documents']);
        $fileLabel = $fileCount === 1 ? '1 file' : "{$fileCount} files";

        return redirect()
            ->route('documents.index')
            ->with('success', "Document \"{$validated['title']}\" ({$fileLabel}) uploaded and shared successfully.");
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
            echo "Category: {$document->category}\n";
            echo "Uploader: {$document->uploader->name}\n";
            echo 'Shared With: '.implode(', ', $document->audience_labels)."\n";
        }, $file->name);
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
     * Sample multi-file documents with department, role, and staff sharing targets.
     *
     * @return Collection<int, object>
     */
    private function sampleDocuments(): Collection
    {
        return collect([
            (object) [
                'id' => 1,
                'title' => 'Employee Code of Conduct & Compliance Pack',
                'description' => 'Updated workplace standards, ethics handbook, and sign-off acknowledgement form.',
                'category' => 'Policies',
                'share_scope' => 'all',
                'audience_labels' => ['Company-Wide'],
                'uploader' => (object) ['name' => 'Claudine Mbah'],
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
                'share_scope' => 'targeted',
                'audience_labels' => ['Dept: Finance', 'Role: Manager', 'Role: Admin'],
                'uploader' => (object) ['name' => 'Nadine Fosso'],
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
                'title' => 'New Hire Onboarding Kit',
                'description' => 'First-week checklist, IT workstation request form, and office floor map.',
                'category' => 'Handbooks',
                'share_scope' => 'targeted',
                'audience_labels' => ['Dept: Human Resources', 'Role: HR Officer'],
                'uploader' => (object) ['name' => 'Eric Tchoua'],
                'created_at' => Carbon::now()->subDays(8),
                'files' => [
                    (object) ['id' => 301, 'name' => 'onboarding-handbook.pdf', 'file_type' => 'pdf', 'file_size' => 3145728, 'formatted_size' => '3.00 MB'],
                    (object) ['id' => 302, 'name' => 'office-floor-map.png', 'file_type' => 'png', 'file_size' => 1258291, 'formatted_size' => '1.20 MB'],
                ],
                'total_size' => '4.20 MB',
            ],
            (object) [
                'id' => 4,
                'title' => 'Server Security & Backup Runbook',
                'description' => 'Internal server hardening checklist and automated backup recovery steps.',
                'category' => 'Templates',
                'share_scope' => 'targeted',
                'audience_labels' => ['Dept: Engineering', 'Dept: IT Support', 'Staff: Samuel Ngwa'],
                'uploader' => (object) ['name' => 'Jean-Paul Eyenga'],
                'created_at' => Carbon::now()->subDays(11),
                'files' => [
                    (object) ['id' => 401, 'name' => 'server-hardening-runbook.pdf', 'file_type' => 'pdf', 'file_size' => 1572864, 'formatted_size' => '1.50 MB'],
                ],
                'total_size' => '1.50 MB',
            ],
            (object) [
                'id' => 5,
                'title' => 'Annual Leave & Travel Request Forms',
                'description' => 'Downloadable HR leave application and official travel authorization templates.',
                'category' => 'Forms',
                'share_scope' => 'all',
                'audience_labels' => ['Company-Wide'],
                'uploader' => (object) ['name' => 'Claudine Mbah'],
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
