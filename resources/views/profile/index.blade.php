@extends('admin.layout')

@section('title', 'Profil Akun — WebGIS BWS Kalimantan I')

@push('styles')
<style>
    .profile-settings-page { --profile-navy: #10143a; --profile-blue: #3158dc; --profile-line: #e2e8f0; --profile-muted: #64748b; }
    .profile-page-heading h1 { margin: 0 0 3px; color: #0f172a; font-size: 22px; font-weight: 800; }
    .profile-page-heading p { margin: 0; color: var(--profile-muted); font-size: 13px; }
    .profile-back-link { flex: 0 0 auto; border-radius: 8px; font-size: 12px; font-weight: 700; }
    .profile-identity-banner {
        display: flex; align-items: center; justify-content: space-between; gap: 20px;
        min-height: 112px; margin: 18px 0 14px; padding: 18px 22px;
        overflow: hidden; border-radius: 12px; background: var(--profile-navy); color: #fff;
    }
    .profile-identity-main { display: flex; align-items: center; gap: 15px; min-width: 0; }
    .profile-avatar-wrap { position: relative; flex: 0 0 auto; }
    .profile-avatar { width: 66px; height: 66px; border: 2px solid #fad605; border-radius: 50%; background: #19204d; color: #fff; font-size: 20px; }
    .profile-avatar-camera { position: absolute; right: -3px; bottom: -3px; width: 23px; height: 23px; padding: 0; border: 2px solid #fff; border-radius: 50%; background: var(--profile-blue); color: #fff; font-size: 9px; line-height: 19px; text-align: center; cursor: pointer; }
    .profile-identity-copy { min-width: 0; }
    .profile-eyebrow { margin-bottom: 4px; color: #cbd5e1; font-size: 9px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
    .profile-identity-name { overflow: hidden; margin: 0; color: #fff; font-size: 16px; font-weight: 800; text-overflow: ellipsis; white-space: nowrap; }
    .profile-identity-email { margin: 1px 0 5px; color: #cbd5e1; font-size: 11px; }
    .profile-role-badges { display: flex; flex-wrap: wrap; gap: 6px; }
    .profile-role-badge { padding: 3px 10px; border-radius: 20px; background: #eab308; color: #172033; font-size: 9px; font-weight: 800; }
    .profile-role-badge.active { background: #145c50; color: #d1fae5; }
    .profile-account-status { min-width: 150px; padding-left: 20px; border-left: 1px solid rgba(203,213,225,.22); }
    .profile-account-status small { display: block; color: #cbd5e1; font-size: 9px; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; }
    .profile-account-status strong { display: block; margin: 2px 0; color: #fff; font-size: 13px; }
    .profile-account-status span { color: #cbd5e1; font-size: 10px; }
    .profile-settings-grid { display: grid; grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr); gap: 12px; align-items: stretch; }
    .profile-settings-card { min-width: 0; overflow: hidden; border: 1px solid var(--profile-line); border-radius: 12px; background: #fff; box-shadow: 0 2px 10px rgba(15,23,42,.025); }
    .profile-settings-card-header { display: flex; align-items: center; justify-content: space-between; gap: 10px; min-height: 44px; padding: 10px 14px; border-bottom: 1px solid var(--profile-line); }
    .profile-settings-card-title { margin: 0; color: #1e293b; font-size: 13px; font-weight: 800; }
    .profile-section-number { margin-right: 8px; color: var(--profile-blue); font-size: 9px; }
    .profile-card-tag { padding: 4px 9px; border-radius: 20px; background: #f1f5f9; color: #475569; font-size: 9px; font-weight: 700; white-space: nowrap; }
    .profile-settings-card-body { padding: 13px; }
    .profile-settings-card .form-group { margin-bottom: 10px; }
    .profile-settings-card label { margin-bottom: 4px; color: #334155; font-size: 11px; font-weight: 700; }
    .profile-settings-card .form-control { min-height: 36px; border-color: #dbe3ee; border-radius: 7px; font-size: 11px; }
    .profile-settings-card input.form-control { height: 36px !important; font-size: 11px !important; }
    .profile-settings-card .input-group-text { min-width: 34px; justify-content: center; border-color: #dbe3ee; border-radius: 7px 0 0 7px; }
    .profile-settings-card .input-group .form-control { border-radius: 0 7px 7px 0 !important; }
    .profile-settings-card .btn { min-height: 34px; border-radius: 7px !important; font-size: 11px !important; }
    .profile-primary-button { background: var(--profile-blue); border-color: var(--profile-blue); }
    .profile-security-note { display: flex; gap: 9px; padding: 9px; margin-bottom: 11px; border-radius: 8px; background: #f5f8fc; color: #475569; font-size: 10px; }
    .profile-security-note i { color: var(--profile-blue); }
    .profile-password-meter { display: flex; align-items: center; gap: 7px; padding: 2px 0 6px; color: var(--profile-muted); font-size: 9px; }
    .profile-meter-track { display: flex; flex: 1; gap: 3px; }
    .profile-meter-track i { height: 4px; flex: 1; border-radius: 4px; background: #e2e8f0; }
    .profile-meter-track i.active { background: #10b981; }
    .profile-safety-tips { padding-top: 9px; margin-top: 10px; border-top: 1px solid var(--profile-line); color: #334155; font-size: 10px; }
    .profile-safety-tips p { margin: 4px 0 0; color: var(--profile-muted); }
    .profile-safety-tips i { margin-right: 5px; color: #10b981; }
    @media (max-width: 991.98px) { .profile-settings-grid { grid-template-columns: minmax(0, 1fr); } }
    @media (max-width: 575.98px) {
        .profile-page-heading { align-items: flex-start !important; flex-direction: column; gap: 10px; }
        .profile-identity-banner { align-items: flex-start; flex-direction: column; gap: 13px; padding: 15px; }
        .profile-account-status { width: 100%; padding: 9px 0 0; border-top: 1px solid rgba(203,213,225,.22); border-left: 0; }
        .profile-settings-card-body { padding: 12px; }
    }
</style>
@endpush

@section('content')
<div class="anim-fade-in profile-settings-page">

    <!-- Header Judul Halaman -->
    <div class="profile-page-heading d-flex align-items-center justify-content-between mb-3">
        <div>
            <h1>Profil &amp; keamanan akun</h1>
            <p>Kelola identitas, email, dan perlindungan akun Anda.</p>
        </div>
        <div>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm px-3 py-2 shadow-sm d-inline-flex align-items-center profile-back-link">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>

    <!-- Flash Alerts -->
    @if (session('success_profile'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius: 10px; border-left: 4px solid #10b981;">
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle mr-2 text-success fa-lg"></i>
                <div><strong>Berhasil!</strong> {{ session('success_profile') }}</div>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if (session('success_password'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius: 10px; border-left: 4px solid #10b981;">
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle mr-2 text-success fa-lg"></i>
                <div><strong>Berhasil!</strong> {{ session('success_password') }}</div>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if (session('email_change_status'))
        <div class="alert alert-info alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius: 10px;">
            <i class="fas fa-envelope mr-2"></i>{{ session('email_change_status') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius: 10px; border-left: 4px solid #ef4444;">
            <div class="d-flex align-items-center mb-1">
                <i class="fas fa-exclamation-triangle mr-2 text-danger"></i>
                <strong>Perhatian: Terjadi kesalahan input</strong>
            </div>
            <ul class="mb-0 pl-4 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @php
        $words = explode(' ', trim($user->name));
        $initials = '';
        foreach (array_slice($words, 0, 2) as $w) {
            $initials .= strtoupper(mb_substr($w, 0, 1));
        }
    @endphp

    <section class="profile-identity-banner" aria-label="Identitas pengguna">
        <div class="profile-identity-main">
            <div class="profile-avatar-wrap">
                <div id="avatarContainer" class="profile-avatar rounded-circle d-flex align-items-center justify-content-center font-weight-bold shadow-sm overflow-hidden">
                    @if($user->avatar_url)
                        <img src="{{ $user->avatar_url }}" alt="Foto {{ $user->name }}" id="avatarImg" style="width:100%;height:100%;object-fit:cover;" onerror="this.style.display='none';document.getElementById('avatarInitials').style.display='inline';">
                        <span id="avatarInitials" style="display:none;">{{ $initials ?: 'U' }}</span>
                    @else
                        <span id="avatarInitials">{{ $initials ?: 'U' }}</span>
                        <img src="" alt="Pratinjau foto profil" id="avatarImg" style="width:100%;height:100%;object-fit:cover;display:none;">
                    @endif
                </div>
                <label for="avatarInput" class="profile-avatar-camera" title="Ganti foto profil" aria-label="Ganti foto profil"><i class="fas fa-camera"></i></label>
                <input type="file" name="avatar" id="avatarInput" form="profileUpdateForm" accept="image/png,image/jpeg,image/jpg,image/webp" style="display:none;" onchange="previewProfilePhoto(this)">
            </div>
            <div class="profile-identity-copy">
                <div class="profile-eyebrow">Profil pengguna</div>
                <h2 class="profile-identity-name">{{ $user->name }}</h2>
                <div class="profile-identity-email">{{ $user->email }}</div>
                <div class="profile-role-badges">
                    @if(strtolower($user->role) === 'superadmin')
                        <span class="profile-role-badge">Super Admin</span>
                    @else
                        <span class="profile-role-badge">Admin Operasional</span>
                    @endif
                    <span class="profile-role-badge active">Akun aktif</span>
                </div>
                <small id="photoHint" class="text-info d-none mt-2 font-weight-bold" style="font-size:10px;">Foto baru dipilih. Simpan perubahan profil untuk menerapkan.</small>
            </div>
        </div>
        <div class="profile-account-status">
            <small>Status akun</small>
            <strong><i class="fas fa-user-check mr-1" aria-hidden="true"></i> Akun aktif</strong>
            <span>Jaga keamanan akun secara berkala.</span>
        </div>
    </section>

    <div class="profile-settings-grid">
        <!-- ═══ KARTU 1: FOTO IDENTITAS & DATA PENGGUNA ═══ -->
        <section class="profile-settings-card">
                <div class="profile-settings-card-header">
                    <h3 class="profile-settings-card-title"><span class="profile-section-number">01</span>Informasi profil</h3>
                    <span class="profile-card-tag">Data pribadi</span>
                </div>
                <div class="profile-settings-card-body">

                    <!-- Form Update Profil & Upload Foto -->
                    <form id="profileUpdateForm" action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <!-- Input Nama Lengkap -->
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark mb-1">Nama Lengkap <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light border-right-0" style="border-radius: 8px 0 0 8px; border-color: #cbd5e1;">
                                        <i class="fas fa-user text-muted fa-xs"></i>
                                    </span>
                                </div>
                                <input type="text"
                                       name="name"
                                       class="form-control font-weight-bold text-dark border-left-0 @error('name') is-invalid @enderror"
                                       style="border-radius: 0 8px 8px 0; border-color: #cbd5e1; height: 42px; font-size: 0.88rem;"
                                       value="{{ old('name', $user->name) }}"
                                       required>
                            </div>
                            @error('name')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit"
                                class="btn text-white font-weight-bold btn-block shadow-sm d-flex align-items-center justify-content-center profile-primary-button">
                            <i class="fas fa-save mr-2"></i> Simpan Perubahan Profil
                        </button>
                    </form>

                    <div class="mt-4 pt-3 border-top">
                        <h6 class="font-weight-bold text-dark mb-1" style="font-size: 0.9rem;">
                            <i class="fas fa-envelope text-primary mr-1"></i> Alamat Email Terdaftar
                        </h6>
                        <p class="text-muted small mb-3">
                            Email saat ini: <strong class="text-dark">{{ $user->email }}</strong><br>
                            Email baru hanya akan digunakan setelah kode OTP berhasil diverifikasi.
                        </p>

                        <form action="{{ route('profile.email.send-code') }}" method="POST">
                            @csrf

                            <div class="form-group mb-3">
                                <label for="newAccountEmail" class="small font-weight-bold text-dark mb-1">Email Baru</label>
                                <input type="email"
                                       name="email"
                                       id="newAccountEmail"
                                       class="form-control @error('email') is-invalid @enderror"
                                       style="border-radius: 8px; border-color: #cbd5e1; height: 42px; font-size: 0.88rem;"
                                       value="{{ old('email', $pendingEmailChange) }}"
                                       placeholder="nama@email.com"
                                       autocomplete="email"
                                       required>
                                @error('email')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group mb-3">
                                <label for="emailChangeCurrentPassword" class="small font-weight-bold text-dark mb-1">Password Saat Ini</label>
                                <input type="password"
                                       name="email_change_current_password"
                                       id="emailChangeCurrentPassword"
                                       class="form-control @error('email_change_current_password') is-invalid @enderror"
                                       style="border-radius: 8px; border-color: #cbd5e1; height: 42px; font-size: 0.88rem;"
                                       autocomplete="current-password"
                                       required>
                                @error('email_change_current_password')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <button type="submit"
                                    class="btn btn-outline-primary font-weight-bold btn-block d-flex align-items-center justify-content-center"
                                    style="border-radius: 8px; min-height: 42px; font-size: 0.86rem;">
                                <i class="fas fa-paper-plane mr-2"></i> Kirim Kode Verifikasi
                            </button>
                        </form>

                        @if ($pendingEmailChange)
                            <form action="{{ route('profile.email.verify-code') }}" method="POST" class="mt-3 pt-3 border-top">
                                @csrf
                                <p class="small text-muted mb-2">
                                    Masukkan kode 6 digit yang dikirim ke <strong>{{ $pendingEmailChange }}</strong>.
                                </p>
                                <div class="form-group mb-3">
                                    <label for="emailChangeCode" class="small font-weight-bold text-dark mb-1">Kode OTP</label>
                                    <input type="text"
                                           name="email_change_code"
                                           id="emailChangeCode"
                                           inputmode="numeric"
                                           pattern="[0-9]{6}"
                                           maxlength="6"
                                           class="form-control @error('email_change_code') is-invalid @enderror"
                                           style="border-radius: 8px; border-color: #cbd5e1; height: 42px; font-size: 0.95rem; letter-spacing: 0.2em;"
                                           autocomplete="one-time-code"
                                           required>
                                    @error('email_change_code')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                                <button type="submit"
                                        class="btn btn-success font-weight-bold btn-block d-flex align-items-center justify-content-center"
                                        style="border-radius: 8px; min-height: 42px; font-size: 0.86rem;">
                                    <i class="fas fa-check-circle mr-2"></i> Verifikasi &amp; Ganti Email
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
        </section>

        <!-- ═══ KARTU 2: KEAMANAN & UBAH KATA SANDI ═══ -->
        <section class="profile-settings-card">
                <div class="profile-settings-card-header">
                    <h3 class="profile-settings-card-title"><span class="profile-section-number">02</span>Keamanan &amp; kata sandi</h3>
                    <span class="profile-card-tag">Perlindungan</span>
                </div>
                <div class="profile-settings-card-body">
                    <div class="profile-security-note"><i class="fas fa-info-circle mt-1" aria-hidden="true"></i><div><strong>Jaga akun dengan kata sandi yang kuat dan unik.</strong><br>Gunakan minimal 8 karakter.</div></div>

                    <form action="{{ route('profile.password') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <!-- Password Saat Ini -->
                        <div class="form-group mb-2">
                            <label class="small font-weight-bold text-dark mb-1">Password Saat Ini <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light border-right-0" style="border-radius: 8px 0 0 8px; border-color: #cbd5e1;">
                                        <i class="fas fa-lock text-muted fa-xs"></i>
                                    </span>
                                </div>
                                <input type="password"
                                       name="current_password"
                                       id="pwdCurrent"
                                       class="form-control border-left-0 border-right-0 @error('current_password') is-invalid @enderror"
                                       style="border-color: #cbd5e1; height: 42px; font-size: 0.88rem;"
                                       placeholder="Masukkan kata sandi saat ini"
                                       required>
                                <div class="input-group-append">
                                    <button class="btn btn-light border border-left-0 text-muted" type="button" style="border-radius: 0 8px 8px 0; border-color: #cbd5e1;" onclick="togglePasswordVisibility('pwdCurrent', this)">
                                        <i class="fas fa-eye fa-xs"></i>
                                    </button>
                                </div>
                            </div>
                            @error('current_password')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Password Baru -->
                        <div class="form-group mb-2">
                            <label class="small font-weight-bold text-dark mb-1">Password Baru <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light border-right-0" style="border-radius: 8px 0 0 8px; border-color: #cbd5e1;">
                                        <i class="fas fa-shield-alt text-muted fa-xs"></i>
                                    </span>
                                </div>
                                <input type="password"
                                       name="password"
                                       id="pwdNew"
                                       class="form-control border-left-0 border-right-0 @error('password') is-invalid @enderror"
                                       style="border-color: #cbd5e1; height: 42px; font-size: 0.88rem;"
                                       placeholder="Minimal 8 karakter"
                                       required>
                                <div class="input-group-append">
                                    <button class="btn btn-light border border-left-0 text-muted" type="button" style="border-radius: 0 8px 8px 0; border-color: #cbd5e1;" onclick="togglePasswordVisibility('pwdNew', this)">
                                        <i class="fas fa-eye fa-xs"></i>
                                    </button>
                                </div>
                            </div>
                            @error('password')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            <div class="profile-password-meter" aria-live="polite">
                                <span id="passwordStrengthLabel">Kekuatan password</span>
                                <span class="profile-meter-track" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                                <span id="passwordStrengthValue">Belum diisi</span>
                            </div>
                        </div>

                        <!-- Konfirmasi Password Baru -->
                        <div class="form-group mb-3">
                            <label class="small font-weight-bold text-dark mb-1">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light border-right-0" style="border-radius: 8px 0 0 8px; border-color: #cbd5e1;">
                                        <i class="fas fa-check-double text-muted fa-xs"></i>
                                    </span>
                                </div>
                                <input type="password"
                                       name="password_confirmation"
                                       id="pwdConfirm"
                                       class="form-control border-left-0 border-right-0"
                                       style="border-color: #cbd5e1; height: 42px; font-size: 0.88rem;"
                                       placeholder="Ketik ulang password baru Anda"
                                       required>
                                <div class="input-group-append">
                                    <button class="btn btn-light border border-left-0 text-muted" type="button" style="border-radius: 0 8px 8px 0; border-color: #cbd5e1;" onclick="togglePasswordVisibility('pwdConfirm', this)">
                                        <i class="fas fa-eye fa-xs"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <button type="submit" 
                                class="btn text-white font-weight-bold btn-block shadow-sm d-flex align-items-center justify-content-center profile-primary-button">
                            <i class="fas fa-key mr-2"></i> Perbarui Kata Sandi
                        </button>
                    </form>
                    <div class="profile-safety-tips">
                        <strong>Praktik keamanan yang disarankan</strong>
                        <p><i class="fas fa-check-circle" aria-hidden="true"></i>Jangan gunakan ulang kata sandi lama.</p>
                        <p><i class="fas fa-check-circle" aria-hidden="true"></i>Jangan bagikan kata sandi atau kode OTP.</p>
                    </div>
                </div>
        </section>
    </div>

</div>

@push('scripts')
<script>
    function previewProfilePhoto(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                var img = document.getElementById('avatarImg');
                var initials = document.getElementById('avatarInitials');
                if (img) {
                    img.src = e.target.result;
                    img.style.display = 'block';
                }
                if (initials) {
                    initials.style.display = 'none';
                }
                var hint = document.getElementById('photoHint');
                if (hint) {
                    hint.classList.remove('d-none');
                }
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function togglePasswordVisibility(inputId, btn) {
        var input = document.getElementById(inputId);
        var icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
            btn.classList.add('text-primary');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
            btn.classList.remove('text-primary');
        }
    }

    var newPasswordInput = document.getElementById('pwdNew');
    if (newPasswordInput) {
        newPasswordInput.addEventListener('input', function () {
            var value = this.value;
            var score = 0;
            if (value.length >= 8) score++;
            if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score++;
            if (/\d/.test(value)) score++;
            if (/[^A-Za-z0-9]/.test(value)) score++;
            if (value.length > 0) score = Math.max(1, score);
            var segments = document.querySelectorAll('.profile-meter-track i');
            segments.forEach(function (segment, index) {
                segment.classList.toggle('active', value.length > 0 && index < score);
                segment.style.backgroundColor = index < score && value.length > 0
                    ? (score <= 1 ? '#ef4444' : score <= 2 ? '#f59e0b' : '#10b981')
                    : '';
            });
            var labels = ['Belum diisi', 'Lemah', 'Cukup', 'Kuat', 'Sangat kuat'];
            var strength = document.getElementById('passwordStrengthValue');
            if (strength) strength.textContent = labels[value.length ? score || 1 : 0];
        });
    }
</script>
@endpush
@endsection
