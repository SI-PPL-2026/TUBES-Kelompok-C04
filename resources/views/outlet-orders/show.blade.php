@extends('layouts.app')

@section('title', 'Detail Pesanan ' . $outletOrder->order_number)
@section('breadcrumb', 'Daftar Pesanan Outlet / Detail')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">PESANAN OUTLET</span>
            <h1>{{ $outletOrder->order_number }}</h1>
            <p>Rincian permintaan bahan baku dari {{ $outletOrder->outlet_name }}.</p>
        </div>
        <div class="heading-actions">
            @if ($outletOrder->status === \App\Models\OutletOrder::STATUS_DALAM_PROSES_PENGAMBILAN)
                <form method="POST" action="{{ route('outlet-orders.pickup', $outletOrder) }}" onsubmit="return confirm('Konfirmasi bahwa bahan sudah diambil oleh outlet? Stok gudang akan langsung berkurang dan tercatat di Bahan Keluar.')">
                    @csrf
                    <button type="submit" class="button button-primary">✓ Bahan Sudah Diambil</button>
                </form>
            @endif
            <a class="button button-secondary" href="{{ route('outlet-orders.index') }}">← <span>Kembali</span></a>
        </div>
    </div>

    <section class="panel order-detail-card">
        <div class="order-detail-grid">
            <div class="order-meta-item">
                <span class="order-meta-label">OUTLET</span>
                <span class="order-meta-value">{{ $outletOrder->outlet_name }}</span>
            </div>
            <div class="order-meta-item">
                <span class="order-meta-label">PEMOHON</span>
                <span class="order-meta-value">{{ $outletOrder->user?->name ?? '—' }}</span>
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
            <div class="order-meta-item">
                <span class="order-meta-label">CATATAN OUTLET</span>
                <span class="order-meta-value">{{ $outletOrder->notes ?: '—' }}</span>
            </div>
        </div>

        @if ($outletOrder->decision_notes)
            <div class="order-notes-box">
                <span class="order-meta-label">CATATAN PURCHASING</span>
                <span class="order-meta-value">{{ $outletOrder->decision_notes }}</span>
            </div>
        @endif

        @if ($outletOrder->status === \App\Models\OutletOrder::STATUS_MENUNGGU_ACC)
            <div class="order-decision-bar">
                <div class="field-group">
                    <label for="decision_notes">Catatan keputusan Purchasing (opsional)</label>
                    <input id="decision_notes" type="text" placeholder="Contoh: Silakan diambil hari ini pukul 14.00" maxlength="1000">
                </div>
                <div class="order-decision-actions">
                    <form method="POST" action="{{ route('outlet-orders.approve', $outletOrder) }}" onsubmit="this.querySelector('[name=decision_notes]').value = document.getElementById('decision_notes').value; return confirm('Setujui pesanan ini? Status akan berubah menjadi Dalam Proses Pengambilan.');">
                        @csrf
                        <input type="hidden" name="decision_notes" value="">
                        <button type="submit" class="button button-primary">✓ ACC Pesanan</button>
                    </form>
                    <form method="POST" action="{{ route('outlet-orders.decline', $outletOrder) }}" onsubmit="this.querySelector('[name=decision_notes]').value = document.getElementById('decision_notes').value; return confirm('Tolak pesanan dari outlet ini?');">
                        @csrf
                        <input type="hidden" name="decision_notes" value="">
                        <button type="submit" class="button button-danger">× Tolak / Decline</button>
                    </form>
                </div>
            </div>
        @elseif ($outletOrder->status === \App\Models\OutletOrder::STATUS_DALAM_PROSES_PENGAMBILAN)
            <div class="order-notes-box">
                <span class="order-meta-label">TINDAK LANJUT</span>
                <span class="order-meta-value">Pesanan telah di-ACC pada {{ $outletOrder->approved_at?->translatedFormat('d F Y, H:i') }}. Tekan tombol <strong>Bahan Sudah Diambil</strong> di atas ketika staf outlet selesai mengambil bahan di gudang agar stok otomatis berkurang.</span>
            </div>
        @elseif ($outletOrder->status === \App\Models\OutletOrder::STATUS_SELESAI)
            <div class="order-notes-box">
                <span class="order-meta-label">SELESAI</span>
                <span class="order-meta-value">Bahan telah diambil pada {{ $outletOrder->picked_up_at?->translatedFormat('d F Y, H:i') }} dan otomatis tercatat pada Bahan Keluar di Dashboard.</span>
            </div>
        @endif
    </section>

    <section class="panel table-panel">
        <div class="panel-heading panel-heading-padded">
            <div>
                <h2>Bahan Baku yang Diminta</h2>
                <p>Daftar bahan dan jumlah yang diajukan oleh outlet pada pesanan ini.</p>
            </div>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Bahan Baku</th>
                        <th>Supplier</th>
                        <th>Jumlah Diminta</th>
                        <th>Stok Gudang Saat Ini</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($outletOrder->items as $item)
                        @php($ingredient = $item->ingredient)
                        @php($isInsufficient = $ingredient && (float) $ingredient->current_stock < (float) $item->quantity && $outletOrder->status !== \App\Models\OutletOrder::STATUS_SELESAI)
                        <tr>
                            <td><span class="code-pill">{{ $ingredient?->code ?? '—' }}</span></td>
                            <td><strong>{{ $ingredient?->name ?? '—' }}</strong></td>
                            <td>{{ $ingredient?->supplier?->name ?? '—' }}</td>
                            <td><strong>{{ number_format((float) $item->quantity, 2, ',', '.') }}</strong> <span class="unit-muted">{{ $ingredient?->unit }}</span></td>
                            <td>
                                <span class="stock-value {{ $isInsufficient ? 'stock-value-out' : 'stock-value-safe' }}">
                                    {{ number_format((float) ($ingredient?->current_stock ?? 0), 2, ',', '.') }}
                                </span>
                                <span class="unit-muted">{{ $ingredient?->unit }}</span>
                                @if ($isInsufficient)
                                    <span class="status-badge status-badge-out">Stok kurang</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
