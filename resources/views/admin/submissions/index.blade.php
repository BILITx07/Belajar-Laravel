@extends('admin.layout')

@section('title', 'Verifikasi Upload File — SIPDIRA SPASIAL')

@push('styles')
<style>
.sub-stat-card {
    border-radius: 12px;
    border: 1.5px solid #e2e8f0;
    background: #fff;
    padding: 18px 20px;
    display: flex;
    align-items: center;
    gap: 14px;
    transition: box-shadow 0.18s ease, border-color 0.18s ease;
}
.sub-stat-card:hover { box-shadow: 0 4px 16px rgba(15,23,42,0.08); border-color: #cbd5e1; }
.sub-stat-icon {
    width: 44px; height: 44px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.1rem; flex-shrink: 0;
}
.status-badge {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 4px 10px; border-radius: 20px;
    font-size: 0.75rem; font-weight: 700; letter-spacing: 0.3px;
}
.badge-pending  { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
.badge-approved { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
.badge-rejected { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
.table-hover-row { transition: background 0.12s; }
.table-hover-row:hover { background: #f8fafc; }
.btn-upload-new {
    display: inline-flex; align-items: center; gap: 8px;
    background: #10143a; color: #fff;
    font-weight: 700; font-size: 0.84rem;
    padding: 8px 20px; border-radius: 9px;
    border: none; cursor: pointer;
    transition: background 0.18s ease, box-shadow 0.18s ease;
    text-decoration: none;
}
.btn-upload-new:hover { background: #1c2262; color: #fff; box-shadow: 0 4px 14px rgba(16,20,58,0.2); }
.upload-dropzone {
    border: 2px dashed #cbd5e1;
    border-radius: 12px;
    padding: 32px 24px;
    text-align: center;
    background: #f8fafc;
    cursor: pointer;
    transition: all 0.2s ease;
}
.upload-dropzone:hover, .upload-dropzone.dragover {
    border-color: #10143a; background: #eff6ff;
}
.filter-pill {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 14px; border-radius: 20px;
    font-size: 0.8rem; font-weight: 600;
    border: 1.5px solid #e2e8f0; background: #f8fafc;
    color: #64748b; text-decoration: none;
    transition: all 0.15s ease;
}
.filter-pill:hover { background: #fff; border-color: #10143a; color: #10143a; }
.filter-pill.active { background: #10143a; color: #fff; border-color: #10143a; }
</style>
@endpush

@section('content')
<div class="anim-fade-in">

    {{-- Flash Alerts --}}
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius:10px;border-left:4px solid #10b981;">
        <i class="fas fa-check-circle mr-2 text-success"></i><strong>Berhasil!</strong> {{ session('success') }}
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius:10px;border-left:4px solid #ef4444;">
        <i class="fas fa-exclamation-triangle mr-2 text-danger"></i><strong>Gagal!</strong> {{ session('error') }}
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
    </div>
    @endif
    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius:10px;border-left:4px solid #ef4444;">
        <strong>Terjadi kesalahan:</strong>
        <ul class="mb-0 pl-4 small mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
    </div>
    @endif

    {{-- ── Page Header ── --}}
    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between mb-4" style="gap:12px;">
        <div>
            <h4 class="font-weight-bold text-dark mb-1" style="font-size:1.3rem;letter-spacing:-0.3px;">
                <i class="fas fa-shield-alt mr-2" style="color:#10143a;"></i>Verifikasi Upload File
            </h4>
            <p class="text-muted small mb-0">
                @if(auth()->user()->isSuperAdmin())
                    Kelola semua pengiriman file spasial dari admin. Setujui atau tolak sebelum file aktif di peta.
                @else
                    Pantau status file yang Anda kirimkan. File aktif di peta setelah disetujui Superadmin.
                @endif
            </p>
        </div>
        <div class="d-flex gap-2" style="gap:8px;">
            @if(auth()->user()->isSuperAdmin())
            <a href="{{ route('admin.review.index') }}" class="btn-upload-new" style="background:#1d4ed8;">
                <i class="fas fa-tasks"></i> Panel Review
            </a>
            @endif
        </div>
    </div>

    {{-- ── Stat Cards ── --}}
    <div class="row mb-4" style="gap:0;">
        @php
        $statItems = [
            ['label'=>'Total Pengiriman','value'=>$stats['total'],'icon'=>'fa-folder-open','bg'=>'#eff6ff','color'=>'#1d4ed8'],
            ['label'=>'Menunggu Review','value'=>$stats['pending'],'icon'=>'fa-clock','bg'=>'#fffbeb','color'=>'#d97706'],
            ['label'=>'Disetujui','value'=>$stats['approved'],'icon'=>'fa-check-circle','bg'=>'#ecfdf5','color'=>'#059669'],
            ['label'=>'Ditolak','value'=>$stats['rejected'],'icon'=>'fa-times-circle','bg'=>'#fef2f2','color'=>'#dc2626'],
        ];
        @endphp
        @foreach($statItems as $s)
        <div class="col-6 col-md-3 mb-3">
            <div class="sub-stat-card h-100">
                <div class="sub-stat-icon" style="background:{{ $s['bg'] }};color:{{ $s['color'] }};">
                    <i class="fas {{ $s['icon'] }}"></i>
                </div>
                <div>
                    <div class="font-weight-bold text-dark" style="font-size:1.5rem;line-height:1.1;">{{ $s['value'] }}</div>
                    <div class="text-muted" style="font-size:0.76rem;font-weight:600;">{{ $s['label'] }}</div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ── Filter & Search ── --}}
    <div class="card border-0 shadow-sm mb-0" style="border-radius:12px;overflow:hidden;">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3" style="gap:12px;">
                {{-- Filter Pills --}}
                <div class="d-flex flex-wrap" style="gap:6px;">
                    @foreach(['all'=>'Semua','pending'=>'Menunggu','approved'=>'Disetujui','rejected'=>'Ditolak'] as $key=>$label)
                    <a href="{{ route('admin.submissions.index', array_merge(request()->query(), ['status'=>$key, 'page'=>1])) }}"
                       class="filter-pill {{ $filterStatus === $key ? 'active' : '' }}">
                        @if($key==='pending') <i class="fas fa-clock"></i>
                        @elseif($key==='approved') <i class="fas fa-check-circle"></i>
                        @elseif($key==='rejected') <i class="fas fa-times-circle"></i>
                        @else <i class="fas fa-list"></i>
                        @endif
                        {{ $label }}
                        @if($key==='pending' && $stats['pending'] > 0)
                            <span class="badge" style="background:#fad605;color:#10143a;border-radius:10px;font-size:0.65rem;padding:1px 6px;">{{ $stats['pending'] }}</span>
                        @endif
                    </a>
                    @endforeach
                </div>
                {{-- Search --}}
                <form method="GET" action="{{ route('admin.submissions.index') }}" class="d-flex" style="gap:6px;min-width:240px;">
                    <input type="hidden" name="status" value="{{ $filterStatus }}">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama file..."
                           class="form-control form-control-sm" style="border-radius:8px;font-size:0.84rem;">
                    <button type="submit" class="btn btn-sm" style="background:#10143a;color:#fff;border-radius:8px;padding:0 12px;">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>

            {{-- ── Tabel ── --}}
            @if($submissions->isEmpty())
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-3x text-muted mb-3 d-block" style="opacity:0.4;"></i>
                <div class="font-weight-bold text-dark mb-1">Belum ada data pengiriman</div>
                <div class="text-muted small">
                    @if(auth()->user()->isSuperAdmin()) Belum ada file yang dikirim oleh admin.
                    @else Anda belum memiliki riwayat pengiriman file.
                    @endif
                </div>
            </div>
            @else
            <div class="table-responsive">
                <table class="table table-borderless mb-0" style="font-size:0.85rem;">
                    <thead>
                        <tr style="background:#f8fafc;border-radius:8px;">
                            <th class="py-2 px-3" style="font-weight:700;color:#374151;font-size:0.78rem;letter-spacing:0.5px;text-transform:uppercase;border-radius:8px 0 0 8px;">File</th>
                            @if(auth()->user()->isSuperAdmin())
                            <th class="py-2 px-3" style="font-weight:700;color:#374151;font-size:0.78rem;letter-spacing:0.5px;text-transform:uppercase;">Dikirim Oleh</th>
                            @endif
                            <th class="py-2 px-3" style="font-weight:700;color:#374151;font-size:0.78rem;letter-spacing:0.5px;text-transform:uppercase;">Kategori</th>
                            <th class="py-2 px-3" style="font-weight:700;color:#374151;font-size:0.78rem;letter-spacing:0.5px;text-transform:uppercase;">Tanggal Kirim</th>
                            <th class="py-2 px-3" style="font-weight:700;color:#374151;font-size:0.78rem;letter-spacing:0.5px;text-transform:uppercase;">Status</th>
                            <th class="py-2 px-3 text-center" style="font-weight:700;color:#374151;font-size:0.78rem;letter-spacing:0.5px;text-transform:uppercase;border-radius:0 8px 8px 0;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($submissions as $sub)
                        <tr class="table-hover-row" style="border-bottom:1px solid #f1f5f9;">
                            <td class="py-3 px-3">
                                <div class="d-flex align-items-center" style="gap:10px;">
                                    <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width:36px;height:36px;background:{{ strtolower($sub->file_type)==='zip'?'#fef3c7':'#eff6ff' }};border-radius:8px;color:{{ strtolower($sub->file_type)==='zip'?'#d97706':'#1d4ed8' }};font-size:0.9rem;">
                                        <i class="fas {{ strtolower($sub->file_type)==='zip'?'fa-file-archive':'fa-map' }}"></i>
                                    </div>
                                    <div>
                                        <div class="font-weight-bold text-dark" style="font-size:0.84rem;max-width:200px;" title="{{ $sub->original_name }}">
                                            {{ Str::limit($sub->original_name, 30) }}
                                        </div>
                                        <div class="text-muted" style="font-size:0.72rem;">{{ $sub->size_label }}</div>
                                    </div>
                                </div>
                            </td>
                            @if(auth()->user()->isSuperAdmin())
                            <td class="py-3 px-3">
                                <div class="font-weight-semibold text-dark" style="font-size:0.83rem;">{{ $sub->uploader->name ?? '-' }}</div>
                                <div class="text-muted" style="font-size:0.72rem;">{{ $sub->uploader->email ?? '' }}</div>
                            </td>
                            @endif
                            <td class="py-3 px-3">
                                <span class="text-dark" style="font-size:0.81rem;">{{ $sub->kategori_label }}</span>
                            </td>
                            <td class="py-3 px-3">
                                <div style="font-size:0.81rem;">{{ $sub->created_at->format('d M Y') }}</div>
                                <div class="text-muted" style="font-size:0.72rem;">{{ $sub->created_at->format('H:i') }}</div>
                            </td>
                            <td class="py-3 px-3">
                                @if($sub->isRejected())
                                    <div class="text-danger font-weight-bold" style="font-size:0.8rem;line-height:1.4;" title="{{ $sub->rejection_reason }}">
                                        <i class="fas fa-info-circle mr-1"></i> {{ $sub->rejection_reason ?: 'Tidak ada alasan penolakan' }}
                                    </div>
                                    @if($sub->reviewed_at)
                                    <div class="text-muted mt-1" style="font-size:0.7rem;">
                                        {{ $sub->reviewed_at->format('d M Y H:i') }}
                                    </div>
                                    @endif
                                @elseif($sub->isApproved())
                                    <div class="text-success" style="font-size:0.8rem;">
                                        <i class="fas fa-check-circle mr-1"></i> Disetujui oleh Superadmin
                                    </div>
                                    @if($sub->reviewed_at)
                                    <div class="text-muted mt-1" style="font-size:0.7rem;">
                                        {{ $sub->reviewed_at->format('d M Y H:i') }}
                                    </div>
                                    @endif
                                @else
                                    <div class="text-muted" style="font-size:0.8rem;">
                                        <i class="fas fa-hourglass-half mr-1 text-warning"></i> Menunggu tinjauan
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($sub->isPending())
                                    @if(auth()->user()->isSuperAdmin())
                                    <a href="{{ route('admin.review.index') }}" class="btn btn-sm" style="background:#eff6ff;color:#1d4ed8;border-radius:6px;font-size:0.76rem;font-weight:600;border:1px solid #bfdbfe;">
                                        <i class="fas fa-eye mr-1"></i>Review
                                    </a>
                                    @else
                                    <span class="text-muted" style="font-size:0.76rem;"><i class="fas fa-hourglass-half"></i> Menunggu</span>
                                    @endif
                                @elseif($sub->isApproved())
                                <span style="color:#059669;font-size:0.76rem;font-weight:700;"><i class="fas fa-check-circle"></i> Aktif di Peta</span>
                                @else
                                <span style="color:#dc2626;font-size:0.76rem;font-weight:600;"><i class="fas fa-times-circle"></i> Ditolak</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if($submissions->lastPage() > 1)
            <div class="d-flex justify-content-between align-items-center pt-3 mt-2 border-top" style="font-size:0.82rem;">
                <div class="text-muted">
                    Menampilkan {{ $submissions->firstItem() }}–{{ $submissions->lastItem() }} dari {{ $submissions->total() }} entri
                </div>
                <div>{{ $submissions->links() }}</div>
            </div>
            @endif
            @endif
        </div>
    </div>
</div>
@endsection
