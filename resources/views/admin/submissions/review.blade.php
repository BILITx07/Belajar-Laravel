@extends('admin.layout')

@section('title', 'Panel Review File — SIPDIRA SPASIAL')

@push('styles')
<style>
.review-card {
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    background: #fff;
    transition: box-shadow 0.18s ease, border-color 0.18s ease;
    overflow: hidden;
}
.review-card:hover { box-shadow: 0 6px 20px rgba(15,23,42,0.1); border-color: #cbd5e1; }
.review-card-header {
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    border-bottom: 1px solid #e2e8f0;
    padding: 14px 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.btn-approve {
    display: inline-flex; align-items: center; gap: 6px;
    background: #059669; color: #fff;
    border: none; border-radius: 8px;
    padding: 7px 16px; font-size: 0.82rem; font-weight: 700;
    cursor: pointer; transition: background 0.15s ease;
    text-decoration: none;
}
.btn-approve:hover { background: #047857; color: #fff; }
.btn-reject {
    display: inline-flex; align-items: center; gap: 6px;
    background: #fef2f2; color: #dc2626;
    border: 1.5px solid #fecaca; border-radius: 8px;
    padding: 7px 16px; font-size: 0.82rem; font-weight: 700;
    cursor: pointer; transition: all 0.15s ease;
    text-decoration: none;
}
.btn-reject:hover { background: #ef4444; color: #fff; border-color: #ef4444; }
.info-row { display: flex; align-items: flex-start; gap: 10px; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
.info-row:last-child { border-bottom: none; }
.info-label { width: 120px; font-size: 0.75rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.4px; flex-shrink: 0; padding-top: 1px; }
.info-value { font-size: 0.84rem; color: #334155; font-weight: 500; }
.stat-mini { background: #fff; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 12px 16px; }
.filter-pill { display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:20px;font-size:0.8rem;font-weight:600;border:1.5px solid #e2e8f0;background:#f8fafc;color:#64748b;text-decoration:none;transition:all 0.15s ease; }
.filter-pill:hover { background:#fff;border-color:#10143a;color:#10143a; }
.filter-pill.active { background:#10143a;color:#fff;border-color:#10143a; }
.empty-state { text-align:center;padding:38px 24px; }
.empty-state .fa-3x { font-size:2.5rem;margin-bottom:0.75rem !important; }
</style>
@endpush

@section('content')
<div class="anim-fade-in">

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

    {{-- ── Page Header ── --}}
    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between mb-4" style="gap:12px;">
        <div>
            <h4 class="font-weight-bold text-dark mb-1" style="font-size:1.3rem;letter-spacing:-0.3px;">
                <i class="fas fa-tasks mr-2" style="color:#10143a;"></i>Panel Review File
            </h4>
            <p class="text-muted small mb-0">Tinjau, setujui, atau tolak file spasial yang dikirimkan oleh admin.</p>
        </div>
        <a href="{{ route('admin.submissions.index') }}" class="btn btn-sm" style="background:#f1f5f9;color:#334155;border-radius:8px;font-weight:600;font-size:0.82rem;border:1px solid #e2e8f0;">
            <i class="fas fa-list mr-1"></i> Semua Pengiriman
        </a>
    </div>

    {{-- ── Stat Cards ── --}}
    <div class="row mb-4">
        @foreach([['Menunggu Review','pending','fa-clock','#fffbeb','#d97706'],['Disetujui','approved','fa-check-circle','#ecfdf5','#059669'],['Ditolak','rejected','fa-times-circle','#fef2f2','#dc2626'],['Total','total','fa-folder-open','#eff6ff','#1d4ed8']] as $s)
        <div class="col-6 col-md-3 mb-3">
            <div class="stat-mini d-flex align-items-center" style="gap:12px;">
                <div style="width:40px;height:40px;background:{{ $s[3] }};color:{{ $s[4] }};border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0;">
                    <i class="fas {{ $s[2] }}"></i>
                </div>
                <div>
                    <div class="font-weight-bold text-dark" style="font-size:1.4rem;line-height:1.1;">{{ $stats[$s[1]] }}</div>
                    <div class="text-muted" style="font-size:0.72rem;font-weight:600;">{{ $s[0] }}</div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ── Filter + Search ── --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4" style="gap:12px;">
        <div class="d-flex flex-wrap" style="gap:6px;">
            @foreach(['all'=>'Semua','pending'=>'Menunggu','approved'=>'Disetujui','rejected'=>'Ditolak'] as $key=>$label)
            <a href="{{ route('admin.review.index', array_merge(request()->query(), ['status'=>$key,'page'=>1])) }}"
               class="filter-pill {{ $filterStatus===$key?'active':'' }}">
                @if($key==='pending')<i class="fas fa-clock"></i>@elseif($key==='approved')<i class="fas fa-check-circle"></i>@elseif($key==='rejected')<i class="fas fa-times-circle"></i>@else<i class="fas fa-list"></i>@endif
                {{ $label }}
                @if($key==='pending' && $stats['pending']>0)
                <span class="badge" style="background:#fad605;color:#10143a;border-radius:10px;font-size:0.65rem;padding:1px 6px;">{{ $stats['pending'] }}</span>
                @endif
            </a>
            @endforeach
        </div>
        <form method="GET" action="{{ route('admin.review.index') }}" class="d-flex" style="gap:6px;min-width:240px;">
            <input type="hidden" name="status" value="{{ $filterStatus }}">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama file atau pengirim..."
                   class="form-control form-control-sm" style="border-radius:8px;font-size:0.84rem;">
            <button type="submit" class="btn btn-sm" style="background:#10143a;color:#fff;border-radius:8px;padding:0 12px;">
                <i class="fas fa-search"></i>
            </button>
        </form>
    </div>

    {{-- ── Cards Grid ── --}}
    @if($submissions->isEmpty())
    <div class="empty-state card border-0 shadow-sm" style="border-radius:12px;">
        <i class="fas fa-check-double fa-3x text-success mb-3 d-block" style="opacity:0.5;"></i>
        <div class="font-weight-bold text-dark mb-1">
            @if($filterStatus==='pending') Tidak ada file yang menunggu review.
            @else Tidak ada data untuk filter ini.
            @endif
        </div>
        <div class="text-muted small">Semua pengiriman sudah diproses.</div>
    </div>
    @else
    <div class="row">
        @foreach($submissions as $sub)
        <div class="col-12 col-lg-6 mb-4">
            <div class="review-card">
                {{-- Card Header --}}
                <div class="review-card-header">
                    <div class="d-flex align-items-center" style="gap:10px;">
                        <div style="width:38px;height:38px;background:{{ strtolower($sub->file_type)==='zip'?'#fef3c7':'#eff6ff' }};border-radius:9px;display:flex;align-items:center;justify-content:center;color:{{ strtolower($sub->file_type)==='zip'?'#d97706':'#1d4ed8' }};font-size:1rem;flex-shrink:0;">
                            <i class="fas {{ strtolower($sub->file_type)==='zip'?'fa-file-archive':'fa-map' }}"></i>
                        </div>
                        <div>
                            <div class="font-weight-bold text-dark" style="font-size:0.88rem;max-width:200px;" title="{{ $sub->original_name }}">
                                {{ Str::limit($sub->original_name, 28) }}
                            </div>
                            <div class="text-muted" style="font-size:0.72rem;">{{ $sub->size_label }} &bull; {{ $sub->created_at->diffForHumans() }}</div>
                        </div>
                    </div>
                    <span class="status-badge badge-{{ $sub->status }}" style="display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:20px;font-size:0.74rem;font-weight:700;">
                        @if($sub->isPending())<i class="fas fa-clock"></i>@elseif($sub->isApproved())<i class="fas fa-check"></i>@else<i class="fas fa-times"></i>@endif
                        {{ $sub->status_label }}
                    </span>
                </div>

                {{-- Card Body --}}
                <div class="p-4">
                    <div class="info-row">
                        <div class="info-label">Pengirim</div>
                        <div class="info-value">
                            <div class="font-weight-bold">{{ $sub->uploader->name ?? '-' }}</div>
                            <div class="text-muted" style="font-size:0.76rem;">{{ $sub->uploader->email ?? '' }}</div>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Kategori</div>
                        <div class="info-value">{{ $sub->kategori_label }}</div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Tanggal Kirim</div>
                        <div class="info-value">{{ $sub->created_at->format('d M Y, H:i') }}</div>
                    </div>
                    @if($sub->catatan)
                    <div class="info-row">
                        <div class="info-label">Catatan Admin</div>
                        <div class="info-value" style="font-style:italic;color:#64748b;">{{ $sub->catatan }}</div>
                    </div>
                    @endif
                    @if($sub->isRejected() && $sub->rejection_reason)
                    <div class="info-row">
                        <div class="info-label">Alasan Tolak</div>
                        <div class="info-value" style="color:#dc2626;">{{ $sub->rejection_reason }}</div>
                    </div>
                    @endif
                    @if($sub->reviewer && $sub->reviewed_at)
                    <div class="info-row">
                        <div class="info-label">Diproses Oleh</div>
                        <div class="info-value">{{ $sub->reviewer->name }} &bull; {{ $sub->reviewed_at->format('d M Y H:i') }}</div>
                    </div>
                    @endif

                    {{-- Action Buttons --}}
                    @if($sub->isPending())
                    <div class="d-flex mt-3" style="gap:8px;">
                        {{-- Approve --}}
                        <form action="{{ route('admin.review.approve', $sub->id) }}" method="POST" class="flex-fill"
                              onsubmit="return confirm('Setujui file {{ addslashes($sub->original_name) }} dan aktifkan di peta?')">
                            @csrf
                            <button type="submit" class="btn-approve w-100 justify-content-center">
                                <i class="fas fa-check-circle"></i> Setujui
                            </button>
                        </form>
                        {{-- Reject --}}
                        <button type="button" class="btn-reject flex-fill justify-content-center"
                                onclick="openRejectModal({{ $sub->id }}, '{{ addslashes($sub->original_name) }}')">
                            <i class="fas fa-times-circle"></i> Tolak
                        </button>
                    </div>
                    @elseif($sub->isApproved())
                    <div class="mt-3 p-2 text-center" style="background:#ecfdf5;border-radius:8px;">
                        <span style="color:#059669;font-size:0.8rem;font-weight:700;"><i class="fas fa-check-circle mr-1"></i>File aktif di peta WebGIS</span>
                    </div>
                    @else
                    <div class="mt-3 p-2 text-center" style="background:#fef2f2;border-radius:8px;">
                        <span style="color:#dc2626;font-size:0.8rem;font-weight:700;"><i class="fas fa-times-circle mr-1"></i>File ditolak dan dihapus</span>
                    </div>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Pagination --}}
    @if($submissions->lastPage() > 1)
    <div class="d-flex justify-content-between align-items-center pt-2" style="font-size:0.82rem;">
        <div class="text-muted">Menampilkan {{ $submissions->firstItem() }}–{{ $submissions->lastItem() }} dari {{ $submissions->total() }} entri</div>
        {{ $submissions->links() }}
    </div>
    @endif
    @endif
</div>

{{-- ── Modal Tolak ── --}}
<div class="modal fade" id="modalTolak" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" style="max-width:460px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;overflow:hidden;">
            <div class="modal-header border-0 px-4 pt-4 pb-2">
                <div>
                    <h5 class="font-weight-bold text-dark mb-1" style="font-size:1.05rem;">
                        <i class="fas fa-times-circle mr-2 text-danger"></i>Tolak File
                    </h5>
                    <p class="text-muted mb-0" id="modalTolakSubtitle" style="font-size:0.8rem;"></p>
                </div>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="formTolak" method="POST">
                @csrf
                <div class="modal-body px-4 pb-2">
                    <div class="p-3 mb-3" style="background:#fef2f2;border-radius:8px;border:1px solid #fecaca;">
                        <div class="d-flex align-items-start" style="gap:8px;">
                            <i class="fas fa-exclamation-triangle mt-1 text-danger" style="font-size:0.85rem;"></i>
                            <div style="font-size:0.78rem;color:#991b1b;line-height:1.5;">
                                File akan <strong>dihapus dari server</strong> dan admin pengunggah akan menerima notifikasi penolakan.
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold text-dark" style="font-size:0.83rem;">
                            Alasan Penolakan <span class="text-danger">*</span>
                        </label>
                        <textarea name="rejection_reason" class="form-control" rows="4" required minlength="5"
                                  placeholder="Contoh: Format data tidak sesuai standar GeoJSON BWS, koordinat di luar wilayah kerja, atau data sudah ada..."
                                  style="border-radius:8px;font-size:0.83rem;resize:none;"></textarea>
                        <small class="text-muted">Minimal 5 karakter. Alasan ini akan dikirim ke admin pengunggah.</small>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-2">
                    <button type="button" class="btn btn-light btn-sm px-4" data-dismiss="modal" style="border-radius:8px;">Batal</button>
                    <button type="submit" class="btn btn-sm px-4 font-weight-bold" style="background:#ef4444;color:#fff;border-radius:8px;">
                        <i class="fas fa-times-circle mr-1"></i>Konfirmasi Tolak
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openRejectModal(submissionId, fileName) {
    document.getElementById('formTolak').action = '/admin/review-files/' + submissionId + '/reject';
    document.getElementById('modalTolakSubtitle').textContent = 'File: ' + fileName;
    $('#modalTolak').modal('show');
}
</script>
@endpush
