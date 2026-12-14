@extends('layouts.app')

@section('title', $judul ?? 'Dalam Pengembangan')

@section('content')
<div class="page-head">
    <div>
        <h2 class="h2">{{ $judul ?? 'Modul Dalam Pengembangan' }}</h2>
        <p class="muted">{{ $deskripsi ?? 'Modul ini disiapkan untuk tahap implementasi berikutnya.' }}</p>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <p class="muted" style="margin:0;">Fitur pada halaman ini akan diimplementasikan pada <strong>Fase 5</strong> sesuai Implementation Plan.</p>
    </div>
</div>
@endsection
