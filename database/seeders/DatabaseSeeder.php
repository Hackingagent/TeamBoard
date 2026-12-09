<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentFile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Departments
        $deptData = [
            ['name' => 'Engineering', 'code' => 'ENG', 'description' => 'Software development, intranet infrastructure, and QA.'],
            ['name' => 'Human Resources', 'code' => 'HR', 'description' => 'Recruitment, onboarding, staff welfare, and policies.'],
            ['name' => 'Finance', 'code' => 'FIN', 'description' => 'Accounting, payroll, budgeting, and compliance.'],
            ['name' => 'IT Support', 'code' => 'IT', 'description' => 'Network administration, helpdesk, and security.'],
            ['name' => 'Operations', 'code' => 'OPS', 'description' => 'Facilities, logistics, and internal coordination.'],
        ];

        $departments = collect($deptData)->mapWithKeys(function (array $d): array {
            $dept = Department::firstOrCreate(['code' => $d['code']], $d);

            return [$d['code'] => $dept];
        });

        // 2. Seed TeamBoard Group Staff Members (default password: "password")
        $staffData = [
            [
                'name' => 'Ngulefac Terence',
                'username' => 'TB-NT001',
                'email' => 'ngulefac.terence@teamboard.local',
                'job_title' => 'Lead Backend Engineer',
                'roles' => ['admin', 'manager', 'it_support'],
                'phone' => '+237 677 104 220',
                'office_location' => 'Tech Wing, Desk 01',
                'bio' => 'Leads backend architecture, Laravel APIs, database design, and intranet security for TeamBoard.',
                'depts' => ['ENG', 'IT'],
            ],
            [
                'name' => 'Rooney Pheres',
                'username' => 'TB-RP001',
                'email' => 'rooney.pheres@teamboard.local',
                'job_title' => 'Head of Human Resources',
                'roles' => ['admin', 'hr', 'manager'],
                'phone' => '+237 670 331 908',
                'office_location' => 'Block A, Room 204',
                'bio' => 'Oversees staff onboarding, employee directory governance, and internal company policies.',
                'depts' => ['HR', 'OPS'],
            ],
            [
                'name' => 'Ajie Wilbroade',
                'username' => 'TB-AW001',
                'email' => 'ajie.wilbroade@teamboard.local',
                'job_title' => 'Senior Financial Analyst',
                'roles' => ['manager', 'employee'],
                'phone' => '+237 699 482 115',
                'office_location' => 'Block B, Room 108',
                'bio' => 'Manages departmental budgeting, quarterly financial reporting, and compliance documentation.',
                'depts' => ['FIN', 'OPS'],
            ],
            [
                'name' => 'Tsopa Richmond',
                'username' => 'TB-TR001',
                'email' => 'tsopa.richmond@teamboard.local',
                'job_title' => 'Frontend & UI Engineer',
                'roles' => ['employee'],
                'phone' => '+237 674 889 301',
                'office_location' => 'Tech Wing, Desk 07',
                'bio' => 'Builds responsive, accessible intranet interfaces and client-side interactions.',
                'depts' => ['ENG'],
            ],
            [
                'name' => 'Tangwe Marino',
                'username' => 'TB-TM001',
                'email' => 'tangwe.marino@teamboard.local',
                'job_title' => 'Systems & Operations Coordinator',
                'roles' => ['manager', 'it_support'],
                'phone' => '+237 678 902 514',
                'office_location' => 'Block C, Room 101',
                'bio' => 'Coordinates office operations, IT helpdesk support, and internal document workflows.',
                'depts' => ['IT', 'OPS'],
            ],
        ];

        $users = collect($staffData)->mapWithKeys(function (array $item) use ($departments): array {
            $deptCodes = $item['depts'];
            unset($item['depts']);

            $user = User::firstOrCreate(
                ['email' => $item['email']],
                array_merge($item, [
                    'password' => 'password',
                    'must_set_password' => false,
                    'email_verified_at' => now(),
                ])
            );

            $deptIds = collect($deptCodes)->map(fn (string $code) => $departments[$code]->id)->all();
            $user->departments()->sync($deptIds);

            return [$item['username'] => $user];
        });

        // 3. Seed Announcements (Published + Draft)
        if (Announcement::count() === 0) {
            Announcement::create([
                'title' => '2026 Annual Leave Policy Update',
                'body' => "Human Resources has finalized the updated 2026 Annual Leave and Remote Work Policy for all full-time staff.\n\nPlease review the revised guidelines in the Shared Document Library under Policies and submit your leave requests at least two weeks in advance.",
                'category' => 'HR',
                'status' => 'published',
                'priority' => 'high',
                'is_pinned' => true,
                'expires_at' => now()->addDays(25),
                'author_id' => $users['TB-RP001']->id,
                'share_scope' => 'all',
            ]);

            Announcement::create([
                'title' => 'Mandatory Password Rotation Reminder',
                'body' => "As part of our quarterly OWASP security compliance check, all employees are required to update their intranet and workstation passwords before Friday at 17:00.\n\nContact IT Support if you need assistance.",
                'category' => 'Urgent',
                'status' => 'published',
                'priority' => 'urgent',
                'is_pinned' => true,
                'expires_at' => now()->addDays(7),
                'author_id' => $users['TB-NT001']->id,
                'share_scope' => 'targeted',
                'target_department_ids' => [$departments['ENG']->id, $departments['IT']->id],
                'target_roles' => ['admin', 'it_support'],
            ]);

            Announcement::create([
                'title' => 'End-of-Year Staff Appreciation Dinner (Draft)',
                'body' => "Draft notice for the upcoming December staff appreciation dinner. Venue and catering schedule are currently being confirmed with Operations before publishing company-wide.",
                'category' => 'Events',
                'status' => 'draft',
                'priority' => 'normal',
                'is_pinned' => false,
                'expires_at' => now()->addDays(20),
                'author_id' => $users['TB-NT001']->id,
                'share_scope' => 'targeted',
                'target_department_ids' => [$departments['HR']->id, $departments['OPS']->id],
                'target_roles' => ['manager'],
                'target_staff_ids' => [$users['TB-TM001']->id],
            ]);
        }

        // 4. Seed Multi-File Documents (Published + Draft)
        if (Document::count() === 0) {
            $doc1 = Document::create([
                'title' => 'Employee Code of Conduct & Compliance Pack',
                'category' => 'Policies',
                'status' => 'published',
                'description' => 'Updated workplace standards, ethics handbook, and sign-off acknowledgement form.',
                'uploader_id' => $users['TB-RP001']->id,
                'share_scope' => 'all',
            ]);

            $this->seedSampleFile($doc1, 'code-of-conduct-2026.pdf', 'pdf', "TeamBoard Employee Code of Conduct 2026\nAll employees must adhere to company ethics and security standards.\n");
            $this->seedSampleFile($doc1, 'acknowledgement-form.docx', 'docx', "Employee Policy Acknowledgement Form\nSignature: _____________________\n");

            $doc2 = Document::create([
                'title' => 'Q4 Budget & Expense Reconciliation Bundle',
                'category' => 'Reports',
                'status' => 'published',
                'description' => 'Departmental budget workbook and summary presentation.',
                'uploader_id' => $users['TB-AW001']->id,
                'share_scope' => 'targeted',
                'target_department_ids' => [$departments['FIN']->id],
                'target_roles' => ['manager', 'admin'],
            ]);

            $this->seedSampleFile($doc2, 'q4-budget-tracker.xlsx', 'xlsx', "Q4 Budget Tracker Sample Data\n");
            $this->seedSampleFile($doc2, 'q4-finance-briefing.pptx', 'pptx', "Q4 Finance Briefing Slides\n");

            $doc3 = Document::create([
                'title' => '2027 Remote Work Policy (Draft)',
                'category' => 'Policies',
                'status' => 'draft',
                'description' => 'Working draft of hybrid work scheduling guidelines awaiting leadership review.',
                'uploader_id' => $users['TB-NT001']->id,
                'share_scope' => 'targeted',
                'target_department_ids' => [$departments['HR']->id],
                'target_roles' => ['hr', 'admin'],
                'target_staff_ids' => [$users['TB-RP001']->id],
            ]);

            $this->seedSampleFile($doc3, 'remote-work-policy-draft.docx', 'docx', "Draft Remote Work Policy v2\n");
        }

        // 5. Seed Initial Activity Log
        if (ActivityLog::count() === 0) {
            ActivityLog::record(
                'system.seeded',
                'TeamBoard database seeded with departments, staff accounts, announcements, and shared documents.',
                null,
                [],
                $users['TB-NT001']->id
            );
        }
    }

    private function seedSampleFile(Document $document, string $filename, string $ext, string $contents): void
    {
        $path = "documents/{$document->id}/{$filename}";
        Storage::disk('local')->put($path, $contents);

        DocumentFile::create([
            'document_id' => $document->id,
            'original_name' => $filename,
            'stored_path' => $path,
            'file_type' => $ext,
            'file_size' => strlen($contents),
        ]);
    }
}
