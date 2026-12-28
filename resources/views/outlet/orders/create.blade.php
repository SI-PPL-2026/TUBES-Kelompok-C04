@extends('layouts.app')

@section('title', 'Buat Pesanan Bahan')
@section('breadcrumb', 'Dashboard Outlet / Buat Pesanan')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">PORTAL OUTLET</span>
            <h1>Buat pesanan bahan</h1>
            <p>Pilih bahan baku yang habis atau dibutuhkan oleh {{ auth()->user()->outlet_name ?: 'outlet Anda' }}.</p>
        </div>
        <a class="button button-secondary" href="{{ route('outlet.dashboard') }}">← <span>Kembali</span></a>
    </div>

    <form class="panel form-panel" method="POST" action="{{ route('outlet.orders.store') }}">
        @csrf
        <div class="form-section-heading">
            <span class="form-section-icon">◫</span>
            <div>
                <h2>Formulir permintaan bahan baku</h2>
                <p>Pesanan akan dikirim ke halaman Daftar Pesanan Outlet milik tim Purchasing.</p>
            </div>
        </div>

        @if ($ingredients->isEmpty())
            <div class="empty-state">
                <div class="empty-icon">▤</div>
                <strong>Belum ada data bahan baku</strong>
                <p>Tim Purchasing belum mencatat data bahan baku di sistem.</p>
            </div>
        @else
            <div id="order-items-container" class="order-items-list">
                @php($oldItems = old('items', [['ingredient_id' => '', 'quantity' => '']]))
                @foreach ($oldItems as $index => $oldItem)
                    <div class="order-item-row">
                        <div class="field-group">
                            <label>Bahan baku <span class="required-mark">*</span></label>
                            <select name="items[{{ $index }}][ingredient_id]" required>
                                <option value="">Pilih bahan baku...</option>
                                @foreach ($ingredients as $ingredient)
                                    <option value="{{ $ingredient->id }}" @selected((string) ($oldItem['ingredient_id'] ?? '') === (string) $ingredient->id)>
                                        {{ $ingredient->name }} ({{ $ingredient->code }}) — Stok: {{ number_format((float) $ingredient->current_stock, 2, ',', '.') }} {{ $ingredient->unit }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field-group">
                            <label>Jumlah diminta <span class="required-mark">*</span></label>
                            <input type="number" name="items[{{ $index }}][quantity]" min="0.01" step="0.01" value="{{ $oldItem['quantity'] ?? '' }}" placeholder="Contoh: 5" required>
                        </div>
                        <button type="button" class="button button-secondary remove-item-btn" aria-label="Hapus baris">×</button>
                    </div>
                @endforeach
            </div>

            @error('items')<span class="field-error">{{ $message }}</span>@enderror
            @error('items.*.ingredient_id')<span class="field-error">{{ $message }}</span>@enderror
            @error('items.*.quantity')<span class="field-error">{{ $message }}</span>@enderror

            <div style="margin-top: 12px;">
                <button type="button" id="add-item-btn" class="button button-secondary button-small">＋ Tambah bahan lain</button>
            </div>

            <div class="field-group" style="margin-top: 18px;">
                <label for="notes">Catatan (opsional)</label>
                <textarea id="notes" name="notes" rows="3" placeholder="Contoh: Dibutuhkan sebelum jam buka outlet">{{ old('notes') }}</textarea>
                @error('notes')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="form-actions">
                <a class="button button-secondary" href="{{ route('outlet.dashboard') }}">Batal</a>
                <button class="button button-primary" type="submit">Kirim pesanan <span>→</span></button>
            </div>
        @endif
    </form>

    @if ($ingredients->isNotEmpty())
        <template id="order-item-template">
            <div class="order-item-row">
                <div class="field-group">
                    <label>Bahan baku <span class="required-mark">*</span></label>
                    <select name="items[__INDEX__][ingredient_id]" required>
                        <option value="">Pilih bahan baku...</option>
                        @foreach ($ingredients as $ingredient)
                            <option value="{{ $ingredient->id }}">
                                {{ $ingredient->name }} ({{ $ingredient->code }}) — Stok: {{ number_format((float) $ingredient->current_stock, 2, ',', '.') }} {{ $ingredient->unit }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field-group">
                    <label>Jumlah diminta <span class="required-mark">*</span></label>
                    <input type="number" name="items[__INDEX__][quantity]" min="0.01" step="0.01" placeholder="Contoh: 5" required>
                </div>
                <button type="button" class="button button-secondary remove-item-btn" aria-label="Hapus baris">×</button>
            </div>
        </template>

        <script>
            (() => {
                const container = document.getElementById('order-items-container');
                const template = document.getElementById('order-item-template');
                const addBtn = document.getElementById('add-item-btn');
                let nextIndex = container.querySelectorAll('.order-item-row').length;

                const syncRemoveButtons = () => {
                    const rows = container.querySelectorAll('.order-item-row');
                    rows.forEach((row) => {
                        const btn = row.querySelector('.remove-item-btn');
                        btn.disabled = rows.length <= 1;
                    });
                };

                addBtn.addEventListener('click', () => {
                    const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex++));
                    container.insertAdjacentHTML('beforeend', html);
                    syncRemoveButtons();
                });

                container.addEventListener('click', (event) => {
                    if (event.target.classList.contains('remove-item-btn')) {
                        const rows = container.querySelectorAll('.order-item-row');
                        if (rows.length > 1) {
                            event.target.closest('.order-item-row').remove();
                            syncRemoveButtons();
                        }
                    }
                });

                syncRemoveButtons();
            })();
        </script>
    @endif
@endsection
