<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        $employees = User::with('departments')->orderBy('name')->get();
        $departments = Department::with('users')->orderBy('name')->get()->map(function (Department $dept): Department {
            $dept->setAttribute('members', $dept->users);
            $dept->setAttribute('member_ids', $dept->users->pluck('id')->all());
            $dept->setAttribute('staff_count', $dept->users->count());

            return $dept;
        });

        $multiDeptCount = $employees->filter(fn (User $u): bool => $u->departments->count() > 1)->count();

        return view('departments.index', [
            'departments' => $departments,
            'employees' => $employees,
            'stats' => [
                'total_departments' => $departments->count(),
                'total_staff' => $employees->count(),
                'multi_department_staff' => $multiDeptCount,
            ],
        ]);
    }

    public function show(int $id): View
    {
        $department = Department::with('users.departments')->findOrFail($id);
        $department->setAttribute('members', $department->users);
        $department->setAttribute('member_ids', $department->users->pluck('id')->all());
        $department->setAttribute('staff_count', $department->users->count());

        return view('departments.show', [
            'department' => $department,
            'allEmployees' => User::with('departments')->orderBy('name')->get(),
            'availableRoles' => User::availableRoles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:15', 'unique:departments,code'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $department = Department::create($validated);

        ActivityLog::record(
            'department.created',
            "Created department \"{$department->name}\" ({$department->code}).",
            $department
        );

        return redirect()
            ->route('departments.index')
            ->with('success', "Department \"{$department->name}\" ({$department->code}) created.");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $department = Department::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:15', 'unique:departments,code,'.$department->id],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['code'] = strtoupper($validated['code']);
        $department->update($validated);

        ActivityLog::record(
            'department.updated',
            "Updated department \"{$department->name}\" ({$department->code}).",
            $department
        );

        return redirect()
            ->back()
            ->with('success', "Department \"{$department->name}\" updated.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $department = Department::findOrFail($id);
        $name = $department->name;
        $department->delete();

        ActivityLog::record(
            'department.deleted',
            "Deleted department \"{$name}\".",
            null,
            ['department_id' => $id, 'name' => $name]
        );

        return redirect()
            ->route('departments.index')
            ->with('success', "Department \"{$name}\" deleted.");
    }

    public function syncMembers(Request $request, int $id): RedirectResponse
    {
        $department = Department::findOrFail($id);

        $validated = $request->validate([
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $memberIds = $validated['member_ids'] ?? [];
        $department->users()->sync($memberIds);

        ActivityLog::record(
            'department.members_updated',
            "Updated membership for {$department->name} (".count($memberIds).' staff assigned).',
            $department,
            ['member_ids' => $memberIds]
        );

        return redirect()
            ->back()
            ->with('success', "Updated {$department->name} membership (".count($memberIds).' staff assigned).');
    }

    public function removeMember(int $id, int $userId): RedirectResponse
    {
        $department = Department::findOrFail($id);
        $employee = User::findOrFail($userId);

        $department->users()->detach($employee->id);

        ActivityLog::record(
            'department.member_removed',
            "Removed {$employee->name} from {$department->name}.",
            $department,
            ['user_id' => $employee->id]
        );

        return redirect()
            ->back()
            ->with('success', "Removed {$employee->name} from {$department->name}.");
    }
}
