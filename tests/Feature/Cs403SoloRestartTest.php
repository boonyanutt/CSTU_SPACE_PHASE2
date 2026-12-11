<?php

namespace Tests\Feature;

use App\Helpers\PermissionHelper;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Project;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Cs403SoloRestartTest extends TestCase
{
    public function test_solo_restart_keeps_the_group_and_records_both_project_codes(): void
    {
        $this->prepareDatabase();

        $student = Student::create([
            'username_std' => 'restart-test',
            'firstname_std' => 'Test',
            'lastname_std' => 'Student',
            'email_std' => 'student@example.test',
            'password_std' => 'unused',
            'student_type' => 's',
        ]);

        $oldGroup = Group::create(['subject_code' => 'CS303', 'year' => 2568, 'semester' => 2]);
        $oldProject = Project::create([
            'group_id' => $oldGroup->group_id,
            'project_code' => '68-2-01_ADVISOR-s1',
            'status_project' => 'approved',
        ]);
        $oldGroup->update(['project_id' => $oldProject->project_id]);
        GroupMember::create([
            'group_id' => $oldGroup->group_id,
            'username_std' => $student->username_std,
        ]);

        $group = Group::create([
            'subject_code' => 'CS403',
            'year' => 2569,
            'semester' => 1,
            'status_group' => 'approved',
            'project_id' => $oldProject->project_id,
        ]);
        $member = GroupMember::create([
            'group_id' => $group->group_id,
            'username_std' => $student->username_std,
            'topic2_confirmation_status' => 'pending',
        ]);

        $reason = 'I want to propose a new topic.';
        $this->actingAs($student, 'student')
            ->from(route('groups.show', $group))
            ->post(route('groups.topic2.reject', $group), ['confirmation_remark' => $reason])
            ->assertRedirect(route('groups.show', $group))
            ->assertSessionHas('success');
        $this->assertSame('rejected', $member->fresh()->topic2_confirmation_status);

        $coordinator = new User([
            'user_code' => 'COORD-TEST',
            'role' => PermissionHelper::COORDINATOR_PERMISSION,
        ]);
        $this->actingAs($coordinator, 'web')
            ->withSession(['role_code' => PermissionHelper::COORDINATOR_PERMISSION])
            ->post(route('coordinator.transition-review.restart-solo', $group->group_id))
            ->assertRedirect(route('coordinator.transition-review'))
            ->assertSessionHas('success');

        $newProject = $group->fresh()->project;
        $newCode = sprintf('69-1-%02d_TBD-s1', $group->group_id);
        $this->assertNotSame($oldProject->project_id, $newProject->project_id);
        $this->assertEquals($group->group_id, $newProject->group_id);
        $this->assertSame($newCode, $newProject->project_code);
        $this->assertSame('not_proposed', $newProject->status_project);
        $this->assertEquals($oldProject->project_id, $oldGroup->fresh()->project_id);
        $this->assertSame('approved', $oldProject->fresh()->status_project);
        $this->assertDatabaseCount('groups', 2);
        $this->assertDatabaseCount('group_transition_splits', 1);
        $this->assertDatabaseHas('group_transition_splits', [
            'action' => 'restart_solo',
            'original_group_id' => $group->group_id,
            'new_group_id' => $group->group_id,
            'username_std' => $student->username_std,
            'original_project_code' => $oldProject->project_code,
            'new_project_code' => $newCode,
            'reason' => $reason,
            'processed_by' => $coordinator->user_code,
        ]);

        $this->get(route('coordinator.transition-review'))
            ->assertOk()
            ->assertSee('กลุ่มเดิมสิ้นสุดการทำต่อ')
            ->assertSee($oldProject->project_code)
            ->assertSee($student->username_std)
            ->assertSee('เริ่มหัวข้อใหม่');
    }

    #[\PHPUnit\Framework\Attributes\TestWith([false, false])]
    #[\PHPUnit\Framework\Attributes\TestWith([true, false])]
    #[\PHPUnit\Framework\Attributes\TestWith([false, true])]
    #[\PHPUnit\Framework\Attributes\TestWith([true, false, true])]
    public function test_confirming_topic2_creates_a_separate_project_and_updates_enrollment(bool $samePair, bool $recover, bool $changeMind = false): void
    {
        $this->prepareDatabase();

        $student = Student::create([
            'username_std' => 'continuation-test',
            'firstname_std' => 'Test',
            'lastname_std' => 'Student',
            'email_std' => 'continuation@example.test',
            'password_std' => 'unused',
            'course_code' => 'CS403',
            'grade_cs303' => 'A',
            'year' => 2569,
            'semester' => 1,
        ]);
        $originalGroup = Group::create(['subject_code' => 'CS303', 'year' => 2568, 'semester' => 2]);
        $original = Project::create([
            'group_id' => $originalGroup->group_id,
            'project_code' => '68-2-01_ADVISOR-r1',
            'project_name' => 'Topic 1',
            'status_project' => 'approved',
        ]);
        $originalGroup->update(['project_id' => $original->project_id]);
        $group = Group::create([
            'subject_code' => 'CS403',
            'year' => 2569,
            'semester' => 1,
            'status_group' => 'approved',
            'project_id' => $original->project_id,
        ]);
        GroupMember::create([
            'group_id' => $group->group_id,
            'username_std' => $student->username_std,
            'topic2_confirmation_status' => $recover ? 'confirmed' : 'pending',
        ]);
        if ($samePair) {
            $partner = Student::create([
                'username_std' => 'continuation-partner',
                'firstname_std' => 'Test',
                'lastname_std' => 'Partner',
                'email_std' => 'partner@example.test',
                'password_std' => 'unused',
            ]);
            foreach ([$student, $partner] as $originalMember) {
                GroupMember::create([
                    'group_id' => $originalGroup->group_id,
                    'username_std' => $originalMember->username_std,
                ]);
            }
            GroupMember::create([
                'group_id' => $group->group_id,
                'username_std' => $partner->username_std,
                'topic2_confirmation_status' => $changeMind ? 'pending' : 'confirmed',
            ]);
        }
        $enrollment = [
            'student_id' => $student->student_id,
            'subject_code' => 'CS403',
            'year' => 2569,
            'semester' => 1,
        ];
        DB::table('student_enrollments')->insert($enrollment + ['project_id' => $original->project_id]);

        if ($changeMind) {
            $page = route('groups.show', $group);
            $confirm = route('groups.topic2.confirm', $group);
            $reject = route('groups.topic2.reject', $group);
            $scope = 'Reduce the project to one module';
            $reason = 'Cannot continue as a solo student';

            $this->actingAs($student, 'student')->from($page)
                ->post($confirm, ['scope_adjustment' => $scope])->assertSessionHas('success');
            $this->post($reject, ['confirmation_remark' => 'Other'])->assertSessionHas('error');
            $this->assertDatabaseHas('group_members', [
                'group_id' => $group->group_id, 'username_std' => $student->username_std,
                'topic2_confirmation_status' => 'confirmed', 'confirmation_remark' => $scope,
            ]);

            $this->actingAs($partner, 'student')->from($page)
                ->post($reject, ['confirmation_remark' => 'เปลี่ยนหัวข้อใหม่'])->assertSessionHas('success');
            $this->actingAs($student, 'student')->from($page)
                ->post($reject, ['confirmation_remark' => 'อื่น ๆ'])->assertSessionHasErrors('other_remark');
            $this->get($page)->assertOk()->assertSee('เปลี่ยนคำตอบเป็นไม่ทำต่อ');
            $this->post($reject, ['confirmation_remark' => 'อื่น ๆ', 'other_remark' => $reason])
                ->assertSessionHas('success');

            $this->assertDatabaseHas('group_members', [
                'group_id' => $group->group_id, 'username_std' => $student->username_std,
                'topic2_confirmation_status' => 'rejected', 'confirmation_remark' => $reason,
            ]);
            $this->assertDatabaseCount('projects', 1);
            return;
        }

        if ($recover) {
            $coordinator = new User(['role' => PermissionHelper::COORDINATOR_PERMISSION]);
            $this->actingAs($coordinator, 'web')
                ->withSession(['role_code' => PermissionHelper::COORDINATOR_PERMISSION]);
            $route = route('coordinator.transition-review.activate', $group->group_id);
            $this->post($route)->assertRedirect(route('coordinator.transition-review'))->assertSessionHas('success');
            $this->post($route)->assertRedirect(route('coordinator.transition-review'))->assertSessionHas('error');
            $this->assertDatabaseCount('projects', 2);
        } else {
            $this->actingAs($student, 'student')
                ->from(route('groups.show', $group))
                ->post(route('groups.topic2.confirm', $group))
                ->assertRedirect(route('groups.show', $group))
                ->assertSessionHas('success');
        }

        $project = $group->fresh()->project;
        $this->assertEquals($group->group_id, $project->group_id);
        $this->assertEquals($original->project_id, $project->parent_project_id);
        $this->assertSame('in_progress', $project->status_project);
        $this->assertSame($samePair ? $original->project_code : $project->project_code, $project->display_project_code);
        $this->assertSame('approved', $original->fresh()->status_project);
        $this->assertDatabaseHas('student_enrollments', $enrollment + ['project_id' => $project->project_id]);
    }

    public function test_approved_leave_request_preserves_group_history(): void
    {
        $this->prepareDatabase();
        $group = Group::create(['subject_code' => 'CS403', 'year' => 2569, 'semester' => 1, 'status_group' => 'approved']);
        $project = Project::create([
            'group_id' => $group->group_id, 'project_code' => 'PAIR-403', 'project_name' => 'Shared topic',
            'status_project' => 'in_progress',
        ]);
        $group->update(['project_id' => $project->project_id]);
        foreach (['leaving-student', 'continue-student'] as $username) {
            $students[$username] = Student::create([
                'username_std' => $username, 'firstname_std' => 'Test', 'lastname_std' => 'Student',
                'email_std' => "$username@example.test", 'password_std' => 'unused',
                'course_code' => 'CS403', 'year' => 2569, 'semester' => 1,
            ]);
            GroupMember::create(['group_id' => $group->group_id, 'username_std' => $username]);
        }
        $student = $students['leaving-student'];
        $route = route('student.cs403.leave-requests.index');
        $this->actingAs($student, 'student')->get($route)->assertOk();
        $this->from($route)->post(route('student.cs403.leave-requests.store'), [
            'kind' => 'withdraw', 'reason' => 'Test request',
        ])->assertRedirect($route)->assertSessionHasErrors('kind');
        $this->assertDatabaseCount('cs403_leave_requests', 0);

        $this->from($route)->post(route('student.cs403.leave-requests.store'), [
            'reason' => 'Test request',
        ])->assertRedirect($route)->assertSessionHas('success');

        $application = \App\Models\Cs403LeaveRequest::firstOrFail();
        $coordinator = new User(['role' => PermissionHelper::COORDINATOR_PERMISSION, 'user_code' => 'TEST-COORD']);
        $review = route('coordinator.cs403.leave-requests.index');
        $this->actingAs($coordinator, 'web')->from($review)
            ->post(route('coordinator.cs403.leave-requests.decide', $application), ['decision' => 'approved'])
            ->assertRedirect($review)->assertSessionHas('success');
        $this->get($review)->assertOk()->assertSee('อนุมัติ')->assertSee('continue-student');
        $this->assertDatabaseHas('student_enrollments', ['student_id' => $student->student_id, 'grade' => null]);
        $this->assertTrue($student->canCreateGroup());
        $this->assertSame('disbanded', $group->fresh()->status_group);
        $this->assertSame('PAIR-403', $project->fresh()->project_code);
        $this->assertSame('withdrawn', $project->fresh()->status_project);
        $next = $students['continue-student']->currentGroup()->firstOrFail()->project;
        $this->assertSame('Shared topic', $next->project_name);
        $this->assertNotSame($project->project_code, $next->project_code);
    }

    private function prepareDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        foreach ([
            '2026_05_08_100001_create_core_tables',
            '2026_05_08_100002_create_group_tables',
            '2026_05_08_100003_create_project_tables',
            '2026_05_08_100004_create_exam_and_lecturer_tables',
            '2026_05_08_100005_create_subjects_table',
            '2026_06_03_104117_add_topic2_confirmation_fields_to_group_members_table',
            '2026_06_04_152913_create_user_activity_logs_table',
            '2026_06_12_165658_add_grade_cs303_to_student_table',
            '2026_10_24_131658_create_student_enrollments_table',
            '2026_11_10_030219_create_group_transition_splits_table',
            '2026_11_26_000000_add_project_codes_to_group_transition_splits_table',
        ] as $migration) {
            (require database_path("migrations/{$migration}.php"))->up();
        }

        // The production migration backfills this column with a MySQL UPDATE JOIN.
        Schema::table('groups', function (Blueprint $table) {
            $table->foreignId('project_id')->nullable()->constrained('projects', 'project_id')->nullOnDelete();
        });
        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('parent_project_id')->nullable()->constrained('projects', 'project_id')->nullOnDelete();
        });
        (require database_path('migrations/2026_11_29_000000_add_continuation_code_to_projects_table.php'))->up();
        (require database_path('migrations/2026_11_29_000001_create_cs403_leave_requests_table.php'))->up();
        (require database_path('migrations/2026_11_29_000003_add_withdrawn_project_status.php'))->up();
    }
}
