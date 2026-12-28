@extends('layouts.app')

@section('title', 'Riwayat Request Stok')
@section('breadcrumb', 'Outlet / Riwayat request stok')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">PORTAL OUTLET</span>
            <h1>Riwayat Request Stok</h1>
            <p>Pantau daftar permintaan bahan baku yang diajukan oleh {{ $user->outlet_name ?: $user->name }}.</p>
        </div>
        <a class="button button-primary" href="{{ route('outlet.requests.create') }}">
            <span class="button-plus">＋</span> Buat request stok
        </a>
    </div>

    <section class="panel table-panel">
        <div class="table-toolbar">
            <form class="filter-bar" method="GET" action="{{ route('outlet.requests.index') }}">
                <div class="search-form">
                    <span class="search-icon" aria-hidden="true">⌕</span>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nomor request, bahan baku, atau catatan..."
                        aria-label="Cari request stok"
                    >
                    @if ($search !== '')
                        <a class="clear-search" href="{{ route('outlet.requests.index', array_filter(['status' => $status])) }}" aria-label="Hapus pencarian">×</a>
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
                    <a class="subtle-link" href="{{ route('outlet.requests.index') }}">Reset</a>
                @endif
            </form>
            <span class="result-caption">{{ number_format($requests->total()) }} request ditemukan</span>
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No. Request</th>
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
                            <td><span class="category-pill">{{ $item->statusLabel() }}</span></td>
                            <td class="address-cell">{{ $item->notes ?: '—' }}</td>
                            <td class="action-column">
                                <a class="edit-link" href="{{ route('outlet.requests.show', $item) }}">Detail <span>↗</span></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="table-empty">
                                    <span class="empty-icon">▤</span>
                                    <strong>{{ ($search !== '' || $status !== '') ? 'Request tidak ditemukan' : 'Belum ada request stok' }}</strong>
                                    <p>
                                        {{ ($search !== '' || $status !== '') ? 'Coba ubah kata kunci atau filter status.' : 'Ajukan permintaan bahan baku ketika stok di outlet habis atau menipis.' }}
                                    </p>
                                    @if ($search === '' && $status === '')
                                        <a class="button button-secondary button-small" href="{{ route('outlet.requests.create') }}">Buat request stok</a>
                                    @endif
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
