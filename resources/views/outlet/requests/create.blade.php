@extends('layouts.app')

@section('title', 'Buat Request Stok')
@section('breadcrumb', 'Outlet / Buat request stok')

@section('content')
    <style>
        .req-select {
            width: 100%;
            height: 2.75rem;
            padding: 0.5rem 2.25rem 0.5rem 0.875rem;
            font-size: 0.9rem;
            line-height: 1.4;
            color: #111827;
            background-color: #ffffff;
            border: 1px solid #d1d5db;
            border-radius: 0.625rem;
            box-sizing: border-box;
        }
        .req-select:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
        }
        .req-item-card .field-group input[type="number"] {
            height: 2.75rem;
            box-sizing: border-box;
        }
        .req-item-card .remove-item-btn {
            height: 2.75rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
    </style>

    <div class="page-heading">
        <div>
            <span class="eyebrow">PORTAL OUTLET</span>
            <h1>Buat Request Stok Bahan Baku</h1>
            <p>Ajukan kebutuhan bahan baku untuk outlet <strong>{{ $user->outlet_name ?: $user->name }}</strong> ke bagian Purchasing.</p>
        </div>
        <a class="button button-secondary" href="{{ route('outlet.requests.index') }}">← <span>Kembali</span></a>
    </div>

    <form class="panel form-panel" method="POST" action="{{ route('outlet.requests.store') }}">
        @csrf

        <div class="form-section-heading">
            <span class="form-section-icon">▤</span>
            <div>
                <h2>Informasi Request</h2>
                <p>Kolom bertanda <span class="required-mark">*</span> wajib diisi.</p>
            </div>
        </div>

        <div class="form-grid">
            <div class="field-group">
                <label for="request_number">Nomor request</label>
                <input
                    id="request_number"
                    name="request_number"
                    value="{{ old('request_number', $suggestedRequestNumber) }}"
                    maxlength="50"
                >
                @error('request_number')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field-group">
                <label for="request_date">Tanggal pengajuan <span class="required-mark">*</span></label>
                <input
                    id="request_date"
                    name="request_date"
                    type="date"
                    value="{{ old('request_date', now()->toDateString()) }}"
                    required
                >
                @error('request_date')<span class="field-error">{{ $message }}</span>@enderror
            </div>
        </div>

        <hr style="margin: 1.75rem 0; border: 0; border-top: 1px solid #e5e7eb;">

        <div class="form-section-heading" style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <span class="form-section-icon">＋</span>
                <div>
                    <h2>Daftar Bahan Baku Dibutuhkan</h2>
                    <p>Pilih bahan baku yang habis/menipis dan masukkan jumlah kebutuhan. Minimal 1 item.</p>
                </div>
            </div>
            <button type="button" id="add-item-btn" class="button button-secondary button-small">
                + Tambah baris bahan
            </button>
        </div>

        @error('items')<div class="field-error" style="margin-bottom: 0.75rem;">{{ $message }}</div>@enderror

        @php
            $oldItems = array_values(old('items', [['ingredient_id' => '', 'quantity' => '']]));
        @endphp

        <div id="request-items-container" style="display: flex; flex-direction: column; gap: 0.875rem; margin-bottom: 1.5rem;">
            @foreach ($oldItems as $index => $oldItem)
                <div class="req-item-card" style="display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) auto; gap: 0.875rem; align-items: end; padding: 1rem; border: 1px solid #e5e7eb; border-radius: 0.75rem;">
                    <div class="field-group" style="margin-bottom: 0;">
                        <label class="item-label" for="items_{{ $index }}_ingredient_id">Bahan baku #{{ $index + 1 }} <span class="required-mark">*</span></label>
                        <select
                            class="req-select item-ingredient-select"
                            id="items_{{ $index }}_ingredient_id"
                            name="items[{{ $index }}][ingredient_id]"
                            required
                        >
                            <option value="">-- Pilih bahan baku --</option>
                            @foreach ($ingredients as $ingredient)
                                <option
                                    value="{{ $ingredient->id }}"
                                    @selected((string) ($oldItem['ingredient_id'] ?? '') === (string) $ingredient->id)
                                >
                                    {{ $ingredient->code }} - {{ $ingredient->name }} ({{ $ingredient->unit }})
                                </option>
                            @endforeach
                        </select>
                        @error("items.{$index}.ingredient_id")<span class="field-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field-group" style="margin-bottom: 0;">
                        <label class="item-qty-label" for="items_{{ $index }}_quantity">Jumlah kebutuhan <span class="required-mark">*</span></label>
                        <input
                            class="item-qty-input"
                            id="items_{{ $index }}_quantity"
                            name="items[{{ $index }}][quantity]"
                            type="number"
                            min="0.01"
                            step="0.01"
                            value="{{ $oldItem['quantity'] ?? '' }}"
                            placeholder="0.00"
                            required
                        >
                        @error("items.{$index}.quantity")<span class="field-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field-group" style="margin-bottom: 0;">
                        <button
                            type="button"
                            class="button button-secondary button-small remove-item-btn"
                            title="Hapus baris bahan"
                            aria-label="Hapus baris bahan"
                        >
                            ✕ Hapus
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="form-grid">
            <div class="field-group field-span-2">
                <label for="notes">Catatan kebutuhan outlet</label>
                <textarea id="notes" name="notes" rows="3" placeholder="Contoh: Stok susu UHT dan arang shisha menipis untuk shift malam (opsional)">{{ old('notes') }}</textarea>
                @error('notes')<span class="field-error">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('outlet.requests.index') }}">Batal</a>
            <button class="button button-primary" type="submit">Kirim request stok <span>→</span></button>
        </div>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const container = document.getElementById('request-items-container');
            const addBtn = document.getElementById('add-item-btn');
            const ingredientOptionsHtml = `
                <option value="">-- Pilih bahan baku --</option>
                @foreach ($ingredients as $ingredient)
                    <option value="{{ $ingredient->id }}">{{ addslashes($ingredient->code . ' - ' . $ingredient->name . ' (' . $ingredient->unit . ')') }}</option>
                @endforeach
            `;

            function refreshRows() {
                const cards = container.querySelectorAll('.req-item-card');
                cards.forEach((card, idx) => {
                    const label = card.querySelector('.item-label');
                    const select = card.querySelector('.item-ingredient-select');
                    const qtyLabel = card.querySelector('.item-qty-label');
                    const qtyInput = card.querySelector('.item-qty-input');
                    const removeBtn = card.querySelector('.remove-item-btn');

                    const selectId = `items_${idx}_ingredient_id`;
                    const qtyId = `items_${idx}_quantity`;

                    if (label) {
                        label.setAttribute('for', selectId);
                        label.innerHTML = `Bahan baku #${idx + 1} <span class="required-mark">*</span>`;
                    }
                    if (select) {
                        select.id = selectId;
                        select.name = `items[${idx}][ingredient_id]`;
                    }
                    if (qtyLabel) {
                        qtyLabel.setAttribute('for', qtyId);
                    }
                    if (qtyInput) {
                        qtyInput.id = qtyId;
                        qtyInput.name = `items[${idx}][quantity]`;
                    }
                    if (removeBtn) {
                        removeBtn.disabled = cards.length === 1;
                        removeBtn.style.opacity = cards.length === 1 ? '0.45' : '1';
                        removeBtn.style.cursor = cards.length === 1 ? 'not-allowed' : 'pointer';
                    }
                });
            }

            addBtn.addEventListener('click', function () {
                const idx = container.querySelectorAll('.req-item-card').length;
                const card = document.createElement('div');
                card.className = 'req-item-card';
                card.style.cssText = 'display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) auto; gap: 0.875rem; align-items: end; padding: 1rem; border: 1px solid #e5e7eb; border-radius: 0.75rem;';
                card.innerHTML = `
                    <div class="field-group" style="margin-bottom: 0;">
                        <label class="item-label" for="items_${idx}_ingredient_id">Bahan baku #${idx + 1} <span class="required-mark">*</span></label>
                        <select class="req-select item-ingredient-select" id="items_${idx}_ingredient_id" name="items[${idx}][ingredient_id]" required>
                            ${ingredientOptionsHtml}
                        </select>
                    </div>
                    <div class="field-group" style="margin-bottom: 0;">
                        <label class="item-qty-label" for="items_${idx}_quantity">Jumlah kebutuhan <span class="required-mark">*</span></label>
                        <input class="item-qty-input" id="items_${idx}_quantity" name="items[${idx}][quantity]" type="number" min="0.01" step="0.01" placeholder="0.00" required>
                    </div>
                    <div class="field-group" style="margin-bottom: 0;">
                        <button type="button" class="button button-secondary button-small remove-item-btn" title="Hapus baris bahan" aria-label="Hapus baris bahan">
                            ✕ Hapus
                        </button>
                    </div>
                `;
                container.appendChild(card);
                refreshRows();
            });

            container.addEventListener('click', function (event) {
                const removeBtn = event.target.closest('.remove-item-btn');
                if (!removeBtn) return;

                const cards = container.querySelectorAll('.req-item-card');
                if (cards.length <= 1) return;

                removeBtn.closest('.req-item-card')?.remove();
                refreshRows();
            });

            refreshRows();
        });
    </script>
@endsection
