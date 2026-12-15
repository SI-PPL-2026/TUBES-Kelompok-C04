@extends('layouts.app')

@section('title', 'Detail Request ' . $stockRequest->request_number)
@section('breadcrumb', 'Purchasing / Request outlet / ' . $stockRequest->request_number)

@section('content')
    <style>
        .sr-meta-card {
            padding: 1.35rem 1.5rem;
            margin-bottom: 1.15rem;
        }
        .sr-meta-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem 1.75rem;
        }
        .sr-meta-item {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }
        .sr-meta-label {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #77747c;
        }
        .sr-meta-value {
            font-size: 0.92rem;
            font-weight: 500;
            color: #242323;
            line-height: 1.45;
        }
        .sr-section-head {
            padding: 1rem 1.35rem 0.85rem;
            border-bottom: 1px solid #f0eef1;
        }
        .sr-section-title {
            margin: 0;
            font-family: 'Manrope', sans-serif;
            font-size: 0.95rem;
            font-weight: 800;
            color: #242323;
        }
        .sr-section-subtitle {
            margin: 0.25rem 0 0;
            font-size: 0.8rem;
            color: #88878d;
        }
        .sr-decision-card {
            padding: 1.35rem 1.5rem;
        }
        .sr-decision-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.15rem;
            margin-top: 1rem;
        }
        .sr-decision-box {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 1.1rem;
            border: 1px solid #e8e6ea;
            border-radius: 10px;
            background: #fcfbfd;
        }
        .sr-decision-box-reject {
            border-color: #f4cfd5;
            background: #fffafa;
        }
        .sr-decision-title {
            margin: 0 0 0.7rem;
            font-family: 'Manrope', sans-serif;
            font-size: 0.9rem;
            font-weight: 700;
            color: #242323;
        }
        .sr-decision-title-reject {
            color: #bd4051;
        }
        .sr-textarea {
            width: 100%;
            min-height: 76px;
            padding: 0.65rem 0.75rem;
            border: 1px solid #d9d6e0;
            border-radius: 8px;
            background: #fff;
            color: #242323;
            font-size: 0.85rem;
            line-height: 1.45;
            resize: vertical;
        }
        .sr-textarea-reject {
            border-color: #f0b6bf;
        }
        .sr-textarea:focus {
            outline: none;
            border-color: #6740d9;
            box-shadow: 0 0 0 3px rgba(103, 64, 217, 0.12);
        }
        .sr-reject-btn {
            border-color: #ef4444;
            color: #b91c1c;
            background: #fff;
        }
        .sr-reject-btn:hover {
            border-color: #dc2626;
            background: #fef2f2;
        }
        @media (max-width: 768px) {
            .sr-meta-grid,
            .sr-decision-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="page-heading">
        <div>
            <span class="eyebrow">TINJAUAN REQUEST OUTLET</span>
            <h1>{{ $stockRequest->request_number }}</h1>
            <p>
                Outlet: <strong>{{ $stockRequest->outlet_name }}</strong>
                · Diajukan oleh {{ $stockRequest->user?->name ?? '—' }}
                pada {{ optional($stockRequest->request_date)->translatedFormat('d M Y') ?? '—' }}
            </p>
        </div>
        <a class="button button-secondary" href="{{ route('stock-requests.index') }}">← <span>Kembali ke daftar</span></a>
    </div>

    @if ($errors->any())
        <div class="alert-error">
            <strong>Gagal memproses request:</strong>
            <ul style="margin: 0.4rem 0 0 1.2rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="panel sr-meta-card">
        <div class="sr-meta-grid">
            <div class="sr-meta-item">
                <span class="sr-meta-label">Status Request</span>
                <div>
                    <span class="status-badge status-badge-request-{{ $stockRequest->status }}">
                        {{ $stockRequest->statusLabel() }}
                    </span>
                </div>
            </div>

            <div class="sr-meta-item">
                <span class="sr-meta-label">Catatan Outlet</span>
                <span class="sr-meta-value">{{ $stockRequest->notes ?: '—' }}</span>
            </div>

            @if ($stockRequest->reviewed_at)
                <div class="sr-meta-item">
                    <span class="sr-meta-label">Ditinjau Oleh</span>
                    <span class="sr-meta-value">{{ $stockRequest->reviewer?->name ?? '—' }} ({{ $stockRequest->reviewed_at->translatedFormat('d M Y H:i') }})</span>
                </div>

                <div class="sr-meta-item">
                    <span class="sr-meta-label">Catatan Purchasing</span>
                    <span class="sr-meta-value">{{ $stockRequest->review_notes ?: '—' }}</span>
                </div>
            @endif
        </div>
    </section>

    <section class="panel table-panel" style="margin-bottom: 1.15rem;">
        <div class="sr-section-head">
            <h2 class="sr-section-title">Daftar Bahan Baku Diminta</h2>
            <p class="sr-section-subtitle">{{ $stockRequest->items->count() }} item pada permintaan ini.</p>
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Bahan</th>
                        <th>Jumlah Diminta</th>
                        <th>Stok Gudang Saat Ini</th>
                        <th>Ketersediaan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($stockRequest->items as $item)
                        @php
                            $ingredient = $item->ingredient;
                            $requestedQty = (float) $item->quantity;
                            $availableStock = (float) ($ingredient?->current_stock ?? 0);
                            $isEnough = $availableStock >= $requestedQty;
                        @endphp
                        <tr>
                            <td><span class="code-pill">{{ $ingredient?->code ?? '—' }}</span></td>
                            <td><strong>{{ $ingredient?->name ?? 'Bahan tidak ditemukan' }}</strong></td>
                            <td>{{ number_format($requestedQty, 2, ',', '.') }} {{ $ingredient?->unit ?? '' }}</td>
                            <td>{{ number_format($availableStock, 2, ',', '.') }} {{ $ingredient?->unit ?? '' }}</td>
                            <td>
                                @if ($isEnough)
                                    <span class="status-badge status-badge-safe">Cukup</span>
                                @else
                                    <span class="status-badge status-badge-out">Stok Kurang</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if ($stockRequest->status === \App\Models\StockRequest::STATUS_PENDING)
        <section class="panel sr-decision-card">
            <div class="sr-section-head" style="padding: 0 0 0.85rem; margin-bottom: 0;">
                <h2 class="sr-section-title">Keputusan Purchasing</h2>
                <p class="sr-section-subtitle">
                    Menyetujui (ACC) request akan otomatis mencatat bahan keluar ke riwayat <strong>Bahan Keluar</strong> dan mengurangi stok gudang.
                </p>
            </div>

            <div class="sr-decision-grid">
                <form method="POST" action="{{ route('stock-requests.approve', $stockRequest) }}" class="sr-decision-box">
                    @csrf
                    <div>
                        <h3 class="sr-decision-title">Setujui (ACC) Request</h3>
                        <div class="field-group" style="margin-bottom: 0.9rem;">
                            <label for="approve_notes">Catatan Persetujuan (Opsional)</label>
                            <textarea
                                id="approve_notes"
                                name="review_notes"
                                class="sr-textarea"
                                placeholder="Contoh: Disetujui, silakan ambil di gudang."
                            >{{ old('review_notes') }}</textarea>
                        </div>
                    </div>
                    <div>
                        <button type="submit" class="button button-primary">ACC &amp; Catat Bahan Keluar</button>
                    </div>
                </form>

                <form method="POST" action="{{ route('stock-requests.reject', $stockRequest) }}" class="sr-decision-box sr-decision-box-reject">
                    @csrf
                    <div>
                        <h3 class="sr-decision-title sr-decision-title-reject">Tolak Request</h3>
                        <div class="field-group" style="margin-bottom: 0.9rem;">
                            <label for="reject_notes">Alasan Penolakan (Wajib)</label>
                            <textarea
                                id="reject_notes"
                                name="review_notes"
                                class="sr-textarea sr-textarea-reject"
                                required
                                placeholder="Contoh: Stok gudang sedang kosong, menunggu PO."
                            >{{ old('review_notes') }}</textarea>
                        </div>
                    </div>
                    <div>
                        <button type="submit" class="button button-secondary sr-reject-btn">Tolak Request</button>
                    </div>
                </form>
            </div>
        </section>
    @endif
@endsection