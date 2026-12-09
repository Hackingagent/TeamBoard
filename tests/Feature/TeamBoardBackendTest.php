<?php

namespace Tests\Feature;

use App\Mail\AnnouncementPublishedMail;
use App\Mail\DocumentSharedMail;
use App\Mail\StaffInviteMail;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeamBoardBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_staff_generates_unique_username_sends_invite_code_and_allows_first_signin(): void
    {
        Mail::fake();
        $this->seed();

        $admin = User::where('username', 'TB-NT001')->firstOrFail();
        $admin->update(['must_set_password' => false]);
        $eng = Department::where('code', 'ENG')->firstOrFail();
        $it = Department::where('code', 'IT')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('directory.store'), [
            'name' => 'Paul Ndifor',
            'email' => 'paul.ndifor@teamboard.local',
            'job_title' => 'Security Architect',
            'roles' => ['admin', 'it_support'],
            'departments' => [$eng->id, $it->id],
        ]);

        $response->assertRedirect(route('directory.index'));

        $newStaff = User::where('email', 'paul.ndifor@teamboard.local')->firstOrFail();
        $this->assertStringStartsWith('TB-PN', $newStaff->username);
        $this->assertTrue($newStaff->must_set_password);
        $this->assertEqualsCanonicalizing(['admin', 'it_support'], $newStaff->role_slugs);
        $this->assertCount(2, $newStaff->roles);
        $this->assertCount(2, $newStaff->departments);

        $capturedCode = null;
        Mail::assertSent(StaffInviteMail::class, function (StaffInviteMail $mail) use ($newStaff, &$capturedCode): bool {
            $capturedCode = $mail->plainCode;

            return $mail->hasTo($newStaff->email) && strlen($mail->plainCode) === 8;
        });

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'staff.created',
            'subject_id' => $newStaff->id,
        ]);

        // Step 1: Cannot set password before verifying username/email + one-time code
        $this->post(route('logout'));

        $this->get(route('first-signin.show'))
            ->assertOk()
            ->assertDontSee('name="password"', false);

        $this->post(route('first-signin.complete'), [
            'password' => 'MySecurePass!2026',
            'password_confirmation' => 'MySecurePass!2026',
        ])->assertRedirect(route('first-signin.show'));

        // Step 1: Verify unique username + one-time code
        $this->post(route('first-signin.verify'), [
            'login' => $newStaff->username,
            'code' => $capturedCode,
        ])->assertRedirect(route('first-signin.show'));

        // Step 2: Password fields now appear
        $this->get(route('first-signin.show'))
            ->assertOk()
            ->assertSee('name="password"', false)
            ->assertSee($newStaff->username);

        // Step 2: Create personal password & sign in
        $this->post(route('first-signin.complete'), [
            'password' => 'MySecurePass!2026',
            'password_confirmation' => 'MySecurePass!2026',
        ])->assertRedirect(route('dashboard'));

        $newStaff->refresh();
        $this->assertFalse($newStaff->must_set_password);
        $this->assertAuthenticatedAs($newStaff);

        // Sign out and sign back in using unique username
        $this->post(route('logout'));
        $this->post(route('login'), [
            'email' => $newStaff->username,
            'password' => 'MySecurePass!2026',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($newStaff);
    }

    public function test_uploading_multi_file_document_notifies_only_targeted_recipients_and_supports_updates(): void
    {
        Mail::fake();
        Storage::fake('local');
        $this->seed();

        $uploader = User::where('username', 'TB-NT001')->firstOrFail();
        $uploader->update(['must_set_password' => false]);
        $financeDept = Department::where('code', 'FIN')->firstOrFail();
        $engDept = Department::where('code', 'ENG')->firstOrFail();

        $financeMember = User::factory()->create();
        $financeMember->syncRoleSlugs(['employee']);
        $financeMember->departments()->sync([$financeDept->id]);

        $engOnlyMember = User::factory()->create();
        $engOnlyMember->syncRoleSlugs(['employee']);
        $engOnlyMember->departments()->sync([$engDept->id]);

        // 1. Draft document sends ZERO emails
        $this->actingAs($uploader)->post(route('documents.store'), [
            'title' => 'Draft Finance Spec',
            'category' => 'Reports',
            'status' => 'draft',
            'share_scope' => 'targeted',
            'department_ids' => [$financeDept->id],
            'documents' => [
                UploadedFile::fake()->create('spec.pdf', 120, 'application/pdf'),
            ],
        ])->assertRedirect(route('documents.index'));

        Mail::assertNothingSent();

        // 2. Published multi-file document emails Finance members, NOT Engineering-only members
        $this->actingAs($uploader)->post(route('documents.store'), [
            'title' => 'Q4 Audit Bundle',
            'category' => 'Reports',
            'status' => 'published',
            'share_scope' => 'targeted',
            'department_ids' => [$financeDept->id],
            'documents' => [
                UploadedFile::fake()->create('audit-report.pdf', 200, 'application/pdf'),
                UploadedFile::fake()->create('numbers.xlsx', 150, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
            ],
        ])->assertRedirect(route('documents.index'));

        $doc = Document::where('title', 'Q4 Audit Bundle')->with('files')->firstOrFail();
        $this->assertCount(2, $doc->files);

        Mail::assertSent(DocumentSharedMail::class, fn ($mail) => $mail->hasTo($financeMember->email));
        Mail::assertNotSent(DocumentSharedMail::class, fn ($mail) => $mail->hasTo($engOnlyMember->email));

        // 3. Update document: remove 1 file, add 1 new file, rename title
        $fileToRemove = $doc->files->first();
        $this->actingAs($uploader)->put(route('documents.update', $doc->id), [
            'title' => 'Q4 Audit Bundle (Revised)',
            'category' => 'Reports',
            'status' => 'published',
            'share_scope' => 'targeted',
            'department_ids' => [$financeDept->id],
            'remove_file_ids' => [$fileToRemove->id],
            'documents' => [
                UploadedFile::fake()->create('appendix.docx', 90),
            ],
        ])->assertRedirect(route('documents.show', $doc->id));

        $doc->refresh();
        $this->assertSame('Q4 Audit Bundle (Revised)', $doc->title);
        $this->assertCount(2, $doc->files);
        $this->assertDatabaseMissing('document_files', ['id' => $fileToRemove->id]);
    }

    public function test_publishing_targeted_announcement_sends_emails_and_persists_acknowledgements(): void
    {
        Mail::fake();
        $this->seed();

        $author = User::where('username', 'TB-NT001')->firstOrFail();
        $author->update(['must_set_password' => false]);
        $targetStaff = User::factory()->create();
        $targetStaff->syncRoleSlugs(['employee']);
        $otherStaff = User::factory()->create();
        $otherStaff->syncRoleSlugs(['employee']);

        $this->actingAs($author)->post(route('announcements.store'), [
            'title' => 'Security Review Briefing',
            'category' => 'IT',
            'status' => 'published',
            'priority' => 'urgent',
            'share_scope' => 'targeted',
            'staff_ids' => [$targetStaff->id],
            'body' => 'Please join the security review session tomorrow morning at 09:00 in the IT Centre.',
        ])->assertRedirect(route('announcements.index'));

        $announcement = Announcement::where('title', 'Security Review Briefing')->firstOrFail();

        Mail::assertSent(AnnouncementPublishedMail::class, fn ($mail) => $mail->hasTo($targetStaff->email));
        Mail::assertNotSent(AnnouncementPublishedMail::class, fn ($mail) => $mail->hasTo($otherStaff->email));

        // Acknowledge via AJAX endpoint
        $this->actingAs($targetStaff)
            ->postJson(route('announcements.acknowledge', $announcement->id), ['acknowledged' => true])
            ->assertOk()
            ->assertJson(['status' => 'ok', 'acknowledged' => true, 'count' => 1]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'announcement.acknowledged',
            'user_id' => $targetStaff->id,
        ]);
    }

    public function test_rbac_middleware_and_row_level_visibility_restrict_unauthorized_employees(): void
    {
        $this->seed();

        $engDept = Department::where('code', 'ENG')->firstOrFail();
        $employee = User::factory()->create();
        $employee->syncRoleSlugs(['employee']);
        $employee->departments()->sync([$engDept->id]);
        $financeDoc = Document::where('title', 'Q4 Budget & Expense Reconciliation Bundle')->firstOrFail();
        $draftDoc = Document::where('status', 'draft')->firstOrFail();
        $publicDoc = Document::where('share_scope', 'all')->firstOrFail();

        // Employee blocked from Admin/Manager/HR routes with 403
        $this->actingAs($employee)->get(route('activity.index'))->assertForbidden();
        $this->actingAs($employee)->get(route('directory.index'))->assertForbidden();
        $this->actingAs($employee)->get(route('departments.index'))->assertForbidden();
        $this->actingAs($employee)->get(route('documents.create'))->assertForbidden();
        $this->actingAs($employee)->get(route('announcements.create'))->assertForbidden();
        $this->actingAs($employee)->post(route('directory.store'), [])->assertForbidden();
        $this->actingAs($employee)->post(route('departments.store'), [])->assertForbidden();

        // Manager can view Employee Directory, but CANNOT view Departments (Admin-only)
        $manager = User::factory()->create();
        $manager->syncRoleSlugs(['manager']);
        $this->actingAs($manager)->get(route('directory.index'))->assertOk();
        $this->actingAs($manager)->get(route('departments.index'))->assertForbidden();

        // Employee cannot view or download a Finance-only document or another user's draft
        $this->actingAs($employee)->get(route('documents.show', $financeDoc->id))->assertForbidden();
        $this->actingAs($employee)->get(route('documents.download', $financeDoc->id))->assertForbidden();
        $this->actingAs($employee)->get(route('documents.show', $draftDoc->id))->assertForbidden();

        // Employee CAN view a Company-Wide published document, but CANNOT edit or delete it
        $this->actingAs($employee)->get(route('documents.show', $publicDoc->id))->assertOk();
        $this->actingAs($employee)->get(route('documents.edit', $publicDoc->id))->assertForbidden();
        $this->actingAs($employee)->delete(route('documents.destroy', $publicDoc->id))->assertForbidden();

        // Security access-denied events are logged in activity_logs
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'security.access_denied',
            'user_id' => $employee->id,
        ]);

        // Staff profile update only modifies phone & bio (never name or job_title)
        $originalName = $employee->name;
        $this->actingAs($employee)->put(route('profile.update'), [
            'form_type' => 'info',
            'name' => 'Tampered Name',
            'phone' => '+237 670 000 999',
            'bio' => 'Updated bio text.',
        ])->assertRedirect(route('profile.show'));

        $employee->refresh();
        $this->assertSame($originalName, $employee->name);
        $this->assertSame('+237 670 000 999', $employee->phone);
        $this->assertSame('Updated bio text.', $employee->bio);

        // Even another Admin cannot view an unrelated targeted announcement or delete someone else's document
        $secondAdmin = User::factory()->create();
        $secondAdmin->syncRoleSlugs(['admin']);

        $privateNotice = Announcement::create([
            'title' => 'Private HR Memo',
            'body' => 'Confidential HR memo intended strictly for one specific staff member.',
            'category' => 'HR',
            'status' => 'published',
            'priority' => 'normal',
            'author_id' => $employee->id,
            'share_scope' => 'targeted',
        ]);
        $privateNotice->syncTargets([], [], [$employee->id]);

        $this->actingAs($secondAdmin)->get(route('announcements.show', $privateNotice->id))->assertForbidden();
        $this->actingAs($secondAdmin)->delete(route('announcements.destroy', $privateNotice->id))->assertForbidden();
        $this->actingAs($secondAdmin)->delete(route('documents.destroy', $publicDoc->id))->assertForbidden();
    }

    public function test_view_tracking_differentiates_unread_items_and_shows_read_receipts_to_sender(): void
    {
        $this->seed();

        $sender = User::where('username', 'TB-NT001')->firstOrFail();
        $sender->update(['must_set_password' => false]);

        $recipient = User::factory()->create(['name' => 'Rooney Pheres']);
        $recipient->syncRoleSlugs(['employee']);

        $publicDoc = Document::where('share_scope', 'all')->firstOrFail();
        $publicAnn = Announcement::where('share_scope', 'all')->firstOrFail();

        // 1. Before viewing, recipient sees unread indicators on both lists
        $this->actingAs($recipient)->get(route('documents.index'))->assertOk()->assertSee('da-row-unread');
        $this->actingAs($recipient)->get(route('announcements.index'))->assertOk()->assertSee('ann-card-unread');

        // 2. Recipient opens document & announcement twice (must create only 1 view row each)
        $this->actingAs($recipient)->get(route('documents.show', $publicDoc->id))->assertOk();
        $this->actingAs($recipient)->get(route('documents.show', $publicDoc->id))->assertOk();
        $this->actingAs($recipient)->get(route('announcements.show', $publicAnn->id))->assertOk();
        $this->actingAs($recipient)->postJson(route('announcements.acknowledge', $publicAnn->id), ['acknowledged' => true])->assertOk();

        $this->assertDatabaseCount('document_views', 1);
        $this->assertDatabaseCount('announcement_views', 1);

        // 3. After viewing, unread indicators disappear for recipient
        $this->actingAs($recipient)->get(route('documents.index'))->assertOk()->assertDontSee('da-row-unread');
        $this->actingAs($recipient)->get(route('announcements.index'))->assertOk()->assertDontSee('ann-card-unread');

        // 4. Sender sees recipient in "Viewed By" and "Marked as Read By"
        $this->actingAs($sender)->get(route('documents.show', $publicDoc->id))
            ->assertOk()
            ->assertSee('Viewed By (1)')
            ->assertSee('Rooney Pheres');

        $this->actingAs($sender)->get(route('announcements.show', $publicAnn->id))
            ->assertOk()
            ->assertSee('Marked as Read By (1)')
            ->assertSee('Viewed By (1)')
            ->assertSee('Rooney Pheres');
    }
}

