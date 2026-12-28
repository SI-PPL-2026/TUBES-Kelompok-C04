@extends('layouts.app')

@section('title', 'Request Stok Outlet')
@section('breadcrumb', 'Purchasing / Request outlet')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">PERSETUJUAN PURCHASING</span>
            <h1>Request Stok Outlet</h1>
            <p>Tinjau, setujui (ACC), atau tolak permintaan bahan baku dari seluruh outlet.</p>
        </div>
    </div>

    <section class="panel table-panel">
        <div class="table-toolbar">
            <form class="filter-bar" method="GET" action="{{ route('stock-requests.index') }}">
                <div class="search-form">
                    <span class="search-icon" aria-hidden="true">⌕</span>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nomor request, outlet, atau bahan baku..."
                        aria-label="Cari request stok outlet"
                    >
                    @if ($search !== '')
                        <a class="clear-search" href="{{ route('stock-requests.index', array_filter(['status' => $status])) }}" aria-label="Hapus pencarian">×</a>
                    @endif
                </div>

                <select name="status" class="filter-select" aria-label="Filter status request">
                    <option value="">Semua status</option>
                    @foreach ($statusLabels as $key => $label)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                    @endforeach
                </select>

                <button class="search-submit" type="submit">Filter</button>

                @if ($search !== '' || $status !== '')
                    <a class="subtle-link" href="{{ route('stock-requests.index') }}">Reset</a>
                @endif
            </form>

            <span class="result-caption">{{ number_format($requests->total()) }} request ditemukan</span>
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No. Request</th>
                        <th>Outlet</th>
                        <th>Tanggal</th>
                        <th>Item Bahan Baku</th>
                        <th>Status</th>
                        <th>Catatan</th>
                        <th class="action-column">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($requests as $item)
                        <tr>
                            <td><span class="code-pill">{{ $item->request_number }}</span></td>
                            <td>
                                <strong>{{ $item->outlet_name }}</strong>
                                <div><small>{{ $item->user?->name ?? '—' }}</small></div>
                            </td>
                            <td>{{ optional($item->request_date)->translatedFormat('d M Y') ?? '—' }}</td>
                            <td>
                                <strong>{{ $item->items_count }} jenis bahan</strong>
                                <div>
                                    <small>
                                        {{ $item->items->take(2)->map(fn ($i) => ($i->ingredient?->name ?? 'Bahan') . ' (' . number_format((float) $i->quantity, 2, ',', '.') . ')')->implode(', ') }}
                                        @if ($item->items_count > 2)
                                            , +{{ $item->items_count - 2 }} lainnya
                                        @endif
                                    </small>
                                </div>
                            </td>
                            <td>
                                <span class="status-badge status-badge-request-{{ $item->status }}">
                                    {{ $item->statusLabel() }}
                                </span>
                            </td>
                            <td class="address-cell">{{ $item->notes ?: '—' }}</td>
                            <td class="action-column">
                                <a class="edit-link" href="{{ route('stock-requests.show', $item) }}">Tinjau <span>↗</span></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="table-empty">
                                    <span class="empty-icon">▤</span>
                                    <strong>{{ ($search !== '' || $status !== '') ? 'Request tidak ditemukan' : 'Belum ada request stok outlet' }}</strong>
                                    <p>
                                        {{ ($search !== '' || $status !== '') ? 'Coba ubah kata kunci atau filter status.' : 'Permintaan bahan baku yang diajukan oleh outlet akan muncul di sini.' }}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($requests->hasPages())
            <div class="pagination-wrap">{{ $requests->links() }}</div>
        @endif
    </section>
@endsection