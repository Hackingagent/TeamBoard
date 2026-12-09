<?php

namespace App\Http\Controllers;

use App\Mail\AnnouncementPublishedMail;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $user->loadMissing(['roles', 'departments']);

        $all = Announcement::with([
            'author',
            'targetDepartments',
            'targetRoles',
            'targetUsers',
            'viewers' => fn ($q) => $q->where('users.id', $user->id),
        ])
            ->withCount('acknowledgements')
            ->visibleTo($user)
            ->latest()
            ->get();

        $pinned = $all->filter(fn (Announcement $a): bool => $a->is_pinned && $a->status === 'published')->values();
        $regular = $all->filter(fn (Announcement $a): bool => ! ($a->is_pinned && $a->status === 'published'))->values();

        return view('announcements.index', [
            'pinnedAnnouncements' => $pinned,
            'announcements' => $regular,
            'departments' => Department::orderBy('name')->get(),
            'categories' => self::categories(),
            'currentUserId' => $user->id,
        ]);
    }

    public function create(): View
    {
        return view('announcements.create', [
            'departments' => Department::orderBy('name')->get(),
            'roles' => User::availableRoles(),
            'staff' => User::orderBy('name')->get(),
            'categories' => self::categories(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:50'],
            'status' => ['required', 'in:published,draft'],
            'priority' => ['required', 'in:normal,high,urgent'],
            'is_pinned' => ['nullable', 'boolean'],
            'expires_at' => ['nullable', 'date'],
            'share_scope' => ['required', 'in:all,targeted'],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['integer', 'exists:departments,id'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'in:employee,manager,admin,hr,it_support'],
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['integer', 'exists:users,id'],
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

        $sanitizedBody = HtmlSanitizer::clean($validated['body']);
        if (mb_strlen(trim(strip_tags($sanitizedBody))) < 20) {
            return back()
                ->withErrors(['body' => 'Announcement content must be at least 20 characters of text.'])
                ->withInput();
        }

        $announcement = Announcement::create([
            'title' => $validated['title'],
            'body' => $sanitizedBody,
            'category' => $validated['category'],
            'status' => $validated['status'],
            'priority' => $validated['priority'],
            'is_pinned' => $request->boolean('is_pinned'),
            'expires_at' => $validated['expires_at'] ?? null,
            'author_id' => $user->id,
            'share_scope' => $validated['share_scope'],
        ]);

        $announcement->syncTargets(
            $validated['department_ids'] ?? [],
            $validated['roles'] ?? [],
            $validated['staff_ids'] ?? []
        );

        $announcement->load(['author', 'targetDepartments', 'targetRoles', 'targetUsers']);
        $notifiedCount = 0;

        if ($announcement->status === 'published') {
            $notifiedCount = $this->notifyRecipients($announcement);
        }

        ActivityLog::record(
            'announcement.created',
            "Created announcement \"{$announcement->title}\" (status: {$announcement->status}, priority: {$announcement->priority}).",
            $announcement,
            ['status' => $announcement->status, 'notified' => $notifiedCount]
        );

        $statusLabel = $announcement->status === 'draft'
            ? 'saved as Draft'
            : "published and emailed to {$notifiedCount} recipient(s)";

        return redirect()
            ->route('announcements.index')
            ->with('success', "Announcement \"{$announcement->title}\" {$statusLabel}.");
    }

    public function show(Request $request, int $id): View
    {
        $user = $request->user();
        $user->loadMissing(['roles', 'departments']);

        $announcement = Announcement::with(['author', 'targetDepartments', 'targetRoles', 'targetUsers'])
            ->withCount('acknowledgements')
            ->findOrFail($id);

        if (! $announcement->isVisibleTo($user)) {
            ActivityLog::record('security.access_denied', "Denied viewing restricted announcement #{$announcement->id}.", $announcement);
            abort(403, 'You do not have permission to view this announcement.');
        }

        $announcement->recordView($user);
        $announcement->load(['viewers', 'acknowledgements']);

        $notViewedRecipients = collect();
        if ($announcement->canBeManagedBy($user)) {
            $viewerIds = $announcement->viewers->pluck('id')->all();
            $notViewedRecipients = $announcement->resolveRecipients($announcement->author_id)
                ->reject(fn (User $u): bool => in_array($u->id, $viewerIds, true))
                ->values();
        }

        return view('announcements.show', [
            'announcement' => $announcement,
            'isAcknowledged' => $announcement->hasBeenAcknowledgedBy($user),
            'notViewedRecipients' => $notViewedRecipients,
        ]);
    }

    public function edit(Request $request, int $id): View
    {
        $announcement = Announcement::with(['targetDepartments', 'targetRoles', 'targetUsers'])->findOrFail($id);

        if (! $announcement->canBeManagedBy($request->user())) {
            ActivityLog::record('security.access_denied', "Denied editing announcement #{$announcement->id}.", $announcement);
            abort(403, 'Only the author or an Administrator can edit this announcement.');
        }

        return view('announcements.edit', [
            'announcement' => $announcement,
            'departments' => Department::orderBy('name')->get(),
            'roles' => User::availableRoles(),
            'staff' => User::orderBy('name')->get(),
            'categories' => self::categories(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $announcement = Announcement::with(['targetDepartments', 'targetRoles', 'targetUsers'])->findOrFail($id);

        if (! $announcement->canBeManagedBy($request->user())) {
            ActivityLog::record('security.access_denied', "Denied updating announcement #{$announcement->id}.", $announcement);
            abort(403, 'Only the author or an Administrator can update this announcement.');
        }

        $wasDraft = $announcement->status === 'draft';

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:50'],
            'status' => ['required', 'in:published,draft'],
            'priority' => ['required', 'in:normal,high,urgent'],
            'is_pinned' => ['nullable', 'boolean'],
            'expires_at' => ['nullable', 'date'],
            'share_scope' => ['required', 'in:all,targeted'],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['integer', 'exists:departments,id'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'in:employee,manager,admin,hr,it_support'],
            'staff_ids' => ['nullable', 'array'],
            'staff_ids.*' => ['integer', 'exists:users,id'],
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

        $sanitizedBody = HtmlSanitizer::clean($validated['body']);
        if (mb_strlen(trim(strip_tags($sanitizedBody))) < 20) {
            return back()
                ->withErrors(['body' => 'Announcement content must be at least 20 characters of text.'])
                ->withInput();
        }

        $announcement->update([
            'title' => $validated['title'],
            'body' => $sanitizedBody,
            'category' => $validated['category'],
            'status' => $validated['status'],
            'priority' => $validated['priority'],
            'is_pinned' => $request->boolean('is_pinned'),
            'expires_at' => $validated['expires_at'] ?? null,
            'share_scope' => $validated['share_scope'],
        ]);

        $announcement->syncTargets(
            $validated['department_ids'] ?? [],
            $validated['roles'] ?? [],
            $validated['staff_ids'] ?? []
        );

        $announcement->load(['author', 'targetDepartments', 'targetRoles', 'targetUsers']);
        if ($wasDraft && $announcement->status === 'published') {
            $this->notifyRecipients($announcement);
        }

        ActivityLog::record(
            'announcement.updated',
            "Updated announcement \"{$announcement->title}\" (status: {$announcement->status}).",
            $announcement
        );

        return redirect()
            ->route('announcements.show', $announcement->id)
            ->with('success', "Announcement \"{$announcement->title}\" updated.");
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $announcement = Announcement::findOrFail($id);

        if (! $announcement->canBeManagedBy($request->user())) {
            ActivityLog::record('security.access_denied', "Denied deleting announcement #{$announcement->id}.", $announcement);
            abort(403, 'Only the author or an Administrator can delete this announcement.');
        }

        $title = $announcement->title;
        $announcement->delete();

        ActivityLog::record('announcement.deleted', "Deleted announcement \"{$title}\".", null, ['announcement_id' => $id, 'title' => $title]);

        return redirect()
            ->route('announcements.index')
            ->with('success', "Announcement \"{$title}\" deleted.");
    }

    public function acknowledge(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $user->loadMissing(['roles', 'departments']);

        $announcement = Announcement::with(['targetDepartments', 'targetRoles', 'targetUsers'])->findOrFail($id);

        if (! $announcement->isVisibleTo($user)) {
            abort(403, 'You cannot acknowledge an announcement you do not have access to.');
        }

        $acknowledged = (bool) $request->boolean('acknowledged', true);

        if ($acknowledged) {
            $announcement->acknowledgements()->syncWithoutDetaching([$user->id => ['acknowledged_at' => now()]]);
        } else {
            $announcement->acknowledgements()->detach($user->id);
        }

        ActivityLog::record(
            'announcement.acknowledged',
            ($acknowledged ? 'Acknowledged' : 'Removed acknowledgement for')." announcement \"{$announcement->title}\".",
            $announcement
        );

        return response()->json([
            'status' => 'ok',
            'announcement_id' => $announcement->id,
            'acknowledged' => $acknowledged,
            'count' => $announcement->acknowledgements()->count(),
        ]);
    }

    private function notifyRecipients(Announcement $announcement): int
    {
        $recipients = $announcement->resolveRecipients($announcement->author_id);
        $sent = 0;

        foreach ($recipients as $recipient) {
            try {
                Mail::to($recipient->email)->send(new AnnouncementPublishedMail($announcement));
                $sent++;
            } catch (\Throwable $e) {
                Log::warning('Failed to send AnnouncementPublishedMail', [
                    'announcement_id' => $announcement->id,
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
    public static function categories(): array
    {
        return ['General', 'HR', 'IT', 'Finance', 'Events', 'Urgent'];
    }
}
