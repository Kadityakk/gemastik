<?php

namespace App\Notifications;

use App\Models\ChatMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewChatMessage extends Notification
{
    use Queueable;

    public function __construct(public ChatMessage $chatMessage) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'chat',
            'report_id' => $this->chatMessage->report_id,
            'message_id' => $this->chatMessage->id,
            'sender_type' => $this->chatMessage->sender_type,
            'message' => 'Ada pesan baru pada laporan Anda.',
            'preview' => str($this->chatMessage->message)->limit(80)->value(),
        ];
    }
}
