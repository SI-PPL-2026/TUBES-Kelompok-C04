@extends('layouts.app')

@section('title', 'Kelola Akun')
@section('breadcrumb', 'Kelola Akun')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">MANAJEMEN AKUN</span>
            <h1>Kelola akun</h1>
            <p>Atur akun pengguna Purchasing dan Outlet yang dapat mengakses sistem Takar.</p>
        </div>
        <a class="button button-primary" href="{{ route('users.create') }}"><span class="button-plus">＋</span> Tambah akun</a>
    </div>

    <section class="summary-banner">
        <div>
            <span class="summary-label">TOTAL PENGGUNA</span>
            <strong>{{ number_format($totalUsers) }} <small>akun</small></strong>
        </div>
        <div class="summary-divider"></div>
        <div class="summary-message">
            <span class="summary-check">✓</span>
            <span>{{ number_format($purchasingCount) }} Purchasing · {{ number_format($outletCount) }} Outlet<br><small>Setiap peran diarahkan ke dashboard dan hak akses masing-masing.</small></span>
        </div>
        <div class="summary-decoration">◎</div>
    </section>

    <section class="panel table-panel">
        <div class="table-toolbar">
            <form class="filter-bar" method="GET" action="{{ route('users.index') }}">
                <div class="search-form">
                    <span class="search-icon" aria-hidden="true">⌕</span>
                    <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama, email, atau outlet..." aria-label="Cari akun pengguna">
                    @if ($search !== '')
                        <a class="clear-search" href="{{ route('users.index', $role !== '' ? ['role' => $role] : []) }}" aria-label="Hapus pencarian">×</a>
                    @endif
                    <button class="search-submit" type="submit">Cari</button>
                </div>
                <select class="filter-select" name="role" aria-label="Filter peran" onchange="this.form.submit()">
                    <option value="">Semua peran</option>
                    <option value="{{ \App\Models\User::ROLE_PURCHASING }}" @selected($role === \App\Models\User::ROLE_PURCHASING)>Purchasing</option>
                    <option value="{{ \App\Models\User::ROLE_OUTLET }}" @selected($role === \App\Models\User::ROLE_OUTLET)>Outlet</option>
                </select>
            </form>
            <span class="result-caption">{{ number_format($users->total()) }} akun ditemukan</span>
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th>Nama outlet</th>
                        <th class="action-column">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <div class="table-name">
                                    <span class="supplier-avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                                    <strong>{{ $user->name }}</strong>
                                </div>
                            </td>
                            <td>{{ $user->email }}</td>
                            <td>
                                <span class="role-pill {{ $user->isOutlet() ? 'role-pill-outlet' : 'role-pill-purchasing' }}">
                                    {{ $user->roleLabel() }}
                                </span>
                            </td>
                            <td>{{ $user->isOutlet() ? ($user->outlet_name ?: '—') : '—' }}</td>
                            <td class="action-column">
                                <div class="action-links">
                                    <a class="edit-link" href="{{ route('users.edit', $user) }}">Ubah <span>↗</span></a>
                                    @if ($user->is(auth()->user()))
                                        <span class="unit-muted">Akun aktif</span>
                                    @else
                                        <form class="inline-delete-form" method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from('Hapus akun ' . $user->name . '?') }})">
                                            @csrf
                                            @method('DELETE')
                                            <button class="delete-link" type="submit">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="table-empty">
                                    <span class="empty-icon">◎</span>
                                    <strong>{{ $search !== '' || $role !== '' ? 'Akun tidak ditemukan' : 'Belum ada akun pengguna' }}</strong>
                                    <p>{{ $search !== '' || $role !== '' ? 'Coba kata kunci atau filter peran yang berbeda.' : 'Tambahkan akun Purchasing atau Outlet untuk memulai.' }}</p>
                                    @if ($search === '' && $role === '')
                                        <a class="button button-secondary button-small" href="{{ route('users.create') }}">Tambah akun</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="pagination-wrap">{{ $users->links() }}</div>
        @endif
    </section>
@endsection
