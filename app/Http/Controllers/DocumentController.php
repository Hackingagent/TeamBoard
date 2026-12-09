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
     * Display the shared documents library.
     */
    public function index(Request $request): View
    {
        $categories = $this->categories();
        $documents = $this->sampleDocuments();

        if ($search = trim((string) $request->query('search', ''))) {
            $needle = mb_strtolower($search);
            $documents = $documents->filter(function (object $doc) use ($needle): bool {
                return str_contains(mb_strtolower($doc->title), $needle)
                    || str_contains(mb_strtolower($doc->uploader->name), $needle)
                    || str_contains(mb_strtolower($doc->category), $needle);
            })->values();
        }

        return view('documents.index', [
            'documents' => $documents,
            'categories' => $categories,
        ]);
    }

    /**
     * Show the document upload form.
     */
    public function create(): View
    {
        return view('documents.create', [
            'categories' => $this->categories(),
            'departments' => $this->sampleDepartments(),
        ]);
    }

    /**
     * Validate and handle a new document upload.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'department_id' => ['required', 'integer'],
            'description' => ['nullable', 'string', 'max:1000'],
            'document' => ['required', 'file', 'mimes:pdf,docx,xlsx,pptx,png,jpg,jpeg', 'max:10240'],
        ]);

        return redirect()
            ->route('documents.index')
            ->with('success', "Document \"{$validated['title']}\" uploaded successfully.");
    }

    /**
     * Download a shared document.
     */
    public function download(int $id): StreamedResponse|RedirectResponse
    {
        $document = $this->sampleDocuments()->firstWhere('id', $id);

        if (! $document) {
            return redirect()
                ->route('documents.index')
                ->with('error', 'The requested document could not be found.');
        }

        $filename = str_replace(' ', '_', strtolower($document->title)).'.'.$document->file_type;

        return response()->streamDownload(function () use ($document): void {
            echo "TeamBoard Sample Document\n";
            echo "Title: {$document->title}\n";
            echo "Category: {$document->category}\n";
            echo "Uploader: {$document->uploader->name}\n";
            echo "Description: {$document->description}\n";
        }, $filename);
    }

    /**
     * Delete a shared document.
     */
    public function destroy(int $id): RedirectResponse
    {
        $document = $this->sampleDocuments()->firstWhere('id', $id);
        $title = $document?->title ?? "Document #{$id}";

        return redirect()
            ->route('documents.index')
            ->with('success', "\"{$title}\" has been deleted.");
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
     * Sample departments list (replace with Department::all() once DB is wired).
     *
     * @return Collection<int, object>
     */
    private function sampleDepartments(): Collection
    {
        return collect([
            (object) ['id' => 1, 'name' => 'Engineering'],
            (object) ['id' => 2, 'name' => 'Human Resources'],
            (object) ['id' => 3, 'name' => 'Finance'],
            (object) ['id' => 4, 'name' => 'IT Support'],
            (object) ['id' => 5, 'name' => 'Operations'],
        ]);
    }

    /**
     * Sample documents data (replace with Document::with('uploader')->latest()->paginate() once DB is wired).
     *
     * @return Collection<int, object>
     */
    private function sampleDocuments(): Collection
    {
        return collect([
            (object) [
                'id' => 1,
                'title' => 'Employee Code of Conduct 2026',
                'description' => 'Updated workplace standards, ethics guidelines, and remote work policy for all staff.',
                'file_type' => 'pdf',
                'file_path' => 'documents/employee-code-of-conduct-2026.pdf',
                'file_size' => 2457600,
                'formatted_size' => '2.34 MB',
                'category' => 'Policies',
                'uploader' => (object) ['name' => 'Claudine Mbah'],
                'created_at' => Carbon::now()->subDays(2),
            ],
            (object) [
                'id' => 2,
                'title' => 'Annual Leave Request Form',
                'description' => 'Standard HR leave and time-off application form to be signed by department heads.',
                'file_type' => 'docx',
                'file_path' => 'documents/annual-leave-request-form.docx',
                'file_size' => 389120,
                'formatted_size' => '0.37 MB',
                'category' => 'Forms',
                'uploader' => (object) ['name' => 'Eric Tchoua'],
                'created_at' => Carbon::now()->subDays(5),
            ],
            (object) [
                'id' => 3,
                'title' => 'Q4 Intranet Budget & Expense Tracker',
                'description' => 'Departmental budget breakdown and quarterly expense tracking workbook.',
                'file_type' => 'xlsx',
                'file_path' => 'documents/q4-budget-tracker.xlsx',
                'file_size' => 1153433,
                'formatted_size' => '1.10 MB',
                'category' => 'Reports',
                'uploader' => (object) ['name' => 'Nadine Fosso'],
                'created_at' => Carbon::now()->subDays(8),
            ],
            (object) [
                'id' => 4,
                'title' => 'New Hire Onboarding Handbook',
                'description' => 'Complete first-week checklist, IT setup guide, and internal directory overview.',
                'file_type' => 'pdf',
                'file_path' => 'documents/new-hire-onboarding-handbook.pdf',
                'file_size' => 4194304,
                'formatted_size' => '4.00 MB',
                'category' => 'Handbooks',
                'uploader' => (object) ['name' => 'Claudine Mbah'],
                'created_at' => Carbon::now()->subDays(12),
            ],
            (object) [
                'id' => 5,
                'title' => 'Company Presentation Slide Deck',
                'description' => 'Official TeamBoard branded slide template for internal briefings and demos.',
                'file_type' => 'pptx',
                'file_path' => 'documents/company-presentation-template.pptx',
                'file_size' => 3250585,
                'formatted_size' => '3.10 MB',
                'category' => 'Templates',
                'uploader' => (object) ['name' => 'Samuel Ngwa'],
                'created_at' => Carbon::now()->subDays(16),
            ],
            (object) [
                'id' => 6,
                'title' => 'Office Floor Plan & Emergency Exits',
                'description' => 'High-resolution building floor map showing department zones and safety assembly points.',
                'file_type' => 'png',
                'file_path' => 'documents/office-floor-plan.png',
                'file_size' => 1677721,
                'formatted_size' => '1.60 MB',
                'category' => 'Policies',
                'uploader' => (object) ['name' => 'IT Support'],
                'created_at' => Carbon::now()->subDays(21),
            ],
        ]);
    }
}

