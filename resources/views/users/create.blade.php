@extends('layouts.app')

@section('title', 'Tambah akun')
@section('breadcrumb', 'Kelola Akun / Tambah akun')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">MANAJEMEN AKUN</span>
            <h1>Tambah akun</h1>
            <p>Buat akun baru untuk tim Purchasing atau Staf Outlet.</p>
        </div>
        <a class="button button-secondary" href="{{ route('users.index') }}">← <span>Kembali</span></a>
    </div>

    <form class="panel form-panel" method="POST" action="{{ route('users.store') }}">
        @csrf
        <div class="form-section-heading">
            <span class="form-section-icon">◎</span>
            <div>
                <h2>Informasi akun pengguna</h2>
                <p>Kolom bertanda <span class="required-mark">*</span> wajib diisi.</p>
            </div>
        </div>

        <div class="form-grid">
            <div class="field-group">
                <label for="name">Nama lengkap <span class="required-mark">*</span></label>
                <input id="name" name="name" value="{{ old('name') }}" placeholder="Contoh: Staf Outlet Pusat" required maxlength="255">
                @error('name')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field-group">
                <label for="email">Email <span class="required-mark">*</span></label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@takar.test" required maxlength="255">
                @error('email')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field-group">
                <label for="role">Peran <span class="required-mark">*</span></label>
                <select id="role" name="role" required>
                    <option value="{{ \App\Models\User::ROLE_PURCHASING }}" @selected(old('role', \App\Models\User::ROLE_PURCHASING) === \App\Models\User::ROLE_PURCHASING)>Purchasing</option>
                    <option value="{{ \App\Models\User::ROLE_OUTLET }}" @selected(old('role') === \App\Models\User::ROLE_OUTLET)>Outlet</option>
                </select>
                @error('role')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field-group" id="outlet-name-group">
                <label for="outlet_name">Nama outlet <span class="required-mark">*</span></label>
                <input id="outlet_name" name="outlet_name" value="{{ old('outlet_name') }}" placeholder="Contoh: Outlet Sekala Pusat" maxlength="120">
                <span class="field-hint">Wajib diisi untuk akun dengan peran Outlet.</span>
                @error('outlet_name')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field-group">
                <label for="password">Kata sandi <span class="required-mark">*</span></label>
                <input id="password" name="password" type="password" placeholder="Minimal 8 karakter" required minlength="8">
                @error('password')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field-group">
                <label for="password_confirmation">Konfirmasi kata sandi <span class="required-mark">*</span></label>
                <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Ulangi kata sandi" required minlength="8">
            </div>
        </div>

        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('users.index') }}">Batal</a>
            <button class="button button-primary" type="submit">Simpan akun <span>→</span></button>
        </div>
    </form>

    <script>
        (() => {
            const roleSelect = document.getElementById('role');
            const outletGroup = document.getElementById('outlet-name-group');
            const outletInput = document.getElementById('outlet_name');

            const syncOutletField = () => {
                const isOutlet = roleSelect.value === @json(\App\Models\User::ROLE_OUTLET);
                outletGroup.style.display = isOutlet ? 'flex' : 'none';
                outletInput.required = isOutlet;
            };

            roleSelect.addEventListener('change', syncOutletField);
            syncOutletField();
        })();
    </script>
@endsection
