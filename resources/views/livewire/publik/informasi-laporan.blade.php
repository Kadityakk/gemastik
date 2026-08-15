<div class="space-y-6">

    <section class="overflow-hidden rounded-2xl bg-primary p-6 text-primary-foreground sm:p-8">
        <p class="text-xs font-semibold tracking-wider text-primary-foreground/85 uppercase">Transparansi Publik</p>
        <h1 class="mt-2 text-2xl font-black tracking-tight sm:text-3xl">Informasi Laporan Warga Bali</h1>
        <p class="mt-2 max-w-2xl text-sm text-primary-foreground/85 sm:text-base">
            Seluruh laporan kerusakan infrastruktur jalan yang masuk ke BAIKI, lengkap dengan status
            penanganan dan instansi penanggung jawabnya. Saring per kabupaten/kota untuk melihat kondisi
            daerah Anda. Identitas pelapor tidak ditampilkan.
        </p>

        <dl class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl bg-primary-hover px-4 py-3">
                <dt class="text-xs text-primary-foreground/85">Total Laporan</dt>
                <dd class="mt-0.5 text-2xl font-bold">{{ number_format($totalReports) }}</dd>
            </div>
            <div class="rounded-xl bg-primary-hover px-4 py-3">
                <dt class="text-xs text-primary-foreground/85">Selesai</dt>
                <dd class="mt-0.5 text-2xl font-bold text-success-soft">{{ number_format($completedReports) }}</dd>
            </div>
            <div class="rounded-xl bg-primary-hover px-4 py-3">
                <dt class="text-xs text-primary-foreground/85">Masih Berjalan</dt>
                <dd class="mt-0.5 text-2xl font-bold text-secondary-soft">{{ number_format($openReports) }}</dd>
            </div>
            <div class="rounded-xl bg-primary-hover px-4 py-3">
                <dt class="text-xs text-primary-foreground/85">Lewat Batas SLA</dt>
                <dd class="mt-0.5 text-2xl font-bold text-primary-foreground">{{ number_format($lateReports) }}</dd>
            </div>
        </dl>
    </section>

    {{-- Filter daerah sebagai chip: satu ketukan, terlihat semua sekaligus. --}}
    <section class="card p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-foreground">Saring berdasarkan daerah</h2>
            @if ($regency !== '' || $category_id !== '' || $status !== '' || $search !== '')
                <button type="button" wire:click="resetFilter" class="text-xs font-semibold text-primary hover:underline">
                    Atur ulang filter
                </button>
            @endif
        </div>

        <div class="mt-3 flex flex-wrap gap-2">
            <button type="button" wire:click="pilihDaerah('')"
                    class="{{ $regency === '' ? 'chip-active' : 'chip' }}">
                Seluruh Bali
            </button>

            @foreach ($regencies as $option)
                <button type="button" wire:click="pilihDaerah('{{ $option->value }}')"
                        class="{{ $regency === $option->value ? 'chip-active' : 'chip' }}">
                    {{ $option->shortLabel() }}
                    <span @class([
                        'rounded-full px-1.5 py-px text-xs font-bold',
                        'bg-primary-hover' => $regency === $option->value,
                        'bg-muted text-muted-foreground' => $regency !== $option->value,
                    ])>{{ $countsPerRegency[$option->value] ?? 0 }}</span>
                </button>
            @endforeach
        </div>

        <div class="mt-4 grid gap-3 border-t border-border pt-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2 lg:col-span-1">
                <label class="label" for="search">Cari Laporan</label>
                <input id="search" type="search" class="input" wire:model.live.debounce.400ms="search"
                       placeholder="Judul, isi, atau alamat">
            </div>

            <div>
                <label class="label" for="filter-category">Kategori</label>
                <select id="filter-category" class="input" wire:model.live="category_id">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="filter-status">Status</label>
                <select id="filter-status" class="input" wire:model.live="status">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $case)
                        <option value="{{ $case->value }}">{{ $case->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="filter-sort">Urutkan</label>
                <select id="filter-sort" class="input" wire:model.live="sort">
                    <option value="terbaru">Terbaru</option>
                    <option value="terlama">Terlama</option>
                    <option value="pelapor">Paling banyak pelapor</option>
                    <option value="terlambat">Paling lama terlambat</option>
                </select>
            </div>
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm text-muted-foreground">
            Menampilkan <span class="font-semibold text-foreground">{{ $reports->count() }}</span>
            dari {{ number_format($reports->total()) }} laporan
            @if ($regency !== '')
                di <span class="font-semibold text-foreground">{{ \App\Enums\BaliRegency::from($regency)->label() }}</span>
            @else
                se-Bali
            @endif
        </p>

        <div wire:loading class="text-xs font-semibold text-primary">Memuat…</div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" wire:loading.class="opacity-50">
        @forelse ($reports as $report)
            <x-report-card :report="$report" />
        @empty
            <div class="card col-span-full p-10 text-center">
                <p class="font-semibold text-foreground">Tidak ada laporan yang cocok</p>
                <p class="mx-auto mt-1 max-w-md text-sm text-muted-foreground">
                    Coba longgarkan filter, atau pilih daerah lain. Jika kerusakan di sekitar Anda belum
                    dilaporkan, Andalah yang bisa memulainya.
                </p>
                <button type="button" wire:click="resetFilter" class="btn-secondary mt-4">Atur ulang filter</button>
            </div>
        @endforelse
    </div>

    {{ $reports->links() }}
</div>
