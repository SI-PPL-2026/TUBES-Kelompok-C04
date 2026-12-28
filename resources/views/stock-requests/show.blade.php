@extends('layouts.app')

@section('title', 'Detail Request ' . $stockRequest->request_number)
@section('breadcrumb', 'Purchasing / Request outlet / ' . $stockRequest->request_number)

@section('content')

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

    <section class="panel table-panel panel-spaced">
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
            <div class="sr-section-head sr-section-head-flush">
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
                        <div class="field-group field-group-spaced">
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
                        <div class="field-group field-group-spaced">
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