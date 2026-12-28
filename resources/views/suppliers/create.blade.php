@extends('layouts.app')

@section('title', 'Tambah supplier')
@section('breadcrumb', 'Supplier / Tambah supplier')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">DATA MASTER</span>
            <h1>Tambah supplier</h1>
            <p>Masukkan nama supplier bahan baku yang terdaftar.</p>
        </div>
        <a class="button button-secondary" href="{{ route('suppliers.index') }}">← <span>Kembali</span></a>
    </div>

    <form class="panel form-panel" method="POST" action="{{ route('suppliers.store') }}">
        @csrf
        <div class="form-section-heading">
            <span class="form-section-icon">♧</span>
            <div>
                <h2>Nama supplier</h2>
                <p>Kolom bertanda <span class="required-mark">*</span> wajib diisi.</p>
            </div>
        </div>
        <div class="form-grid">
            <div class="field-group field-span-2">
                <label for="name">Nama supplier <span class="required-mark">*</span></label>
                <input id="name" name="name" value="{{ old('name') }}" placeholder="Contoh: Sumber Rezeki Sejahtera" required maxlength="120" autofocus>
                @error('name')<span class="field-error">{{ $message }}</span>@enderror
            </div>
        </div>
        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('suppliers.index') }}">Batal</a>
            <button class="button button-primary" type="submit">Simpan supplier <span>→</span></button>
        </div>
    </form>
@endsection
