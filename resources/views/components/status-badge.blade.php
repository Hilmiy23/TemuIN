@props(['status', 'label' => null])

@php
    $map = [
        'open' => ['chip-slate', $label ?? 'Terbuka'],
        'in_verification' => ['chip-amber', 'Dalam verifikasi'],
        'awaiting_handover' => ['chip-amber', 'Menunggu serah terima'],
        'cancelled' => ['chip-slate', 'Dibatalkan'],
        'resolved' => ['chip-found', $label ?? 'Selesai'],
        'closed' => ['chip-slate', $label ?? 'Ditutup'],
        'pending' => ['chip-amber', $label ?? 'Menunggu'],
        'approved' => ['chip-found', $label ?? 'Disetujui'],
        'rejected' => ['chip-lost', $label ?? 'Ditolak'],
        'reviewed' => ['chip-slate', $label ?? 'Ditinjau'],
        'dismissed' => ['chip-slate', 'Ditutup tanpa tindakan'],
    ];
    [$class, $text] = $map[$status] ?? ['chip-slate', $label ?? ucfirst((string) $status)];
@endphp

<span {{ $attributes->merge(['class' => 'chip '.$class]) }}>{{ $text }}</span>
