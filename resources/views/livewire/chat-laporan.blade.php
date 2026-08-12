{{-- Polling ringan sampai Reverb diaktifkan --}}
<div class="card flex flex-col p-5" wire:poll.5s>
    <h2 class="text-sm font-bold text-slate-900">Chat dengan {{ auth()->user()->hasRoleOf(\App\Enums\UserRole::Warga) ? 'Petugas' : 'Pelapor' }}</h2>

    <div class="mt-3 max-h-80 space-y-3 overflow-y-auto pr-1">
        @forelse ($messages as $chat)
            @php $mine = $chat->sender_id === auth()->id(); @endphp

            <div @class(['flex', 'justify-end' => $mine])>
                <div @class([
                    'max-w-[85%] rounded-lg px-3 py-2 text-sm',
                    'bg-sky-600 text-white' => $mine,
                    'bg-slate-100 text-slate-800' => ! $mine,
                ])>
                    <p @class(['text-xs font-semibold', 'text-sky-100' => $mine, 'text-slate-500' => ! $mine])>
                        {{ $chat->sender?->name }} &middot; {{ ucfirst($chat->sender_type) }}
                    </p>
                    <p class="mt-0.5 whitespace-pre-line">{{ $chat->message }}</p>
                    <p @class(['mt-1 text-[10px]', 'text-sky-100' => $mine, 'text-slate-400' => ! $mine])>
                        {{ $chat->sent_at?->translatedFormat('d M, H:i') }}
                    </p>
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">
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
