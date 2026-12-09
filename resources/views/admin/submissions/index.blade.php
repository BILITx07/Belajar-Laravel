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

/* Header upload bernuansa PU navy dengan aksen gold dan cahaya halus. */
.submission-page-heading {
    background:
        radial-gradient(circle at 88% 18%, rgba(59, 130, 246, .28), transparent 28%),
        radial-gradient(circle at 72% 115%, rgba(250, 214, 5, .16), transparent 32%),
        linear-gradient(125deg, #080d2b 0%, #10143a 52%, #1c2a68 100%);
    border-color: rgba(117, 143, 214, .35);
    box-shadow: 0 12px 30px rgba(16, 20, 58, .18);
    isolation: isolate;
}
.submission-page-heading::before {
    background: linear-gradient(180deg, #fad605, #f59e0b);
    width: 5px;
}
.submission-page-heading::after {
    position: absolute;
    z-index: -1;
    top: -92px;
    right: 9%;
    width: 230px;
    height: 230px;
    border: 1px solid rgba(255, 255, 255, .1);
    border-radius: 50%;
    background: radial-gradient(circle, rgba(96, 165, 250, .16), transparent 68%);
    content: "";
    pointer-events: none;
}
.submission-page-heading .admin-page-heading-eyebrow { color: #fbbf24; }
.submission-page-heading .admin-page-heading-title { color: #fff; }
.submission-page-heading .admin-page-heading-description { color: #d8e2f5; }
.submission-page-heading .btn-upload-new {
    background: linear-gradient(135deg, #facc15, #f59e0b);
    box-shadow: 0 7px 16px rgba(245, 158, 11, .22);
    color: #10143a;
}
.submission-page-heading .btn-upload-new:hover {
    background: linear-gradient(135deg, #fde047, #fbbf24);
    color: #10143a;
}
.submission-page-heading .btn-upload-new[style*="background:#1d4ed8"] {
    background: rgba(255, 255, 255, .13) !important;
    border: 1px solid rgba(255, 255, 255, .3);
    box-shadow: none;
    color: #fff;
}
.submission-page-heading .btn-upload-new[style*="background:#1d4ed8"]:hover {
    background: rgba(255, 255, 255, .22) !important;
    color: #fff;
}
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

    <section class="admin-page-heading submission-page-heading" aria-labelledby="adminPageTitle">
        <div class="admin-page-heading-main">
            <div class="admin-page-heading-copy">
                <div class="admin-page-heading-eyebrow">
                    {{ auth()->user()->isSuperAdmin() ? 'Verifikasi Data Spasial' : 'Pengajuan Data Spasial' }}
                </div>
                <h1 class="admin-page-heading-title" id="adminPageTitle">
                    {{ auth()->user()->isSuperAdmin() ? 'Verifikasi Upload File' : 'Upload & Status Pengajuan File' }}
                </h1>
                <p class="admin-page-heading-description">
                    @if(auth()->user()->isSuperAdmin())
                        Kelola pengiriman file spasial dan verifikasi sebelum data ditampilkan di peta.
                    @else
                        Unggah berkas geospasial (.geojson, .json, .zip) dan pantau status verifikasi dari Superadmin.
                    @endif
                </p>
            </div>
        </div>
        <div class="admin-page-heading-actions">
            <button type="button" class="btn-upload-new shadow-sm" data-toggle="modal" data-target="#modalUploadSubmission">
                <i class="fas fa-cloud-upload-alt text-warning"></i> Upload File Baru
            </button>
            @if(auth()->user()->isSuperAdmin())
            <a href="{{ route('admin.review.index') }}" class="btn-upload-new" style="background:#1d4ed8;">
                <i class="fas fa-tasks"></i> Panel Review
            </a>
            @endif
        </div>
    </section>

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
                                    <form action="{{ route('admin.submissions.destroy', $sub) }}" method="POST" class="d-inline" onsubmit="return confirm('Batalkan pengajuan file {{ addslashes($sub->original_name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius:6px;font-size:0.75rem;font-weight:600;" title="Batalkan pengajuan yang masih menunggu">
                                            <i class="fas fa-times mr-1"></i>Batalkan
                                        </button>
                                    </form>
                                    @endif
                                @elseif($sub->isApproved())
                                <div class="d-inline-flex align-items-center" style="gap:6px;">
                                    <span style="color:#059669;font-size:0.76rem;font-weight:700;"><i class="fas fa-check-circle"></i> Aktif di Peta</span>
                                    <form action="{{ route('admin.submissions.destroy', $sub) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus riwayat pengajuan {{ addslashes($sub->original_name) }}? (Berkas aktif di peta tidak ikut terhapus)');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" style="border-radius:6px;font-size:0.72rem;padding:2px 8px;" title="Hapus riwayat">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </div>
                                @else
                                <div class="d-inline-flex align-items-center" style="gap:6px;">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-warning text-dark font-weight-bold btn-revisi-upload"
                                            data-kategori="{{ $sub->kategori ?? 'auto' }}"
                                            data-filename="{{ $sub->original_name }}"
                                            style="border-radius:6px;font-size:0.75rem;">
                                        <i class="fas fa-edit mr-1"></i>Edit
                                    </button>
                                    <form action="{{ route('admin.submissions.destroy', $sub) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus riwayat pengajuan {{ addslashes($sub->original_name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger font-weight-bold" style="border-radius:6px;font-size:0.75rem;">
                                            <i class="fas fa-trash-alt mr-1"></i>Hapus
                                        </button>
                                    </form>
                                </div>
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

{{-- ── Modal Upload Pengajuan Berkas Spasial ── --}}
<div class="modal fade" id="modalUploadSubmission" tabindex="-1" role="dialog" aria-labelledby="modalUploadSubmissionLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius:14px;overflow:hidden;">
            <div class="modal-header text-white border-0 py-3 px-4" style="background:#10143a;">
                <div>
                    <h6 class="modal-title font-weight-bold mb-0" id="modalUploadSubmissionLabel">
                        <i class="fas fa-cloud-upload-alt text-warning mr-2"></i>Unggah Berkas Geospasial
                    </h6>
                    <small class="d-block mt-1" style="color:rgba(255,255,255,0.75);font-size:0.75rem;">
                        Berkas akan dikirim ke antrean verifikasi Superadmin sebelum tampil di peta.
                    </small>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form action="{{ route('admin.submissions.store') }}" method="POST" enctype="multipart/form-data" id="formUploadSubmission">
                @csrf
                <div class="modal-body p-4">
                    <div id="subUploadAlert" class="alert alert-danger small py-2 px-3 mb-3" style="display:none;border-radius:8px;"></div>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-dark small mb-2 d-block">
                            Pilih Berkas Spasial <span class="text-danger">*</span>
                        </label>
                        <div class="upload-dropzone" id="subDropzone" onclick="document.getElementById('subFileInput').click()">
                            <i class="fas fa-file-upload fa-2x mb-2" style="color:#10143a;"></i>
                            <div class="font-weight-bold text-dark" style="font-size:0.88rem;">Klik atau seret berkas ke area ini</div>
                            <div class="text-muted mt-1" style="font-size:0.75rem;">Mendukung format <code>.geojson</code>, <code>.json</code>, atau <code>.zip</code> (bisa pilih banyak berkas sekaligus)</div>
                        </div>
                        <input type="file" name="file_geojson[]" id="subFileInput" class="d-none" accept=".geojson,.json,.zip" multiple required>
                        <div id="subFilePreview" class="mt-2" style="display:none;"></div>
                        <small class="form-text text-muted">Maksimal 50 MB per berkas dan 500 MB isi ZIP setelah ekstraksi.</small>
                    </div>

                    <div class="form-group mb-3">
                        <label for="subKategori" class="font-weight-bold text-dark small mb-1">Kategori Master Data</label>
                        <select name="kategori" id="subKategori" class="custom-select custom-select-sm" style="height:38px;border-radius:8px;border-color:#cbd5e1;font-size:0.84rem;">
                            <option value="auto" selected>Deteksi Otomatis dari Nama Berkas</option>
                            <optgroup label="Daerah Irigasi (DIR)">
                                <option value="baku">DIR Baku</option>
                                <option value="fungsional">DIR Fungsional</option>
                                <option value="potensial">DIR Potensial</option>
                            </optgroup>
                            <optgroup label="Infrastruktur & Wilayah Sungai">
                                <option value="saluran">Jaringan Saluran</option>
                                <option value="bangunan">Bangunan Air</option>
                                <option value="ws_kapuas">WS &amp; DAS Kapuas</option>
                                <option value="custom">Layer Kustom</option>
                            </optgroup>
                        </select>
                    </div>

                    <div class="form-group mb-0">
                        <label for="subCatatan" class="font-weight-bold text-dark small mb-1">Catatan Pengajuan (Opsional)</label>
                        <textarea name="catatan" id="subCatatan" rows="2" class="form-control" placeholder="Contoh: Pembaruan batas DIR Baku tahun 2026..." style="border-radius:8px;border-color:#cbd5e1;font-size:0.84rem;"></textarea>
                    </div>
                </div>

                <div class="modal-footer bg-light border-0 px-4 py-3" style="gap:8px;">
                    <button type="button" class="btn btn-light border font-weight-bold btn-sm px-3" data-dismiss="modal" style="border-radius:8px;">Batal</button>
                    <button type="submit" class="btn text-white font-weight-bold btn-sm px-4" style="background:#10143a;border-radius:8px;" id="btnSubmitUpload">
                        <i class="fas fa-paper-plane text-warning mr-1"></i> Kirim untuk Verifikasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('subFileInput');
    const dropzone = document.getElementById('subDropzone');
    const preview = document.getElementById('subFilePreview');
    const form = document.getElementById('formUploadSubmission');
    const submitBtn = document.getElementById('btnSubmitUpload');

    function renderFileList(files) {
        if (!files || files.length === 0) {
            preview.style.display = 'none';
            preview.innerHTML = '';
            return;
        }
        let html = '<div class="border rounded p-2 bg-light" style="border-radius:8px;max-height:130px;overflow-y:auto;">';
        Array.from(files).forEach(function (f) {
            const kb = (f.size / 1024).toFixed(1);
            html += '<div class="d-flex justify-content-between align-items-center py-1 px-2 small border-bottom">' +
                '<span class="font-weight-bold text-dark text-truncate mr-2"><i class="fas fa-file-code text-primary mr-1"></i>' + f.name.replace(/</g, '&lt;') + '</span>' +
                '<span class="text-muted text-nowrap">' + kb + ' KB</span>' +
                '</div>';
        });
        html += '</div>';
        preview.innerHTML = html;
        preview.style.display = 'block';
    }

    if (input) {
        input.addEventListener('change', function () {
            renderFileList(this.files);
        });
    }

    if (dropzone && input) {
        ['dragenter', 'dragover'].forEach(function (evt) {
            dropzone.addEventListener(evt, function (e) {
                e.preventDefault();
                dropzone.classList.add('dragover');
            });
        });
        ['dragleave', 'drop'].forEach(function (evt) {
            dropzone.addEventListener(evt, function (e) {
                e.preventDefault();
                dropzone.classList.remove('dragover');
            });
        });
        dropzone.addEventListener('drop', function (e) {
            if (e.dataTransfer && e.dataTransfer.files.length > 0) {
                input.files = e.dataTransfer.files;
                renderFileList(input.files);
            }
        });
    }

    if (form && submitBtn) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var alertBox = document.getElementById('subUploadAlert');
            if (alertBox) { alertBox.style.display = 'none'; alertBox.textContent = ''; }

            if (!input || !input.files || input.files.length === 0) {
                if (alertBox) { alertBox.textContent = 'Silakan pilih minimal satu berkas terlebih dahulu.'; alertBox.style.display = 'block'; }
                return;
            }

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mengirim...';

            var fd = new FormData(form);
            var csrfMeta = document.querySelector('meta[name="csrf-token"]');
            fetch(form.getAttribute('action'), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfMeta ? csrfMeta.getAttribute('content') : '',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: fd
            })
            .then(function (res) {
                if (res.status === 419) {
                    throw new Error('Sesi keamanan halaman kedaluwarsa atau ukuran file melebihi batas server (maks. ~10 MB di InfinityFree). Muat ulang halaman lalu coba lagi.');
                }
                if (res.status === 413) {
                    throw new Error('Ukuran file terlalu besar untuk server hosting.');
                }
                return res.text().then(function (txt) {
                    try { return { ok: res.ok, status: res.status, data: JSON.parse(txt) }; }
                    catch (err) { throw new Error('Server mengembalikan respons tidak terduga (HTTP ' + res.status + ').'); }
                });
            })
            .then(function (result) {
                if (result.ok && result.data && result.data.success) {
                    window.location.reload();
                    return;
                }
                var msg = (result.data && result.data.message) ? result.data.message : 'Gagal mengirim berkas.';
                if (alertBox) { alertBox.textContent = msg; alertBox.style.display = 'block'; }
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-paper-plane text-warning mr-1"></i> Kirim untuk Verifikasi';
            })
            .catch(function (err) {
                if (alertBox) { alertBox.textContent = err.message || 'Terjadi kesalahan jaringan saat mengunggah.'; alertBox.style.display = 'block'; }
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-paper-plane text-warning mr-1"></i> Kirim untuk Verifikasi';
            });
        });
    }

    document.querySelectorAll('.btn-revisi-upload').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var katSel = document.getElementById('subKategori');
            var catInput = document.getElementById('subCatatan');
            var fname = this.getAttribute('data-filename') || '';
            var kat = this.getAttribute('data-kategori') || 'auto';
            if (katSel) katSel.value = kat;
            if (catInput) catInput.value = 'Revisi dari berkas ditolak: ' + fname;
            if (typeof $ !== 'undefined' && $('#modalUploadSubmission').modal) {
                $('#modalUploadSubmission').modal('show');
            }
        });
    });
});
</script>
@endpush
