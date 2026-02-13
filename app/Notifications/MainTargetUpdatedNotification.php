<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MainTargetUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct() {}

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'title' => 'تحديث التارجت الرئيسي',
            'message' => 'تم تحديث التارجت الرئيسي من قبل مدير المنطقة. برجاء تحديث تارجت الموظفين.',
        ];
    }
}
