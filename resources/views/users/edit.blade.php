@extends('layouts.app')

@section('title', 'Ubah akun')
@section('breadcrumb', 'Kelola Akun / Ubah akun')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">MANAJEMEN AKUN</span>
            <h1>Ubah akun</h1>
            <p>Perbarui data, peran, atau kata sandi akun pengguna.</p>
        </div>
        <a class="button button-secondary" href="{{ route('users.index') }}">← <span>Kembali</span></a>
    </div>

    <form class="panel form-panel" method="POST" action="{{ route('users.update', $user) }}">
        @csrf
        @method('PUT')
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
                <input id="name" name="name" value="{{ old('name', $user->name) }}" placeholder="Contoh: Staf Outlet Pusat" required maxlength="255">
                @error('name')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field-group">
                <label for="email">Email <span class="required-mark">*</span></label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" placeholder="nama@takar.test" required maxlength="255">
                @error('email')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field-group">
                <label for="role">Peran <span class="required-mark">*</span></label>
                <select id="role" name="role" required>
                    <option value="{{ \App\Models\User::ROLE_PURCHASING }}" @selected(old('role', $user->role) === \App\Models\User::ROLE_PURCHASING)>Purchasing</option>
                    <option value="{{ \App\Models\User::ROLE_OUTLET }}" @selected(old('role', $user->role) === \App\Models\User::ROLE_OUTLET)>Outlet</option>
                </select>
                @error('role')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field-group" id="outlet-name-group">
                <label for="outlet_name">Nama outlet <span class="required-mark">*</span></label>
                <input id="outlet_name" name="outlet_name" value="{{ old('outlet_name', $user->outlet_name) }}" placeholder="Contoh: Outlet Sekala Pusat" maxlength="120">
                <span class="field-hint">Wajib diisi untuk akun dengan peran Outlet.</span>
                @error('outlet_name')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field-group">
                <label for="password">Kata sandi baru</label>
                <input id="password" name="password" type="password" placeholder="Kosongkan jika tidak diubah" minlength="8">
                <span class="field-hint">Isi minimal 8 karakter hanya jika ingin mengganti kata sandi.</span>
                @error('password')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field-group">
                <label for="password_confirmation">Konfirmasi kata sandi baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Ulangi kata sandi baru" minlength="8">
            </div>
        </div>

        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('users.index') }}">Batal</a>
            <button class="button button-primary" type="submit">Simpan perubahan <span>→</span></button>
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
