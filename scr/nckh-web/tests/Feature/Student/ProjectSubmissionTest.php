<?php

namespace Tests\Feature\Student;

use App\Actions\Projects\SubmitProject;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ProjectSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_submit_with_no_additional_members_creates_one_complete_private_project(): void
    {
        Storage::fake('local');
        $student = $this->student();
        $lecturer = $this->lecturer();

        $this->actingAs($student)->post(route('student.projects.store'), $this->payload($lecturer))
            ->assertRedirect();

        $project = Project::firstOrFail();
        $document = $project->documents()->firstOrFail();
        $this->assertSame($student->id, $project->principal_student_id);
        $this->assertSame($lecturer->id, $project->supervisor_lecturer_id);
        $this->assertSame(ProjectStatus::Submitted, $project->status);
        $this->assertNotNull($project->submitted_at);
        $this->assertSame(0, $project->members()->count());
        $this->assertDatabaseCount('projects', 1);
        $this->assertDatabaseCount('project_documents', 1);
        $this->assertSame(1, $document->version_number);
        $this->assertSame($student->id, $document->uploaded_by_user_id);
        $this->assertStringStartsWith('projects/'.$project->id.'/documents/', $document->stored_path);
        $this->assertSame(storage_path('app/private'), config('filesystems.disks.local.root'));
        Storage::disk('local')->assertExists($document->stored_path);
    }

    public function test_every_existing_project_status_blocks_a_second_principal_submission_without_writing_data_or_file(): void
    {
        Storage::fake('local');
        $lecturer = $this->lecturer();

        foreach (ProjectStatus::cases() as $index => $status) {
            $student = $this->student("student{$index}@st.tvu.edu.vn");
            $existing = Project::create([
                'principal_student_id' => $student->id,
                'supervisor_lecturer_id' => $lecturer->id,
                'title' => "Đề tài hiện có {$index}",
                'status' => $status,
                'submitted_at' => now(),
            ]);

            $this->actingAs($student)->post(route('student.projects.store'), $this->payload($lecturer))
                ->assertSessionHasErrors(['project' => SubmitProject::UNFINISHED_PROJECT_MESSAGE]);
            $this->get(route('student.projects.index'))
                ->assertOk()
                ->assertViewHas('hasUnfinishedProject', true)
                ->assertSee(SubmitProject::UNFINISHED_PROJECT_MESSAGE)
                ->assertSee($existing->title);
            $this->get(route('student.projects.create'))
                ->assertRedirect(route('student.projects.index'));
            $this->get(route('student.projects.show', $existing))->assertOk();
        }

        $this->assertDatabaseCount('projects', count(ProjectStatus::cases()));
        $this->assertDatabaseCount('project_members', 0);
        $this->assertDatabaseCount('project_documents', 0);
        $this->assertDatabaseCount('project_status_histories', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('projects'));
    }

    public function test_membership_in_another_project_does_not_limit_principal_submission(): void
    {
        Storage::fake('local');
        $studentA = $this->student('a@st.tvu.edu.vn');
        $studentB = $this->student('b@st.tvu.edu.vn');
        $lecturer = $this->lecturer();

        $this->actingAs($studentA)->post(route('student.projects.store'), $this->payload($lecturer, [
            'members' => [['name' => $studentB->name, 'email' => $studentB->email]],
        ]))->assertRedirect();

        $this->actingAs($studentB)->post(route('student.projects.store'), $this->payload($lecturer, [
            'members' => [['name' => $studentA->name, 'email' => $studentA->email]],
        ]))->assertRedirect();

        $this->assertDatabaseCount('projects', 2);
        $this->assertDatabaseCount('project_members', 2);
        $this->assertDatabaseHas('project_members', [
            'project_id' => $studentA->principalProjects()->sole()->id,
            'user_id' => $studentB->id,
        ]);
        $this->assertDatabaseHas('project_members', [
            'project_id' => $studentB->principalProjects()->sole()->id,
            'user_id' => $studentA->id,
        ]);
    }

    public function test_action_rechecks_principal_limit_inside_transaction(): void
    {
        Storage::fake('local');
        $student = $this->student();
        $lecturer = $this->lecturer();
        Project::create([
            'principal_student_id' => $student->id,
            'supervisor_lecturer_id' => $lecturer->id,
            'title' => 'Đề tài hiện có',
            'status' => ProjectStatus::Submitted,
            'submitted_at' => now(),
        ]);

        try {
            app(SubmitProject::class)->handle($student, [
                'title' => 'Đề tài mới',
                'supervisor_lecturer_id' => $lecturer->id,
            ], UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'));
            $this->fail('Expected the existing principal project to block submission.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                [SubmitProject::UNFINISHED_PROJECT_MESSAGE],
                $exception->errors()['project']
            );
        }

        $this->assertDatabaseCount('projects', 1);
        $this->assertDatabaseCount('project_documents', 0);
        $this->assertDatabaseCount('project_status_histories', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('projects'));
    }

    public function test_new_submission_uses_vietnam_time_for_submitted_and_eloquent_timestamps(): void
    {
        Storage::fake('local');
        $this->travelTo(CarbonImmutable::parse('2026-10-25 10:30:00', 'Asia/Ho_Chi_Minh'));

        $this->actingAs($this->student())->post(route('student.projects.store'), $this->payload($this->lecturer()))
            ->assertRedirect();

        $project = Project::firstOrFail();
        $this->assertSame('Asia/Ho_Chi_Minh', config('app.timezone'));
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'submitted_at' => '2026-10-25 10:30:00',
            'created_at' => '2026-10-25 10:30:00',
            'updated_at' => '2026-10-25 10:30:00',
        ]);
        $this->get(route('student.projects.show', $project))
            ->assertOk()
            ->assertSee('Gửi lúc 25/10/2026 10:30');
    }

    public function test_submit_with_four_members_normalizes_emails_and_links_only_matching_student_accounts(): void
    {
        Storage::fake('local');
        $student = $this->student();
        $lecturer = $this->lecturer();
        $linked = User::factory()->create([
            'email' => 'linked@st.tvu.edu.vn',
            'role' => UserRole::Student,
        ]);
        $members = [
            ['name' => 'Thành viên 1', 'email' => '  LINKED@ST.TVU.EDU.VN ', 'student_code' => ' SV001 '],
            ['name' => 'Thành viên 2', 'email' => 'second@example.com'],
            ['name' => 'Thành viên 3', 'email' => 'third@example.com'],
            ['name' => 'Thành viên 4', 'email' => 'fourth@example.com'],
        ];

        $this->actingAs($student)->post(route('student.projects.store'), $this->payload($lecturer, [
            'members' => $members,
        ]))->assertRedirect();

        $project = Project::firstOrFail();
        $this->assertDatabaseCount('projects', 1);
        $this->assertDatabaseCount('project_members', 4);
        $this->assertDatabaseCount('project_documents', 1);
        $this->assertDatabaseHas('project_members', [
            'project_id' => $project->id,
            'email' => 'linked@st.tvu.edu.vn',
            'student_code' => 'SV001',
            'user_id' => $linked->id,
        ]);
        $this->assertDatabaseHas('project_members', [
            'project_id' => $project->id,
            'email' => 'second@example.com',
            'user_id' => null,
        ]);
    }

    public function test_more_than_four_members_is_rejected(): void
    {
        Storage::fake('local');
        $members = [];
        for ($index = 0; $index < 5; $index++) {
            $members[] = ['name' => 'Thành viên '.$index, 'email' => "member{$index}@example.com"];
        }

        $this->actingAs($this->student())->post(route('student.projects.store'),
            $this->payload($this->lecturer(), ['members' => $members]))
            ->assertSessionHasErrors('members');
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_nonempty_member_requires_both_name_and_email(): void
    {
        Storage::fake('local');
        $this->actingAs($this->student());
        $lecturer = $this->lecturer();

        $this->post(route('student.projects.store'), $this->payload($lecturer, [
            'members' => [['name' => 'Thành viên', 'email' => '']],
        ]))->assertSessionHasErrors('members.0.email');
        $this->post(route('student.projects.store'), $this->payload($lecturer, [
            'members' => [['name' => '', 'email' => 'member@example.com']],
        ]))->assertSessionHasErrors('members.0.name');

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_duplicate_member_email_and_principal_email_are_rejected(): void
    {
        Storage::fake('local');
        $student = $this->student();
        $lecturer = $this->lecturer();

        $this->actingAs($student)->post(route('student.projects.store'), $this->payload($lecturer, [
            'members' => [
                ['name' => 'Một', 'email' => ' SAME@example.com '],
                ['name' => 'Hai', 'email' => 'same@EXAMPLE.COM'],
            ],
        ]))->assertSessionHasErrors([
            'members.0.email' => 'Email thành viên trong cùng đề tài không được trùng nhau.',
        ]);

        $this->post(route('student.projects.store'), $this->payload($lecturer, [
            'members' => [['name' => 'Chủ nhiệm lặp', 'email' => ' STUDENT@ST.TVU.EDU.VN ']],
        ]))->assertSessionHasErrors('members.0.email');
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_duplicate_nonblank_student_codes_in_one_project_are_rejected_before_submission(): void
    {
        Storage::fake('local');
        $this->actingAs($this->student())->post(route('student.projects.store'), $this->payload($this->lecturer(), [
            'members' => [
                ['name' => 'Một', 'email' => 'one@example.com', 'student_code' => ' 110123005 '],
                ['name' => 'Hai', 'email' => 'two@example.com', 'student_code' => '110123005'],
            ],
        ]))->assertSessionHasErrors([
            'members.0.student_code' => 'Mã sinh viên của các thành viên trong cùng đề tài không được trùng nhau.',
        ]);

        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('project_members', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('projects'));
    }

    public function test_distinct_student_codes_in_one_project_are_accepted(): void
    {
        Storage::fake('local');
        $this->actingAs($this->student())->post(route('student.projects.store'), $this->payload($this->lecturer(), [
            'members' => [
                ['name' => 'Một', 'email' => 'one@example.com', 'student_code' => ' SV001 '],
                ['name' => 'Hai', 'email' => 'two@example.com', 'student_code' => 'SV002'],
            ],
        ]))->assertRedirect();

        $this->assertDatabaseCount('project_members', 2);
        $this->assertDatabaseHas('project_members', ['email' => 'one@example.com', 'student_code' => 'SV001']);
        $this->assertDatabaseHas('project_members', ['email' => 'two@example.com', 'student_code' => 'SV002']);
    }

    public function test_multiple_blank_student_codes_in_one_project_are_accepted(): void
    {
        Storage::fake('local');
        $this->actingAs($this->student())->post(route('student.projects.store'), $this->payload($this->lecturer(), [
            'members' => [
                ['name' => 'Một', 'email' => 'one@example.com', 'student_code' => '  '],
                ['name' => 'Hai', 'email' => 'two@example.com', 'student_code' => ''],
                ['name' => 'Ba', 'email' => 'three@example.com'],
            ],
        ]))->assertRedirect();

        $this->assertDatabaseCount('project_members', 3);
        $this->assertSame(3, Project::firstOrFail()->members()->whereNull('student_code')->count());
    }

    public function test_client_cannot_assign_principal_or_member_user_id(): void
    {
        Storage::fake('local');
        $student = $this->student();
        $other = $this->student('other@st.tvu.edu.vn');
        $lecturer = $this->lecturer();

        $this->actingAs($student)->post(route('student.projects.store'), $this->payload($lecturer, [
            'principal_student_id' => $other->id,
            'members' => [['name' => 'Người khác', 'email' => 'other@example.com', 'user_id' => $other->id]],
        ]))->assertSessionHasErrors(['principal_student_id', 'members.0.user_id']);
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_supervisor_must_be_verified_approved_lecturer(): void
    {
        Storage::fake('local');
        $this->actingAs($this->student());
        $invalidSupervisors = [
            User::factory()->create(['role' => UserRole::Student]),
            User::factory()->unverified()->create(['role' => UserRole::Lecturer, 'approved_at' => now()]),
            User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => null]),
        ];

        foreach ($invalidSupervisors as $user) {
            $this->post(route('student.projects.store'), $this->payload($user))
                ->assertSessionHasErrors('supervisor_lecturer_id');
        }

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_submit_action_rechecks_lecturer_approval_before_writing(): void
    {
        Storage::fake('local');
        $student = $this->student();
        $lecturer = User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => null]);

        $this->expectException(ValidationException::class);
        app(SubmitProject::class)->handle($student, [
            'title' => 'Đề tài kiểm thử',
            'supervisor_lecturer_id' => $lecturer->id,
        ], UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'));
    }

    public function test_docx_file_is_accepted(): void
    {
        Storage::fake('local');
        $student = $this->student();
        $lecturer = $this->lecturer();

        $this->actingAs($student)->post(route('student.projects.store'), $this->payload($lecturer, [
            'proposal_file' => UploadedFile::fake()->create(
                'proposal.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            ),
        ]))->assertRedirect();

        $this->assertDatabaseCount('project_documents', 1);
        Storage::disk('local')->assertExists(ProjectDocument::firstOrFail()->stored_path);
    }

    public function test_file_is_required_and_must_be_pdf_or_docx_under_ten_mib(): void
    {
        Storage::fake('local');
        $this->actingAs($this->student());
        $lecturer = $this->lecturer();

        $this->post(route('student.projects.store'), $this->payload($lecturer, ['proposal_file' => null]))
            ->assertSessionHasErrors(['proposal_file' => 'Vui lòng chọn một tệp thuyết minh.']);
        $this->post(route('student.projects.store'), $this->payload($lecturer, [
            'proposal_file' => UploadedFile::fake()->create('notes.txt', 1, 'text/plain'),
        ]))->assertSessionHasErrors(['proposal_file' => 'Chỉ chấp nhận tệp PDF hoặc DOCX.']);
        $this->post(route('student.projects.store'), $this->payload($lecturer, [
            'proposal_file' => UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf'),
        ]))->assertSessionHasErrors(['proposal_file' => 'Tệp thuyết minh không được vượt quá 10 MiB.']);

        $this->assertDatabaseCount('projects', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('projects'));
    }

    public function test_file_is_deleted_and_database_is_rolled_back_if_document_insert_fails(): void
    {
        Storage::fake('local');
        $student = $this->student();
        $lecturer = $this->lecturer();
        ProjectDocument::creating(function (): void {
            throw new RuntimeException('Simulated document database failure');
        });

        try {
            $this->withoutExceptionHandling()->actingAs($student)
                ->post(route('student.projects.store'), $this->payload($lecturer, [
                    'members' => [['name' => 'Thành viên', 'email' => 'member@example.com']],
                ]));
            $this->fail('Expected a simulated database failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated document database failure', $exception->getMessage());
        }

        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('project_members', 0);
        $this->assertDatabaseCount('project_documents', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('projects'));
    }

    public function test_storage_failure_rolls_back_project_and_members(): void
    {
        $student = $this->student();
        $lecturer = $this->lecturer();
        $file = Mockery::mock(UploadedFile::class);
        $file->shouldReceive('getClientOriginalExtension')->once()->andReturn('pdf');
        $file->shouldReceive('storeAs')->once()->andReturn(false);

        try {
            app(SubmitProject::class)->handle($student, [
                'title' => 'Đề tài kiểm thử',
                'supervisor_lecturer_id' => $lecturer->id,
                'members' => [['name' => 'Thành viên', 'email' => 'member@example.com']],
            ], $file);
            $this->fail('Expected a storage failure.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Không thể lưu tệp thuyết minh.', $exception->getMessage());
        }

        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('project_members', 0);
        $this->assertDatabaseCount('project_documents', 0);
    }

    private function student(string $email = 'student@st.tvu.edu.vn'): User
    {
        return User::factory()->create(['role' => UserRole::Student, 'email' => $email]);
    }

    private function lecturer(): User
    {
        return User::factory()->create(['role' => UserRole::Lecturer, 'approved_at' => now()]);
    }

    private function payload(User $lecturer, array $overrides = []): array
    {
        return array_replace([
            'title' => 'Đề tài kiểm thử',
            'supervisor_lecturer_id' => $lecturer->id,
            'proposal_file' => UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'),
            'product_classifications' => [['type' => 'software']],
        ], $overrides);
    }
}
