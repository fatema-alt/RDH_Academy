<?php

namespace App\Http\Controllers;

use App\Models\ActivePlaybackSession;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\LessonResource;
use App\Models\PlaybackLog;
use App\Services\CertificateService;
use App\Services\DeviceSecurityService;
use App\Services\VideoSecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LearningController extends Controller
{
    public function player(
        Request $request,
        Course $course,
        ?Lesson $lesson,
        VideoSecurityService $videoSecurity,
        DeviceSecurityService $deviceSecurity
    ): View {
        $course->load(['modules.lessons' => fn ($q) => $q->where('is_active', true)->with('resources')]);

        if (!$lesson || $lesson->course_id !== $course->id) {
            $lesson = $course->modules->flatMap->lessons->first();
        }
        abort_if(!$lesson, 404, 'No active lessons found in this course.');

        $user = auth()->user();
        [$allowed, $reason] = $videoSecurity->canAccessLesson($user, $lesson);
        abort_unless($allowed, 403, $reason ?? 'Access denied.');

        $device = $deviceSecurity->findRegisteredDevice($user, $request);
        $playbackResult = $videoSecurity->startPlaybackSession(
            $user,
            $lesson,
            $device,
            $request,
            $request->boolean('takeover')
        );

        if (!empty($playbackResult['conflict'])) {
            return view('student.player-conflict', [
                'course' => $course,
                'lesson' => $lesson,
                'activeSession' => $playbackResult['active_session'],
            ]);
        }

        $playbackSession = $playbackResult['session'];
        $token = $videoSecurity->issuePlaybackToken($user, $lesson, $request);
        $streamUrl = route('learn.stream', ['lesson' => $lesson->id, 'token' => $token->token]);
        $watermark = $videoSecurity->watermarkPayload($user);

        $progressMap = LessonProgress::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->get()
            ->keyBy('lesson_id');

        $currentProgress = $progressMap->get($lesson->id);
        $enrollment = Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->first();

        return view('student.player', compact(
            'course',
            'lesson',
            'streamUrl',
            'token',
            'playbackSession',
            'watermark',
            'progressMap',
            'currentProgress',
            'enrollment'
        ));
    }

    public function heartbeat(
        Request $request,
        ActivePlaybackSession $playbackSession,
        VideoSecurityService $videoSecurity,
        DeviceSecurityService $deviceSecurity
    ): JsonResponse {
        abort_unless($playbackSession->user_id === auth()->id(), 403);

        if (!$playbackSession->isActive()) {
            return response()->json(['active' => false, 'reason' => $playbackSession->end_reason ?? 'ended'], 409);
        }

        $playbackSession->update([
            'ip_address' => (string) $request->ip(),
            'last_heartbeat_at' => now(),
            'expires_at' => now()->addMinutes($videoSecurity->playbackTtlMinutes()),
        ]);

        // Soft-monitor IP changes during active playback without interrupting!
        $deviceSecurity->monitorIpChange(auth()->user(), $request, $playbackSession->device, 'playback_ip_changed');

        return response()->json(['active' => true]);
    }

    public function endPlaybackSession(ActivePlaybackSession $playbackSession): RedirectResponse
    {
        abort_unless($playbackSession->user_id === auth()->id(), 403);
        $playbackSession->update([
            'ended_at' => now(),
            'end_reason' => 'manual',
        ]);

        return redirect()->route('student.dashboard')->with('status', 'Playback session ended.');
    }

    public function stream(Request $request, Lesson $lesson, VideoSecurityService $videoSecurity): StreamedResponse
    {
        $tokenString = (string) $request->query('token');
        $token = $videoSecurity->validatePlaybackToken($tokenString, $lesson, $request);

        abort_if(!$token, 403, 'Playback token is invalid or expired.');

        $path = $lesson->video_path;
        abort_if(!$path || !Storage::disk('local')->exists($path), 404, 'Protected video asset not found.');

        $fullPath = Storage::disk('local')->path($path);
        $size = filesize($fullPath);
        $mime = Storage::disk('local')->mimeType($path) ?: 'video/mp4';

        $start = 0;
        $end = $size - 1;
        $status = 200;
        $headers = [
            'Content-Type' => $mime,
            'Accept-Ranges' => 'bytes',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($range = $request->header('Range')) {
            if (preg_match('/bytes=(\d+)-(\d*)/', $range, $matches)) {
                $start = (int) $matches[1];
                if ($matches[2] !== '') {
                    $end = min($end, (int) $matches[2]);
                }
                $status = 206;
                $headers['Content-Range'] = "bytes {$start}-{$end}/{$size}";
            }
        }

        $length = ($end - $start) + 1;
        $headers['Content-Length'] = (string) $length;

        return response()->stream(function () use ($fullPath, $start, $length) {
            $handle = fopen($fullPath, 'rb');
            fseek($handle, $start);
            $remaining = $length;
            while ($remaining > 0 && !feof($handle)) {
                $chunk = fread($handle, min(8192, $remaining));
                echo $chunk;
                $remaining -= strlen($chunk);
                flush();
            }
            fclose($handle);
        }, $status, $headers);
    }

    public function saveProgress(Request $request, Lesson $lesson, VideoSecurityService $videoSecurity, CertificateService $certificateService): JsonResponse
    {
        $user = auth()->user();
        [$allowed, $reason] = $videoSecurity->canAccessLesson($user, $lesson);
        if (!$allowed) {
            return response()->json(['error' => $reason], 403);
        }

        $data = $request->validate([
            'position_seconds' => ['required', 'integer', 'min:0'],
            'completed' => ['sometimes', 'boolean'],
        ]);

        $progress = LessonProgress::firstOrNew([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
        ]);

        $progress->course_id = $lesson->course_id;
        $progress->last_position_seconds = $data['position_seconds'];
        if (!empty($data['completed']) && !$progress->is_completed) {
            $progress->is_completed = true;
            $progress->completed_at = now();
        }
        $progress->save();

        PlaybackLog::create([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'course_id' => $lesson->course_id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'event' => 'progress_updated',
            'details' => ['position' => $data['position_seconds'], 'completed' => $progress->is_completed],
        ]);

        $certificate = null;
        if ($progress->is_completed) {
            $enrollment = Enrollment::where('user_id', $user->id)->where('course_id', $lesson->course_id)->first();
            if ($enrollment) {
                $certificate = $certificateService->issueIfEligible($enrollment);
            }
        }

        return response()->json([
            'saved' => true,
            'is_completed' => $progress->is_completed,
            'certificate_code' => $certificate?->certificate_code,
        ]);
    }

    public function openCourseDrive(Request $request, Course $course): RedirectResponse
    {
        $user = auth()->user();
        abort_if(empty($course->drive_link), 404, 'No course drive link configured.');

        $hasAccess = $user->isStaff() || $user->enrollments()
            ->where('course_id', $course->id)
            ->whereIn('status', ['active', 'completed'])
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists();

        abort_unless($hasAccess, 403, 'You must be enrolled in this course to access its resources.');

        AuditLog::record('course.drive_opened', $course, [
            'student_email' => $user->maskedEmail(),
        ], $user->id, $request);

        return redirect()->away($course->drive_link);
    }

    public function downloadResource(Request $request, LessonResource $resource, VideoSecurityService $videoSecurity)
    {
        $user = auth()->user();
        $lesson = $resource->lesson;
        [$allowed, $reason] = $videoSecurity->canAccessLesson($user, $lesson);
        abort_unless($allowed && $resource->is_active, 403, $reason ?? 'Resource access denied.');

        if (filter_var($resource->file_path, FILTER_VALIDATE_URL)) {
            AuditLog::record('resource.downloaded', $resource, [
                'lesson_id' => $lesson->id,
                'student_email' => $user->maskedEmail(),
                'type' => $resource->file_type,
            ], $user->id, $request);

            return redirect()->away($resource->file_path);
        }

        abort_unless(Storage::disk('local')->exists($resource->file_path), 404, 'Resource file missing.');

        AuditLog::record('resource.downloaded', $resource, [
            'lesson_id' => $lesson->id,
            'student_email' => $user->maskedEmail(),
        ], $user->id, $request);

        $filename = basename($resource->file_path);

        if ($resource->is_watermarkable && str_ends_with(strtolower($filename), '.txt')) {
            $content = Storage::disk('local')->get($resource->file_path);
            $content .= "\n\n--- Licensed to: {$user->name} ({$user->maskedEmail()}) | ID: {$user->id} | Downloaded: " . now()->toDateTimeString() . " ---\n";
            return response($content, 200, [
                'Content-Type' => 'text/plain',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]);
        }

        return Storage::disk('local')->download($resource->file_path, $filename);
    }
}
