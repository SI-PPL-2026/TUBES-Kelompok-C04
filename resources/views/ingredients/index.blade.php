@extends('layouts.app')

@section('title', 'Bahan Baku Masuk')
@section('breadcrumb', 'Bahan Baku Masuk')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">DATA &amp; PENCATATAN BAHAN</span>
            <h1>Bahan Baku Masuk</h1>
            <p>Catat bahan baku dari supplier beserta jumlah masuk dan batas minimum stok. Catatan otomatis tampil di Dashboard.</p>
        </div>
        <a class="button button-primary" href="{{ route('ingredients.create') }}"><span class="button-plus">＋</span> Catat bahan masuk</a>
    </div>

    <section class="summary-banner ingredient-summary">
        <div>
            <span class="summary-label">TOTAL BAHAN BAKU</span>
            <strong>{{ number_format($ingredients->total()) }} <small>jenis</small></strong>
        </div>
        <div class="summary-divider"></div>
        <div class="summary-message">
            <span class="summary-check">✓</span>
            <span>{{ number_format($lowStockCount) }} bahan di bawah batas minimum<br><small>Setiap pencatatan bahan masuk otomatis memperbarui stok dan catatan di Dashboard.</small></span>
        </div>
        <div class="summary-decoration">▤</div>
    </section>

    <section class="panel table-panel">
        <div class="table-toolbar">
            <form class="search-form" method="GET" action="{{ route('ingredients.index') }}">
                <span class="search-icon" aria-hidden="true">⌕</span>
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama, kode, kategori, atau supplier..." aria-label="Cari bahan baku masuk">
                @if ($search !== '')
                    <a class="clear-search" href="{{ route('ingredients.index') }}" aria-label="Hapus pencarian">×</a>
                @endif
                <button class="search-submit" type="submit">Cari</button>
            </form>
            <span class="result-caption">{{ number_format($ingredients->total()) }} bahan terdaftar</span>
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Bahan Baku</th>
                        <th>Supplier</th>
                        <th>Kategori</th>
                        <th>Stok Saat Ini</th>
                        <th>Batas Minimum</th>
                        <th>Status</th>
                        <th class="action-column">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ingredients as $ingredient)
                        @php($status = $ingredient->stockStatus())
                        <tr>
                            <td><span class="code-pill">{{ $ingredient->code }}</span></td>
                            <td>
                                <div class="ingredient-name">
                                    <span class="ingredient-symbol">{{ strtoupper(substr($ingredient->name, 0, 1)) }}</span>
                                    <span><strong>{{ $ingredient->name }}</strong>@if ($ingredient->description)<small>{{ $ingredient->description }}</small>@endif</span>
                                </div>
                            </td>
                            <td>{{ $ingredient->supplier?->name ?? '—' }}</td>
                            <td><span class="category-pill">{{ $ingredient->category }}</span></td>
                            <td><span class="stock-value stock-value-{{ $status }}">{{ number_format((float) $ingredient->current_stock, 2, ',', '.') }}</span> <span class="unit-muted">{{ $ingredient->unit }}</span></td>
                            <td><strong class="minimum-value">{{ number_format((float) $ingredient->minimum_stock, 2, ',', '.') }}</strong> <span class="unit-muted">{{ $ingredient->unit }}</span></td>
                            <td><span class="status-badge status-badge-{{ $status }}">{{ $ingredient->stockStatusLabel() }}</span></td>
                            <td class="action-column">
                                <div class="action-links">
                                    <a class="edit-link" href="{{ route('ingredients.edit', $ingredient) }}">Ubah / Restock <span>↗</span></a>
                                    <form class="inline-delete-form" method="POST" action="{{ route('ingredients.destroy', $ingredient) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from('Hapus bahan baku ' . $ingredient->name . '?') }})">
                                        @csrf
                                        @method('DELETE')
                                        <button class="delete-link" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="table-empty">
                                    <span class="empty-icon">▤</span>
                                    <strong>{{ $search !== '' ? 'Bahan baku tidak ditemukan' : 'Belum ada data bahan baku masuk' }}</strong>
                                    <p>{{ $search !== '' ? 'Coba kata kunci yang berbeda.' : 'Catat bahan baku pertama beserta supplier dan batas minimumnya.' }}</p>
                                    @if ($search === '')
                                        <a class="button button-secondary button-small" href="{{ route('ingredients.create') }}">Catat bahan masuk</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($ingredients->hasPages())
            <div class="pagination-wrap">{{ $ingredients->links() }}</div>
        @endif
    </section>
@endsection
