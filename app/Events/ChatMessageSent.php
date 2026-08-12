<?php

namespace App\Events;

use App\Models\ChatMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Pesan chat baru pada sebuah laporan.
 *
 * Event ini adalah titik sambung untuk Laravel Reverb: begitu WebSocket server
 * diaktifkan, chat pelapor↔petugas langsung real-time tanpa perubahan kode
 * controller. Dengan driver broadcast `null` (default saat ini) event menjadi
 * no-op sehingga API tetap berfungsi.
 */
class ChatMessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public ChatMessage $chatMessage) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel("report.{$this->chatMessage->report_id}")];
    }

    public function broadcastAs(): string
    {
        return 'chat.message';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->chatMessage->id,
            'report_id' => $this->chatMessage->report_id,
            'sender_id' => $this->chatMessage->sender_id,
            'sender_type' => $this->chatMessage->sender_type,
            'message' => $this->chatMessage->message,
            'sent_at' => $this->chatMessage->sent_at?->toIso8601String(),
        ];
    }
}
