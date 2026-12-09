<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    /**
     * Display all departments with member counts and management modals.
     */
    public function index(): View
    {
        $employees = DirectoryController::sampleEmployees();
        $departments = DirectoryController::sampleDepartments()->map(function (object $dept) use ($employees): object {
            $members = $employees->filter(
                fn (User $emp): bool => in_array($dept->id, $emp->department_ids ?? [], true)
            )->values();

            $dept->members = $members;
            $dept->member_ids = $members->pluck('id')->all();
            $dept->staff_count = $members->count();

            return $dept;
        });

        $multiDeptCount = $employees->filter(
            fn (User $emp): bool => count($emp->department_ids ?? []) > 1
        )->count();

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

    /**
     * Display a single department and its assigned staff members.
     */
    public function show(int $id): View
    {
        $employees = DirectoryController::sampleEmployees();
        $department = DirectoryController::sampleDepartments()->firstWhere('id', $id);

        if (! $department) {
            abort(404);
        }

        $members = $employees->filter(
            fn (User $emp): bool => in_array($department->id, $emp->department_ids ?? [], true)
        )->values();

        $department->members = $members;
        $department->member_ids = $members->pluck('id')->all();
        $department->staff_count = $members->count();

        return view('departments.show', [
            'department' => $department,
            'allEmployees' => $employees,
            'availableRoles' => DirectoryController::availableRoles(),
        ]);
    }

    /**
     * Store a new department.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:10'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        return redirect()
            ->route('departments.index')
            ->with('success', "Department \"{$validated['name']}\" ({$validated['code']}) created.");
    }

    /**
     * Update an existing department.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:10'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        return redirect()
            ->back()
            ->with('success', "Department \"{$validated['name']}\" updated.");
    }

    /**
     * Delete a department.
     */
    public function destroy(int $id): RedirectResponse
    {
        $department = DirectoryController::sampleDepartments()->firstWhere('id', $id);
        $name = $department?->name ?? "Department #{$id}";

        return redirect()
            ->route('departments.index')
            ->with('success', "Department \"{$name}\" deleted.");
    }

    /**
     * Sync staff members assigned to a department (supports staff belonging to multiple departments).
     */
    public function syncMembers(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['integer'],
        ]);

        $department = DirectoryController::sampleDepartments()->firstWhere('id', $id);
        $name = $department?->name ?? "Department #{$id}";
        $count = count($validated['member_ids'] ?? []);

        return redirect()
            ->back()
            ->with('success', "Updated {$name} membership ({$count} staff assigned).");
    }

    /**
     * Remove a single staff member from a department.
     */
    public function removeMember(int $id, int $userId): RedirectResponse
    {
        $department = DirectoryController::sampleDepartments()->firstWhere('id', $id);
        $employee = DirectoryController::sampleEmployees()->firstWhere('id', $userId);

        $deptName = $department?->name ?? "Department #{$id}";
        $empName = $employee?->name ?? "Staff #{$userId}";

        return redirect()
            ->back()
            ->with('success', "Removed {$empName} from {$deptName}.");
    }
}

