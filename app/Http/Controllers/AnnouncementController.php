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
    private function currentUserId(): int
    {
        return (int) (auth()->id() ?? 1);
    }

    /**
     * Display the Notice Board feed with Draft/Published & Posted by Me filters.
     */
    public function index(Request $request): View
    {
        $all = self::sampleAnnouncements();

        $pinned = $all->filter(fn (object $a): bool => (bool) $a->is_pinned && $a->status === 'published')->values();
        $regular = $all->filter(fn (object $a): bool => ! ($a->is_pinned && $a->status === 'published'))->values();

        return view('announcements.index', [
            'pinnedAnnouncements' => $pinned,
            'announcements' => $regular,
            'departments' => DirectoryController::sampleDepartments(),
            'categories' => self::categories(),
            'currentUserId' => $this->currentUserId(),
        ]);
    }

    /**
     * Show the create announcement form with checkbox-revealed target audience sections.
     */
    public function create(): View
    {
        return view('announcements.create', [
            'departments' => DirectoryController::sampleDepartments(),
            'roles' => DirectoryController::availableRoles(),
            'staff' => DirectoryController::sampleEmployees(),
            'categories' => self::categories(),
        ]);
    }

    /**
     * Validate and store a new announcement (Published or Draft) with targeted audience.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:50'],
            'status' => ['required', 'in:published,draft'],
            'priority' => ['required', 'in:normal,high,urgent'],
            'is_pinned' => ['nullable', 'boolean'],
            'expires_at' => ['nullable', 'date'],
            'share_scope' => ['required', 'in:all,targeted'],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['integer'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'in:employee,manager,admin,hr,it_support'],
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['integer'],
            'body' => ['required', 'string', 'min:20'],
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

        $statusLabel = $validated['status'] === 'draft' ? 'saved as Draft' : 'published';

        return redirect()
            ->route('announcements.index')
            ->with('success', "Announcement \"{$validated['title']}\" {$statusLabel}.");
    }

    /**
     * Display a single announcement in full detail, including Target Audience ("Sent To").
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
            'roles' => DirectoryController::availableRoles(),
            'staff' => DirectoryController::sampleEmployees(),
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
            'status' => ['required', 'in:published,draft'],
            'priority' => ['required', 'in:normal,high,urgent'],
            'is_pinned' => ['nullable', 'boolean'],
            'expires_at' => ['nullable', 'date'],
            'share_scope' => ['required', 'in:all,targeted'],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['integer'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'in:employee,manager,admin,hr,it_support'],
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['integer'],
            'body' => ['required', 'string', 'min:20'],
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
     * Sample announcements dataset with Draft/Published status, author_id, and targeted audiences.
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
                'status' => 'published',
                'priority' => 'high',
                'is_pinned' => true,
                'author_id' => 1,
                'share_scope' => 'all',
                'department_ids' => [],
                'roles' => [],
                'staff_ids' => [],
                'audience_labels' => ['Company-Wide'],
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
                'status' => 'published',
                'priority' => 'urgent',
                'is_pinned' => true,
                'author_id' => 6,
                'share_scope' => 'targeted',
                'department_ids' => [1, 4],
                'roles' => ['admin', 'it_support'],
                'staff_ids' => [],
                'audience_labels' => ['Dept: Engineering', 'Dept: IT Support', 'Role: Admin', 'Role: IT Support'],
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
                'status' => 'published',
                'priority' => 'high',
                'is_pinned' => false,
                'author_id' => 2,
                'share_scope' => 'targeted',
                'department_ids' => [1],
                'roles' => ['manager'],
                'staff_ids' => [],
                'audience_labels' => ['Dept: Engineering', 'Role: Manager'],
                'department' => $departments->get(1),
                'author' => $employees->get(2),
                'acknowledged_count' => 12,
                'created_at' => Carbon::now()->subDays(4),
                'expires_at' => Carbon::now()->addDays(10),
            ],
            (object) [
                'id' => 6,
                'title' => 'End-of-Year Staff Appreciation Dinner (Draft)',
                'body' => "Draft notice for the upcoming December staff appreciation dinner. Venue and catering schedule are currently being confirmed with Operations before publishing company-wide.",
                'category' => 'Events',
                'status' => 'draft',
                'priority' => 'normal',
                'is_pinned' => false,
                'author_id' => 1,
                'share_scope' => 'targeted',
                'department_ids' => [2, 5],
                'roles' => ['manager'],
                'staff_ids' => [7],
                'audience_labels' => ['Dept: Human Resources', 'Dept: Operations', 'Role: Manager', 'Staff: Beatrice Fon'],
                'department' => $departments->get(5),
                'author' => $employees->get(1),
                'acknowledged_count' => 0,
                'created_at' => Carbon::now()->subHours(6),
                'expires_at' => Carbon::now()->addDays(20),
            ],
            (object) [
                'id' => 4,
                'title' => 'Q4 Expense Reimbursement Deadline',
                'body' => "All departmental expense claims and travel receipts for Q4 must be submitted to Finance no later than the 20th of this month.\n\nDownload the updated reimbursement template from the Shared Documents section and attach digital copies of all receipts.",
                'category' => 'Finance',
                'status' => 'published',
                'priority' => 'normal',
                'is_pinned' => false,
                'author_id' => 3,
                'share_scope' => 'targeted',
                'department_ids' => [3],
                'roles' => ['manager'],
                'staff_ids' => [],
                'audience_labels' => ['Dept: Finance', 'Role: Manager'],
                'department' => $departments->get(3),
                'author' => $employees->get(3),
                'acknowledged_count' => 9,
                'created_at' => Carbon::now()->subDays(6),
                'expires_at' => Carbon::now()->addDays(14),
            ],
        ]);
    }
}
