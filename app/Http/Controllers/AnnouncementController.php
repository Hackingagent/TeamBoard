<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    /**
     * Display the Notice Board feed with pinned announcements, search, and filters.
     */
    public function index(Request $request): View
    {
        $all = self::sampleAnnouncements();

        $pinned = $all->filter(fn (object $a): bool => (bool) $a->is_pinned)->values();
        $regular = $all->filter(fn (object $a): bool => ! $a->is_pinned)->values();

        return view('announcements.index', [
            'pinnedAnnouncements' => $pinned,
            'announcements' => $regular,
            'departments' => DirectoryController::sampleDepartments(),
            'categories' => self::categories(),
        ]);
    }

    /**
     * Show the create announcement form.
     */
    public function create(): View
    {
        return view('announcements.create', [
            'departments' => DirectoryController::sampleDepartments(),
            'categories' => self::categories(),
        ]);
    }

    /**
     * Validate and store a new announcement.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:50'],
            'department_id' => ['nullable', 'integer'],
            'priority' => ['required', 'in:normal,high,urgent'],
            'is_pinned' => ['nullable', 'boolean'],
            'expires_at' => ['nullable', 'date'],
            'body' => ['required', 'string', 'min:20'],
        ]);

        return redirect()
            ->route('announcements.index')
            ->with('success', "Announcement \"{$validated['title']}\" published.");
    }

    /**
     * Display a single announcement in full detail.
     */
    public function show(int $id): View
    {
        $announcement = self::sampleAnnouncements()->firstWhere('id', $id);

        if (! $announcement) {
            abort(404);
        }

        return view('announcements.show', [
            'announcement' => $announcement,
        ]);
    }

    /**
     * Show the edit form for an existing announcement.
     */
    public function edit(int $id): View
    {
        $announcement = self::sampleAnnouncements()->firstWhere('id', $id);

        if (! $announcement) {
            abort(404);
        }

        return view('announcements.edit', [
            'announcement' => $announcement,
            'departments' => DirectoryController::sampleDepartments(),
            'categories' => self::categories(),
        ]);
    }

    /**
     * Validate and update an existing announcement.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:50'],
            'department_id' => ['nullable', 'integer'],
            'priority' => ['required', 'in:normal,high,urgent'],
            'is_pinned' => ['nullable', 'boolean'],
            'expires_at' => ['nullable', 'date'],
            'body' => ['required', 'string', 'min:20'],
        ]);

        return redirect()
            ->route('announcements.show', $id)
            ->with('success', "Announcement \"{$validated['title']}\" updated.");
    }

    /**
     * Delete an announcement.
     */
    public function destroy(int $id): RedirectResponse
    {
        $announcement = self::sampleAnnouncements()->firstWhere('id', $id);
        $title = $announcement?->title ?? "Announcement #{$id}";

        return redirect()
            ->route('announcements.index')
            ->with('success', "Announcement \"{$title}\" deleted.");
    }

    /**
     * Toggle acknowledgement via CSRF-protected AJAX fetch (Course Week 4).
     */
    public function acknowledge(Request $request, int $id): JsonResponse
    {
        $acknowledged = (bool) $request->boolean('acknowledged', true);

        return response()->json([
            'status' => 'ok',
            'announcement_id' => $id,
            'acknowledged' => $acknowledged,
            'message' => $acknowledged ? 'Marked as read.' : 'Acknowledgement removed.',
        ]);
    }

    /**
     * Available announcement categories.
     *
     * @return array<int, string>
     */
    public static function categories(): array
    {
        return ['General', 'HR', 'IT', 'Finance', 'Events', 'Urgent'];
    }

    /**
     * Sample announcements dataset.
     *
     * @return Collection<int, object>
     */
    public static function sampleAnnouncements(): Collection
    {
        $departments = DirectoryController::sampleDepartments()->keyBy('id');
        $employees = DirectoryController::sampleEmployees()->keyBy('id');

        return collect([
            (object) [
                'id' => 1,
                'title' => '2026 Annual Leave Policy Update',
                'body' => "Human Resources has finalized the updated 2026 Annual Leave and Remote Work Policy for all full-time staff.\n\nPlease review the revised guidelines in the Shared Document Library under Policies and submit your Q4 leave requests at least two weeks in advance through your department head.",
                'category' => 'HR',
                'priority' => 'high',
                'is_pinned' => true,
                'department_id' => 2,
                'department' => $departments->get(2),
                'author' => $employees->get(1),
                'acknowledged_count' => 18,
                'created_at' => Carbon::now()->subDays(2),
                'expires_at' => Carbon::now()->addDays(25),
            ],
            (object) [
                'id' => 5,
                'title' => 'Mandatory Password Rotation Reminder',
                'body' => "As part of our quarterly OWASP security compliance check, all employees are required to update their intranet and workstation passwords before Friday at 17:00.\n\nPasswords must be at least 12 characters long and include uppercase, lowercase, numbers, and symbols. Contact IT Support if you need assistance.",
                'category' => 'Urgent',
                'priority' => 'urgent',
                'is_pinned' => true,
                'department_id' => 4,
                'department' => $departments->get(4),
                'author' => $employees->get(6),
                'acknowledged_count' => 24,
                'created_at' => Carbon::now()->subDay(),
                'expires_at' => Carbon::now()->addDays(7),
            ],
            (object) [
                'id' => 3,
                'title' => 'Scheduled Intranet Maintenance Window',
                'body' => "The Engineering and IT teams will perform a routine database backup and Laravel security patch deployment this Saturday between 22:00 and 23:30.\n\nTeamBoard may be briefly unavailable during this window. Please save any draft notices or uploads beforehand.",
                'category' => 'IT',
                'priority' => 'high',
                'is_pinned' => false,
                'department_id' => 1,
                'department' => $departments->get(1),
                'author' => $employees->get(2),
                'acknowledged_count' => 12,
                'created_at' => Carbon::now()->subDays(4),
                'expires_at' => Carbon::now()->addDays(10),
            ],
            (object) [
                'id' => 4,
                'title' => 'Q4 Expense Reimbursement Deadline',
                'body' => "All departmental expense claims and travel receipts for Q4 must be submitted to Finance no later than the 20th of this month.\n\nDownload the updated reimbursement template from the Shared Documents section and attach digital copies of all receipts.",
                'category' => 'Finance',
                'priority' => 'normal',
                'is_pinned' => false,
                'department_id' => 3,
                'department' => $departments->get(3),
                'author' => $employees->get(3),
                'acknowledged_count' => 9,
                'created_at' => Carbon::now()->subDays(6),
                'expires_at' => Carbon::now()->addDays(14),
            ],
            (object) [
                'id' => 2,
                'title' => 'Welcome to Our New Q4 Interns & Town Hall Meeting',
                'body' => "Join us this Friday at 11:00 AM in Conference Room A to welcome our new Q4 engineering and operations interns.\n\nLight refreshments will be served following a short all-hands update on our upcoming intranet milestones.",
                'category' => 'Events',
                'priority' => 'normal',
                'is_pinned' => false,
                'department_id' => null,
                'department' => null,
                'author' => $employees->get(1),
                'acknowledged_count' => 21,
                'created_at' => Carbon::now()->subDays(9),
                'expires_at' => Carbon::now()->addDays(5),
            ],
        ]);
    }
}

