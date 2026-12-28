<form method="POST" action="{{ route('outlet.orders.store') }}">
    @csrf
    <div class="form-section-heading">
        <span class="form-section-icon">◫</span>
        <div>
            <h2>Formulir Pesanan Bahan Baku ke Purchasing</h2>
            <p>Ajukan bahan baku yang habis atau dibutuhkan oleh <strong>{{ $user->outlet_name ?: $user->name }}</strong>. Pesanan langsung muncul di halaman Daftar Pesanan Outlet milik Purchasing.</p>
        </div>
    </div>

    @if ($ingredients->isEmpty())
        <div class="alert-error" role="alert">
            Belum ada data bahan baku di sistem. Minta tim <strong>Purchasing</strong> menambahkan data bahan baku terlebih dahulu di menu <strong>Bahan Baku Masuk</strong> agar daftar bahan dapat dipilih.
        </div>
    @endif

    <div class="form-grid" style="margin-bottom: 18px;">
        <div class="field-group">
            <label for="order_outlet_name">Outlet</label>
            <input id="order_outlet_name" type="text" value="{{ $user->outlet_name ?: $user->name }}" readonly disabled>
        </div>
        <div class="field-group">
            <label for="order_date_display">Tanggal pengajuan</label>
            <input id="order_date_display" type="text" value="{{ now()->translatedFormat('d F Y') }}" readonly disabled>
        </div>
    </div>

    <div id="order-items-container" class="order-items-list">
        @php($oldItems = array_values(old('items', [['ingredient_id' => '', 'quantity' => '']])))
        @foreach ($oldItems as $index => $oldItem)
            <div class="order-item-row">
                <div class="field-group">
                    <label>Bahan baku <span class="required-mark">*</span></label>
                    <select class="js-ingredient-select" name="items[{{ $index }}][ingredient_id]" required @disabled($ingredients->isEmpty())>
                        <option value="" data-unit="satuan">Pilih bahan baku...</option>
                        @foreach ($ingredients as $ingredient)
                            <option
                                value="{{ $ingredient->id }}"
                                data-unit="{{ $ingredient->unit }}"
                                @selected((string) ($oldItem['ingredient_id'] ?? '') === (string) $ingredient->id)
                            >
                                {{ $ingredient->code }} — {{ $ingredient->name }} (Stok: {{ number_format((float) $ingredient->current_stock, 2, ',', '.') }} {{ $ingredient->unit }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field-group">
                    <label>Jumlah diminta <span class="required-mark">*</span></label>
                    <div class="input-with-suffix">
                        <input type="number" name="items[{{ $index }}][quantity]" min="0.01" step="0.01" value="{{ $oldItem['quantity'] ?? '' }}" placeholder="Contoh: 5" required @disabled($ingredients->isEmpty())>
                        <span class="js-unit-suffix">satuan</span>
                    </div>
                </div>
                <button type="button" class="button button-secondary remove-item-btn" aria-label="Hapus baris">×</button>
            </div>
        @endforeach
    </div>

    @error('items')<span class="field-error">{{ $message }}</span>@enderror
    @error('items.*.ingredient_id')<span class="field-error">{{ $message }}</span>@enderror
    @error('items.*.quantity')<span class="field-error">{{ $message }}</span>@enderror

    <div style="margin-top: 12px;">
        <button type="button" id="add-item-btn" class="button button-secondary button-small" @disabled($ingredients->isEmpty())>＋ Tambah bahan lain</button>
    </div>

    <div class="field-group" style="margin-top: 18px;">
        <label for="notes">Catatan (opsional)</label>
        <textarea id="notes" name="notes" rows="2" placeholder="Contoh: Dibutuhkan sebelum jam buka outlet" @disabled($ingredients->isEmpty())>{{ old('notes') }}</textarea>
        @error('notes')<span class="field-error">{{ $message }}</span>@enderror
    </div>

    <div class="form-actions">
        @if ($showCancel ?? false)
            <a class="button button-secondary" href="{{ route('outlet.dashboard') }}">Batal</a>
        @endif
        <button class="button button-primary" type="submit" @disabled($ingredients->isEmpty())>Kirim pesanan ke Purchasing <span>→</span></button>
    </div>
</form>

<template id="order-item-template">
    <div class="order-item-row">
        <div class="field-group">
            <label>Bahan baku <span class="required-mark">*</span></label>
            <select class="js-ingredient-select" name="items[__INDEX__][ingredient_id]" required>
                <option value="" data-unit="satuan">Pilih bahan baku...</option>
                @foreach ($ingredients as $ingredient)
                    <option value="{{ $ingredient->id }}" data-unit="{{ $ingredient->unit }}">
                        {{ $ingredient->code }} — {{ $ingredient->name }} (Stok: {{ number_format((float) $ingredient->current_stock, 2, ',', '.') }} {{ $ingredient->unit }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="field-group">
            <label>Jumlah diminta <span class="required-mark">*</span></label>
            <div class="input-with-suffix">
                <input type="number" name="items[__INDEX__][quantity]" min="0.01" step="0.01" placeholder="Contoh: 5" required>
                <span class="js-unit-suffix">satuan</span>
            </div>
        </div>
        <button type="button" class="button button-secondary remove-item-btn" aria-label="Hapus baris">×</button>
    </div>
</template>

<script>
    (() => {
        const container = document.getElementById('order-items-container');
        const template = document.getElementById('order-item-template');
        const addBtn = document.getElementById('add-item-btn');
        if (!container || !template || !addBtn) return;

        let nextIndex = container.querySelectorAll('.order-item-row').length;

        const syncUnitSuffix = (row) => {
            const select = row.querySelector('.js-ingredient-select');
            const suffix = row.querySelector('.js-unit-suffix');
            if (!select || !suffix) return;
            const selectedOption = select.options[select.selectedIndex];
            suffix.textContent = selectedOption?.dataset?.unit || 'satuan';
        };

        const syncRows = () => {
            const rows = container.querySelectorAll('.order-item-row');
            rows.forEach((row) => {
                const btn = row.querySelector('.remove-item-btn');
                if (btn) btn.disabled = rows.length <= 1;
                syncUnitSuffix(row);
            });
        };

        addBtn.addEventListener('click', () => {
            if (addBtn.disabled) return;
            const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex++));
            container.insertAdjacentHTML('beforeend', html);
            syncRows();
        });

        container.addEventListener('change', (event) => {
            if (event.target.classList.contains('js-ingredient-select')) {
                syncUnitSuffix(event.target.closest('.order-item-row'));
            }
        });

        container.addEventListener('click', (event) => {
            if (event.target.classList.contains('remove-item-btn')) {
                const rows = container.querySelectorAll('.order-item-row');
                if (rows.length > 1) {
                    event.target.closest('.order-item-row').remove();
                    syncRows();
                }
            }
        });

        syncRows();
    })();
</script>
