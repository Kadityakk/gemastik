<div class="space-y-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Peta Laporan</h1>
            <p class="text-sm text-slate-600">
                Sebaran kerusakan infrastruktur jalan yang dilaporkan warga, {{ $total }} titik ditampilkan.
            </p>
        </div>

        <div class="flex flex-wrap items-end gap-2">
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

    {{--
        Peta diinisialisasi sekali (wire:ignore). Saat filter berubah, komponen
        mengirim event `markers-updated` berisi marker baru dan Leaflet cukup
        menggambar ulang layer cluster-nya.
    --}}
    <div class="card overflow-hidden p-2">
        <div wire:ignore
             x-data="{ handle: null }"
             x-init="handle = createReportMap($refs.map, @js($markers))"
             x-on:markers-updated.window="handle.render($event.detail.markers)">
            <div x-ref="map" class="h-[70vh] w-full rounded-lg"></div>
        </div>
    </div>

    <p class="text-xs text-slate-500">
        Marker dikelompokkan otomatis (clustering) agar peta tetap ringan. Klik marker untuk melihat ringkasan laporan.
    </p>
</div>
