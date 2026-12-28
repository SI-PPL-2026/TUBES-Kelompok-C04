@extends('layouts.app')

@section('title', 'Detail Pesanan ' . $purchaseOrder->order_number)
@section('breadcrumb', 'Pesanan / Detail')

@section('content')

    <div class="page-heading">
        <div>
            <span class="eyebrow">CORE TRANSAKSI</span>
            <h1>{{ $purchaseOrder->order_number }}</h1>
            <p>Rincian pemesanan bahan baku ke supplier.</p>
        </div>
        <div class="heading-actions">
            @if ($purchaseOrder->status === \App\Models\PurchaseOrder::STATUS_DIPESAN)
                <a class="button button-secondary" href="{{ route('purchase-orders.edit', $purchaseOrder) }}">Ubah pesanan</a>
                <form method="POST" action="{{ route('purchase-orders.cancel', $purchaseOrder) }}" onsubmit="return confirm('Batalkan pesanan ini?')">
                    @csrf
                    <button type="submit" class="button button-secondary">Batalkan</button>
                </form>
                <form method="POST" action="{{ route('purchase-orders.receive', $purchaseOrder) }}" onsubmit="return confirm('Konfirmasi barang pesanan ini sudah diterima? Stok akan bertambah.')">
                    @csrf
                    <button type="submit" class="button button-primary">Konfirmasi diterima</button>
                </form>
            @endif
            <a class="button button-secondary" href="{{ route('purchase-orders.index') }}">← <span>Kembali</span></a>
        </div>
    </div>

    <section class="panel po-detail-card">
        <div class="po-detail-grid">
            <div class="po-meta-item">
                <span class="po-meta-label">SUPPLIER</span>
                <span class="po-meta-value">{{ $purchaseOrder->supplier?->name ?? '—' }}</span>
            </div>

            <div class="po-meta-item">
                <span class="po-meta-label">TANGGAL PESAN</span>
                <span class="po-meta-value">{{ $purchaseOrder->order_date->translatedFormat('d F Y') }}</span>
            </div>

            <div class="po-meta-item">
                <span class="po-meta-label">STATUS</span>
                <div><span class="category-pill">{{ $purchaseOrder->status_label }}</span></div>
            </div>

            <div class="po-meta-item">
                <span class="po-meta-label">DICATAT OLEH</span>
                <span class="po-meta-value">{{ $purchaseOrder->user?->name ?? '—' }}</span>
            </div>
        </div>

        <div class="po-notes-box">
            <span class="po-meta-label">CATATAN</span>
            <span class="po-meta-value">{{ $purchaseOrder->notes ?: '—' }}</span>
        </div>
    </section>

    <section class="panel table-panel">
        <div class="po-items-header">
            <h2 class="po-items-title">Item Bahan Baku</h2>
            <p class="po-items-subtitle">Daftar bahan dan jumlah yang dipesan pada transaksi ini.</p>
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Bahan Baku</th>
                        <th>Jumlah</th>
                        <th>Satuan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($purchaseOrder->items as $item)
                        <tr>
                            <td><span class="code-pill">{{ $item->ingredient?->code ?? '—' }}</span></td>
                            <td><strong>{{ $item->ingredient?->name ?? '—' }}</strong></td>
                            <td><strong>{{ number_format((float) $item->quantity, 2, ',', '.') }}</strong></td>
                            <td>{{ $item->ingredient?->unit ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection