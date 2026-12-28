<div class="form-grid">
    <div class="field-group">
        <label for="code">Kode bahan <span class="required-mark">*</span></label>
        <input id="code" name="code" value="{{ old('code', $ingredient->code ?? '') }}" placeholder="Contoh: BB-001" required maxlength="40" pattern="[A-Za-z0-9_-]+">
        @error('code')<span class="field-error">{{ $message }}</span>@enderror
    </div>

    <div class="field-group">
        <label for="name">Nama bahan baku <span class="required-mark">*</span></label>
        <input id="name" name="name" value="{{ old('name', $ingredient->name ?? '') }}" placeholder="Contoh: Susu UHT" required maxlength="160">
        @error('name')<span class="field-error">{{ $message }}</span>@enderror
    </div>

    <div class="field-group field-span-2">
        <label for="supplier_id">Supplier <span class="required-mark">*</span></label>
        <select id="supplier_id" name="supplier_id" required>
            <option value="">Pilih supplier terdaftar...</option>
            @foreach ($suppliers as $supplier)
                <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $ingredient->supplier_id ?? '') === (string) $supplier->id)>
                    {{ $supplier->name }}
                </option>
            @endforeach
        </select>
        @if ($suppliers->isEmpty())
            <small class="field-hint">Belum ada supplier terdaftar. <a href="{{ route('suppliers.create') }}">Tambahkan supplier terlebih dahulu</a>.</small>
        @endif
        @error('supplier_id')<span class="field-error">{{ $message }}</span>@enderror
    </div>

    <div class="field-group">
        <label for="category">Kategori <span class="required-mark">*</span></label>
        <input id="category" name="category" value="{{ old('category', $ingredient->category ?? '') }}" placeholder="Contoh: Minuman" required maxlength="100">
        @error('category')<span class="field-error">{{ $message }}</span>@enderror
    </div>

    <div class="field-group">
        <label for="unit">Satuan <span class="required-mark">*</span></label>
        <input id="unit" name="unit" value="{{ old('unit', $ingredient->unit ?? '') }}" placeholder="Contoh: liter, kg, pcs" required maxlength="30">
        @error('unit')<span class="field-error">{{ $message }}</span>@enderror
    </div>

    <div class="field-group">
        <label for="minimum_stock">Batas minimum stok <span class="required-mark">*</span></label>
        <div class="input-with-suffix">
            <input id="minimum_stock" name="minimum_stock" type="number" min="0" step="0.01" value="{{ old('minimum_stock', $ingredient->minimum_stock ?? '0.00') }}" placeholder="0" required>
            <span>{{ old('unit', $ingredient->unit ?? 'satuan') }}</span>
        </div>
        <small class="field-hint">Peringatan stok minimum akan muncul di Dashboard jika stok di bawah angka ini.</small>
        @error('minimum_stock')<span class="field-error">{{ $message }}</span>@enderror
    </div>

    @if ($isCreate ?? false)
        <div class="field-group">
            <label for="incoming_quantity">Jumlah bahan masuk <span class="required-mark">*</span></label>
            <input id="incoming_quantity" name="incoming_quantity" type="number" min="0" step="0.01" value="{{ old('incoming_quantity', '0') }}" placeholder="Contoh: 20" required>
            <small class="field-hint">Otomatis mengisi stok awal dan catatan Bahan Masuk di Dashboard.</small>
            @error('incoming_quantity')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field-group">
            <label for="received_date">Tanggal masuk <span class="required-mark">*</span></label>
            <input id="received_date" name="received_date" type="date" value="{{ old('received_date', now()->toDateString()) }}" required>
            @error('received_date')<span class="field-error">{{ $message }}</span>@enderror
        </div>
    @else
        <div class="field-group field-span-2 restock-box">
            <strong>Tambah Stok Masuk Baru (Opsional)</strong>
            <small class="field-hint">Isi kolom berikut apabila ada tambahan barang masuk dari supplier. Stok dan catatan Bahan Masuk di Dashboard akan bertambah otomatis.</small>
            <div class="form-grid" style="margin-top: 10px;">
                <div class="field-group">
                    <label for="incoming_quantity">Jumlah stok masuk tambahan</label>
                    <input id="incoming_quantity" name="incoming_quantity" type="number" min="0.01" step="0.01" value="{{ old('incoming_quantity') }}" placeholder="Kosongkan jika tidak menambah stok">
                    @error('incoming_quantity')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group">
                    <label for="received_date">Tanggal masuk</label>
                    <input id="received_date" name="received_date" type="date" value="{{ old('received_date', now()->toDateString()) }}">
                    @error('received_date')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field-group field-span-2">
                    <label for="incoming_notes">Catatan barang masuk (opsional)</label>
                    <input id="incoming_notes" name="incoming_notes" value="{{ old('incoming_notes') }}" placeholder="Contoh: Pengiriman mingguan dari supplier" maxlength="1000">
                    @error('incoming_notes')<span class="field-error">{{ $message }}</span>@enderror
                </div>
            </div>
        </div>
    @endif

    <div class="field-group field-span-2">
        <label for="description">Keterangan</label>
        <textarea id="description" name="description" rows="3" placeholder="Informasi tambahan (opsional)">{{ old('description', $ingredient->description ?? '') }}</textarea>
        @error('description')<span class="field-error">{{ $message }}</span>@enderror
    </div>
</div>
