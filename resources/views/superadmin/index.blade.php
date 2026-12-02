@extends('admin.layout')

@section('title', 'Manajemen Pengguna - Super Admin')

@push('styles')
<style>
    .superadmin-page .superadmin-stat-card,
    .superadmin-page .users-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }

    .superadmin-page .superadmin-stat-card {
        border-left: 3px solid #10143a;
        min-height: 100px;
    }

    .superadmin-page .superadmin-stat-label {
        color: #64748b;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.45px;
        text-transform: uppercase;
    }

    .superadmin-page .superadmin-stat-value {
        color: #0f172a;
        font-size: 1.15rem;
        font-weight: 800;
        margin-top: 5px;
    }

    .superadmin-page .superadmin-stat-icon {
        color: #64748b;
        font-size: 1.2rem;
    }

    .superadmin-page .users-table-card {
        overflow: hidden;
    }

    .superadmin-page .users-table-card > .card-header {
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        gap: 12px;
        padding: 14px 18px;
    }

    .superadmin-page .users-table-card > .card-header h6 {
        color: #0f172a !important;
        font-size: 0.88rem;
    }

    .superadmin-page .users-table-card .card-body {
        padding: 16px 18px;
    }

    .superadmin-page .users-table-card .table {
        color: #334155;
        font-size: 0.82rem;
        margin-bottom: 0;
    }

    .superadmin-page .users-table-card .table thead th {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        color: #475569;
        font-size: 0.68rem;
        letter-spacing: 0.35px;
        text-transform: uppercase;
        vertical-align: middle;
    }

    .superadmin-page .users-table-card .table td {
        vertical-align: middle;
    }

    .superadmin-page .user-role-badge {
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        display: inline-flex;
        font-size: 0.68rem;
        font-weight: 700;
        padding: 4px 9px;
    }

    .superadmin-page .user-role-superadmin {
        background: #f1f5f9;
        border-color: #cbd5e1;
        color: #10143a;
    }

    .superadmin-page .user-role-admin {
        background: #fffbeb;
        border-color: #fde68a;
        color: #92400e;
    }

    .superadmin-page .user-role-regular {
        background: #f1f5f9;
        color: #475569;
    }

    .superadmin-page .users-search-form {
        max-width: 380px;
        width: 100%;
    }

    .superadmin-page .users-search-form .form-control {
        border-color: #cbd5e1;
        border-radius: 8px 0 0 8px;
        font-size: 0.78rem;
        min-width: 0;
    }

    .superadmin-page .btn-primary {
        background: #10143a;
        border-color: #10143a;
    }

    .superadmin-page .btn-primary:hover {
        background: #1c2262;
        border-color: #1c2262;
    }

    @media (max-width: 767.98px) {
        .superadmin-page .users-table-card > .card-header {
            align-items: stretch !important;
            flex-direction: column;
        }

        .superadmin-page .users-search-form {
            max-width: none;
        }

        .superadmin-page .users-table-card .card-body {
            padding: 12px;
        }
    }
</style>
@endpush

@section('content')
<div class="anim-fade-in superadmin-page">

<!-- Notifikasi -->
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle mr-2"></i>
        {{ session('success') }}

        <button type="button" class="close" data-dismiss="alert">
            <span>&times;</span>
        </button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-triangle mr-2"></i>
        {{ session('error') }}

        <button type="button" class="close" data-dismiss="alert">
            <span>&times;</span>
        </button>
    </div>
@endif


@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show">

        <strong>
            <i class="fas fa-exclamation-circle mr-2"></i>
            Terjadi kesalahan:
        </strong>

        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>

        <button type="button" class="close" data-dismiss="alert">
            <span>&times;</span>
        </button>

    </div>
@endif


<section class="dashboard-banner" aria-label="Ringkasan manajemen pengguna">
    <div class="dashboard-banner-copy">
        <span class="dashboard-banner-badge">PANEL SUPERADMIN</span>
        <h2>Manajemen pengguna</h2>
        <p>Kelola akun dan hak akses pengguna SIPDIRA SPASIAL.</p>
    </div>
    <div class="dashboard-banner-meta">
        <span>Total akun terdaftar</span>
        <strong>{{ $totalUsers }} Pengguna</strong>
    </div>
</section>

<!-- Statistik -->
@php
    $stats = [
        ['Total Pengguna', $totalUsers, 'fa-users'],
        ['Super Admin', $totalSuperadmin, 'fa-user-shield'],
        ['Admin', $totalAdmin, 'fa-user-cog'],
        ['User Biasa', $totalRegularUser, 'fa-user'],
    ];
