@php
    $peta = [
        'draft' => ['Draft', 'tidak_ada'],
        'proses' => ['Dalam proses', 'proses'],
        'dikembalikan' => ['Dikembalikan', 'dikembalikan'],
        'selesai' => ['Selesai', 'selesai'],
    ];
    [$teks, $kelas] = $peta[$status] ?? [$status, 'tidak_ada'];
@endphp
<span class="badge {{ $kelas }}">{{ $teks }}</span>
