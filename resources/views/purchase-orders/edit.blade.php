@extends('layouts.app')

@section('title', 'Ubah Pesanan')
@section('breadcrumb', 'Pesanan / Ubah pesanan')

@section('content')
    <style>
        .po-select { width: 100%; height: 2.75rem; padding: .5rem 2.25rem .5rem .875rem; border: 1px solid #d1d5db; border-radius: .625rem; }
        .order-item-card .field-group input { height: 2.75rem; }
    </style>

    <div class="page-heading">
        <div><span class="eyebrow">CORE TRANSAKSI</span><h1>Ubah Pesanan</h1><p>Perbarui informasi pesanan {{ $purchaseOrder->order_number }}.</p></div>
        <a class="button button-secondary" href="{{ route('purchase-orders.show', $purchaseOrder) }}">← <span>Kembali</span></a>
    </div>

    <form class="panel form-panel" method="POST" action="{{ route('purchase-orders.update', $purchaseOrder) }}">
        @csrf
        @method('PUT')
        <div class="form-section-heading">
            <span class="form-section-icon">▤</span>
            <div><h2>Informasi Pesanan</h2><p>Kolom bertanda <span class="required-mark">*</span> wajib diisi.</p></div>
        </div>

        <div class="form-grid">
            <div class="field-group">
                <label for="order_number">Nomor pesanan <span class="required-mark">*</span></label>
                <input id="order_number" name="order_number" value="{{ old('order_number', $purchaseOrder->order_number) }}" required maxlength="50">
                @error('order_number')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field-group">
                <label for="order_date">Tanggal pesan <span class="required-mark">*</span></label>
                <input id="order_date" name="order_date" type="date" value="{{ old('order_date', $purchaseOrder->order_date->toDateString()) }}" required>
                @error('order_date')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field-group field-span-2">
                <label for="supplier_id">Supplier <span class="required-mark">*</span></label>
                <select id="supplier_id" name="supplier_id" class="po-select" required>
                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $purchaseOrder->supplier_id) === (string) $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
                @error('supplier_id')<span class="field-error">{{ $message }}</span>@enderror
            </div>
        </div>

        <hr style="margin:1.75rem 0;border:0;border-top:1px solid #e5e7eb;">
        <div class="form-section-heading" style="justify-content:space-between;">
            <div style="display:flex;align-items:center;gap:.75rem;"><span class="form-section-icon">＋</span><div><h2>Daftar Bahan Baku Dipesan</h2><p>Ubah bahan atau jumlah pesanan.</p></div></div>
            <button type="button" id="add-item-btn" class="button button-secondary button-small">+ Tambah baris</button>
        </div>
        @php
            $oldItems = array_values(old('items', $purchaseOrder->items->map(fn ($item) => ['ingredient_id' => $item->ingredient_id, 'quantity' => (float) $item->quantity])->all()));
        @endphp
        <div id="order-items-container" style="display:flex;flex-direction:column;gap:.875rem;margin-bottom:1.5rem;">
            @foreach ($oldItems as $index => $oldItem)
                <div class="order-item-card" style="display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr) auto;gap:.875rem;align-items:end;padding:1rem;border:1px solid #e5e7eb;border-radius:.75rem;">
                    <div class="field-group" style="margin-bottom:0;">
                        <label class="item-label" for="items_{{ $index }}_ingredient_id">Bahan baku #{{ $index + 1 }} <span class="required-mark">*</span></label>
                        <select class="po-select item-ingredient-select" id="items_{{ $index }}_ingredient_id" name="items[{{ $index }}][ingredient_id]" required>
                            @foreach ($ingredients as $ingredient)
                                <option value="{{ $ingredient->id }}" @selected((string) ($oldItem['ingredient_id'] ?? '') === (string) $ingredient->id)>{{ $ingredient->code }} - {{ $ingredient->name }} ({{ $ingredient->unit }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field-group" style="margin-bottom:0;">
                        <label class="item-qty-label" for="items_{{ $index }}_quantity">Jumlah <span class="required-mark">*</span></label>
                        <input class="item-qty-input" id="items_{{ $index }}_quantity" name="items[{{ $index }}][quantity]" type="number" min=".01" step=".01" value="{{ $oldItem['quantity'] ?? '' }}" required>
                    </div>
                    <div class="field-group" style="margin-bottom:0;"><button type="button" class="button button-secondary button-small remove-item-btn">✕ Hapus</button></div>
                </div>
            @endforeach
        </div>
        @error('items')<span class="field-error">{{ $message }}</span>@enderror

        <div class="field-group">
            <label for="notes">Catatan</label>
            <textarea id="notes" name="notes" rows="3">{{ old('notes', $purchaseOrder->notes) }}</textarea>
        </div>
        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('purchase-orders.show', $purchaseOrder) }}">Batal</a>
            <button class="button button-primary" type="submit">Simpan perubahan <span>→</span></button>
        </div>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const container = document.getElementById('order-items-container');
            const addBtn = document.getElementById('add-item-btn');
            const options = @json($ingredients->map(fn ($i) => ['id' => $i->id, 'text' => $i->code.' - '.$i->name.' ('.$i->unit.')']));
            function refreshRows() {
                container.querySelectorAll('.order-item-card').forEach((card, idx) => {
                    card.querySelector('.item-label').innerHTML = `Bahan baku #${idx + 1} <span class="required-mark">*</span>`;
                    card.querySelector('.item-ingredient-select').name = `items[${idx}][ingredient_id]`;
                    card.querySelector('.item-qty-input').name = `items[${idx}][quantity]`;
                    card.querySelector('.remove-item-btn').disabled = container.querySelectorAll('.order-item-card').length === 1;
                });
            }
            addBtn.addEventListener('click', function () {
                const idx = container.querySelectorAll('.order-item-card').length;
                const card = document.createElement('div');
                card.className = 'order-item-card';
                card.style.cssText = 'display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr) auto;gap:.875rem;align-items:end;padding:1rem;border:1px solid #e5e7eb;border-radius:.75rem;';
                card.innerHTML = `<div class="field-group" style="margin-bottom:0"><label class="item-label">Bahan baku #${idx + 1} *</label><select class="po-select item-ingredient-select" name="items[${idx}][ingredient_id]" required><option value="">-- Pilih bahan baku --</option>${options.map(o => `<option value="${o.id}">${o.text}</option>`).join('')}</select></div><div class="field-group" style="margin-bottom:0"><label class="item-qty-label">Jumlah *</label><input class="item-qty-input" name="items[${idx}][quantity]" type="number" min=".01" step=".01" required></div><div class="field-group" style="margin-bottom:0"><button type="button" class="button button-secondary button-small remove-item-btn">✕ Hapus</button></div>`;
                container.appendChild(card);
                refreshRows();
            });
            container.addEventListener('click', function (event) {
                const button = event.target.closest('.remove-item-btn');
                if (!button || container.querySelectorAll('.order-item-card').length <= 1) return;
                button.closest('.order-item-card').remove();
                refreshRows();
            });
            refreshRows();
        });
    </script>
@endsection