@endphp

<div class="row mb-2">

    @foreach($stats as $stat)

        <div class="col-xl-3 col-md-6 col-6 mb-3">

            <div class="card superadmin-stat-card h-100">

                <div class="card-body">

                    <div class="row no-gutters align-items-center">

                        <div class="col mr-2">

                            <div class="superadmin-stat-label">{{ $stat[0] }}</div>
                            <div class="superadmin-stat-value">{{ $stat[1] }} Akun</div>

                        </div>

                        <div class="col-auto">

                            <i class="fas {{ $stat[2] }} superadmin-stat-icon" aria-hidden="true"></i>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    @endforeach

</div>


<!-- Tabel Pengguna -->
<div class="card users-table-card mb-4">

    <!-- Header Tabel -->
    <div class="card-header py-3
                d-flex justify-content-between
                align-items-center">

        <h6 class="m-0 font-weight-bold text-primary">

            <i class="fas fa-list mr-1 text-muted" aria-hidden="true"></i>
            Data Seluruh Pengguna

        </h6>


        <!-- Search -->
        <form action="{{ route('users.index') }}" method="GET" class="users-search-form">

            <div class="input-group">

                <input type="text"
                       name="search"
                       class="form-control form-control-sm"
                       placeholder="Cari nama, email, role..."
                       value="{{ $search ?? '' }}">

                <div class="input-group-append">

                    <button class="btn btn-primary btn-sm">
                        <i class="fas fa-search"></i>
                    </button>

                    @if(!empty($search))

                        <a href="{{ route('users.index') }}"
                           class="btn btn-secondary btn-sm">

                            <i class="fas fa-undo"></i>

                        </a>

                    @endif

                </div>

            </div>

        </form>

    </div>


    <!-- Isi Tabel -->
    <div class="card-body">

        <div class="table-responsive">

            <table class="table table-bordered table-hover">

                <thead class="thead-light">

                    <tr>

                        <th class="text-center">No</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th class="text-center">Role</th>
                        <th class="text-center">Terdaftar</th>
                        <th class="text-center">Aksi</th>

                    </tr>

                </thead>


                <tbody>

                @forelse($users as $index => $u)

                    <tr>

                        <td class="text-center">
                            {{ $index + 1 }}
                        </td>


                        <!-- Nama -->
                        <td class="font-weight-bold">

                            <i class="fas fa-user-circle
                                      text-gray-400 mr-2"></i>

                            {{ $u->name }}

                            @if(Auth::id() == $u->id)

                                <span class="badge badge-info">
                                    Akun Anda
                                </span>

                            @endif

                        </td>


                        <!-- Email -->
                        <td>
                            {{ $u->email }}
                        </td>


                        <!-- Role -->
                        <td class="text-center">

                            @if($u->role == 'superadmin')

                                <span class="user-role-badge user-role-superadmin">
                                    Super Admin
                                </span>

                            @elseif($u->role == 'admin')

                                <span class="user-role-badge user-role-admin">
                                    Admin
                                </span>

                            @else

                                <span class="user-role-badge user-role-regular">
                                    User
                                </span>

                            @endif

                        </td>


                        <!-- Tanggal -->
                        <td class="text-center">

                            <small class="text-muted">
                                {{ $u->created_at
                                    ? $u->created_at->format('d M Y')
                                    : '-' }}
                            </small>

                        </td>


                        <!-- Aksi -->
                        <td class="text-center">

                            <!-- Edit -->
                            <button type="button"
                                    class="btn btn-info btn-sm"
                                    data-toggle="modal"
                                    data-target="#editUser{{ $u->id }}">

                                <i class="fas fa-edit"></i>
                                Edit

                            </button>


                            <!-- Hapus -->
                            @if(Auth::id() != $u->id)

                                <button type="button"
                                        class="btn btn-danger btn-sm"
                                        data-toggle="modal"
                                        data-target="#deleteUser{{ $u->id }}">

                                    <i class="fas fa-trash"></i>
                                    Hapus

                                </button>

                            @else

                                <button class="btn btn-secondary btn-sm"
                                        disabled>

                                    <i class="fas fa-trash"></i>
                                    Hapus

                                </button>

                            @endif

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="6"
                            class="text-center text-muted py-4">

                            <i class="fas fa-users-slash fa-2x d-block mb-2"></i>

                            Tidak ada data pengguna.

                        </td>

                    </tr>

                @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>


<!-- MODAL -->
@include('superadmin.modals')

</div>
@endsection