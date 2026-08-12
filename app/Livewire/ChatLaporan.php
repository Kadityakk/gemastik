<?php

namespace App\Livewire;

use App\Enums\UserRole;
use App\Events\ChatMessageSent;
use App\Models\ChatMessage;
use App\Models\Report;
use App\Models\User;
use App\Notifications\NewChatMessage;
use App\Services\ReportStatusService;
use Illuminate\Support\Facades\Notification;
use Livewire\Component;

/**
 * Chat pelapor ↔ petugas per laporan.
 *
 * Sementara memakai polling; ketika Laravel Reverb diaktifkan, event
 * ChatMessageSent yang sudah di-dispatch di sini bisa langsung didengarkan
 * lewat Echo tanpa mengubah logika komponen.
 */
class ChatLaporan extends Component
{
    public Report $report;

    public string $message = '';

    public function mount(Report $report): void
    {
        // Chat selalu menempel pada laporan induk agar seluruh pelapor
        // tambahan berbicara di ruang yang sama dengan petugas.
        $this->report = $report->isCanonical() ? $report : $report->duplicateOf;

        $this->authorize('chat', $this->report);
    }

    public function kirim(ReportStatusService $statuses): void
    {
        $this->authorize('chat', $this->report);

        $this->validate([
            'message' => ['required', 'string', 'max:2000'],
        ], attributes: ['message' => 'pesan']);

        $sender = auth()->user();

        $chatMessage = ChatMessage::create([
            'report_id' => $this->report->id,
            'sender_id' => $sender->id,
            'sender_type' => $sender->hasRoleOf(UserRole::Warga) ? 'pelapor' : 'petugas',
            'message' => $this->message,
            'sent_at' => now(),
        ]);

        ChatMessageSent::dispatch($chatMessage);

        $recipients = $sender->hasRoleOf(UserRole::Warga)
            ? User::where('agency_id', $this->report->agency_id)->get()
            : $statuses->reporters($this->report);

        Notification::send(
            $recipients->reject(fn (User $user) => $user->id === $sender->id),
            new NewChatMessage($chatMessage),
        );

        $this->message = '';
    }

    public function render()
    {
        $messages = $this->report->chatMessages()->with('sender:id,name')->get();

        ChatMessage::query()
            ->where('report_id', $this->report->id)
            ->where('sender_id', '!=', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return view('livewire.chat-laporan', ['messages' => $messages]);
    }
}
