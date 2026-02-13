<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SimpleNotification extends Notification
{
    use Queueable;

    protected $title;
    protected $message;
    protected $type; // success | info | warning | error

    /**
     * إنشاء إشعار بسيط.
     *
     * @param string $message نص الإشعار
     * @param string $title عنوان الإشعار (اختياري)
     * @param string $type نوع الإشعار (success/info/warning/error)
     */
    public function __construct($message, $title = 'إشعار جديد', $type = 'info')
    {
        $this->title = $title;
        $this->message = $message;
        $this->type = $type;
    }

    /**
     * قنوات الإرسال
     */
    public function via($notifiable)
    {
        return ['database'];
    }

    /**
     * محتوى الإشعار
     */
    public function toArray($notifiable)
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'type' => $this->type,
            'time' => now()->toDateTimeString(),
        ];
    }
}
