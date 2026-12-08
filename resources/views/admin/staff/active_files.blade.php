@extends('admin.layout')

@section('title', 'Data Spasial Aktif — SIPDIRA Spasial')

@push('styles')
<style>
    .active-soft-card {
        background: #ffffff;
        border: 1px solid #e7e5df;
        border-radius: 20px;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
    }
    .table-hover-row:hover {
        background: #f8fafc;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    <section class="admin-page-heading" aria-labelledby="adminPageTitle">
        <div class="admin-page-heading-main">
            <div class="admin-page-heading-copy">
                <div class="admin-page-heading-eyebrow">Data Referensi</div>
                <h1 class="admin-page-heading-title" id="adminPageTitle">Data Spasial Aktif (Hanya Lihat)</h1>
                <p class="admin-page-heading-description">Daftar {{ $activeFilesCount }} berkas geospasial yang saat ini aktif di peta (mode baca &amp; unduh untuk mencegah duplikasi upload).</p>
            </div>
        </div>
        <div class="admin-page-heading-actions">
            <a href="{{ route('admin.staff.active-files.export', ['search' => $search]) }}" class="btn btn-sm font-weight-bold text-white" style="background:#10143a;border-radius:10px;padding:8px 14px;">
                <i class="fas fa-file-excel text-success mr-1"></i> Export Excel
            </a>
        </div>
    </section>

    <div class="active-soft-card p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3" style="gap:12px;">
            <div class="text-muted small">
                <i class="fas fa-info-circle text-primary mr-1"></i>Total berkas aktif: <strong>{{ $activeFilesCount }}</strong>
            </div>
            <form method="GET" action="{{ route('admin.staff.active-files') }}" class="d-flex" style="gap:6px;min-width:260px;">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama berkas aktif..."
                       class="form-control form-control-sm" style="border-radius:8px;font-size:0.84rem;">
                <button type="submit" class="btn btn-sm" style="background:#10143a;color:#fff;border-radius:8px;padding:0 12px;">
                    <i class="fas fa-search"></i>
                </button>
            </form>
        </div>

        @if($activeFiles->isEmpty())
            <div class="text-center py-5">
                <i class="fas fa-folder-open fa-3x text-muted mb-3 d-block" style="opacity:0.4;"></i>
                <div class="font-weight-bold text-dark mb-1">Tidak ada berkas aktif ditemukan</div>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-borderless mb-0" style="font-size:0.85rem;">
                    <thead>
                        <tr style="background:#f8fafc;">
                            <th class="py-2 px-3 text-center" style="font-weight:700;color:#374151;font-size:0.78rem;text-transform:uppercase;width:64px;">No</th>
                            <th class="py-2 px-3" style="font-weight:700;color:#374151;font-size:0.78rem;text-transform:uppercase;">Nama Berkas</th>
                            <th class="py-2 px-3" style="font-weight:700;color:#374151;font-size:0.78rem;text-transform:uppercase;">Kategori</th>
                            <th class="py-2 px-3" style="font-weight:700;color:#374151;font-size:0.78rem;text-transform:uppercase;">Ukuran</th>
                            <th class="py-2 px-3" style="font-weight:700;color:#374151;font-size:0.78rem;text-transform:uppercase;">Diperbarui</th>
                            <th class="py-2 px-3 text-center" style="font-weight:700;color:#374151;font-size:0.78rem;text-transform:uppercase;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activeFiles as $af)
                        <tr class="table-hover-row" style="border-bottom:1px solid #f1f5f9;">
                            <td class="py-3 px-3 text-center text-muted font-weight-bold">{{ $activeFiles->firstItem() + $loop->index }}</td>
                            <td class="py-3 px-3 font-weight-bold text-dark">{{ $af['name'] }}</td>
                            <td class="py-3 px-3"><span class="badge badge-light border px-2 py-1">{{ $af['category'] }}</span></td>
                            <td class="py-3 px-3 text-muted">{{ $af['size_label'] }}</td>
                            <td class="py-3 px-3 text-muted">{{ $af['updated_at'] }}</td>
                            <td class="py-3 px-3 text-center">
                                <div class="d-inline-flex align-items-center" style="gap:6px;">
                                    <a href="{{ route('admin.preview-peta', ['focus' => $af['name']]) }}" class="btn btn-sm btn-outline-primary" style="border-radius:6px;font-size:0.75rem;font-weight:600;">
                                        <i class="fas fa-map-marked-alt mr-1"></i> Peta
                                    </a>
                                    <a href="{{ route('admin.submissions.download-active', ['filename' => $af['name']]) }}" class="btn btn-sm btn-outline-secondary" style="border-radius:6px;font-size:0.75rem;font-weight:600;">
                                        <i class="fas fa-download mr-1"></i> Unduh
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($activeFiles->lastPage() > 1)
            <div class="d-flex justify-content-between align-items-center pt-3 mt-2 border-top" style="font-size:0.82rem;">
                <div class="text-muted">
                    Menampilkan {{ $activeFiles->firstItem() }}–{{ $activeFiles->lastItem() }} dari {{ $activeFiles->total() }} berkas
                </div>
                <div>{{ $activeFiles->links('pagination::bootstrap-4') }}</div>
            </div>
            @endif
        @endif
    </div>
</div>
@endsection
