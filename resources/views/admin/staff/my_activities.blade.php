@extends('admin.layout')

@section('title', 'Aktivitas Saya — SIPDIRA Spasial')

@push('styles')
<style>
    .act-soft-card {
        background: #ffffff;
        border: 1px solid #e7e5df;
        border-radius: 20px;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show rounded-lg shadow-sm mb-3" role="alert">
        <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show rounded-lg shadow-sm mb-3" role="alert">
        <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
    </div>
    @endif

    <section class="admin-page-heading" aria-labelledby="adminPageTitle">
        <div class="admin-page-heading-main">
            <span class="admin-page-heading-icon admin-page-heading-icon--slate" aria-hidden="true">
                <i class="fas fa-history"></i>
            </span>
            <div class="admin-page-heading-copy">
                <div class="admin-page-heading-eyebrow">Aktivitas Akun</div>
                <h1 class="admin-page-heading-title" id="adminPageTitle">Riwayat Aktivitas Saya</h1>
                <p class="admin-page-heading-description">Catatan aktivitas akun <strong>{{ auth()->user()->name }}</strong> dan statistik pengajuan berkas spasial Anda.</p>
            </div>
        </div>
    </section>

    {{-- Ringkasan Statistik Pribadi --}}
    <div class="row mb-4">
        @php
            $cards = [
                ['label' => 'Pengajuan Bulan Ini', 'val' => $submissionStats['this_month'], 'color' => '#10143a', 'bg' => '#f1f5f9', 'icon' => 'fa-calendar-check'],
                ['label' => 'Total Pengajuan', 'val' => $submissionStats['total'], 'color' => '#1d4ed8', 'bg' => '#eff6ff', 'icon' => 'fa-folder-open'],
                ['label' => 'Disetujui', 'val' => $submissionStats['approved'], 'color' => '#059669', 'bg' => '#ecfdf5', 'icon' => 'fa-check-circle'],
                ['label' => 'Menunggu / Ditolak', 'val' => $submissionStats['pending'] . ' / ' . $submissionStats['rejected'], 'color' => '#d97706', 'bg' => '#fffbeb', 'icon' => 'fa-clock'],
            ];
        @endphp
        @foreach($cards as $c)
        <div class="col-6 col-md-3 mb-3">
            <div class="act-soft-card p-3 d-flex align-items-center" style="gap: 12px;">
                <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width:42px;height:42px;border-radius:12px;background:{{ $c['bg'] }};color:{{ $c['color'] }};">
                    <i class="fas {{ $c['icon'] }}"></i>
                </div>
                <div>
                    <div class="font-weight-bold text-dark" style="font-size:1.3rem;line-height:1.1;">{{ $c['val'] }}</div>
                    <div class="text-muted" style="font-size:0.75rem;font-weight:600;">{{ $c['label'] }}</div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Tabel Log Aktivitas Pribadi --}}
    <div class="act-soft-card p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3" style="gap: 10px;">
            <form method="GET" action="{{ route('admin.staff.activities') }}" class="d-flex flex-wrap align-items-center flex-fill" style="gap: 8px;">
                <select name="action" class="form-control form-control-sm" style="border-radius:8px;min-width:165px;width:auto;" onchange="this.form.submit()">
                    <option value="all" {{ $filterAction === 'all' ? 'selected' : '' }}>Semua Aktivitas</option>
                    <option value="upload_pending" {{ $filterAction === 'upload_pending' ? 'selected' : '' }}>Pengajuan Upload</option>
                    <option value="cancel_submission" {{ $filterAction === 'cancel_submission' ? 'selected' : '' }}>Pembatalan</option>
                    <option value="delete_submission" {{ $filterAction === 'delete_submission' ? 'selected' : '' }}>Hapus Riwayat</option>
                    <option value="export" {{ $filterAction === 'export' ? 'selected' : '' }}>Ekspor Data</option>
                    <option value="login" {{ $filterAction === 'login' ? 'selected' : '' }}>Login</option>
                </select>
                <select name="per_page" class="form-control form-control-sm" style="border-radius:8px;width:auto;" onchange="this.form.submit()">
                    @foreach([5, 10, 25] as $pp)
                        <option value="{{ $pp }}" {{ ($perPage ?? 5) == $pp ? 'selected' : '' }}>{{ $pp }} / halaman</option>
                    @endforeach
                </select>
                <div class="d-flex ml-md-auto" style="gap: 6px;min-width:220px;">
                    <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" style="border-radius:8px;" placeholder="Cari keterangan aktivitas...">
                    <button type="submit" class="btn btn-sm text-white" style="background:#10143a;border-radius:8px;padding:0 12px;"><i class="fas fa-search"></i></button>
                </div>
            </form>
            @if($logs->total() > 0)
            <form action="{{ route('admin.staff.activities.clear') }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus seluruh catatan aktivitas Anda?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger font-weight-bold" style="border-radius:8px;padding:5px 12px;">
                    <i class="fas fa-trash-alt mr-1"></i> Hapus Semua
                </button>
            </form>
            @endif
        </div>

        @if($logs->isEmpty())
            <div class="text-center py-5 text-muted">
                <i class="fas fa-clipboard-list fa-3x mb-3 d-block" style="opacity:0.35;"></i>
                Belum ada catatan aktivitas untuk akun Anda.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-borderless mb-0" style="font-size:0.84rem;">
                    <thead>
                        <tr style="background:#f8fafc;">
                            <th class="py-2 px-3 text-uppercase text-muted" style="font-size:0.74rem;">Waktu</th>
                            <th class="py-2 px-3 text-uppercase text-muted" style="font-size:0.74rem;">Aksi</th>
                            <th class="py-2 px-3 text-uppercase text-muted" style="font-size:0.74rem;">Keterangan</th>
                            <th class="py-2 px-3 text-uppercase text-muted text-center" style="font-size:0.74rem;">Hapus</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($logs as $log)
                        <tr style="border-bottom:1px solid #f1f5f9;">
                            <td class="py-3 px-3 text-muted text-nowrap">{{ $log['time'] ?? '-' }}</td>
                            <td class="py-3 px-3">
                                <span class="badge badge-light border px-2 py-1 text-dark">{{ $log['action'] ?? 'aktivitas' }}</span>
                            </td>
                            <td class="py-3 px-3 text-dark">{{ $log['description'] ?? '-' }}</td>
                            <td class="py-3 px-3 text-center">
                                @if(!empty($log['id']))
                                <form action="{{ route('admin.staff.activities.delete', ['id' => $log['id']]) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus catatan aktivitas ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius:6px;font-size:0.74rem;padding:2px 8px;" title="Hapus catatan">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center pt-3 mt-2 border-top" style="font-size:0.82rem;gap:8px;">
                <div class="text-muted">Menampilkan {{ $logs->firstItem() }}–{{ $logs->lastItem() }} dari {{ $logs->total() }} catatan</div>
                <div>{{ $logs->links('pagination::bootstrap-4') }}</div>
            </div>
        @endif
    </div>
</div>
@endsection
