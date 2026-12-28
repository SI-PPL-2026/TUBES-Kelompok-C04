@extends('layouts.app')

@section('title', 'Catat Bahan Baku Masuk')
@section('breadcrumb', 'Bahan Baku Masuk / Tambah')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">BAHAN BAKU MASUK</span>
            <h1>Catat bahan baku masuk</h1>
            <p>Masukkan nama bahan baku, supplier asal, jumlah masuk, dan batas minimum stok.</p>
        </div>
        <a class="button button-secondary" href="{{ route('ingredients.index') }}">← <span>Kembali</span></a>
    </div>

    <form class="panel form-panel" method="POST" action="{{ route('ingredients.store') }}">
        @csrf
        <div class="form-section-heading">
            <span class="form-section-icon">▤</span>
            <div>
                <h2>Informasi bahan baku masuk</h2>
                <p>Kolom bertanda <span class="required-mark">*</span> wajib diisi. Catatan bahan masuk akan otomatis tampil di Dashboard.</p>
            </div>
        </div>
        @include('ingredients.form-fields', ['isCreate' => true])
        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('ingredients.index') }}">Batal</a>
            <button class="button button-primary" type="submit">Simpan bahan baku masuk <span>→</span></button>
        </div>
    </form>
@endsection
