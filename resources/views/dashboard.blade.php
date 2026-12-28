@extends('layouts.app')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">RINGKASAN PURCHASING</span>
            <h1>Dashboard</h1>
            <p>Selamat datang, {{ auth()->user()->name }}. Pantau pesanan outlet, stok gudang, bahan masuk, dan bahan keluar di satu tempat.</p>
        </div>
        <a class="button button-primary" href="{{ route('ingredients.create') }}"><span class="button-plus">＋</span> Catat bahan baku masuk</a>
    </div>

    <section class="stats-grid stats-grid-4" aria-label="Ringkasan data">
        <article class="stat-card">
            <div class="stat-icon icon-lilac">▤</div>
            <span class="stat-label">Total bahan baku</span>
            <div class="stat-value">{{ number_format($ingredientCount) }} <span>item</span></div>
            <div class="stat-foot"><span class="stat-foot-dot purple"></span>Tercatat di Bahan Baku Masuk</div>
        </article>
        <article class="stat-card">
            <div class="stat-icon icon-amber">◫</div>
            <span class="stat-label">Pesanan outlet</span>
            <div class="stat-value">{{ number_format($pendingOutletOrdersCount) }} <span>menunggu</span></div>
            <div class="stat-foot"><span class="stat-foot-dot amber"></span>{{ number_format($inProgressOutletOrdersCount) }} dalam proses pengambilan</div>
        </article>
        <article class="stat-card">
            <div class="stat-icon icon-mint">♧</div>
            <span class="stat-label">Supplier terdaftar</span>
            <div class="stat-value">{{ number_format($supplierCount) }} <span>mitra</span></div>
            <div class="stat-foot"><span class="stat-foot-dot green"></span>Pemasok bahan baku aktif</div>
        </article>
        <article class="stat-card stat-card-highlight">
            <div class="highlight-top">
                <span class="stat-icon icon-white">✳</span>
                <span class="live-pill"><i></i> {{ $lowStockCount > 0 ? number_format($lowStockCount) . ' PERLU RESTOCK' : 'STOK AMAN' }}</span>
            </div>
            <span class="stat-label">Stok di bawah minimum</span>
            <div class="highlight-copy">
                {{ $lowStockCount > 0 ? number_format($lowStockCount) . ' bahan di bawah minimum' : 'Semua bahan memenuhi' }}<br>
                {{ $outOfStockCount > 0 ? number_format($outOfStockCount) . ' bahan stok habis.' : 'batas minimum stok.' }}
            </div>
            <a href="#stok-gudang" class="text-link">Lihat pantauan stok <span>↓</span></a>
        </article>
    </section>

    <section class="panel table-panel dashboard-section">
        <div class="panel-heading panel-heading-padded">
            <div>
                <h2>Pesanan Outlet Terbaru</h2>
                <p>Permintaan bahan baku terbaru dari masing-masing outlet.</p>
            </div>
            <a class="subtle-link" href="{{ route('outlet-orders.index') }}">Lihat semua <span>→</span></a>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Outlet</th>
                        <th>Tanggal</th>
                        <th>Jumlah Item</th>
                        <th>Status</th>
                        <th class="action-column">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentOutletOrders as $order)
                        <tr>
                            <td><span class="code-pill">{{ $order->order_number }}</span></td>
                            <td><strong>{{ $order->outlet_name }}</strong></td>
                            <td>{{ $order->created_at->translatedFormat('d M Y, H:i') }}</td>
                            <td>{{ $order->items->count() }} item</td>
                            <td><span class="status-badge {{ $order->status_badge_class }}">{{ $order->status_label }}</span></td>
                            <td class="action-column">
                                <a class="edit-link" href="{{ route('outlet-orders.show', $order) }}">Detail <span>↗</span></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="table-empty table-empty-compact">
                                    <span class="empty-icon">◫</span>
                                    <strong>Belum ada pesanan dari outlet</strong>
                                    <p>Pesanan yang diajukan outlet akan otomatis muncul di sini.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel table-panel dashboard-section" id="stok-gudang">
        <div class="panel-heading panel-heading-padded">
            <div>
                <h2>Pantauan Stok Gudang &amp; Batas Minimum</h2>
                <p>Batas minimum diatur saat mencatat bahan pada menu Bahan Baku Masuk.</p>
            </div>
            <a class="subtle-link" href="{{ route('ingredients.index') }}">Kelola bahan masuk <span>→</span></a>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Bahan Baku</th>
                        <th>Supplier</th>
                        <th>Stok Saat Ini</th>
                        <th>Batas Minimum</th>
                        <th>Status</th>
                        <th class="action-column">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stockSummary as $ingredient)
                        @php($status = $ingredient->stockStatus())
                        <tr>
                            <td><span class="code-pill">{{ $ingredient->code }}</span></td>
                            <td>
                                <div class="ingredient-name">
                                    <span class="ingredient-symbol">{{ strtoupper(substr($ingredient->name, 0, 1)) }}</span>
                                    <span><strong>{{ $ingredient->name }}</strong><small>{{ $ingredient->category }}</small></span>
                                </div>
                            </td>
                            <td>{{ $ingredient->supplier?->name ?? '—' }}</td>
                            <td><span class="stock-value stock-value-{{ $status }}">{{ number_format((float) $ingredient->current_stock, 2, ',', '.') }}</span> <span class="unit-muted">{{ $ingredient->unit }}</span></td>
                            <td>{{ number_format((float) $ingredient->minimum_stock, 2, ',', '.') }} <span class="unit-muted">{{ $ingredient->unit }}</span></td>
                            <td><span class="status-badge status-badge-{{ $status }}">{{ $ingredient->stockStatusLabel() }}</span></td>
                            <td class="action-column">
                                <a class="edit-link" href="{{ route('ingredients.edit', $ingredient) }}">Catat masuk <span>↗</span></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="table-empty table-empty-compact">
                                    <span class="empty-icon">▤</span>
                                    <strong>Belum ada data bahan baku</strong>
                                    <p>Catat bahan baku masuk pertama untuk mulai memantau stok gudang.</p>
                                    <a class="button button-secondary button-small" href="{{ route('ingredients.create') }}">Catat bahan baku masuk</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="dashboard-grid dashboard-grid-equal">
        <article class="panel table-panel">
            <div class="panel-heading panel-heading-padded">
                <div>
                    <h2>Catatan Bahan Masuk</h2>
                    <p>Otomatis terisi saat mencatat di Bahan Baku Masuk.</p>
                </div>
                <a class="subtle-link" href="{{ route('ingredients.create') }}">Tambah <span>＋</span></a>
            </div>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Bahan Baku</th>
                            <th>Supplier</th>
                            <th class="action-column">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentStockIns as $stockIn)
                            <tr>
                                <td>{{ $stockIn->received_date->translatedFormat('d M Y') }}</td>
                                <td><strong>{{ $stockIn->ingredient?->name ?? '—' }}</strong></td>
                                <td>{{ $stockIn->supplier?->name ?? '—' }}</td>
                                <td class="action-column"><span class="flow-in">+{{ number_format((float) $stockIn->quantity, 2, ',', '.') }} {{ $stockIn->ingredient?->unit }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <div class="table-empty table-empty-compact">
                                        <span class="empty-icon">↓</span>
                                        <strong>Belum ada catatan bahan masuk</strong>
                                        <p>Catatan akan terisi otomatis setelah pencatatan di menu Bahan Baku Masuk.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        <article class="panel table-panel">
            <div class="panel-heading panel-heading-padded">
                <div>
                    <h2>Catatan Bahan Keluar</h2>
                    <p>Otomatis tercatat saat outlet mengambil bahan yang di-ACC.</p>
                </div>
            </div>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Bahan Baku</th>
                            <th>Outlet</th>
                            <th class="action-column">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentStockOuts as $stockOut)
                            <tr>
                                <td>{{ $stockOut->issued_date->translatedFormat('d M Y') }}</td>
                                <td>
                                    <strong>{{ $stockOut->ingredient?->name ?? '—' }}</strong>
                                    @if ($stockOut->notes)<br><small class="unit-muted">{{ $stockOut->notes }}</small>@endif
                                </td>
                                <td>{{ $stockOut->outlet_name ?: '—' }}</td>
                                <td class="action-column"><span class="flow-out">-{{ number_format((float) $stockOut->quantity, 2, ',', '.') }} {{ $stockOut->ingredient?->unit }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <div class="table-empty table-empty-compact">
                                        <span class="empty-icon">↑</span>
                                        <strong>Belum ada catatan bahan keluar</strong>
                                        <p>Catatan akan terisi otomatis setelah pengambilan pesanan outlet dikonfirmasi.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </section>
@endsection
