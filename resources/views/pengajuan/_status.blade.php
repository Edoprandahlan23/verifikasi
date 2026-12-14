@php
    $labelStatus = [
        'draft' => 'Draft',
        'proses' => 'Dalam proses',
        'dikembalikan' => 'Dikembalikan',
        'selesai' => 'Selesai',
    ];
@endphp
<span class="badge {{ $s }}">{{ $labelStatus[$s] ?? $s }}</span>
