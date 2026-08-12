<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Events\ChatMessageSent;
use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\Report;
use App\Models\User;
use App\Notifications\NewChatMessage;
use App\Services\ReportStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class ChatController extends Controller
{
    public function __construct(protected ReportStatusService $statuses) {}

    /**
     * Riwayat chat sebuah laporan.
     *
     * GET /api/reports/{report}/chat
     */
    public function index(Request $request, Report $report)
    {
        $root = $this->rootOf($report);
        $this->authorize('chat', $root);

        $messages = $root->chatMessages()->with('sender:id,name')->get();

        // Tandai pesan lawan bicara sebagai sudah dibaca.
        ChatMessage::query()
            ->where('report_id', $root->id)
            ->where('sender_id', '!=', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'data' => $messages,
        ]);
    }

    /**
     * Kirim pesan chat pada sebuah laporan.
     *
     * POST /api/reports/{report}/chat
     */
    public function store(Request $request, Report $report)
    {
        $root = $this->rootOf($report);
        $this->authorize('chat', $root);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $sender = $request->user();

        $message = ChatMessage::create([
            'report_id' => $root->id,
            'sender_id' => $sender->id,
            'sender_type' => $sender->hasRoleOf(UserRole::Warga) ? 'pelapor' : 'petugas',
            'message' => $validated['message'],
            'sent_at' => now(),
        ]);

        ChatMessageSent::dispatch($message);
        Notification::send($this->recipients($root, $sender), new NewChatMessage($message));

        return response()->json([
            'message' => 'Pesan terkirim.',
            'data' => $message->load('sender:id,name'),
        ], 201);
    }

    /**
     * Lawan bicara pesan: petugas instansi bila pengirim warga, dan sebaliknya.
     *
     * @return Collection<int, User>
     */
    protected function recipients(Report $root, User $sender): Collection
    {
        $recipients = $sender->hasRoleOf(UserRole::Warga)
            ? User::where('agency_id', $root->agency_id)->get()
            : $this->statuses->reporters($root);

        return $recipients->reject(fn (User $user) => $user->id === $sender->id)->values();
    }

    protected function rootOf(Report $report): Report
    {
        return $report->isCanonical() ? $report : $report->duplicateOf;
    }
}
