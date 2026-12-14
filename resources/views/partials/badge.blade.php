@php
    $peta = [
        'draft' => ['Draft', 'bg-slate-100 text-slate-700'],
        'proses' => ['Dalam proses', 'bg-blue-100 text-blue-700'],
        'dikembalikan' => ['Dikembalikan', 'bg-amber-100 text-amber-800'],
        'selesai' => ['Selesai', 'bg-emerald-100 text-emerald-700'],
    ];
    [$teks, $kelas] = $peta[$status] ?? [$status, 'bg-slate-100 text-slate-700'];
@endphp
<span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-medium {{ $kelas }}">{{ $teks }}</span>
