<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DirectoryController extends Controller
{
    /**
     * Display a searchable, filterable, paginated employee directory with staff/admin management modals.
     */
    public function index(Request $request): View
    {
        $departments = self::sampleDepartments();
        $employees = self::sampleEmployees();

        $query = trim((string) $request->query('q', ''));
        $departmentId = (string) $request->query('department', '');
        $roleFilter = (string) $request->query('role', '');
        $sort = (string) $request->query('sort', 'name');

        if ($query !== '') {
            $needle = mb_strtolower($query);
            $employees = $employees->filter(function (User $employee) use ($needle): bool {
                $deptNames = $employee->departments->pluck('name')->implode(' ');
                $roleNames = implode(' ', $employee->roles ?? []);

                return str_contains(mb_strtolower($employee->name), $needle)
                    || str_contains(mb_strtolower($employee->email), $needle)
                    || str_contains(mb_strtolower((string) $employee->job_title), $needle)
                    || str_contains(mb_strtolower($deptNames), $needle)
                    || str_contains(mb_strtolower($roleNames), $needle);
            });
        }

        if ($departmentId !== '') {
            $employees = $employees->filter(
                fn (User $employee): bool => $employee->departments->contains(
                    fn (object $dept): bool => (string) $dept->id === $departmentId
                )
            );
        }

        if ($roleFilter !== '') {
            $employees = $employees->filter(
                fn (User $employee): bool => in_array($roleFilter, $employee->roles ?? [], true)
            );
        }

        $employees = $sort === 'department'
            ? $employees->sortBy(fn (User $e): string => ($e->departments->first()->name ?? '').' '.$e->name)
            : $employees->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);

        $employees = $employees->values();

        $perPage = 6;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $paginated = new LengthAwarePaginator(
            $employees->forPage($currentPage, $perPage)->values(),
            $employees->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('directory.index', [
            'employees' => $paginated,
            'departments' => $departments,
            'availableRoles' => self::availableRoles(),
        ]);
    }

    /**
     * Display a single employee profile with multi-role & multi-department management.
     */
    public function show(int $id): View
    {
        $employee = self::sampleEmployees()->firstWhere('id', $id);

        if (! $employee) {
            abort(404);
        }

        return view('directory.show', [
            'employee' => $employee,
            'departments' => self::sampleDepartments(),
            'availableRoles' => self::availableRoles(),
        ]);
    }

    /**
     * Store a newly created staff member or administrator with multiple roles and departments.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'job_title' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'office_location' => ['nullable', 'string', 'max:120'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'in:employee,manager,admin,hr,it_support'],
            'departments' => ['required', 'array', 'min:1'],
            'departments.*' => ['integer'],
            'bio' => ['nullable', 'string', 'max:1000'],
        ]);

        $roleList = collect($validated['roles'])
            ->map(fn (string $r): string => self::availableRoles()[$r] ?? ucfirst($r))
            ->implode(', ');

        return redirect()
            ->route('directory.index')
            ->with('success', "{$validated['name']} added with roles: {$roleList}.");
    }

    /**
     * Update an existing staff member's multiple roles and department memberships.
     */
    public function updateAssignments(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'in:employee,manager,admin,hr,it_support'],
            'departments' => ['required', 'array', 'min:1'],
            'departments.*' => ['integer'],
        ]);

        $employee = self::sampleEmployees()->firstWhere('id', $id);
        $name = $employee?->name ?? "Staff #{$id}";

        return redirect()
            ->back()
            ->with('success', "Updated roles and department assignments for {$name}.");
    }

    /**
     * Available intranet roles (staff can hold multiple roles simultaneously).
     *
     * @return array<string, string>
     */
    public static function availableRoles(): array
    {
        return [
            'employee' => 'Employee',
            'manager' => 'Manager',
            'admin' => 'Admin',
            'hr' => 'HR Officer',
            'it_support' => 'IT Support',
        ];
    }

    /**
     * Sample departments shared across DirectoryController and DepartmentController.
     *
     * @return Collection<int, object>
     */
    public static function sampleDepartments(): Collection
    {
        return collect([
            (object) ['id' => 1, 'name' => 'Engineering', 'code' => 'ENG', 'description' => 'Software development, intranet infrastructure, and QA.'],
            (object) ['id' => 2, 'name' => 'Human Resources', 'code' => 'HR', 'description' => 'Recruitment, onboarding, staff welfare, and policies.'],
            (object) ['id' => 3, 'name' => 'Finance', 'code' => 'FIN', 'description' => 'Accounting, payroll, budgeting, and compliance.'],
            (object) ['id' => 4, 'name' => 'IT Support', 'code' => 'IT', 'description' => 'Network administration, helpdesk, and security.'],
            (object) ['id' => 5, 'name' => 'Operations', 'code' => 'OPS', 'description' => 'Facilities, logistics, and internal coordination.'],
        ]);
    }

    /**
     * Sample employee records supporting multiple roles and multiple departments.
     *
     * @return Collection<int, User>
     */
    public static function sampleEmployees(): Collection
    {
        $departments = self::sampleDepartments()->keyBy('id');

        $records = [
            [
                'id' => 1,
                'name' => 'Claudine Mbah',
                'email' => 'claudine.mbah@teamboard.local',
                'job_title' => 'Head of Human Resources',
                'roles' => ['admin', 'hr', 'manager'],
                'phone' => '+237 677 104 220',
                'office_location' => 'Block A, Room 204',
                'department_ids' => [2, 5],
                'bio' => 'Leads people operations, internal culture initiatives, and company-wide policy governance.',
                'announcements' => [
                    self::makeAnnouncement(1, '2026 Annual Leave Policy Update', 'HR', 2),
                    self::makeAnnouncement(2, 'Welcome to Our New Q4 Interns', 'General', 9),
                ],
            ],
            [
                'id' => 2,
                'name' => 'Samuel Ngwa',
                'email' => 'samuel.ngwa@teamboard.local',
                'job_title' => 'Lead Software Engineer',
                'roles' => ['admin', 'manager', 'it_support'],
                'phone' => '+237 670 331 908',
                'office_location' => 'Tech Wing, Desk 12',
                'department_ids' => [1, 4],
                'bio' => 'Architects internal web systems, Laravel APIs, and security standards for TeamBoard.',
                'announcements' => [
                    self::makeAnnouncement(3, 'Scheduled Intranet Maintenance Window', 'IT', 4),
                ],
            ],
            [
                'id' => 3,
                'name' => 'Nadine Fosso',
                'email' => 'nadine.fosso@teamboard.local',
                'job_title' => 'Senior Financial Analyst',
                'roles' => ['manager', 'employee'],
                'phone' => '+237 699 482 115',
                'office_location' => 'Block B, Room 108',
                'department_ids' => [3, 5],
                'bio' => 'Oversees departmental budget planning, quarterly expense reporting, and vendor audits.',
                'announcements' => [
                    self::makeAnnouncement(4, 'Q4 Expense Reimbursement Deadline', 'Finance', 6),
                ],
            ],
            [
                'id' => 4,
                'name' => 'Eric Tchoua',
                'email' => 'eric.tchoua@teamboard.local',
                'job_title' => 'HR Coordinator',
                'roles' => ['hr', 'employee'],
                'phone' => '+237 674 889 301',
                'office_location' => 'Block A, Room 206',
                'department_ids' => [2],
                'bio' => 'Coordinates staff onboarding, training calendars, and internal employee engagement events.',
                'announcements' => [],
            ],
            [
                'id' => 5,
                'name' => 'Amina Bello',
                'email' => 'amina.bello@teamboard.local',
                'job_title' => 'Frontend Developer',
                'roles' => ['employee'],
                'phone' => '+237 655 219 440',
                'office_location' => 'Tech Wing, Desk 07',
                'department_ids' => [1],
                'bio' => 'Focuses on accessible intranet interfaces, responsive CSS architecture, and UX testing.',
                'announcements' => [],
            ],
            [
                'id' => 6,
                'name' => 'Jean-Paul Eyenga',
                'email' => 'jp.eyenga@teamboard.local',
                'job_title' => 'Systems & Network Administrator',
                'roles' => ['admin', 'it_support'],
                'phone' => '+237 678 902 514',
                'office_location' => 'Server Room / IT Desk 01',
                'department_ids' => [4, 1],
                'bio' => 'Manages internal servers, backups, network security, and employee workstation support.',
                'announcements' => [
                    self::makeAnnouncement(5, 'Mandatory Password Rotation Reminder', 'Urgent', 1),
                ],
            ],
            [
                'id' => 7,
                'name' => 'Beatrice Fon',
                'email' => 'beatrice.fon@teamboard.local',
                'job_title' => 'Operations Manager',
                'roles' => ['manager', 'employee'],
                'phone' => '+237 671 540 872',
                'office_location' => 'Block C, Room 101',
                'department_ids' => [5],
                'bio' => 'Ensures smooth day-to-day office operations, facilities safety, and cross-team logistics.',
                'announcements' => [],
            ],
            [
                'id' => 8,
                'name' => 'David Kamga',
                'email' => 'david.kamga@teamboard.local',
                'job_title' => 'QA & Security Engineer',
                'roles' => ['employee', 'it_support'],
                'phone' => '+237 690 773 219',
                'office_location' => 'Tech Wing, Desk 15',
                'department_ids' => [1, 4],
                'bio' => 'Runs automated feature tests, OWASP vulnerability checks, and release verification.',
                'announcements' => [],
            ],
            [
                'id' => 9,
                'name' => 'Grace Atem',
                'email' => 'grace.atem@teamboard.local',
                'job_title' => 'Payroll Officer',
                'roles' => ['employee', 'hr'],
                'phone' => '+237 675 612 089',
                'office_location' => 'Block B, Room 110',
                'department_ids' => [3, 2],
                'bio' => 'Handles monthly payroll processing, tax documentation, and employee benefits inquiries.',
                'announcements' => [],
            ],
        ];

        return collect($records)->map(function (array $item) use ($departments): User {
            $memberDepartments = collect($item['department_ids'])
                ->map(fn (int $deptId) => $departments->get($deptId))
                ->filter()
                ->values();

            $user = new User();
            $user->forceFill([
                'id' => $item['id'],
                'name' => $item['name'],
                'email' => $item['email'],
                'job_title' => $item['job_title'],
                'role' => $item['roles'][0] ?? 'employee',
                'roles' => $item['roles'],
                'phone' => $item['phone'],
                'office_location' => $item['office_location'],
                'department_id' => $item['department_ids'][0] ?? null,
                'department_ids' => $item['department_ids'],
                'bio' => $item['bio'],
            ]);
            $user->exists = true;
            $user->setRelation('department', $memberDepartments->first());
            $user->setRelation('departments', $memberDepartments);
            $user->setRelation('announcements', collect($item['announcements']));

            return $user;
        });
    }

    /**
     * Build a lightweight routable announcement stub for employee profiles.
     */
    private static function makeAnnouncement(int $id, string $title, string $category, int $daysAgo): object
    {
        return new class($id, $title, $category, Carbon::now()->subDays($daysAgo)) implements UrlRoutable
        {
            public function __construct(
                public int $id,
                public string $title,
                public string $category,
                public Carbon $created_at,
            ) {}

            public function getRouteKey(): mixed
            {
                return $this->id;
            }

            public function getRouteKeyName(): string
            {
                return 'id';
            }

            public function resolveRouteBinding($value, $field = null): mixed
            {
                return $this;
            }

            public function resolveChildRouteBinding($childType, $value, $field): mixed
            {
                return null;
            }
        };
    }
}
