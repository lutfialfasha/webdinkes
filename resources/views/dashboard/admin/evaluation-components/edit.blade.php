
@extends('layouts.admin')

@section('title', 'Ubah Komponen Penilaian')

@section('content')
<div class="mb-4">
    <p class="text-primary fw-semibold mb-1">
        Komponen Penilaian #{{ $component->id }}
    </p>
    <h1 class="h3 fw-bold mb-1">Ubah Komponen Penilaian</h1>
    <p class="text-secondary mb-0">
        Perubahan tidak akan mengubah snapshot evaluasi yang sudah tersimpan.
    </p>
</div>

@if ($component->evaluation_items_count > 0)
    <div class="alert alert-info border-0">
        Komponen ini sudah digunakan pada
        <strong>{{ $component->evaluation_items_count }} item evaluasi</strong>.
        Nama dan bobot yang tersimpan pada evaluasi lama tetap dipertahankan.
    </div>
@endif

<section class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h2 class="h5 fw-bold mb-0">Informasi Komponen</h2>
    </div>

    <div class="card-body p-4">
        @include('dashboard.admin.evaluation-components._form')
    </div>
</section>
@endsection
