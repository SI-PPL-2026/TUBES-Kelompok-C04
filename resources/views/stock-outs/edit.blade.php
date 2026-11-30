@extends('layouts.app')

@section('title', 'Koreksi Bahan Keluar')
@section('breadcrumb', 'Bahan Keluar / Koreksi')

@section('content')
    <style>.tx-select { width:100%;height:2.75rem;padding:.5rem 2.25rem .5rem .875rem;border:1px solid #d1d5db;border-radius:.625rem; }</style>
    <div class="page-heading">
        <div><span class="eyebrow">CORE TRANSAKSI</span><h1>Koreksi Bahan Keluar</h1><p>Perbaiki jumlah, bahan, tanggal, atau tujuan pengambilan.</p></div>
        <a class="button button-secondary" href="{{ route('stock-outs.index') }}">← <span>Kembali</span></a>
    </div>

    <form class="panel form-panel" method="POST" action="{{ route('stock-outs.update', $stockOut) }}">
        @csrf
        @method('PUT')
        <div class="form-section-heading"><span class="form-section-icon">↑</span><div><h2>Informasi Bahan Keluar</h2><p>Perubahan akan otomatis menyesuaikan stok gudang.</p></div></div>
        <div class="form-grid">
            <div class="field-group field-span-2">
                <label for="ingredient_id">Bahan baku <span class="required-mark">*</span></label>
                <select id="ingredient_id" name="ingredient_id" class="tx-select" required>
                    @foreach ($ingredients as $ingredient)
                        <option value="{{ $ingredient->id }}" @selected((string) old('ingredient_id', $stockOut->ingredient_id) === (string) $ingredient->id)>
                            {{ $ingredient->code }} - {{ $ingredient->name }} (Stok: {{ number_format((float) $ingredient->current_stock, 2, ',', '.') }} {{ $ingredient->unit }})
                        </option>
                    @endforeach
                </select>
                @error('ingredient_id')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field-group">
                <label for="quantity">Jumlah diambil <span class="required-mark">*</span></label>
                <input id="quantity" name="quantity" type="number" min=".01" step=".01" value="{{ old('quantity', (float) $stockOut->quantity) }}" required>
                @error('quantity')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field-group">
                <label for="issued_date">Tanggal pengambilan <span class="required-mark">*</span></label>
                <input id="issued_date" name="issued_date" type="date" value="{{ old('issued_date', $stockOut->issued_date->toDateString()) }}" required>
                @error('issued_date')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field-group field-span-2">
                <label for="outlet_name">Nama outlet / tujuan</label>
                <input id="outlet_name" name="outlet_name" maxlength="120" value="{{ old('outlet_name', $stockOut->outlet_name) }}">
            </div>
            <div class="field-group field-span-2">
                <label for="notes">Catatan</label>
                <textarea id="notes" name="notes" rows="3">{{ old('notes', $stockOut->notes) }}</textarea>
            </div>
        </div>
        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('stock-outs.index') }}">Batal</a>
            <button class="button button-primary" type="submit">Simpan koreksi <span>→</span></button>
        </div>
    </form>
@endsection
