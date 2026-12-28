@extends('layouts.app')

@section('title', 'Daftar Pesanan Outlet')
@section('breadcrumb', 'Daftar Pesanan Outlet')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">PESANAN OUTLET</span>
            <h1>Daftar Pesanan Outlet</h1>
            <p>Tinjau permintaan bahan baku dari masing-masing outlet, lakukan ACC/Tolak, dan konfirmasi pengambilan.</p>
        </div>
    </div>

    <section class="summary-banner">
        <div>
            <span class="summary-label">MENUNGGU ACC</span>
            <strong>{{ number_format($pendingCount) }} <small>pesanan</small></strong>
        </div>
        <div class="summary-divider"></div>
        <div class="summary-message">
            <span class="summary-check">◫</span>
            <span>{{ number_format($inProgressCount) }} dalam proses pengambilan · {{ number_format($completedCount) }} sudah diambil<br><small>Stok gudang otomatis berkurang setelah Anda menekan tombol konfirmasi pengambilan.</small></span>
        </div>
        <div class="summary-decoration">◫</div>
    </section>

    <section class="panel table-panel">
        <div class="table-toolbar">
            <form class="filter-bar" method="GET" action="{{ route('outlet-orders.index') }}">
                <div class="search-form">
                    <span class="search-icon" aria-hidden="true">⌕</span>
                    <input type="search" name="search" value="{{ $search }}" placeholder="Cari nomor pesanan, outlet, atau pemohon..." aria-label="Cari pesanan outlet">
                    @if ($search !== '')
                        <a class="clear-search" href="{{ route('outlet-orders.index', $status !== '' ? ['status' => $status] : []) }}" aria-label="Hapus pencarian">×</a>
                    @endif
                    <button class="search-submit" type="submit">Cari</button>
                </div>
                <select class="filter-select" name="status" aria-label="Filter status pesanan" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\OutletOrder::statuses() as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
            <span class="result-caption">{{ number_format($orders->total()) }} pesanan ditemukan</span>
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Outlet</th>
                        <th>Pemohon</th>
                        <th>Tanggal</th>
                        <th>Jumlah Item</th>
                        <th>Status</th>
                        <th class="action-column">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td><span class="code-pill">{{ $order->order_number }}</span></td>
                            <td><strong>{{ $order->outlet_name }}</strong></td>
                            <td>{{ $order->user?->name ?? '—' }}</td>
                            <td>{{ $order->created_at->translatedFormat('d M Y, H:i') }}</td>
                            <td>{{ $order->items->count() }} item</td>
                            <td><span class="status-badge {{ $order->status_badge_class }}">{{ $order->status_label }}</span></td>
                            <td class="action-column">
                                <a class="edit-link" href="{{ route('outlet-orders.show', $order) }}">Detail <span>↗</span></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="table-empty">
                                    <span class="empty-icon">◫</span>
                                    <strong>{{ $search !== '' || $status !== '' ? 'Pesanan tidak ditemukan' : 'Belum ada pesanan outlet' }}</strong>
                                    <p>{{ $search !== '' || $status !== '' ? 'Coba kata kunci atau filter status lain.' : 'Pesanan bahan baku yang diajukan oleh outlet akan muncul di halaman ini.' }}</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div class="pagination-wrap">{{ $orders->links() }}</div>
        @endif
    </section>
@endsection
