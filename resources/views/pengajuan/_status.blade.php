@php
    $labelStatus = [
        'draft' => 'Draft',
        'proses' => 'Dalam proses',
        'dikembalikan' => 'Dikembalikan',
        'selesai' => 'Selesai',
    ];
    $teksStatus = $labelStatus[$s] ?? $s;
    if (isset($p) && $s === 'proses' && (int) $p->tahap === 1) {
        $teksStatus = 'Dalam proses (draft)';
    }
@endphp
<span class="badge {{ $s }}">{{ $teksStatus }}</span>
