@extends('layouts.app')

@section('title', 'Detail Request ' . $stockRequest->request_number)
@section('breadcrumb', 'Outlet / Detail request stok')

@section('content')
    <style>
        .req-detail-card {
            padding: 1.5rem;
            margin-bottom: 1.25rem;
        }
        .req-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.15rem 2rem;
        }
        .req-meta-item {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }
        .req-meta-label {
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.03em;
            color: #6b7280;
        }
        .req-meta-value {
            font-size: 0.95rem;
            font-weight: 500;
            color: #111827;
            line-height: 1.5;
        }
        .req-notes-box {
            margin-top: 1.25rem;
            padding-top: 1.15rem;
            border-top: 1px solid #f3f4f6;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }
        .req-items-header {
            padding: 1.15rem 1.5rem 0.9rem;
            border-bottom: 1px solid #f3f4f6;
        }
        .req-items-title {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            color: #111827;
        }
        .req-items-subtitle {
            margin: 0.2rem 0 0;
            font-size: 0.825rem;
            color: #6b7280;
        }
        @media (max-width: 640px) {
            .req-detail-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="page-heading">
        <div>
            <span class="eyebrow">PORTAL OUTLET</span>
            <h1>{{ $stockRequest->request_number }}</h1>
            <p>Rincian permintaan stok bahan baku dari outlet.</p>
        </div>
        <a class="button button-secondary" href="{{ route('outlet.requests.index') }}">← <span>Kembali</span></a>
    </div>

    <section class="panel req-detail-card">
        <div class="req-detail-grid">
            <div class="req-meta-item">
                <span class="req-meta-label">OUTLET</span>
                <span class="req-meta-value">{{ $stockRequest->outlet_name ?: ($stockRequest->user?->outlet_name ?: '—') }}</span>
            </div>

            <div class="req-meta-item">
                <span class="req-meta-label">TANGGAL PENGAJUAN</span>
                <span class="req-meta-value">{{ optional($stockRequest->request_date)->translatedFormat('d F Y') ?? '—' }}</span>
            </div>

            <div class="req-meta-item">
                <span class="req-meta-label">STATUS</span>
                <div><span class="category-pill">{{ $stockRequest->statusLabel() }}</span></div>
            </div>

            <div class="req-meta-item">
                <span class="req-meta-label">DIAJUKAN OLEH</span>
                <span class="req-meta-value">{{ $stockRequest->user?->name ?? '—' }}</span>
            </div>

            <div class="req-meta-item">
                <span class="req-meta-label">DITINJAU OLEH (PURCHASING)</span>
                <span class="req-meta-value">{{ $stockRequest->reviewer?->name ?? '—' }}</span>
            </div>

            <div class="req-meta-item">
                <span class="req-meta-label">WAKTU TINJAUAN</span>
                <span class="req-meta-value">{{ optional($stockRequest->reviewed_at)->translatedFormat('d F Y H:i') ?? '—' }}</span>
            </div>
        </div>

        <div class="req-notes-box">
            <span class="req-meta-label">CATATAN OUTLET</span>
            <span class="req-meta-value">{{ $stockRequest->notes ?: '—' }}</span>
        </div>

        <div class="req-notes-box">
            <span class="req-meta-label">CATATAN PURCHASING</span>
            <span class="req-meta-value">{{ $stockRequest->review_notes ?: '—' }}</span>
        </div>
    </section>

    <section class="panel table-panel">
        <div class="req-items-header">
            <h2 class="req-items-title">Item Bahan Baku Diminta</h2>
            <p class="req-items-subtitle">Daftar bahan baku dan jumlah kebutuhan yang diajukan pada request ini.</p>
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Bahan Baku</th>
                        <th>Jumlah Kebutuhan</th>
                        <th>Satuan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($stockRequest->items as $item)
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
