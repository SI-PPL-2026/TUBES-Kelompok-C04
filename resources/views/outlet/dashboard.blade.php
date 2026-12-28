@extends('layouts.app')

@section('title', 'Dashboard Outlet')
@section('breadcrumb', 'Dashboard Outlet')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">PORTAL OUTLET</span>
            <h1>{{ $user->outlet_name ?: 'Dashboard Outlet' }}</h1>
            <p>Selamat datang, {{ $user->name }}. Ajukan dan pantau pesanan bahan baku outlet Anda ke tim Purchasing.</p>
        </div>
        <a class="button button-primary" href="{{ route('outlet.orders.create') }}"><span class="button-plus">＋</span> Buat pesanan bahan</a>
    </div>

    <section class="stats-grid stock-stats-grid" aria-label="Ringkasan pesanan outlet">
        <article class="stat-card">
            <div class="stat-icon icon-amber">◫</div>
            <span class="stat-label">Menunggu ACC</span>
            <div class="stat-value">{{ number_format($pendingCount) }} <span>pesanan</span></div>
            <div class="stat-foot"><span class="stat-foot-dot amber"></span>Menunggu tinjauan Purchasing</div>
        </article>
        <article class="stat-card">
            <div class="stat-icon icon-lilac">→</div>
            <span class="stat-label">Dalam proses pengambilan</span>
            <div class="stat-value">{{ number_format($inProgressCount) }} <span>pesanan</span></div>
            <div class="stat-foot"><span class="stat-foot-dot purple"></span>Siap diambil di kantor / gudang</div>
        </article>
        <article class="stat-card">
            <div class="stat-icon icon-mint">✓</div>
            <span class="stat-label">Sudah diambil</span>
            <div class="stat-value">{{ number_format($completedCount) }} <span>pesanan</span></div>
            <div class="stat-foot"><span class="stat-foot-dot green"></span>Pesanan selesai</div>
        </article>
    </section>

    <section class="panel table-panel">
        <div class="panel-heading panel-heading-padded">
            <div>
                <h2>Riwayat Pesanan {{ $user->outlet_name ?: 'Outlet' }}</h2>
                <p>Status permintaan bahan baku yang dikirim ke tim Purchasing.</p>
            </div>
        </div>

        @if ($orders->isEmpty())
            <div class="empty-state">
                <div class="empty-icon">◫</div>
                <strong>Portal Outlet siap digunakan</strong>
                <p>Belum ada pesanan bahan baku yang diajukan. Klik tombol di bawah untuk membuat pesanan pertama ke tim Purchasing.</p>
                <a class="button button-secondary button-small" href="{{ route('outlet.orders.create') }}">Buat pesanan bahan</a>
            </div>
        @else
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No. Pesanan</th>
                            <th>Tanggal</th>
                            <th>Jumlah Item</th>
                            <th>Status</th>
                            <th class="action-column">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td><span class="code-pill">{{ $order->order_number }}</span></td>
                                <td>{{ $order->created_at->translatedFormat('d M Y, H:i') }}</td>
                                <td>{{ $order->items->count() }} item</td>
                                <td><span class="status-badge {{ $order->status_badge_class }}">{{ $order->status_label }}</span></td>
                                <td class="action-column">
                                    <a class="edit-link" href="{{ route('outlet.orders.show', $order) }}">Detail <span>↗</span></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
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