{{-- Polling ringan sampai Reverb diaktifkan --}}
<div class="card flex flex-col p-5" wire:poll.5s>
    <h2 class="text-sm font-bold text-foreground">Chat dengan {{ auth()->user()->hasRoleOf(\App\Enums\UserRole::Warga) ? 'Petugas' : 'Pelapor' }}</h2>

    <div class="mt-3 max-h-80 space-y-3 overflow-y-auto pr-1">
        @forelse ($messages as $chat)
            @php $mine = $chat->sender_id === auth()->id(); @endphp

            <div @class(['flex items-end gap-2', 'flex-row-reverse' => $mine])>
                <x-user-avatar :user="$chat->sender" size="sm" />

                <div @class([
                    'max-w-[85%] rounded-lg px-3 py-2 text-sm',
                    'bg-primary text-primary-foreground' => $mine,
                    'bg-muted text-foreground' => ! $mine,
                ])>
                    <p @class(['text-xs font-semibold', 'text-primary-foreground/85' => $mine, 'text-muted-foreground' => ! $mine])>
                        {{ $chat->sender?->name }} &middot; {{ ucfirst($chat->sender_type) }}
                    </p>
                    <p class="mt-0.5 whitespace-pre-line">{{ $chat->message }}</p>
                    <p @class(['mt-1 text-xs', 'text-primary-foreground/85' => $mine, 'text-muted-foreground' => ! $mine])>
                        {{ $chat->sent_at?->translatedFormat('d M, H:i') }}
                    </p>
                </div>
            </div>
        @empty
            <p class="text-sm text-muted-foreground">
                Belum ada pesan. Gunakan chat ini untuk menanyakan perkembangan atau meminta detail tambahan.
            </p>
        @endforelse
    </div>

    <form wire:submit="kirim" class="mt-4 flex items-start gap-2">
        <div class="flex-1">
            <input type="text" class="input" wire:model="message" placeholder="Tulis pesan…">
            {{-- $errors dipakai langsung: @error akan menimpa variabel $message milik komponen. --}}
            @if ($errors->has('message'))
                <p class="error">{{ $errors->first('message') }}</p>
            @endif
        </div>
        <button type="submit" class="btn-primary">Kirim</button>
    </form>
</div>
