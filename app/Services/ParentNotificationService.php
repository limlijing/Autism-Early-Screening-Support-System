<?php

namespace App\Services;

use App\Mail\ParentNotificationMail;
use App\Models\ParentProfile;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Saves an in-app Notification row for a Parent and also emails the notification
 * to the Parent's registered email address (Parent.Pemail).
 */
class ParentNotificationService
{
    public function notifyParent(
        User|ParentProfile $recipient,
        string $message,
        string $subject = 'New Notification from AESS',
        ?string $actionUrl = null,
        string $actionLabel = 'View Notifications',
    ): bool {
        $parentProfile = $recipient instanceof ParentProfile
            ? $recipient
            : $recipient->parentProfile;

        if (!$parentProfile) {
            return false;
        }

        // 1. Save in-app notification in Notification table
        SystemNotification::create([
            'UserID' => $parentProfile->UserID,
            'NotificationMessage' => $message,
            'NotificationDate' => now(),
        ]);

        // 2. Also send email to Parent.Pemail
        return $this->sendEmailOnly(
            $parentProfile->Pemail,
            $parentProfile->Pname,
            $message,
            $subject,
            $actionUrl ?? route('parent.notifications'),
            $actionLabel,
        );
    }

    public function sendEmailOnly(
        string $email,
        string $parentName,
        string $message,
        string $subject = 'New Notification from AESS',
        ?string $actionUrl = null,
        string $actionLabel = 'View Notifications',
    ): bool {
        try {
            Mail::to($email, $parentName)->send(
                new ParentNotificationMail(
                    parentName: $parentName,
                    notificationMessage: $message,
                    emailSubject: $subject,
                    actionUrl: $actionUrl,
                    actionLabel: $actionLabel,
                )
            );

            return true;
        } catch (Throwable $e) {
            Log::error('AESS parent notification email failed: ' . $e->getMessage());

            return false;
        }
    }
}
