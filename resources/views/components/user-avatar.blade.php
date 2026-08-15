@props(['user' => null, 'size' => 'md'])

@php
    use App\Enums\UserRole;

    $role = $user?->role();

    /*
     * Inisial dipakai sebagai ikon profil supaya tidak butuh unggahan avatar,
     * dan warnanya mengikuti role agar admin/petugas langsung terbedakan dari
     * warga di navbar maupun daftar akun.
     */
    $initials = collect(explode(' ', trim((string) ($user?->name ?? '?'))))
        ->filter()
        ->take(2)
        ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('') ?: '?';

    $tones = [
        UserRole::Warga->value => 'bg-primary text-primary-foreground ring-primary/30',
        UserRole::Petugas->value => 'bg-secondary text-secondary-foreground ring-secondary/40',
        UserRole::AdminInstansi->value => 'bg-info text-info-foreground ring-info/30',
        UserRole::Superadmin->value => 'bg-foreground text-background ring-border',
    ];

    $sizes = [
        'sm' => 'h-8 w-8 text-xs',
        'md' => 'h-10 w-10 text-sm',
        'lg' => 'h-16 w-16 text-xl',
    ];

    $tone = $tones[$role?->value] ?? 'bg-muted-foreground text-background ring-border';
@endphp

<span {{ $attributes->merge([
    'class' => 'inline-flex shrink-0 select-none items-center justify-center rounded-full '
        .'font-bold tracking-wide ring-2 '.$tone.' '.($sizes[$size] ?? $sizes['md']),
]) }} aria-hidden="true">
    {{ $initials }}
</span>
