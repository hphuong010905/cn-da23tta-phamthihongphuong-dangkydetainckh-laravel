<?php

namespace App\Actions\Projects;

use App\Enums\ProjectStatus;
use App\Enums\InAppNotificationType;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\Notifications\InAppNotificationPublisher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class SubmitProject
{
    public const UNFINISHED_PROJECT_MESSAGE = 'Bạn đang là chủ nhiệm của một đề tài chưa kết thúc. Mỗi sinh viên chỉ được làm chủ nhiệm một đề tài tại cùng thời điểm.';

    public function __construct(private readonly InAppNotificationPublisher $notifications) {}

    public function handle(User $student, array $data, UploadedFile $file): Project
    {
        abort_unless($student->role === UserRole::Student && $student->hasVerifiedEmail(), 403);

        $storedPath = null;

        try {
            return DB::transaction(function () use ($student, $data, $file, &$storedPath): Project {
                // Serialize submissions for this student before checking their projects.
                $lockedStudent = User::query()->whereKey($student->getKey())->lockForUpdate()->firstOrFail();
                abort_unless($lockedStudent->role === UserRole::Student && $lockedStudent->hasVerifiedEmail(), 403);

                if ($lockedStudent->principalProjects()->unfinished()->exists()) {
                    throw ValidationException::withMessages([
                        'project' => self::UNFINISHED_PROJECT_MESSAGE,
                    ]);
                }

                $supervisor = User::query()
                    ->whereKey($data['supervisor_lecturer_id'])
                    ->where('role', UserRole::Lecturer->value)
                    ->whereNotNull('email_verified_at')
                    ->whereNotNull('approved_at')
                    ->lockForUpdate()
                    ->first();

                if (! $supervisor) {
                    throw ValidationException::withMessages([
                        'supervisor_lecturer_id' => 'Giảng viên hướng dẫn chưa đủ điều kiện.',
                    ]);
                }

                $project = Project::create([
                    'principal_student_id' => $lockedStudent->getKey(),
                    'supervisor_lecturer_id' => $supervisor->getKey(),
                    'title' => $data['title'],
                    'status' => ProjectStatus::Submitted,
                    'submitted_at' => now(),
                ]);

                foreach ($data['members'] ?? [] as $member) {
                    $linkedStudentId = User::query()
                        ->where('role', UserRole::Student->value)
                        ->where('email', $member['email'])
                        ->value('id');

                    ProjectMember::create([
                        'project_id' => $project->getKey(),
                        'user_id' => $linkedStudentId,
                        'name' => $member['name'],
                        'email' => $member['email'],
                        'student_code' => $member['student_code'] ?? null,
                    ]);
                }

                $storedPath = $file->storeAs(
                    'projects/'.$project->getKey().'/documents',
                    Str::uuid().'.'.mb_strtolower($file->getClientOriginalExtension()),
                    'local'
                );

                if ($storedPath === false) {
                    throw new RuntimeException('Không thể lưu tệp thuyết minh.');
                }

                $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));

                $project->documents()->create([
                    'uploaded_by_user_id' => $student->getKey(),
                    'original_name' => mb_substr($originalName, 0, 255),
                    'stored_path' => $storedPath,
                    'mime_type' => $file->getMimeType(),
                    'size_bytes' => $file->getSize(),
                    'version_number' => 1,
                ] + ProjectDocument::productAttributes($data['product_classifications'] ?? null));

                $project->statusHistories()->create([
                    'from_status' => null,
                    'to_status' => ProjectStatus::Submitted->value,
                    'changed_by_user_id' => $student->getKey(),
                    'created_at' => now(),
                ]);

                $this->notifications->toVerifiedStaff(InAppNotificationType::ProjectSubmitted, $project, $project->getKey());

                return $project;
            }, 1);
        } catch (Throwable $exception) {
            if (is_string($storedPath) && $storedPath !== '') {
                try {
                    if (! Storage::disk('local')->delete($storedPath)) {
                        Log::critical('Không thể dọn tệp thuyết minh sau khi giao dịch thất bại.', [
                            'path' => $storedPath,
                        ]);
                    }
                } catch (Throwable $cleanupException) {
                    Log::critical('Dọn tệp thuyết minh gặp lỗi sau khi giao dịch thất bại.', [
                        'path' => $storedPath,
                        'error' => $cleanupException->getMessage(),
                    ]);
                }
            }

            throw $exception;
        }
    }
}
