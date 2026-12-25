<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Models\StudentRegistration;
use App\Models\User;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Symfony\Component\HttpFoundation\Response;

class StudentNotificationController implements HasMiddleware
{
    public static function middleware(): array
    {
        return [function (Request $request, Closure $next): Response {
            $studentId = session('siswa_id');
            $student = $studentId ? User::whereKey($studentId)->where('role', 'siswa')->first() : null;
            $entry = $student ? StudentRegistration::where('student_id', $student->id)->first() : null;
            if (! $student || ($entry && ! $entry->hasPinSession())) {
                abort(403);
            }
            $request->attributes->set('notification_student', $student);

            return $next($request);
        }];
    }

    private function student(Request $request): User
    {
        return $request->attributes->get('notification_student');
    }

    public function index(Request $request): JsonResponse
    {
        $student = $this->student($request);

        return response()->json([
            'unread' => $student->unreadNotifications()->count(),
            'items' => $student->notifications()->latest()->limit(20)->get()
                ->map(fn ($item): array => [
                    'id' => $item->id,
                    'title' => $item->data['title'],
                    'message' => $item->data['message'],
                    'url' => $item->data['url'],
                    'read' => $item->read_at !== null,
                    'time' => $item->created_at->diffForHumans(),
                ]),
        ]);
    }

    public function read(Request $request, string $id): JsonResponse
    {
        $this->student($request)->notifications()->whereKey($id)->firstOrFail()->markAsRead();

        return response()->json(['ok' => true]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url:https', 'max:2048'],
            'keys.p256dh' => ['required', 'string', 'max:512'],
            'keys.auth' => ['required', 'string', 'max:512'],
        ]);
        $host = parse_url($data['endpoint'], PHP_URL_HOST);
        abort_unless($host && (str_ends_with($host, '.push.services.mozilla.com')
            || str_ends_with($host, '.googleapis.com')
            || $host === 'updates.push.services.mozilla.com'
            || $host === 'web.push.apple.com'
            || str_ends_with($host, '.push.apple.com')), 422);
        $student = $this->student($request);
        PushSubscription::updateOrCreate(['endpoint_hash' => hash('sha256', $data['endpoint'])], [
            'user_id' => $student->id,
            'endpoint' => $data['endpoint'],
            'p256dh' => $data['keys']['p256dh'],
            'auth' => $data['keys']['auth'],
            'content_encoding' => 'aes128gcm',
        ]);

        return response()->json(['ok' => true]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $data = $request->validate(['endpoint' => ['required', 'url:https', 'max:2048']]);
        PushSubscription::where('user_id', $this->student($request)->id)
            ->where('endpoint_hash', hash('sha256', $data['endpoint']))->delete();

        return response()->json(['ok' => true]);
    }
}
