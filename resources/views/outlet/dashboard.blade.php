@extends('layouts.app')

@section('title', 'Dashboard Outlet')
@section('breadcrumb', 'Dashboard Outlet')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">PORTAL OUTLET</span>
            <h1>{{ $user->outlet_name ?: 'Dashboard Outlet' }}</h1>
            <p>Selamat datang, {{ $user->name }}. Pantau ringkasan dan status permintaan stok bahan baku outlet Anda.</p>
        </div>
        <div class="heading-actions">
            @if ($createRequestUrl)
                <a class="button button-primary" href="{{ $createRequestUrl }}">
                    <span class="button-plus">＋</span> <span>Ajukan request stok</span>
                </a>
            @else
                <button
                    class="button button-primary"
                    type="button"
                    data-shortcut-info-trigger
                    aria-controls="shortcut-request-notice"
                    aria-expanded="false"
                >
                    <span class="button-plus">＋</span> <span>Ajukan request stok</span>
                </button>
            @endif
        </div>
    </div>

    @if (! $createRequestUrl)
        <div class="outlet-shortcut-notice" id="shortcut-request-notice" hidden role="status">
            <span class="summary-check">i</span>
            <div>
                <strong>Tombol pintas pengajuan baru siap terhubung</strong>
                <p>Halaman formulir pengajuan request stok bahan baku akan aktif setelah PBI#3 selesai diintegrasikan.</p>
            </div>
        </div>
    @endif

    <section class="stats-grid outlet-stats-grid" aria-label="Ringkasan status request stok outlet">
        <a
            class="stat-card stat-card-link {{ $status === 'pending' ? 'stat-card-active' : '' }}"
            href="{{ route('outlet.dashboard', array_filter(['status' => $status === 'pending' ? null : 'pending', 'search' => $search])) }}"
        >
            <div class="stat-icon icon-amber">◷</div>
            <span class="stat-label">Menunggu ACC</span>
            <div class="stat-value">{{ number_format($pendingCount) }} <span>request</span></div>
            <div class="stat-foot"><span class="stat-foot-dot amber"></span>Menunggu tinjauan Purchasing</div>
        </a>

        <a
            class="stat-card stat-card-link {{ $status === 'approved' ? 'stat-card-active' : '' }}"
            href="{{ route('outlet.dashboard', array_filter(['status' => $status === 'approved' ? null : 'approved', 'search' => $search])) }}"
        >
            <div class="stat-icon icon-sky">✓</div>
            <span class="stat-label">Disetujui / Siap Diambil</span>
            <div class="stat-value">{{ number_format($approvedCount) }} <span>request</span></div>
            <div class="stat-foot"><span class="stat-foot-dot sky"></span>Siap diambil di gudang</div>
        </a>

        <a
            class="stat-card stat-card-link {{ $status === 'completed' ? 'stat-card-active' : '' }}"
            href="{{ route('outlet.dashboard', array_filter(['status' => $status === 'completed' ? null : 'completed', 'search' => $search])) }}"
        >
            <div class="stat-icon icon-mint">✔</div>
            <span class="stat-label">Sudah Diambil / Selesai</span>
            <div class="stat-value">{{ number_format($completedCount) }} <span>request</span></div>
            <div class="stat-foot"><span class="stat-foot-dot green"></span>Selesai diterima outlet</div>
        </a>

        <a
            class="stat-card stat-card-link {{ $status === 'rejected' ? 'stat-card-active' : '' }}"
            href="{{ route('outlet.dashboard', array_filter(['status' => $status === 'rejected' ? null : 'rejected', 'search' => $search])) }}"
        >
            <div class="stat-icon icon-rose">✕</div>
            <span class="stat-label">Ditolak</span>
            <div class="stat-value">{{ number_format($rejectedCount) }} <span>request</span></div>
            <div class="stat-foot"><span class="stat-foot-dot rose"></span>Perlu penyesuaian / pengajuan ulang</div>
        </a>
    </section>

    <section class="summary-banner {{ $approvedCount > 0 ? 'summary-banner-ready' : ($pendingCount > 0 ? 'summary-banner-warning' : '') }}">
        <div>
            <span class="summary-label">TOTAL REQUEST {{ strtoupper($user->outlet_name ?: 'OUTLET') }}</span>
            <strong>{{ number_format($totalRequests) }} <small>permintaan</small></strong>
        </div>
        <div class="summary-divider"></div>
        <div class="summary-message">
            <span class="summary-check {{ $approvedCount > 0 ? 'summary-check-ready' : ($pendingCount > 0 ? 'summary-check-warning' : '') }}">
                {{ $approvedCount > 0 ? '✓' : ($pendingCount > 0 ? '!' : '⌂') }}
            </span>
            @if ($approvedCount > 0)
                <span>
                    {{ number_format($approvedCount) }} permintaan sudah disetujui dan siap diambil di gudang<br>
                    <small>Koordinasikan pengambilan bahan baku dengan tim Purchasing agar tercatat selesai.</small>
                </span>
            @elseif ($pendingCount > 0)
                <span>
                    {{ number_format($pendingCount) }} permintaan sedang menunggu persetujuan Purchasing<br>
                    <small>Status akan diperbarui otomatis setelah tim Purchasing melakukan ACC atau Tolak.</small>
                </span>
            @else
                <span>
                    Portal pemantauan {{ $user->outlet_name ?: 'Outlet' }} aktif<br>
                    <small>Masuk sebagai {{ $user->email }}. Semua status permintaan stok outlet Anda tampil di bawah ini.</small>
                </span>
            @endif
        </div>
        <div class="summary-decoration">◫</div>
    </section>

    <section class="panel table-panel">
        <div class="outlet-status-tabs" role="tablist" aria-label="Filter status request">
            <a
                class="status-tab {{ $status === '' ? 'active' : '' }}"
                href="{{ route('outlet.dashboard', array_filter(['search' => $search])) }}"
            >
                Semua <span>{{ number_format($totalRequests) }}</span>
            </a>
            <a
                class="status-tab {{ $status === 'pending' ? 'active' : '' }}"
                href="{{ route('outlet.dashboard', array_filter(['status' => 'pending', 'search' => $search])) }}"
            >
                Menunggu ACC <span>{{ number_format($pendingCount) }}</span>
            </a>
            <a
                class="status-tab {{ $status === 'approved' ? 'active' : '' }}"
                href="{{ route('outlet.dashboard', array_filter(['status' => 'approved', 'search' => $search])) }}"
            >
                Disetujui / Siap Diambil <span>{{ number_format($approvedCount) }}</span>
            </a>
            <a
                class="status-tab {{ $status === 'completed' ? 'active' : '' }}"
                href="{{ route('outlet.dashboard', array_filter(['status' => 'completed', 'search' => $search])) }}"
            >
                Sudah Diambil / Selesai <span>{{ number_format($completedCount) }}</span>
            </a>
            <a
                class="status-tab {{ $status === 'rejected' ? 'active' : '' }}"
                href="{{ route('outlet.dashboard', array_filter(['status' => 'rejected', 'search' => $search])) }}"
            >
                Ditolak <span>{{ number_format($rejectedCount) }}</span>
            </a>
        </div>

        <div class="table-toolbar">
            <form class="filter-bar" method="GET" action="{{ route('outlet.dashboard') }}">
                @if ($status !== '')
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <div class="search-form">
                    <span class="search-icon" aria-hidden="true">⌕</span>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari nomor request, nama bahan, atau catatan..."
                        aria-label="Cari request stok outlet"
                    >
                    @if ($search !== '')
                        <a class="clear-search" href="{{ route('outlet.dashboard', array_filter(['status' => $status])) }}" aria-label="Hapus pencarian">×</a>
                    @endif
                </div>
                <button class="search-submit" type="submit">Cari</button>
                @if ($search !== '' || $status !== '')
                    <a class="subtle-link" href="{{ route('outlet.dashboard') }}">Reset</a>
                @endif
            </form>

            <span class="result-caption">{{ number_format($requests->total()) }} permintaan ditampilkan</span>
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No. Request</th>
                        <th>Tanggal</th>
                        <th>Bahan Diminta</th>
                        <th>Status</th>
                        <th>Catatan / Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($requests as $stockRequest)
                        <tr>
                            <td><span class="code-pill">{{ $stockRequest->request_number }}</span></td>
                            <td>{{ optional($stockRequest->request_date)->translatedFormat('d M Y') ?? '—' }}</td>
                            <td>
                                @if ($stockRequest->items->isNotEmpty())
                                    <div class="request-items-preview">
                                        @foreach ($stockRequest->items->take(2) as $item)
                                            <span class="request-item-line">
                                                <strong>{{ $item->ingredient?->name ?? 'Bahan' }}</strong>
                                                <small>{{ number_format((float) $item->quantity, 2, ',', '.') }} {{ $item->ingredient?->unit ?? '' }}</small>
                                            </span>
                                        @endforeach
                                        @if ($stockRequest->items_count > 2)
                                            <span class="unit-muted">+{{ $stockRequest->items_count - 2 }} bahan lainnya</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="unit-muted">{{ $stockRequest->items_count }} item</span>
                                @endif
                            </td>
                            <td>
                                <span class="status-badge status-badge-request-{{ $stockRequest->status }}">
                                    {{ $stockRequest->statusLabel() }}
                                </span>
                            </td>
                            <td class="address-cell">
                                @if ($stockRequest->review_notes)
                                    <strong>Purchasing:</strong> {{ $stockRequest->review_notes }}
                                @elseif ($stockRequest->notes)
                                    {{ $stockRequest->notes }}
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="table-empty">
                                    <span class="empty-icon">◫</span>
                                    <strong>{{ ($search !== '' || $status !== '') ? 'Permintaan stok tidak ditemukan' : 'Belum ada permintaan stok' }}</strong>
                                    <p>
                                        @if ($search !== '' || $status !== '')
                                            Coba ubah filter status atau kata kunci pencarian untuk melihat permintaan lain milik {{ $user->outlet_name ?: 'outlet Anda' }}.
                                        @else
                                            Belum ada request stok yang diajukan untuk {{ $user->outlet_name ?: 'outlet Anda' }}. Gunakan tombol pintas di atas untuk mengajukan kebutuhan bahan baku baru.
                                        @endif
                                    </p>
                                    @if ($search !== '' || $status !== '')
                                        <a class="button button-secondary button-small" href="{{ route('outlet.dashboard') }}">Tampilkan semua</a>
                                    @elseif ($createRequestUrl)
                                        <a class="button button-secondary button-small" href="{{ $createRequestUrl }}">Ajukan request stok</a>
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

    @if (! $createRequestUrl)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const trigger = document.querySelector('[data-shortcut-info-trigger]');
                const notice = document.getElementById('shortcut-request-notice');

                if (!trigger || !notice) {
                    return;
                }

                trigger.addEventListener('click', function () {
                    const isHidden = notice.hasAttribute('hidden');
                    if (isHidden) {
                        notice.removeAttribute('hidden');
                        trigger.setAttribute('aria-expanded', 'true');
                    } else {
                        notice.setAttribute('hidden', '');
                        trigger.setAttribute('aria-expanded', 'false');
                    }
                });
            });
        </script>
    @endif
@endsection