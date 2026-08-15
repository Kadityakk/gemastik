<div class="space-y-5">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-foreground">Peta Laporan Bali</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Sebaran kerusakan infrastruktur jalan se-Bali.
                <span class="font-semibold text-foreground">{{ number_format($total) }}</span> titik ditampilkan.
            </p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label class="label" for="category">Kategori</label>
                <select id="category" class="input" wire:model.live="category_id">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="status">Status</label>
                <select id="status" class="input" wire:model.live="status">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        <button type="button" wire:click="pilihDaerah('')" class="{{ $regency === '' ? 'chip-active' : 'chip' }}">
            Seluruh Bali
        </button>
        @foreach ($regencies as $option)
            <button type="button" wire:click="pilihDaerah('{{ $option->value }}')"
                    class="{{ $regency === $option->value ? 'chip-active' : 'chip' }}">
                {{ $option->shortLabel() }}
            </button>
        @endforeach
    </div>

    {{--
        Peta diinisialisasi sekali (wire:ignore). Saat filter berubah, komponen
        mengirim event `markers-updated` berisi marker baru dan Leaflet cukup
        menggambar ulang layer cluster-nya. Batas geser & zoom minimum peta
        dikunci di Bali lewat window.BAIKI.region (lihat resources/js/app.js).
    --}}
    <div class="card overflow-hidden p-2">
        <div wire:ignore
             x-data="{ handle: null }"
             x-init="handle = createReportMap($refs.map, @js($markers))"
             x-on:markers-updated.window="handle.render($event.detail.markers)">
            <div x-ref="map" class="h-[60vh] min-h-[22rem] w-full rounded-lg sm:h-[70vh]"></div>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
        <p>Marker dikelompokkan otomatis (clustering) agar peta tetap ringan. Klik marker untuk ringkasan laporan.</p>
        <a href="{{ route('informasi') }}" class="font-semibold text-primary hover:underline" wire:navigate>
            Lihat dalam bentuk daftar
        </a>
    </div>
</div>
