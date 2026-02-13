<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BranchTargetUpdatedNotification extends Notification
{
    use Queueable;

    protected $branchName;
    protected $actionType; // 'created' or 'updated'

    public function __construct($branchName, $actionType)
    {
        $this->branchName = $branchName;
        $this->actionType = $actionType;
    }

    public function via($notifiable)
    {
        return ['database']; // ممكن تضيف mail أو broadcast كمان لو محتاج
    }

    public function toArray($notifiable)
    {
        $actionText = $this->actionType === 'created' ? 'تم إنشاء تارجت فرعي جديد' : 'تم تعديل التارجت الفرعي';
        return [
            'title' => 'تحديث التارجت الفرعي',
            'message' => "{$actionText} لفرع {$this->branchName}. يرجى تحديث التارجت الرئيسي وفقًا لذلك.",
        ];
    }
}