<?php

namespace App\Http\Controllers;

use App\Mail\StaffInviteMail;
use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DirectoryController extends Controller
{
    public function index(Request $request): View
    {
        $departments = Department::orderBy('name')->get();
        $query = trim((string) $request->query('q', ''));
        $departmentId = (string) $request->query('department', '');
        $roleFilter = (string) $request->query('role', '');

        $builder = User::with(['departments', 'roles']);

        if ($query !== '') {
            $builder->where(function ($q) use ($query): void {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('username', 'like', "%{$query}%")
                    ->orWhere('email', 'like', "%{$query}%")
                    ->orWhere('job_title', 'like', "%{$query}%");
            });
        }

        if ($departmentId !== '') {
            $builder->whereHas('departments', fn ($q) => $q->where('departments.id', (int) $departmentId));
        }

        if ($roleFilter !== '') {
            $builder->whereHas('roles', fn ($q) => $q->where('roles.slug', $roleFilter));
        }

        $builder->orderBy('name');
        $employees = $builder->paginate(6)->withQueryString();

        return view('directory.index', [
            'employees' => $employees,
            'departments' => $departments,
            'availableRoles' => User::availableRoles(),
        ]);
    }

    public function show(int $id): View
    {
        $employee = User::with([
            'departments',
            'roles',
            'announcements' => fn ($q) => $q->where('status', 'published')->latest()->take(5),
            'activityLogs' => fn ($q) => $q->orderByDesc('created_at')->take(10),
        ])->findOrFail($id);

        return view('directory.show', [
            'employee' => $employee,
            'departments' => Department::orderBy('name')->get(),
            'availableRoles' => User::availableRoles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'job_title' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'office_location' => ['nullable', 'string', 'max:120'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'in:employee,manager,admin,hr,it_support'],
            'departments' => ['required', 'array', 'min:1'],
            'departments.*' => ['integer', 'exists:departments,id'],
            'bio' => ['nullable', 'string', 'max:1000'],
        ]);

        $username = User::generateUniqueUsername($validated['name']);
        $plainInviteCode = Str::upper(Str::random(8));

        $user = User::create([
            'name' => $validated['name'],
            'username' => $username,
            'email' => $validated['email'],
            'job_title' => $validated['job_title'],
            'phone' => $validated['phone'] ?? null,
            'office_location' => $validated['office_location'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'password' => Hash::make(Str::random(32)),
            'invite_code_hash' => Hash::make($plainInviteCode),
            'invite_code_expires_at' => now()->addHours(72),
            'must_set_password' => true,
        ]);

        $user->syncRoleSlugs($validated['roles']);
        $user->departments()->sync($validated['departments']);
        $user->load(['departments', 'roles']);

        $mailStatus = 'Welcome email with first sign-in code sent.';
        try {
            Mail::to($user->email)->send(new StaffInviteMail($user, $plainInviteCode));
        } catch (\Throwable $e) {
            Log::warning('Failed to send StaffInviteMail', ['user_id' => $user->id, 'error' => $e->getMessage()]);
            $mailStatus = "Account saved (email delivery failed — check SMTP config). One-time code: {$plainInviteCode}";
        }

        ActivityLog::record(
            'staff.created',
            "Created staff account for {$user->name} ({$user->username}) with roles: ".implode(', ', $user->role_slugs).'.',
            $user,
            ['username' => $user->username, 'roles' => $user->role_slugs, 'departments' => $validated['departments']]
        );

        return redirect()
            ->route('directory.index')
            ->with('success', "{$user->name} added with username {$user->username}. {$mailStatus}");
    }

    public function updateAssignments(Request $request, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'in:employee,manager,admin,hr,it_support'],
            'departments' => ['required', 'array', 'min:1'],
            'departments.*' => ['integer', 'exists:departments,id'],
        ]);

        $user->syncRoleSlugs($validated['roles']);
        $user->departments()->sync($validated['departments']);

        ActivityLog::record(
            'staff.assignments_updated',
            "Updated roles & departments for {$user->name} ({$user->username}).",
            $user,
            ['roles' => $user->role_slugs, 'departments' => $validated['departments']]
        );

        return redirect()
            ->back()
            ->with('success', "Updated roles and department assignments for {$user->name}.");
    }
}
