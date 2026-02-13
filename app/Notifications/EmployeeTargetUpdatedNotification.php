<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class EmployeeTargetUpdatedNotification extends Notification
{
    use Queueable;

    protected $employeeName;

    public function __construct($employeeName)
    {
        $this->employeeName = $employeeName;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'title' => 'تحديث التارجت الخاص بك',
            'message' => "تم تحديث التارجت الخاص بك من قبل مدير الفرع {$this->employeeName}.",
        ];
    }
}