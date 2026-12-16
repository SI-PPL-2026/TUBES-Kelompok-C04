@extends('layouts.app')

@section('title', 'Koreksi Bahan Masuk')
@section('breadcrumb', 'Bahan Masuk / Koreksi bahan masuk')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">CORE TRANSAKSI</span>
            <h1>Koreksi Bahan Masuk</h1>
            <p>Perbaiki pencatatan penerimaan bahan baku dari supplier dan stok akan disesuaikan otomatis.</p>
        </div>
        <a class="button button-secondary" href="{{ route('stock-ins.index') }}">← <span>Kembali</span></a>
    </div>

    <form class="panel form-panel" method="POST" action="{{ route('stock-ins.update', $stockIn) }}">
        @csrf
        @method('PUT')

        <div class="form-section-heading">
            <span class="form-section-icon">↓</span>
            <div>
                <h2>Informasi Koreksi</h2>
                <p>Kolom bertanda <span class="required-mark">*</span> wajib diisi.</p>
            </div>
        </div>

        <div class="form-grid">
            <div class="field-group field-span-2">
                <label for="ingredient_id">Bahan baku <span class="required-mark">*</span></label>
                <select id="ingredient_id" name="ingredient_id" required>
                    @foreach ($ingredients as $ingredient)
                        <option value="{{ $ingredient->id }}" @selected((string) old('ingredient_id', $stockIn->ingredient_id) === (string) $ingredient->id)>
                            {{ $ingredient->code }} - {{ $ingredient->name }} (Stok: {{ number_format((float) $ingredient->current_stock, 2, ',', '.') }} {{ $ingredient->unit }})
                        </option>
                    @endforeach
                </select>
                @error('ingredient_id')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field-group field-span-2">
                <label for="supplier_id">Supplier</label>
                <select id="supplier_id" name="supplier_id">
                    <option value="">-- Pilih supplier (opsional) --</option>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $stockIn->supplier_id) === (string) $supplier->id)>
                            {{ $supplier->name }}
                        </option>
                    @endforeach
                </select>
                @error('supplier_id')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field-group">
                <label for="quantity">Jumlah diterima <span class="required-mark">*</span></label>
                <input id="quantity" name="quantity" type="number" min="0.01" step="0.01" value="{{ old('quantity', $stockIn->quantity) }}" required>
                @error('quantity')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field-group">
                <label for="received_date">Tanggal penerimaan <span class="required-mark">*</span></label>
                <input id="received_date" name="received_date" type="date" value="{{ old('received_date', $stockIn->received_date?->toDateString()) }}" required>
                @error('received_date')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field-group field-span-2">
                <label for="notes">Catatan</label>
                <textarea id="notes" name="notes" rows="3">{{ old('notes', $stockIn->notes) }}</textarea>
                @error('notes')<span class="field-error">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('stock-ins.index') }}">Batal</a>
            <button class="button button-primary" type="submit">Simpan koreksi <span>→</span></button>
        </div>
    </form>
@endsection
