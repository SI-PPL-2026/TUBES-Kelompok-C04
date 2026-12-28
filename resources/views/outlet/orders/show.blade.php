@extends('layouts.app')

@section('title', 'Detail Pesanan ' . $outletOrder->order_number)
@section('breadcrumb', 'Dashboard Outlet / Detail Pesanan')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">PORTAL OUTLET</span>
            <h1>{{ $outletOrder->order_number }}</h1>
            <p>Status dan rincian permintaan bahan baku untuk {{ $outletOrder->outlet_name }}.</p>
        </div>
        <a class="button button-secondary" href="{{ route('outlet.dashboard') }}">← <span>Kembali</span></a>
    </div>

    <section class="panel order-detail-card">
        <div class="order-detail-grid">
            <div class="order-meta-item">
                <span class="order-meta-label">OUTLET</span>
                <span class="order-meta-value">{{ $outletOrder->outlet_name }}</span>
            </div>
            <div class="order-meta-item">
                <span class="order-meta-label">TANGGAL PESAN</span>
                <span class="order-meta-value">{{ $outletOrder->created_at->translatedFormat('d F Y, H:i') }}</span>
            </div>
            <div class="order-meta-item">
                <span class="order-meta-label">STATUS</span>
                <div><span class="status-badge {{ $outletOrder->status_badge_class }}">{{ $outletOrder->status_label }}</span></div>
            </div>
            <div class="order-meta-item">
                <span class="order-meta-label">DIPROSES OLEH</span>
                <span class="order-meta-value">{{ $outletOrder->processor?->name ?? '—' }}</span>
            </div>
        </div>

        <div class="order-notes-box">
            <span class="order-meta-label">CATATAN OUTLET</span>
            <span class="order-meta-value">{{ $outletOrder->notes ?: '—' }}</span>
        </div>

        @if ($outletOrder->decision_notes)
            <div class="order-notes-box">
                <span class="order-meta-label">CATATAN PURCHASING</span>
                <span class="order-meta-value">{{ $outletOrder->decision_notes }}</span>
            </div>
        @endif
    </section>

    <section class="panel table-panel">
        <div class="panel-heading panel-heading-padded">
            <div>
                <h2>Bahan Baku yang Diminta</h2>
                <p>Daftar bahan dan jumlah pada pesanan ini.</p>
            </div>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Bahan Baku</th>
                        <th>Jumlah Diminta</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($outletOrder->items as $item)
                        <tr>
                            <td><span class="code-pill">{{ $item->ingredient?->code ?? '—' }}</span></td>
                            <td><strong>{{ $item->ingredient?->name ?? '—' }}</strong></td>
                            <td><strong>{{ number_format((float) $item->quantity, 2, ',', '.') }}</strong> <span class="unit-muted">{{ $item->ingredient?->unit }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
