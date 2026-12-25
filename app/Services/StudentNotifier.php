<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use App\Notifications\StudentNotice;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class StudentNotifier
{
    public function sendToClass(int $classId, StudentNotice $notice, bool $includeAllPackages = false): void
    {
        User::query()->where('role', 'siswa')
            ->where(function ($query) use ($classId, $includeAllPackages): void {
                $query->where('kelas_id', $classId);
                if ($includeAllPackages) {
                    $query->orWhere('all_packages_access', true);
                }
            })->with('registration')->chunkById(100, function ($students) use ($notice): void {
                foreach ($students as $student) {
                    $this->send($student, $notice);
                }
            });
    }

    public function send(User $student, StudentNotice $notice): void
    {
        $student->notify(clone $notice);

        $email = $student->registration?->notificationEmail() ?? $student->email;
        if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            try {
                Notification::route('mail', $email)->notify(clone $notice);
            } catch (Throwable $error) {
                Log::warning('Student notification email failed', ['user_id' => $student->id, 'error' => $error->getMessage()]);
            }
        }

        $publicKey = config('services.webpush.public_key');
        $privateKey = config('services.webpush.private_key');
        if (! $publicKey || ! $privateKey) {
            return;
        }

        $subscriptions = PushSubscription::where('user_id', $student->id)->get();
        if ($subscriptions->isEmpty()) {
            return;
        }

        try {
            $webPush = new WebPush(['VAPID' => [
                'subject' => config('services.webpush.subject'),
                'publicKey' => $publicKey,
                'privateKey' => $privateKey,
            ]]);
            foreach ($subscriptions as $saved) {
                try {
                    $webPush->queueNotification(Subscription::create([
                        'endpoint' => $saved->endpoint,
                        'publicKey' => $saved->p256dh,
                        'authToken' => $saved->auth,
                        'contentEncoding' => $saved->content_encoding,
                    ]), json_encode([
                        'title' => $notice->title,
                        'body' => $notice->message,
                        'url' => url($notice->url),
                        'tag' => $notice->kind,
                    ]));
                } catch (Throwable $error) {
                    Log::warning('Invalid push subscription', ['user_id' => $student->id, 'error' => $error->getMessage()]);
                }
            }
            foreach ($webPush->flush() as $report) {
                if ($report->isSubscriptionExpired()) {
                    PushSubscription::where('endpoint_hash', hash('sha256', $report->getEndpoint()))->delete();
                } elseif (! $report->isSuccess()) {
                    Log::warning('Student push failed', ['user_id' => $student->id, 'reason' => $report->getReason()]);
                }
            }
        } catch (Throwable $error) {
            Log::warning('Student push delivery failed', ['user_id' => $student->id, 'error' => $error->getMessage()]);
        }
    }
}
