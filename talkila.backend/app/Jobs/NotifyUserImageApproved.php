<?php

namespace App\Jobs;

use App\Models\HelperModel;
use App\Models\Notifications;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/** Push notification to the user whose profile picture an admin approved (the counterpart of NotifyUserImageDeclined). */
class NotifyUserImageApproved implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(protected int $userId)
    {
    }

    public function handle(): void
    {
        $user = User::find($this->userId);

        if (! $user) {
            Log::warning("NotifyUserImageApproved: user {$this->userId} no longer exists");

            return;
        }

        app()->setLocale($user->last_language);

        HelperModel::sendPushNotification([
            'user_id'            => $this->userId,
            'notification_value' => $this->userId,
            'action'             => Notifications::VALUE['image_verified'],
            'type'               => __('NOTIFICATION_USER_IMAGE_APPROVED'),
            'notification_title' => __('NOTIFICATION_USER_IMAGE_APPROVED_TITLE'),
            'notification_body'  => __('NOTIFICATION_USER_IMAGE_APPROVED_BODY'),
        ]);
    }
}
