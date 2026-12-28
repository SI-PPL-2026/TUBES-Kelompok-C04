@extends('layouts.app')

@section('title', 'Buat Pesanan Bahan')
@section('breadcrumb', 'Dashboard Outlet / Buat Pesanan')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">PORTAL OUTLET</span>
            <h1>Buat pesanan bahan</h1>
            <p>Pilih bahan baku yang habis atau dibutuhkan oleh {{ auth()->user()->outlet_name ?: 'outlet Anda' }}.</p>
        </div>
        <a class="button button-secondary" href="{{ route('outlet.dashboard') }}">← <span>Kembali</span></a>
    </div>

    <section class="panel form-panel form-panel-full">
        @include('outlet.orders._form', [
            'user' => auth()->user(),
            'ingredients' => $ingredients,
            'showCancel' => true,
        ])
    </section>
@endsection
