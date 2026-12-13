@extends('layouts.app')

@section('title', 'Dashboard Outlet')
@section('breadcrumb', 'Dashboard Outlet')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">PORTAL OUTLET</span>
            <h1>{{ $user->outlet_name ?: 'Dashboard Outlet' }}</h1>
            <p>Selamat datang, {{ $user->name }}. Kelola kebutuhan bahan baku outlet Anda dari portal ini.</p>
        </div>
    </div>

    <section class="summary-banner">
        <div>
            <span class="summary-label">AKUN OUTLET</span>
            <strong>{{ $user->outlet_name ?: 'Belum diatur' }}</strong>
        </div>
        <div class="summary-divider"></div>
        <div class="summary-message">
            <span class="summary-check">✓</span>
            <span>Akun outlet aktif<br><small>Masuk sebagai {{ $user->email }} dengan hak akses Outlet.</small></span>
        </div>
        <div class="summary-decoration">⌂</div>
    </section>

    <section class="panel">
        <div class="empty-state">
            <div class="empty-icon">◫</div>
            <strong>Portal Outlet siap digunakan</strong>
            <p>Akun Outlet Anda sudah terhubung ke sistem. Fitur pengajuan dan pemantauan request bahan baku ke tim Purchasing akan tersedia di menu ini pada tahap berikutnya.</p>
        </div>
    </section>
@endsection
