@extends('layouts.app')

@section('title', 'Ubah / Restock Bahan Baku')
@section('breadcrumb', 'Bahan Baku Masuk / Ubah & Restock')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">BAHAN BAKU MASUK</span>
            <h1>{{ $ingredient->name }}</h1>
            <p>Perbarui data bahan baku, batas minimum stok, atau tambahkan stok masuk baru dari supplier.</p>
        </div>
        <a class="button button-secondary" href="{{ route('ingredients.index') }}">← <span>Kembali</span></a>
    </div>

    <form class="panel form-panel" method="POST" action="{{ route('ingredients.update', $ingredient) }}">
        @csrf
        @method('PUT')
        <div class="form-section-heading">
            <span class="form-section-icon">▤</span>
            <div>
                <h2>Data bahan baku &amp; stok saat ini ({{ number_format((float) $ingredient->current_stock, 2, ',', '.') }} {{ $ingredient->unit }})</h2>
                <p>Isi bagian <strong>Tambah Stok Masuk</strong> di bawah apabila ada barang baru yang masuk dari supplier.</p>
            </div>
        </div>
        @include('ingredients.form-fields', ['ingredient' => $ingredient, 'isCreate' => false])
        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('ingredients.index') }}">Batal</a>
            <button class="button button-primary" type="submit">Simpan perubahan <span>→</span></button>
        </div>
    </form>
@endsection
