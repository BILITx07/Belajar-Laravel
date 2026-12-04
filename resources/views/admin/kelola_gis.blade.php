@extends('admin.layout')

@section('title', request()->boolean('open_upload') ? 'Cek File GIS — SIPDIRA Spasial' : 'Manajemen Data GIS — WebGIS BWS Kalimantan I')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="text-decoration-none">Admin</a>
    <span class="mx-2 text-muted">/</span>
    <span class="text-dark font-weight-bold">{{ request()->boolean('open_upload') ? 'Cek File GIS' : 'Manajemen Data GIS' }}</span>
@endsection

@section('content')
<div class="anim-fade-in">

    <!-- Flash Alerts -->
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius:10px;border-left:4px solid #10b981;">
        <div class="d-flex align-items-center">
            <i class="fas fa-check-circle mr-2 text-success fa-lg"></i>
            <div>
                <strong>Berhasil!</strong> {{ session('success') }}
            </div>
        </div>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    @endif

    {{-- Info khusus staff: file masuk pending --}}
    @if(session('info'))
    <div class="alert alert-dismissible fade show shadow-sm mb-4" role="alert"
         style="border-radius:10px;border-left:4px solid #f59e0b;background:#fffbeb;border:1px solid #fde68a;">
        <div class="d-flex align-items-start" style="gap:10px;">
            <i class="fas fa-hourglass-half fa-lg mt-1" style="color:#d97706;"></i>
            <div class="flex-grow-1">
                <strong style="color:#92400e;">File Menunggu Verifikasi</strong>
                <div style="color:#78350f;font-size:0.88rem;margin-top:2px;">{{ session('info') }}</div>
                <a href="{{ route('admin.submissions.index') }}" class="btn btn-sm mt-2 font-weight-bold"
                   style="background:#d97706;color:#fff;border-radius:7px;font-size:0.78rem;padding:4px 12px;">
                    <i class="fas fa-list mr-1"></i> Lihat Status Pengiriman
                </a>
            </div>
        </div>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius:10px;border-left:4px solid #ef4444;">
        <div class="d-flex align-items-center">
            <i class="fas fa-exclamation-triangle mr-2 text-danger fa-lg"></i>
            <div>
                <strong>Gagal!</strong> {{ session('error') }}
            </div>
        </div>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    @endif

    @if(isset($errors) && $errors->any())
    <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert" style="border-radius:10px;">
        <div class="font-weight-bold mb-1"><i class="fas fa-exclamation-circle mr-1"></i>Terdapat kesalahan input:</div>
        <ul class="mb-0 pl-3">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    @endif

    @php
        $catLabels = [
            'baku'       => ['DIR Baku', '#059669', 'fa-leaf'],
            'fungsional' => ['DIR Fungsional', '#1d4ed8', 'fa-water'],
            'potensial'  => ['DIR Potensial', '#d97706', 'fa-seedling'],
            'saluran'    => ['Jaringan Saluran', '#0284c7', 'fa-stream'],
            'bangunan'   => ['Bangunan Air', '#0d9488', 'fa-landmark'],
            'ws_kapuas'  => ['WS & DAS Kapuas', '#475569', 'fa-globe-asia'],
            'custom'     => ['Layer Kustom', '#64748b', 'fa-file-alt'],
        ];
    @endphp

    <!-- Card Tabel Data Bersih ala Referensi FEWS BWS -->
    <div class="card border-0 shadow-sm mt-2" style="border-radius:14px;overflow:hidden;background:#fff;">
        <div class="card-body p-4">

            <!-- Card Header: Judul & Tombol Aksi -->
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-3 pb-3 border-bottom" style="gap: 12px;">
                <div>
                    <h5 class="font-weight-bold text-dark mb-1" style="font-size: 1.15rem;">
                        Daftar Berkas Geospasial
                    </h5>
                    <p class="text-muted small mb-0">
                        {{ ($currentTab ?? 'active') === 'trash' ? 'Berkas geospasial yang sedang dinonaktifkan sementara dalam arsip (dapat dipulihkan kembali kapan saja).' : 'Kelola berkas spasial aktif yang saat ini tampil di peta interaktif WebGIS BWS Kalimantan I.' }}
                    </p>
                </div>

                <div class="d-flex align-items-center flex-wrap" style="gap:10px;">
                    <!-- Backup ZIP (Khusus Super Admin) -->
                    @if(Auth::check() && Auth::user()->isSuperAdmin())
                    <a href="{{ route('admin.backup-gis') }}" class="btn text-white font-weight-bold px-3 py-2 shadow-sm d-inline-flex align-items-center justify-content-center" style="background:#1e293b;border:1px solid #1e293b;border-radius:8px;font-size:0.84rem;height:38px;" title="Unduh Arsip .ZIP Seluruh Berkas Spasial (Khusus Super Admin)">
                        <i class="fas fa-file-archive mr-1.5 text-warning"></i>Backup (.ZIP)
                    </a>
                    @endif

                    @if(($currentTab ?? 'active') === 'trash')
                        @if(($totalTrash ?? 0) > 0 && Auth::check() && Auth::user()->isSuperAdmin())
                        <form action="{{ route('admin.gis.empty-trash') }}" method="POST" onsubmit="return confirm('Peringatan: Bersihkan seluruh arsip nonaktif? Semua berkas di dalam arsip nonaktif akan dihapus permanen dan tidak dapat dipulihkan.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger font-weight-bold px-3 py-2 shadow-sm d-inline-flex align-items-center" style="border-radius:8px;font-size:0.84rem;height:38px;">
                                <i class="fas fa-trash-alt mr-2"></i>Bersihkan Arsip Permanen
                            </button>
                        </form>
                        @elseif(($totalTrash ?? 0) > 0)
                        <span class="badge badge-light border text-muted px-3 py-2 font-weight-medium" style="border-radius:8px; font-size:0.78rem;">
                            <i class="fas fa-info-circle text-primary mr-1"></i> Pembersihan permanen oleh Super Admin
                        </span>
                        @endif
                    @else
                        <button type="button" class="btn text-white font-weight-bold px-4 py-2 shadow-sm d-inline-flex align-items-center justify-content-center" style="background:#10143a;border:1px solid #10143a;border-radius:8px;font-size:0.86rem;height:38px;transition:all 0.18s ease;" onmouseover="this.style.background='#1c2262';this.style.borderColor='#1c2262';" onmouseout="this.style.background='#10143a';this.style.borderColor='#10143a';" data-toggle="modal" data-target="#modalUpload">
                            <i class="fas fa-cloud-upload-alt mr-2 text-warning"></i>Upload File Baru
                        </button>
                    @endif
                </div>
            </div>

            <!-- Tab Navigasi Kapsul: Data Aktif vs Arsip Nonaktif -->
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3 pb-3 border-bottom" style="gap: 10px;">
                <div class="gis-tab-capsule" role="tablist" aria-label="Status Berkas Geospasial">
                    <a href="{{ route('admin.kelola-gis', ['tab' => 'active']) }}"
                       class="gis-tab-pill {{ ($currentTab ?? 'active') === 'active' ? 'is-active' : '' }}"
                       role="tab" aria-selected="{{ ($currentTab ?? 'active') === 'active' ? 'true' : 'false' }}">
                        <i class="fas fa-database {{ ($currentTab ?? 'active') === 'active' ? 'text-warning' : 'text-muted' }}"></i>
                        <span>Data Aktif</span>
                        <span class="gis-tab-count">{{ $totalActive ?? 0 }}</span>
                    </a>
                    <a href="{{ route('admin.kelola-gis', ['tab' => 'trash']) }}"
                       class="gis-tab-pill {{ ($currentTab ?? '') === 'trash' ? 'is-archive-active' : '' }}"
                       role="tab" aria-selected="{{ ($currentTab ?? '') === 'trash' ? 'true' : 'false' }}">
                        <i class="fas fa-archive {{ ($currentTab ?? '') === 'trash' ? 'text-white' : 'text-muted' }}"></i>
                        <span>Arsip Nonaktif</span>
                        <span class="gis-tab-count">{{ $totalTrash ?? 0 }}</span>
                    </a>
                </div>
            </div>

            <!-- Filter Bar: Entri & Pencarian -->
            <form method="GET" action="{{ route('admin.kelola-gis') }}" id="filterForm">
                <input type="hidden" name="tab" value="{{ $currentTab ?? 'active' }}">
                <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between mb-3" style="gap:14px;">
                    
                    <!-- Left: Tampilkan X entri & Filter Kategori & Bulk Delete -->
                    <div class="d-flex align-items-center flex-wrap" style="gap:10px;">
                        <div class="d-flex align-items-center text-muted small bg-light px-2 py-1 rounded border shadow-sm" style="height: 38px; border-color:#cbd5e1;">
                            <span class="mr-2 text-dark font-weight-bold" style="font-size: 0.78rem;">Tampilkan</span>
                            <select name="per_page" class="custom-select custom-select-sm border-0 bg-transparent font-weight-bold text-primary" style="width: 65px; height: 30px; font-size: 0.82rem; cursor: pointer;" onchange="document.getElementById('filterForm').submit()">
                                <option value="10" {{ ($perPage ?? 10) == 10 ? 'selected' : '' }}>10</option>
                                <option value="25" {{ ($perPage ?? 10) == 25 ? 'selected' : '' }}>25</option>
                                <option value="50" {{ ($perPage ?? 10) == 50 ? 'selected' : '' }}>50</option>
                                <option value="100" {{ ($perPage ?? 10) == 100 ? 'selected' : '' }}>100</option>
                            </select>
                            <span class="ml-1 text-muted" style="font-size: 0.78rem;">entri</span>
                        </div>

                        @if(($currentTab ?? 'active') === 'active')
                        <!-- Pilihan Kategori Spasial (Kotak Pilihan Rapi & Terstruktur) -->
                        <div class="d-flex align-items-center">
                            <select name="type" class="custom-select custom-select-sm font-weight-bold text-dark border shadow-sm" style="height: 38px; border-radius: 8px; font-size: 0.83rem; min-width: 195px; border-color: #cbd5e1; background: #ffffff; cursor: pointer;" onchange="document.getElementById('filterForm').submit()">
                                <option value="semua" {{ ($filterType ?? 'semua') === 'semua' ? 'selected' : '' }}>Semua Kategori</option>
                                <optgroup label="Daerah Irigasi (DIR)">
                                    <option value="baku" {{ ($filterType ?? '') === 'baku' ? 'selected' : '' }}>DIR Baku</option>
                                    <option value="fungsional" {{ ($filterType ?? '') === 'fungsional' ? 'selected' : '' }}>DIR Fungsional</option>
                                    <option value="potensial" {{ ($filterType ?? '') === 'potensial' ? 'selected' : '' }}>DIR Potensial</option>
                                </optgroup>
                                <optgroup label="Infrastruktur Pengairan">
                                    <option value="saluran" {{ ($filterType ?? '') === 'saluran' ? 'selected' : '' }}>Jaringan Saluran</option>
                                    <option value="bangunan" {{ ($filterType ?? '') === 'bangunan' ? 'selected' : '' }}>Bangunan Air</option>
                                </optgroup>
                            </select>
                        </div>

                        <!-- Tombol Hapus Masal (Khusus Super Admin) -->
                        @if(Auth::check() && Auth::user()->isSuperAdmin())
                        <button type="button" class="btn btn-sm btn-danger font-weight-bold shadow-sm d-inline-flex align-items-center" id="btnBulkDelete" disabled onclick="submitBulkDelete()" style="border-radius:8px; height:38px; font-size:0.8rem; display:none;">
                            <i class="fas fa-trash-alt mr-1"></i>Hapus Terpilih (<span id="bulkCount">0</span>)
                        </button>
                        @endif
                        @endif
                    </div>

                    <!-- Right: Search Input -->
                    <div class="d-flex align-items-center" style="gap:8px;">
                        <span class="text-muted small">Cari:</span>
                        <div class="input-group input-group-sm shadow-sm" style="width:240px;">
                            <input type="text" name="search" class="form-control" placeholder="Ketik nama file..." value="{{ $search ?? '' }}" style="border-radius:8px 0 0 8px; border-color:#cbd5e1; height:38px; font-size:0.82rem;">
                            <div class="input-group-append">
                                <button class="btn px-3 text-white" type="submit" style="border-radius:0 8px 8px 0; background:#10143a; border-color:#10143a;" onmouseover="this.style.background='#1c2262';" onmouseout="this.style.background='#10143a';">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        @if($search || ($filterType && $filterType !== 'semua'))
                            <a href="{{ route('admin.kelola-gis', ['tab' => $currentTab ?? 'active']) }}" class="btn btn-sm btn-light border text-danger font-weight-bold d-inline-flex align-items-center shadow-sm" title="Reset filter" style="border-radius:8px; height:38px; font-size:0.78rem;">
                                <i class="fas fa-redo-alt mr-1"></i> Reset
                            </a>
                        @endif
                    </div>

                </div>
            </form>

            @if(($currentTab ?? 'active') === 'trash')
            <!-- ═══ TABEL ARSIP NONAKTIF (SOFT DELETE) ═══ -->
            <div class="table-responsive gis-table-capsule">
                <table class="table table-hover align-middle mb-0" style="font-size:0.87rem;">
                    <thead style="background:#fef2f2;border-bottom:2px solid #fca5a5;">
                        <tr class="text-danger font-weight-bold text-uppercase" style="font-size:0.75rem;letter-spacing:0.4px;">
                            <th width="50" class="text-center align-middle">No.</th>
                            <th class="align-middle">Nama File Terhapus</th>
                            <th width="120" class="align-middle">Ukuran</th>
                            <th width="170" class="align-middle">Waktu Dihapus</th>
                            <th width="150" class="align-middle">Dihapus Oleh</th>
                            <th width="140" class="text-center align-middle">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($fileList as $index => $file)
                            <tr class="table-gis-row" style="border-bottom:1px solid #f1f5f9;">
                                <td class="text-center text-muted align-middle font-weight-bold">
                                    {{ ($offset ?? 0) + $index + 1 }}
                                </td>
                                <td class="align-middle">
                                    <div class="d-flex align-items-center">
                                        <div class="mr-3 rounded d-flex align-items-center justify-content-center shadow-sm flex-shrink-0" style="width:36px;height:36px;background:#fee2e2;color:#dc2626;border-radius:10px !important;">
                                            <i class="fas fa-file-archive"></i>
                                        </div>
                                        <div style="min-width:0;">
                                            <div class="font-weight-bold text-dark" style="word-break:break-word;overflow-wrap:anywhere;line-height:1.4;" title="{{ $file['name'] }}">
                                                {{ $file['name'] }}
                                            </div>
                                            <small class="text-danger"><i class="fas fa-archive mr-1"></i>Status: Diarsipkan (Nonaktif)</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="align-middle font-weight-bold text-secondary" style="font-family:'SFMono-Regular',Consolas,monospace;font-size:0.82rem;">
                                    {{ $file['size'] }}
                                </td>
                                <td class="align-middle text-muted" style="font-size:0.82rem;">
                                    <div class="d-flex align-items-center">
                                        <i class="far fa-clock mr-2 text-danger"></i>
                                        <span>{{ $file['deleted_at'] }}</span>
                                    </div>
                                </td>
                                <td class="align-middle">
                                    <span class="badge badge-light border text-muted font-weight-bold px-2 py-1" style="font-size:0.75rem;">
                                        {{ $file['deleted_by'] }}
                                    </span>
                                </td>
                                <td class="text-center align-middle">
                                    <div class="d-flex align-items-center justify-content-center" style="gap:6px;">
                                        <!-- Tombol Pulihkan (Restore) -->
                                        <form action="{{ route('admin.gis.restore') }}" method="POST" class="d-inline" onsubmit="return confirm('Pulihkan file \'{{ $file['name'] }}\' kembali aktif ke peta WebGIS?');">
                                            @csrf
                                            <input type="hidden" name="file_name" value="{{ $file['name'] }}">
                                            <button type="submit" class="btn btn-sm shadow-sm d-inline-flex align-items-center" style="border-radius:8px; background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:0.78rem; font-weight:700; padding:5px 12px;" title="Pulihkan File Kembali Aktif">
                                                <i class="fas fa-undo mr-1"></i> Pulihkan
                                            </button>
                                        </form>

                                        <!-- Tombol Hapus Permanen (Khusus Super Admin) -->
                                        @if(Auth::check() && Auth::user()->isSuperAdmin())
                                        <form action="{{ route('admin.gis.force-delete') }}" method="POST" class="d-inline" onsubmit="return confirm('Peringatan Keras: Hapus file \'{{ $file['name'] }}\' secara permanen selamanya dari server? Tindakan ini tidak dapat dibatalkan.');">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="file_name" value="{{ $file['name'] }}">
                                            <button type="submit" class="btn btn-sm shadow-sm d-inline-flex align-items-center" style="border-radius:8px; background:#fef2f2; color:#dc2626; border:1px solid #fecaca; font-size:0.78rem; font-weight:700; padding:5px 9px;" title="Hapus Permanen Selamanya">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <div class="py-4">
                                        <i class="fas fa-archive fa-3x text-muted mb-3 d-block" style="opacity:0.35;"></i>
                                        <h6 class="font-weight-bold text-muted mb-1">Arsip Nonaktif Kosong</h6>
                                        <p class="text-muted small mb-0">Tidak ada berkas geospasial yang sedang diarsipkan.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @else
            <!-- ═══ TABEL FILE SPASIAL AKTIF ═══ -->
            <div class="table-responsive gis-table-capsule">
                <table class="table table-hover align-middle mb-0" style="font-size:0.87rem;" id="tableGisData">
                    <thead style="background:#f8fafc;border-bottom:2px solid #e2e8f0;">
                        <tr class="text-muted font-weight-bold text-uppercase" style="font-size:0.75rem;letter-spacing:0.5px;">
                            <th width="40" class="text-center align-middle">
                                <input type="checkbox" id="checkAll" onchange="toggleAllChecks(this)" style="cursor:pointer; width:15px; height:15px; accent-color:#10143a;">
                            </th>
                            <th width="45" class="text-center align-middle">No.</th>
                            <th class="align-middle">Nama File Spasial</th>
                            <th width="175" class="align-middle">Kategori Master Data</th>
                            <th width="110" class="align-middle">Ukuran</th>
                            <th width="165" class="align-middle">Waktu Terdaftar</th>
                            <th width="110" class="text-center align-middle">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($fileList as $index => $file)
                            @php
                                $catInfo = $catLabels[$file['category']] ?? ['Lainnya', '#64748b', 'fa-file'];
                            @endphp
                            <tr class="table-gis-row" style="border-bottom:1px solid #f1f5f9;">
                                <td class="text-center align-middle">
                                    <input type="checkbox" class="file-check" value="{{ $file['name'] }}" onchange="updateBulkCount()" style="cursor:pointer; width:15px; height:15px; accent-color:#10143a;">
                                </td>
                                <td class="text-center text-muted align-middle font-weight-bold">
                                    {{ ($offset ?? 0) + $index + 1 }}
                                </td>
                                <td class="align-middle">
                                    <div class="d-flex align-items-center">
                                        <div class="mr-3 rounded d-flex align-items-center justify-content-center flex-shrink-0" style="width:36px;height:36px;background:#f8fafc;color:#475569;border:1px solid #e2e8f0;border-radius:10px !important;">
                                            <i class="fas fa-file-code"></i>
                                        </div>
                                        <div style="min-width:0;">
                                            <div class="font-weight-bold text-dark" style="word-break:break-word;overflow-wrap:anywhere;line-height:1.4;" title="{{ $file['name'] }}">
                                                {{ $file['name'] }}
                                            </div>
                                            <div class="d-flex align-items-center mt-1" style="gap:6px;">
                                                <span class="badge badge-light border text-muted" style="font-size:0.68rem;padding:2px 6px;border-radius:4px;">
                                                    .{{ strtoupper($file['extension']) }}
                                                </span>
                                                <span class="text-muted" style="font-size:0.72rem;">&bull; Terdaftar di WebGIS</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="align-middle">
                                    <span class="badge px-2 py-1 font-weight-bold" style="background:{{ $catInfo[1] }}15;color:{{ $catInfo[1] }};border:1px solid {{ $catInfo[1] }}30;border-radius:6px;font-size:0.75rem;">
                                        <i class="fas {{ $catInfo[2] }} mr-1"></i>{{ $catInfo[0] }}
                                    </span>
                                </td>
                                <td class="align-middle font-weight-bold text-secondary" style="font-family:'SFMono-Regular',Consolas,monospace;font-size:0.82rem;">
                                    {{ $file['size'] }}
                                </td>
                                <td class="align-middle text-muted" style="font-size:0.8rem;">
                                    <div class="d-flex align-items-center">
                                        <i class="far fa-clock text-muted mr-2" style="font-size:0.82rem;opacity:0.7;"></i>
                                        <span>{{ $file['date'] }}</span>
                                    </div>
                                </td>
                                <td class="text-center align-middle">
                                    <div class="d-flex align-items-center justify-content-center" style="gap:8px;">
                                        <!-- Tombol Edit Ramping (Clean Neutral State) -->
                                        <button type="button" class="btn btn-sm shadow-xs d-inline-flex align-items-center justify-content-center" style="width:32px; height:32px; border-radius:8px; background:#f8fafc; color:#475569; border:1px solid #e2e8f0; transition:all 0.18s ease;" title="Ubah Nama File" onmouseover="this.style.background='#10143a'; this.style.color='#ffffff'; this.style.borderColor='#10143a';" onmouseout="this.style.background='#f8fafc'; this.style.color='#475569'; this.style.borderColor='#e2e8f0';" onclick="openRenameModal('{{ $file['name'] }}')">
                                            <i class="fas fa-pen fa-xs"></i>
                                        </button>
                                        <!-- Tombol Nonaktifkan ke Arsip (Clean Neutral State) -->
                                        <button type="button" class="btn btn-sm shadow-xs d-inline-flex align-items-center justify-content-center" style="width:32px; height:32px; border-radius:8px; background:#f8fafc; color:#64748b; border:1px solid #e2e8f0; transition:all 0.18s ease;" title="Pindahkan ke Arsip Nonaktif" onmouseover="this.style.background='#dc2626'; this.style.color='#ffffff'; this.style.borderColor='#dc2626';" onmouseout="this.style.background='#f8fafc'; this.style.color='#64748b'; this.style.borderColor='#e2e8f0';" onclick="confirmDelete('{{ $file['name'] }}')">
                                            <i class="fas fa-trash fa-xs"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="py-4">
                                        <i class="fas fa-folder-open fa-3x text-muted mb-3 d-block" style="opacity:0.4;"></i>
                                        <h6 class="font-weight-bold text-muted mb-1">Belum ada file GeoJSON yang cocok</h6>
                                        <p class="text-muted small mb-3">Klik tombol "Upload File Baru" di atas untuk menambahkan data spasial baru.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @endif

            <!-- Bagian Bawah: Info & Navigasi Halaman ala Referensi -->
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center mt-4 pt-3 border-top" style="gap:12px;">
                <div class="text-muted small">
                    @php
                        $startItem = ($totalItems ?? 0) > 0 ? ($offset ?? 0) + 1 : 0;
                        $endItem = min(($offset ?? 0) + count($fileList), $totalItems ?? 0);
                    @endphp
                    Menampilkan <strong>{{ $startItem }}</strong> &ndash; <strong>{{ $endItem }}</strong> dari <strong>{{ $totalItems ?? 0 }}</strong> berkas spasial
                </div>

                @if(($totalPages ?? 1) > 1)
                <div>
                    <nav aria-label="Page navigation">
                        <ul class="pagination pagination-sm mb-0">
                            {{-- Previous --}}
                            <li class="page-item {{ ($currentPage ?? 1) <= 1 ? 'disabled' : '' }}">
                                <a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => max(1, ($currentPage ?? 1) - 1)]) }}" aria-label="Previous">
                                    <span aria-hidden="true">&lsaquo;</span>
                                </a>
                            </li>

                            {{-- Numbers --}}
                            @for($p = 1; $p <= $totalPages; $p++)
                                <li class="page-item {{ ($currentPage ?? 1) == $p ? 'active' : '' }}">
                                    <a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => $p]) }}" style="{{ ($currentPage ?? 1) == $p ? 'background:#10143a;border-color:#10143a;color:#ffffff;' : '' }}">{{ $p }}</a>
                                </li>
                            @endfor

                            {{-- Next --}}
                            <li class="page-item {{ ($currentPage ?? 1) >= $totalPages ? 'disabled' : '' }}">
                                <a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => min($totalPages, ($currentPage ?? 1) + 1)]) }}" aria-label="Next">
                                    <span aria-hidden="true">&rsaquo;</span>
                                </a>
                            </li>
                        </ul>
                    </nav>
                </div>
                @endif
            </div>

        </div>
    </div>

</div>

<!-- ==========================================
     MODAL UPLOAD FILE GEOJSON
     ========================================== -->
<div class="modal fade" id="modalUpload" tabindex="-1" role="dialog" aria-labelledby="modalUploadLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width:880px; width:95%;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:18px; overflow:hidden;">
            <!-- Header Modal Resmi BWS Kalimantan I -->
            <div class="modal-header text-white py-3 px-4" style="background: linear-gradient(135deg, #0d1033 0%, #161b46 100%); border-bottom: 2px solid #fad605;">
                <div class="d-flex align-items-center">
                    <div class="mr-3 d-flex align-items-center justify-content-center shadow-sm" style="width:42px;height:42px;background:rgba(255,255,255,0.18);border-radius:12px;border:1.5px solid rgba(255,255,255,0.35);">
                        <i class="fas fa-cloud-upload-alt fa-lg text-white"></i>
                    </div>
                    <div>
                        <h5 class="modal-title font-weight-bold text-white mb-0" id="modalUploadLabel" style="font-size:1.15rem;letter-spacing:0.3px;">
                            Unggah Data Geospasial Irigasi
                        </h5>
                        <small style="color:rgba(255,255,255,0.88);font-size:0.78rem;">
                            Balai Wilayah Sungai Kalimantan I &bull; Direktorat Jenderal Sumber Daya Air
                        </small>
                    </div>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="outline:none;opacity:0.85;">
                    <span aria-hidden="true" style="font-size:1.6rem;">&times;</span>
                </button>
            </div>
            
            <form id="formUploadKelolaGis" action="{{ route('admin.upload') }}" method="POST" enctype="multipart/form-data" onsubmit="handleKelolaGisUpload(this, event)">
                @csrf
                <div class="modal-body p-3 p-md-4" style="background:#f8fafc; max-height:calc(100vh - 165px); overflow-y:auto;">
                    <div class="row" style="row-gap: 16px;">
                        
                        <!-- ═══ KOLOM KIRI (LEBAR 42%): PEMILIHAN FILE & KATEGORI ═══ -->
                        <div class="col-lg-5 col-md-5 d-flex flex-column justify-content-between">
                            
                            <!-- 1. Dropdown Kategori Lapisan Peta -->
                            <div class="form-group mb-3 bg-white p-3 rounded border shadow-sm" style="border-radius:12px !important;">
                                <label class="font-weight-bold text-dark mb-1 d-block" style="font-size:0.82rem;">
                                    <i class="fas fa-layer-group text-primary mr-1"></i> Kategori Lapisan Peta:
                                </label>
                                <select name="kategori" id="selectKategoriUpload" onchange="if (typeof renderPendingNewGeojsons === 'function' && miniMapMode === 'after') renderPendingNewGeojsons();" class="form-control" style="border-radius:8px;font-size:0.82rem;font-weight:600;border:1.5px solid #cbd5e1;height:40px;">
                                    <option value="auto" selected>Otomatis (Sesuai nama file)</option>
                                    <option value="baku">Lahan Baku (DIR Baku)</option>
                                    <option value="fungsional">Lahan Fungsional (Aktif Teraliri)</option>
                                    <option value="potensial">Lahan Potensial (Pengembangan)</option>
                                    <option value="saluran">Jaringan Saluran Air</option>
                                    <option value="bangunan">Bangunan Air &amp; Bendung</option>
                                    <option value="ws_kapuas">Wilayah Sungai Kapuas</option>
                                </select>
                                <small class="text-muted d-block mt-1" style="font-size:0.72rem;line-height:1.35;">
                                    Pilih kategori agar data otomatis masuk ke layer peta yang tepat.
                                </small>
                            </div>

                            <!-- 2. Area Unggah Drag & Drop -->
                            <div class="dropzone-box text-center p-3 rounded bg-white border shadow-sm d-flex flex-column justify-content-center align-items-center" id="dropzoneBox" onclick="document.getElementById('inputUploadGeojson').click()" style="border: 2px dashed #93c5fd !important; border-radius: 12px; cursor: pointer; transition: all 0.2s; min-height: 220px;">
                                <input type="file" name="file_geojson[]" id="inputUploadGeojson" multiple accept=".geojson,.json,.zip" required onchange="handleFileChange(this)" style="display:none;">
                                
                                <div id="dropzoneEmptyState">
                                    <div class="mb-2">
                                        <i class="fas fa-cloud-upload-alt text-primary" style="font-size: 2.4rem; opacity: 0.9;"></i>
                                    </div>
                                    <div class="font-weight-bold text-dark" style="font-size: 0.9rem;">
                                        Pilih File dari Komputer
                                    </div>
                                    <div class="text-muted small mt-1" style="font-size: 0.74rem;">
                                        atau seret &amp; lepas file ke kotak ini
                                    </div>
                                    <div class="mt-2 d-flex justify-content-center flex-wrap" style="gap:4px;">
                                        <span class="badge badge-light border text-primary font-weight-bold px-2 py-1" style="font-size:0.68rem;border-radius:6px;">.GEOJSON</span>
                                        <span class="badge badge-light border text-info font-weight-bold px-2 py-1" style="font-size:0.68rem;border-radius:6px;">.JSON</span>
                                        <span class="badge badge-light border text-secondary font-weight-bold px-2 py-1" style="font-size:0.68rem;border-radius:6px;">.ZIP</span>
                                    </div>
                                    <div class="text-muted small mt-2" style="font-size:0.72rem;">
                                        Maksimal 50 MB per berkas; isi ZIP maksimal 500 MB.
                                    </div>
                                </div>

                                <!-- Pratinjau File Terpilih -->
                                <div id="dropzoneSelectedState" style="display:none; width: 100%;">
                                    <div class="mb-2">
                                        <i class="fas fa-check-circle text-success" style="font-size: 2.2rem;"></i>
                                    </div>
                                    <div class="font-weight-bold text-dark text-truncate px-2" id="selectedFileSummary" style="font-size: 0.88rem;">
                                        File Terpilih
                                    </div>
                                    <div id="selectedFileList" class="text-muted small mt-2 text-left bg-light p-2 rounded border" style="max-height:85px;overflow-y:auto;font-size:0.75rem;"></div>
                                    <button type="button" class="btn btn-sm btn-link text-danger mt-2 font-weight-bold" onclick="clearSelectedFiles(event)" style="font-size:0.75rem;">
                                        <i class="fas fa-times-circle mr-1"></i> Ganti File Lain
                                    </button>
                                </div>
                            </div>

                        </div>

                        <!-- ═══ KOLOM KANAN (LEBAR 58%): PEMILAH BERKAS SPASIAL (SINGLE UNIFIED CARD) ═══ -->
                        <div class="col-lg-7 col-md-7 d-flex flex-column">
                            <div class="card border-0 shadow-sm flex-fill d-flex flex-column" style="border-radius:12px; overflow:hidden; background:#ffffff; min-height:340px;">
                                
                                <!-- Header Card Pemilah + Tab Mini Peta Sebelum/Sesudah -->
                                <div class="card-header bg-white py-2 px-3 border-bottom d-flex align-items-center justify-content-between flex-wrap" style="gap:6px;">
                                    <div style="min-width:0;">
                                        <div class="font-weight-bold text-dark d-flex align-items-center" style="font-size:0.86rem;">
                                            <i class="fas fa-layer-group text-primary mr-2"></i>
                                            <span id="rightColTitle">Pemilah Berkas Spasial</span>
                                        </div>
                                        <div class="text-muted small text-truncate" id="zipPickerSummary" style="font-size:0.73rem;">
                                            Pilih berkas .geojson atau .zip di sebelah kiri
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center flex-wrap" style="gap:6px;">
                                        <!-- Tab Pilihan: Daftar Berkas vs Mini Peta -->
                                        <div class="btn-group btn-group-sm" id="uploadRightTabs">
                                            <button type="button" id="tabBtnList" class="btn btn-primary btn-sm py-1 px-2 font-weight-bold" style="font-size:0.72rem;border-radius:6px 0 0 6px;" onclick="switchUploadRightTab('list')">
                                                <i class="fas fa-list mr-1"></i> Berkas
                                            </button>
                                            <button type="button" id="tabBtnMiniMap" class="btn btn-outline-primary btn-sm py-1 px-2 font-weight-bold" style="font-size:0.72rem;border-radius:0 6px 6px 0;" onclick="switchUploadRightTab('map')">
                                                <i class="fas fa-map-marked-alt mr-1"></i> Mini Peta
                                            </button>
                                        </div>
                                        <div id="zipActionButtons" class="btn-group btn-group-sm" style="display:none;">
                                            <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2 font-weight-bold" style="font-size:0.72rem;border-radius:6px 0 0 6px;" onclick="toggleAllZipEntries(true)">
                                                Pilih Semua
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 font-weight-bold" style="font-size:0.72rem;border-radius:0 6px 6px 0;" onclick="toggleAllZipEntries(false)">
                                                Kosongkan
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Filter Pencarian Cepat (Hanya muncul jika file ZIP memiliki banyak berkas) -->
                                <div id="zipSearchContainer" class="p-2 bg-light border-bottom" style="display:none;">
                                    <div class="input-group input-group-sm">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text bg-white border-right-0" style="font-size:0.75rem;"><i class="fas fa-search text-muted"></i></span>
                                        </div>
                                        <input type="text" id="searchZipEntry" class="form-control border-left-0 bg-white" style="font-size:0.78rem;" placeholder="Cari nama layer (contoh: Pemangkat, Kubu, Saluran)..." onkeyup="filterZipEntries(this.value)">
                                    </div>
                                </div>

                                <!-- Kontainer List Berkas / Placeholder Kosong -->
                                <div class="p-2 p-md-3 bg-white flex-fill" id="zipEntriesContainer" style="max-height:220px; overflow-y:auto;">
                                    <!-- Keadaan Default Sebelum File Dipilih -->
                                    <div id="zipDefaultPlaceholder" class="h-100 d-flex flex-column justify-content-center align-items-center text-center p-3 text-muted" style="min-height:200px;">
                                        <div class="mb-2 d-inline-flex align-items-center justify-content-center rounded-circle" style="width:48px;height:48px;background:#eff6ff;color:#2563eb;font-size:20px;">
                                            <i class="fas fa-folder-open"></i>
                                        </div>
                                        <h6 class="font-weight-bold text-dark mb-1" style="font-size:0.88rem;">Menunggu Berkas Unggahan</h6>
                                        <p class="small text-muted mb-0" style="font-size:0.75rem;line-height:1.45;max-width:280px;">
                                            Pilih file <strong>.geojson</strong> satuan atau arsip <strong>.zip</strong> di sebelah kiri. Berkas di dalamnya akan langsung tampil di sini untuk Anda pilah.
                                        </p>
                                    </div>
                                </div>

                                <!-- Kontainer Mini Peta Preview (Sebelum vs Sesudah Upload) -->
                                <div id="miniMapPreviewContainer" class="p-2 bg-white flex-fill" style="display:none;">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap mb-2" style="gap:6px;">
                                        <div class="btn-group btn-group-sm" role="group">
                                            <button type="button" id="btnMiniBefore" onclick="setMiniMapMode('before')" class="btn btn-outline-secondary btn-sm font-weight-bold" style="font-size:0.72rem; border-radius:6px 0 0 6px;">
                                                <i class="fas fa-history mr-1"></i> Sebelum Upload
                                            </button>
                                            <button type="button" id="btnMiniAfter" onclick="setMiniMapMode('after')" class="btn btn-primary btn-sm font-weight-bold" style="font-size:0.72rem; border-radius:0 6px 6px 0;">
                                                <i class="fas fa-plus-circle mr-1"></i> Sesudah Upload
                                            </button>
                                        </div>
                                        <div class="d-flex align-items-center" style="gap:6px;">
                                            <button type="button" id="btnFocusNewData" onclick="zoomToNewUpload()" class="btn btn-outline-primary btn-sm font-weight-bold" style="font-size:0.7rem; padding:2px 8px; border-radius:6px; display:none;" title="Zoom ke lokasi data yang baru dipilih">
                                                <i class="fas fa-crosshairs mr-1"></i> Fokus Data Baru
                                            </button>
                                            <span class="badge badge-light border" style="font-size:0.68rem;">Warna sesuai kategori peta</span>
                                        </div>
                                    </div>
                                    <div id="uploadMiniMap" style="height:310px; width:100%; border-radius:8px; border:1px solid #cbd5e1; background:#f1f5f9;"></div>
                                    <div id="miniMapStatusNote" class="text-muted mt-1" style="font-size:0.71rem;">
                                        Menampilkan pratinjau perbandingan data lama dan data yang baru diunggah.
                                    </div>
                                </div>

                                <!-- Footer Card Pemilah -->
                                <div class="card-footer bg-light py-2 px-3 d-flex align-items-center justify-content-between border-top">
                                    <span class="small font-weight-bold text-dark" id="zipSelectedCounter" style="font-size:0.76rem;">
                                        Belum ada file dipilih
                                    </span>
                                    <small class="text-muted" style="font-size:0.71rem;">
                                        <i class="fas fa-check-circle text-success mr-1"></i>Ekstraksi Cepat BWS Kalbar
                                    </small>
                                </div>

                            </div>
                        </div>

                    </div>

                    <!-- Indikator Status Proses -->
                    <div id="kelolaGisUploadStatus" class="alert alert-info py-2 px-3 small font-weight-bold text-primary mt-3 mb-0" style="display:none;border-radius:8px;background:#eff6ff;border:1px solid #bfdbfe;">
                        <i class="fas fa-spinner fa-spin mr-1"></i> Memproses unggahan ke server BWS Kalimantan I...
                    </div>

                </div>

                <div class="modal-footer bg-white border-top py-3 px-4 d-flex justify-content-between align-items-center">
                    <small class="text-muted" style="font-size:0.75rem;">
                        <i class="fas fa-shield-alt text-success mr-1"></i> Data Spasial Resmi BWS Kalimantan I &bull; Maks. 256 MB
                    </small>
                    <div style="gap:8px;" class="d-flex">
                        <button type="button" class="btn btn-light border font-weight-bold px-3 btn-sm" data-dismiss="modal" style="border-radius:8px;">Batal</button>
                        <button type="submit" id="btnKelolaGisSubmit" class="btn text-white font-weight-bold px-4 btn-sm shadow-sm" style="background:#10143a;border-color:#10143a;border-radius:8px;" onmouseover="this.style.background='#1c2262';" onmouseout="this.style.background='#10143a';">
                            <i class="fas fa-cloud-upload-alt mr-1 text-warning"></i> Mulai Unggah
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==========================================
     MODAL EDIT / RENAME FILE
     ========================================== -->
<div class="modal fade" id="modalRename" tabindex="-1" role="dialog" aria-labelledby="modalRenameLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width:480px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:14px;overflow:hidden;">
            <div class="modal-header py-3 px-4 border-bottom" style="background:#f8fafc;">
                <h5 class="modal-title font-weight-bold text-dark" id="modalRenameLabel" style="font-size:1rem;">
                    <i class="fas fa-pen mr-2 text-primary"></i>Edit Nama File Spasial
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('admin.rename') }}" method="POST">
                @csrf
                <input type="hidden" name="old_name" id="renameOldName">
                <div class="modal-body p-4 bg-white">
                    <div class="mb-3">
                        <label class="font-weight-bold small text-muted mb-1">Nama File Saat Ini:</label>
                        <div class="p-2 bg-light border rounded small font-weight-bold text-dark" id="renameOldNameDisplay" style="word-break:break-all;"></div>
                    </div>
                    <div class="mb-2">
                        <label class="font-weight-bold small text-dark mb-1">Nama File Baru:</label>
                        <input type="text" name="new_name" id="renameNewName" class="form-control form-control-sm" required placeholder="Masukkan nama file baru...">
                        <small class="text-muted mt-1 d-block" style="font-size:0.75rem;">
                            Ekstensi <code>.geojson</code> akan otomatis disertakan jika tidak ditulis.
                        </small>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top py-2 px-4">
                    <button type="button" class="btn btn-light border font-weight-bold btn-sm px-3" data-dismiss="modal" style="border-radius:6px;">Batal</button>
                    <button type="submit" class="btn text-white font-weight-bold btn-sm px-4 shadow-sm" style="background:#10143a;border-color:#10143a;border-radius:6px;" onmouseover="this.style.background='#1c2262';" onmouseout="this.style.background='#10143a';">
                        <i class="fas fa-check mr-1 text-warning"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==========================================
     MODAL KONFIRMASI SOFT DELETE (KE ARSIP NONAKTIF)
     ========================================== -->
<div class="modal fade" id="modalDelete" tabindex="-1" role="dialog" aria-labelledby="modalDeleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius:14px;overflow:hidden;">
            <div class="modal-body p-4 text-center">
                <div class="mx-auto rounded-circle d-flex align-items-center justify-content-center mb-3" style="width:54px;height:54px;background:#fff7ed;color:#ea580c;">
                    <i class="fas fa-archive fa-lg"></i>
                </div>
                <h6 class="font-weight-bold text-dark mb-1">Pindahkan ke Arsip Nonaktif?</h6>
                <p class="text-muted small mb-0 font-weight-bold" id="deleteFileName" style="word-break:break-all;"></p>
                <small class="text-muted d-block mt-2" style="font-size:0.75rem;">
                    Berkas akan disembunyikan dari peta publik, namun tetap tersimpan aman di <strong>Arsip Nonaktif</strong> dan dapat dipulihkan kembali kapan saja.
                </small>
            </div>
            <div class="modal-footer border-0 bg-light justify-content-center py-3" style="gap:8px;">
                <button type="button" class="btn btn-light border font-weight-bold btn-sm px-3" data-dismiss="modal" style="border-radius:6px;">Batal</button>
                <form id="formDelete" action="{{ route('admin.delete') }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="file_name" id="deleteFileInput">
                    <button type="submit" class="btn btn-warning text-white font-weight-bold btn-sm px-3" style="background:#ea580c;border-color:#ea580c;border-radius:6px;">
                        <i class="fas fa-archive mr-1"></i>Pindahkan ke Arsip
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Form Tersembunyi untuk Bulk Delete -->
<form id="formBulkDelete" action="{{ route('admin.delete-bulk') }}" method="POST" style="display:none;">
    @csrf
    @method('DELETE')
    <div id="bulkDeleteInputs"></div>
</form>

@endsection

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    .mini-map-popup .leaflet-popup-content-wrapper {
        padding: 0;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.18);
    }
    .mini-map-popup .leaflet-popup-content {
        margin: 0;
        min-width: 160px;
        max-width: 200px;
    }
    .mini-popup-header {
        background: #10143a;
        color: #ffffff;
        padding: 5px 9px;
        font-size: 0.68rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .mini-popup-body {
        padding: 5px 8px;
        background: #ffffff;
        font-size: 0.65rem;
        color: #1e293b;
        max-height: 75px;
        overflow-y: auto;
    }
    .mini-popup-table {
        width: 100%;
        border-collapse: collapse;
    }
    .mini-popup-table td {
        padding: 1.5px 3px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: top;
        line-height: 1.25;
    }
    .mini-popup-key {
        color: #64748b;
        font-weight: 600;
        width: 42%;
    }
    .mini-popup-val {
        color: #0f172a;
        font-weight: 700;
    }
    .table-gis-row {
        transition: background-color 0.15s ease-in-out;
    }
    .table-gis-row:hover {
        background-color: #f1f7ff !important;
    }
    .table-gis-row.row-selected {
        background-color: #eff6ff !important;
    }
    .zip-entry-row {
        transition: all 0.15s ease-in-out;
        border-color: #e2e8f0 !important;
        cursor: pointer;
    }
    .zip-entry-row:hover {
        background-color: #eff6ff !important;
        border-color: #93c5fd !important;
        box-shadow: 0 2px 4px rgba(37,99,235,0.06);
    }
    .zip-entry-row input[type="checkbox"] {
        cursor: pointer;
    }

    /* ── KAPSUL NAVIGASI TAB & BINGKAI TABEL (SIPDIRA EXECUTIVE STYLE) ── */
    .gis-tab-capsule {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px;
        padding: 4px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 9999px;
    }
    .gis-tab-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 16px;
        border-radius: 9999px;
        font-size: 0.82rem;
        font-weight: 600;
        color: #475569;
        text-decoration: none !important;
        transition: all 0.18s ease;
        line-height: 1.2;
    }
    .gis-tab-pill:hover {
        background: rgba(255, 255, 255, 0.85);
        color: #0f172a;
    }
    .gis-tab-pill .gis-tab-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 22px;
        height: 20px;
        padding: 0 7px;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 700;
        background: #e2e8f0;
        color: #334155;
        transition: all 0.18s ease;
    }
    .gis-tab-pill.is-active {
        background: #10143a;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(16, 20, 58, 0.2);
    }
    .gis-tab-pill.is-active .gis-tab-count {
        background: rgba(255, 255, 255, 0.18);
        color: #ffffff;
    }
    .gis-tab-pill.is-archive-active {
        background: #dc2626;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(220, 38, 38, 0.22);
    }
    .gis-tab-pill.is-archive-active .gis-tab-count {
        background: rgba(255, 255, 255, 0.2);
        color: #ffffff;
    }
    .gis-table-capsule {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #ffffff;
        overflow-x: auto;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.03);
    }
    .gis-table-capsule .table thead th {
        border-top: none;
    }
    .gis-table-capsule .table tbody tr:last-child {
        border-bottom: none !important;
    }
</style>
@endpush

@push('scripts')
<script src="{{ asset('js/gis-upload.js') }}"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/proj4js/2.9.0/proj4.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script>
    if (typeof proj4 !== 'undefined') {
        proj4.defs('EPSG:32649', '+proj=utm +zone=49 +datum=WGS84 +units=m +no_defs');
        proj4.defs('EPSG:32749', '+proj=utm +zone=49 +south +datum=WGS84 +units=m +no_defs');
        proj4.defs('EPSG:32648', '+proj=utm +zone=48 +datum=WGS84 +units=m +no_defs');
        proj4.defs('EPSG:32748', '+proj=utm +zone=48 +south +datum=WGS84 +units=m +no_defs');
    }

    function miniProjectCoord(x, y, wkid) {
        if (typeof x !== 'number' || typeof y !== 'number' || isNaN(x) || isNaN(y)) return [x, y];
        if (Math.abs(x) <= 180 && Math.abs(y) <= 90) return [x, y];
        if (Math.abs(x) >= 5000000 && Math.abs(x) <= 20000000 && Math.abs(y) <= 2000000) {
            var lon = (x / 6378137.0) * (180.0 / Math.PI);
            var lat = (2.0 * Math.atan(Math.exp(y / 6378137.0)) - (Math.PI / 2.0)) * (180.0 / Math.PI);
            return [lon, lat];
        }
        try {
            var wkidStr = String(wkid || '');
            if (wkid === 54034 || wkidStr.indexOf('54034') !== -1) {
                return [(x / 6378137.0) * (180.0 / Math.PI), (2.0 * Math.atan(Math.exp(y / 6378137.0)) - (Math.PI / 2.0)) * (180.0 / Math.PI)];
            }
            if (typeof proj4 !== 'undefined') {
                if (wkid === 3857 || wkidStr.indexOf('3857') !== -1) return proj4('EPSG:3857', 'EPSG:4326', [x, y]);
                if (wkid === 32649 || wkidStr.indexOf('32649') !== -1) return proj4('EPSG:32649', 'EPSG:4326', [x, y]);
                if (wkid === 32749 || wkidStr.indexOf('32749') !== -1) return proj4('EPSG:32749', 'EPSG:4326', [x, y]);
                if (wkid && proj4.defs['EPSG:' + wkid]) return proj4('EPSG:' + wkid, 'EPSG:4326', [x, y]);
                if (x > 100000 && x < 1000000) return proj4('EPSG:32649', 'EPSG:4326', [x, y]);
            }
        } catch (e) {}
        return [x, y];
    }

    function miniTransformCoords(coords, geomType, wkid) {
        if (!coords) return coords;
        if (geomType === 'Point') return miniProjectCoord(coords[0], coords[1], wkid);
        if (geomType === 'LineString' || geomType === 'MultiPoint') return coords.map(function(c) { return miniProjectCoord(c[0], c[1], wkid); });
        if (geomType === 'Polygon' || geomType === 'MultiLineString') return coords.map(function(r) { return r.map(function(c) { return miniProjectCoord(c[0], c[1], wkid); }); });
        if (geomType === 'MultiPolygon') return coords.map(function(p) { return p.map(function(r) { return r.map(function(c) { return miniProjectCoord(c[0], c[1], wkid); }); }); });
        return coords;
    }

    function normalizeToStandardGeoJson(data) {
        if (!data) return null;
        var wkid = null;
        if (data.crs && data.crs.properties && data.crs.properties.name) wkid = String(data.crs.properties.name);
        else if (data.spatialReference) wkid = data.spatialReference.wkid || data.spatialReference.latestWkid;

        if (data.type === 'FeatureCollection' && Array.isArray(data.features)) {
            data.features.forEach(function(f) {
                if (f.geometry && f.geometry.coordinates) {
                    f.geometry.coordinates = miniTransformCoords(f.geometry.coordinates, f.geometry.type, wkid);
                }
            });
            return data;
        }
        if (!data.features || !Array.isArray(data.features)) return null;

        var geomType = data.geometryType;
        var gj = { type: 'FeatureCollection', features: [] };
        data.features.forEach(function(f, idx) {
            if (!f.geometry) return;
            var geom = null;
            if (geomType === 'esriGeometryPoint' || (f.geometry.x !== undefined && f.geometry.y !== undefined)) {
                var pt = miniProjectCoord(f.geometry.x, f.geometry.y, wkid);
                geom = { type: 'Point', coordinates: [pt[0], pt[1]] };
            } else if (geomType === 'esriGeometryPolyline' || f.geometry.paths) {
                var paths = f.geometry.paths || [];
                if (paths.length === 1) geom = { type: 'LineString', coordinates: paths[0].map(function(c) { return miniProjectCoord(c[0], c[1], wkid); }) };
                else if (paths.length > 1) geom = { type: 'MultiLineString', coordinates: paths.map(function(p) { return p.map(function(c) { return miniProjectCoord(c[0], c[1], wkid); }); }) };
            } else if (geomType === 'esriGeometryPolygon' || f.geometry.rings) {
                var rings = f.geometry.rings || [];
                if (rings.length > 0) geom = { type: 'Polygon', coordinates: rings.map(function(r) { return r.map(function(c) { return miniProjectCoord(c[0], c[1], wkid); }); }) };
            }
            if (geom) {
                gj.features.push({
                    type: 'Feature',
                    id: (f.attributes && (f.attributes.FID || f.attributes.OBJECTID)) ? (f.attributes.FID || f.attributes.OBJECTID) : idx,
                    geometry: geom,
                    properties: f.attributes || {}
                });
            }
        });
        return gj;
    }
    var activeZipInstance = null;
    var activeZipEntries = [];
    var uploadMiniMap = null;
    var miniNewLayerGroup = null;
    var miniMapMode = 'after';
    var pendingNewGeojsons = []; // Array of { name, data }
    var firstFeatureForPopup = null;

    function initUploadMiniMap() {
        if (uploadMiniMap) {
            setTimeout(function() { uploadMiniMap.invalidateSize(false); }, 120);
            return;
        }
        var el = document.getElementById('uploadMiniMap');
        if (!el || typeof L === 'undefined') return;

        uploadMiniMap = L.map('uploadMiniMap', {
            center: [-0.15, 109.85],
            zoom: 7,
            zoomControl: true
        });
        uploadMiniMap.createPane('newUploadPane');
        uploadMiniMap.getPane('newUploadPane').style.zIndex = 650;

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OSM'
        }).addTo(uploadMiniMap);

        miniNewLayerGroup = L.layerGroup().addTo(uploadMiniMap);
    }

    function detectMiniMapCategory(fileName) {
        var sel = document.getElementById('selectKategoriUpload');
        if (sel && sel.value && sel.value !== 'auto') {
            return sel.value;
        }
        var lower = (fileName || '').toLowerCase();
        if (lower.includes('kapuas') || lower.startsWith('ws') || lower.includes('das')) return 'ws_kapuas';
        if (lower.includes('fungsional')) return 'fungsional';
        if (lower.includes('potensial')) return 'potensial';
        if (lower.includes('saluran')) return 'saluran';
        if (lower.includes('bangunan') || lower.includes('bendung')) return 'bangunan';
        if (lower.includes('baku')) return 'baku';
        return 'baku';
    }

    function getMiniMapCategoryStyle(category) {
        switch (category) {
            case 'baku':
                return { color: '#059669', fillColor: '#10b981', fillOpacity: 0.45, opacity: 0.95, weight: 2.5 };
            case 'fungsional':
                return { color: '#1d4ed8', fillColor: '#3b82f6', fillOpacity: 0.45, opacity: 0.95, weight: 2.5 };
            case 'potensial':
                return { color: '#d97706', fillColor: '#f59e0b', fillOpacity: 0.45, opacity: 0.95, weight: 2.5 };
            case 'saluran':
                return { color: '#0284c7', opacity: 0.95, weight: 3.5 };
            case 'bangunan':
                return { color: '#dc2626', fillColor: '#f87171', fillOpacity: 0.95, opacity: 1, radius: 7, weight: 2 };
            case 'ws_kapuas':
                return { color: '#7c3aed', fillColor: '#8b5cf6', fillOpacity: 0.25, opacity: 0.95, weight: 2 };
            default:
                return { color: '#475569', fillColor: '#94a3b8', fillOpacity: 0.45, opacity: 0.95, weight: 2 };
        }
    }

    function buildMiniPopupHtml(fileName, props) {
        var html = '<div class="mini-popup-header"><i class="fas fa-layer-group text-warning"></i><span style="word-break:break-all;">' + fileName + '</span></div>';
        html += '<div class="mini-popup-body"><table class="mini-popup-table">';
        var shown = 0;
        if (props) {
            for (var key in props) {
                if (!Object.prototype.hasOwnProperty.call(props, key)) continue;
                var upperKey = key.toUpperCase();
                if (upperKey === 'FID' || upperKey === 'ID' || upperKey === 'OBJECTID') continue;
                var val = props[key];
                if (val === null || val === undefined || String(val).trim() === '') continue;
                html += '<tr><td class="mini-popup-key">' + key + '</td><td class="mini-popup-val">' + val + '</td></tr>';
                shown++;
                if (shown >= 3) break;
            }
        }
        if (shown === 0) {
            html += '<tr><td class="mini-popup-val">Berkas siap diunggah</td></tr>';
        }
        html += '</table></div>';
        return html;
    }

    function switchUploadRightTab(tab) {
        var listBox = document.getElementById('zipEntriesContainer');
        var searchBox = document.getElementById('zipSearchContainer');
        var mapBox = document.getElementById('miniMapPreviewContainer');
        var btnList = document.getElementById('tabBtnList');
        var btnMap = document.getElementById('tabBtnMiniMap');

        if (tab === 'map') {
            if (listBox) listBox.style.display = 'none';
            if (searchBox) searchBox.style.display = 'none';
            if (mapBox) mapBox.style.display = 'block';
            if (btnList) { btnList.className = 'btn btn-outline-primary btn-sm py-1 px-2 font-weight-bold'; }
            if (btnMap) { btnMap.className = 'btn btn-primary btn-sm py-1 px-2 font-weight-bold'; }
            initUploadMiniMap();
            setMiniMapMode(miniMapMode);
        } else {
            if (mapBox) mapBox.style.display = 'none';
            if (listBox) listBox.style.display = 'block';
            if (btnMap) { btnMap.className = 'btn btn-outline-primary btn-sm py-1 px-2 font-weight-bold'; }
            if (btnList) { btnList.className = 'btn btn-primary btn-sm py-1 px-2 font-weight-bold'; }
            if (activeZipEntries.length > 5 && searchBox) {
                searchBox.style.display = 'block';
            }
        }
    }

    function setMiniMapMode(mode) {
        miniMapMode = mode;
        var btnBefore = document.getElementById('btnMiniBefore');
        var btnAfter = document.getElementById('btnMiniAfter');
        var note = document.getElementById('miniMapStatusNote');

        if (mode === 'before') {
            if (btnBefore) btnBefore.className = 'btn btn-primary btn-sm font-weight-bold';
            if (btnAfter) btnAfter.className = 'btn btn-outline-secondary btn-sm font-weight-bold';
            if (uploadMiniMap) {
                uploadMiniMap.closePopup();
                if (miniNewLayerGroup && uploadMiniMap.hasLayer(miniNewLayerGroup)) {
                    uploadMiniMap.removeLayer(miniNewLayerGroup);
                }
                if (lastNewUploadBounds && lastNewUploadBounds.isValid()) {
                    uploadMiniMap.invalidateSize(false);
                    uploadMiniMap.fitBounds(lastNewUploadBounds, { padding: [26, 26], maxZoom: 13, animate: false });
                }
            }
            if (note) note.innerHTML = '<i class="fas fa-map-marked text-secondary mr-1"></i> Menampilkan <b>Sebelum Upload</b> (peta kosong sebelum file diunggah).';
        } else {
            if (btnAfter) btnAfter.className = 'btn btn-primary btn-sm font-weight-bold';
            if (btnBefore) btnBefore.className = 'btn btn-outline-secondary btn-sm font-weight-bold';
            if (miniNewLayerGroup && uploadMiniMap && !uploadMiniMap.hasLayer(miniNewLayerGroup)) {
                uploadMiniMap.addLayer(miniNewLayerGroup);
            }
            renderPendingNewGeojsons();
            if (note) {
                note.innerHTML = pendingNewGeojsons.length > 0
                    ? '<i class="fas fa-check-circle text-success mr-1"></i> Menampilkan <b>Sesudah Upload</b>: <b>' + pendingNewGeojsons[0].name + '</b>.'
                    : '<i class="fas fa-info-circle text-primary mr-1"></i> Pilih file .geojson / .zip untuk melihat pratinjau di sini.';
            }
        }
    }

    var lastNewUploadBounds = null;

    function zoomToNewUpload() {
        if (!uploadMiniMap || !lastNewUploadBounds || !lastNewUploadBounds.isValid()) return;
        uploadMiniMap.invalidateSize(false);
        uploadMiniMap.fitBounds(lastNewUploadBounds, { padding: [26, 26], maxZoom: 13, animate: false });
        if (firstFeatureForPopup && miniMapMode === 'after') {
            try {
                firstFeatureForPopup.openPopup();
            } catch (e) {}
        }
    }

    function renderPendingNewGeojsons() {
        if (!miniNewLayerGroup || !uploadMiniMap) return;
        uploadMiniMap.invalidateSize(false);
        miniNewLayerGroup.clearLayers();
        firstFeatureForPopup = null;
        var combinedBounds = null;
        pendingNewGeojsons.forEach(function(item) {
            try {
                var stdData = normalizeToStandardGeoJson(item.data);
                if (!stdData || !stdData.features || stdData.features.length === 0) return;
                var cat = detectMiniMapCategory(item.name);
                var st = getMiniMapCategoryStyle(cat);
                var layer = L.geoJSON(stdData, {
                    pane: 'newUploadPane',
                    style: function() { return st; },
                    pointToLayer: function(feat, latlng) {
                        var ptStyle = Object.assign({}, st, { pane: 'newUploadPane' });
                        return L.circleMarker(latlng, ptStyle);
                    },
                    onEachFeature: function(feat, fLayer) {
                        var popupHtml = buildMiniPopupHtml(item.name, feat.properties || {});
                        fLayer.bindPopup(popupHtml, { className: 'mini-map-popup', maxWidth: 200, minWidth: 160 });
                        if (!firstFeatureForPopup) {
                            firstFeatureForPopup = fLayer;
                        }
                    }
                }).addTo(miniNewLayerGroup);
                if (typeof layer.bringToFront === 'function') {
                    layer.bringToFront();
                }
                var b = layer.getBounds();
                if (b && b.isValid()) {
                    combinedBounds = combinedBounds ? combinedBounds.extend(b) : b;
                }
            } catch (e) {
                console.warn('Preview GeoJSON error:', e);
            }
        });
        lastNewUploadBounds = combinedBounds;
        var focusBtn = document.getElementById('btnFocusNewData');
        if (focusBtn) {
            focusBtn.style.display = (combinedBounds && combinedBounds.isValid()) ? 'inline-flex' : 'none';
        }
        if (combinedBounds && combinedBounds.isValid()) {
            zoomToNewUpload();
            setTimeout(zoomToNewUpload, 220);
            setTimeout(zoomToNewUpload, 450);
        }
    }

    async function extractPreviewGeojsons(files) {
        pendingNewGeojsons = [];
        for (var i = 0; i < files.length; i++) {
            var f = files[i];
            var lower = f.name.toLowerCase();
            if (lower.endsWith('.geojson') || lower.endsWith('.json')) {
                try {
                    var txt = await f.text();
                    var parsed = JSON.parse(txt);
                    pendingNewGeojsons.push({ name: f.name, data: parsed });
                } catch (e) {}
            } else if (lower.endsWith('.zip')) {
                var loadedFromZip = false;
                if (typeof JSZip !== 'undefined') {
                    try {
                        var zip = await JSZip.loadAsync(f);
                        var geoNames = Object.keys(zip.files).filter(function(n) {
                            return !zip.files[n].dir && (n.toLowerCase().endsWith('.geojson') || n.toLowerCase().endsWith('.json'));
                        });
                        for (var gIdx = 0; gIdx < Math.min(geoNames.length, 15); gIdx++) {
                            var entryName = geoNames[gIdx];
                            var content = await zip.files[entryName].async('string');
                            pendingNewGeojsons.push({ name: entryName.split('/').pop(), data: JSON.parse(content) });
                            loadedFromZip = true;
                        }
                    } catch (e) {}
                }
                if (!loadedFromZip && typeof shp !== 'undefined') {
                    try {
                        var buf = await f.arrayBuffer();
                        var geo = await shp(buf);
                        if (Array.isArray(geo)) {
                            geo.forEach(function(g, idx) {
                                pendingNewGeojsons.push({ name: g.fileName || (f.name + '_' + (idx + 1)), data: g });
                            });
                        } else if (geo) {
                            pendingNewGeojsons.push({ name: f.name, data: geo });
                        }
                    } catch (e) {}
                }
            }
        }
        if (pendingNewGeojsons.length > 0) {
            switchUploadRightTab('map');
            setMiniMapMode('after');
        }
    }

    async function handleFileChange(input) {
        var files = input.files;
        var emptyState = document.getElementById('dropzoneEmptyState');
        var selectedState = document.getElementById('dropzoneSelectedState');
        var summary = document.getElementById('selectedFileSummary');
        var list = document.getElementById('selectedFileList');
        var summarySub = document.getElementById('zipPickerSummary');
        var actionBtns = document.getElementById('zipActionButtons');
        var searchBox = document.getElementById('zipSearchContainer');
        var container = document.getElementById('zipEntriesContainer');

        activeZipInstance = null;
        activeZipEntries = [];

        if (!files || files.length === 0) {
            clearSelectedFiles();
            return;
        }

        if (emptyState) emptyState.style.display = 'none';
        if (selectedState) selectedState.style.display = 'block';

        if (files.length === 1 && files[0].name.toLowerCase().endsWith('.zip')) {
            var f = files[0];
            var sizeStr = f.size > 1024 * 1024 ? (f.size / (1024 * 1024)).toFixed(2) + ' MB' : (f.size / 1024).toFixed(1) + ' KB';
            summary.innerHTML = '<span class="text-primary font-weight-bold">' + f.name + '</span> (' + sizeStr + ')';
            list.innerHTML = '<div class="d-flex align-items-center justify-content-between p-1"><span><i class="fas fa-file-archive text-warning mr-2"></i>' + f.name + '</span><span class="badge badge-light border text-muted">' + sizeStr + '</span></div>';
            
            // Periksa & bongkar isi file ZIP agar bisa dipilih 1-per-1
            await inspectZipFile(f);
        } else if (files.length === 1) {
            var f = files[0];
            var sizeStr = f.size > 1024 * 1024 ? (f.size / (1024 * 1024)).toFixed(2) + ' MB' : (f.size / 1024).toFixed(1) + ' KB';
            summary.innerHTML = '<span class="text-primary font-weight-bold">' + f.name + '</span> (' + sizeStr + ')';
            list.innerHTML = '<div class="d-flex align-items-center justify-content-between p-1"><span><i class="fas fa-file-code text-primary mr-2"></i>' + f.name + '</span><span class="badge badge-light border text-muted">' + sizeStr + '</span></div>';
            
            if (actionBtns) actionBtns.style.display = 'none';
            if (searchBox) searchBox.style.display = 'none';
            if (summarySub) summarySub.innerHTML = '1 berkas GeoJSON siap diunggah';
            if (container) {
                container.innerHTML = '<div class="p-3 bg-light rounded border text-center my-3">' +
                    '<div class="mb-2"><i class="fas fa-check-circle text-success fa-2x"></i></div>' +
                    '<h6 class="font-weight-bold text-dark mb-1" style="font-size:0.88rem;">' + f.name + '</h6>' +
                    '<small class="text-muted d-block mb-0">Ukuran berkas: ' + sizeStr + ' &bull; Format GeoJSON valid</small>' +
                '</div>';
            }
            var counter = document.getElementById('zipSelectedCounter');
            if (counter) counter.innerHTML = '<span class="text-success font-weight-bold">1 file siap diunggah</span>';
            updateSubmitButtonText(1);
        } else {
            summary.innerHTML = '<span class="text-primary font-weight-bold">' + files.length + ' file dipilih</span>';
            var html = '';
            for (var i = 0; i < files.length; i++) {
                var f = files[i];
                var sizeStr = f.size > 1024 * 1024 ? (f.size / (1024 * 1024)).toFixed(2) + ' MB' : (f.size / 1024).toFixed(1) + ' KB';
                html += '<div class="d-flex align-items-center justify-content-between py-1 border-bottom"><span><i class="fas fa-file text-primary mr-2"></i>' + f.name + '</span><span class="badge badge-light border text-muted">' + sizeStr + '</span></div>';
            }
            list.innerHTML = html;
            if (actionBtns) actionBtns.style.display = 'none';
            if (searchBox) searchBox.style.display = 'none';
            if (summarySub) summarySub.innerHTML = files.length + ' berkas dipilih';
            if (container) container.innerHTML = list.innerHTML;
            updateSubmitButtonText(files.length);
        }

        // Otomatis ekstrak & tampilkan Mini Peta Sebelum/Sesudah Upload
        await extractPreviewGeojsons(files);
    }

    // Fungsi membaca & membedah isi file ZIP untuk dipilih satuan
    async function inspectZipFile(file) {
        var summarySub = document.getElementById('zipPickerSummary');
        var actionBtns = document.getElementById('zipActionButtons');
        var searchBox = document.getElementById('zipSearchContainer');
        var container = document.getElementById('zipEntriesContainer');

        if (typeof JSZip === 'undefined') {
            updateSubmitButtonText(1);
            return;
        }

        if (summarySub) summarySub.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Membaca isi ' + file.name + '...';
        if (container) container.innerHTML = '<div class="text-center p-4 text-muted"><i class="fas fa-spinner fa-spin fa-2x text-primary mb-2"></i><div class="small font-weight-bold">Mengekstrak daftar berkas dalam ZIP...</div></div>';

        try {
            var zip = await JSZip.loadAsync(file);
            activeZipInstance = zip;
            activeZipEntries = [];

            zip.forEach(function(relativePath, zipEntry) {
                if (zipEntry.dir) return;
                var baseName = relativePath.split('/').pop();
                if (baseName.startsWith('.') || relativePath.includes('__MACOSX')) return;
                var ext = baseName.split('.').pop().toLowerCase();
                if (['json', 'geojson'].includes(ext)) {
                    activeZipEntries.push({
                        path: relativePath,
                        name: baseName,
                        entry: zipEntry
                    });
                }
            });

            if (activeZipEntries.length === 0) {
                if (summarySub) summarySub.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-circle mr-1"></i> Tidak ditemukan file spasial di dalam ZIP</span>';
                if (container) container.innerHTML = '<div class="text-center p-4 text-muted small">Tidak ditemukan file berformat .geojson atau .json di dalam berkas ZIP ini.</div>';
                if (actionBtns) actionBtns.style.display = 'none';
                if (searchBox) searchBox.style.display = 'none';
                updateSubmitButtonText(0);
                return;
            }

            if (actionBtns) actionBtns.style.display = 'inline-flex';
            if (searchBox) searchBox.style.display = 'block';
            if (summarySub) summarySub.innerHTML = 'Ditemukan <strong class="text-primary">' + activeZipEntries.length + ' file spasial</strong> dalam ZIP:';
            renderZipEntriesList(activeZipEntries);
        } catch (err) {
            console.error('JSZip error:', err);
            if (summarySub) summarySub.innerHTML = '<span class="text-danger">Gagal membaca ZIP: ' + err.message + '</span>';
            updateSubmitButtonText(1);
        }
    }

    function renderZipEntriesList(entries) {
        var container = document.getElementById('zipEntriesContainer');
        var html = '';
        entries.forEach(function(item, idx) {
            var sizeStr = item.entry._data ? (item.entry._data.uncompressedSize > 1024 ? (item.entry._data.uncompressedSize / 1024).toFixed(0) + ' KB' : item.entry._data.uncompressedSize + ' B') : 'File';
            html += '<label class="zip-entry-row d-flex align-items-center justify-content-between py-2 px-3 rounded border" style="background:#ffffff; cursor:pointer; margin-bottom:6px; border-color:#e2e8f0; transition:all 0.15s ease;" data-name="' + item.name.toLowerCase() + '">' +
                        '<div class="d-flex align-items-center mr-2" style="min-width:0; overflow:hidden;">' +
                            '<input type="checkbox" class="zip-entry-checkbox" id="chkZip_' + idx + '" value="' + item.path + '" checked onchange="updateZipSelectedCounter()" style="width:18px; height:18px; min-width:18px; accent-color:#1d4ed8; cursor:pointer; margin:0 12px 0 0; flex-shrink:0;">' +
                            '<i class="fas fa-file-code text-primary mr-2" style="font-size:0.95rem; flex-shrink:0;"></i>' +
                            '<span class="text-truncate font-weight-bold text-dark" style="font-size:0.81rem;" title="' + item.name + '">' +
                                item.name +
                            '</span>' +
                        '</div>' +
                        '<span class="badge badge-light border text-muted flex-shrink-0" style="font-size:0.68rem; padding:3px 7px;">' + sizeStr + '</span>' +
                    '</label>';
        });
        container.innerHTML = html;
        updateZipSelectedCounter();
    }

    function toggleAllZipEntries(checked) {
        var checkboxes = document.querySelectorAll('.zip-entry-checkbox');
        checkboxes.forEach(function(cb) {
            var row = cb.closest('.zip-entry-row');
            if (row && row.style.display !== 'none') {
                cb.checked = checked;
            }
        });
        updateZipSelectedCounter();
    }

    function filterZipEntries(keyword) {
        var q = keyword.toLowerCase().trim();
        var rows = document.querySelectorAll('.zip-entry-row');
        rows.forEach(function(row) {
            var name = row.getAttribute('data-name') || '';
            if (!q || name.includes(q)) {
                row.style.setProperty('display', 'flex', 'important');
            } else {
                row.style.setProperty('display', 'none', 'important');
            }
        });
    }

    function updateZipSelectedCounter() {
        var checked = document.querySelectorAll('.zip-entry-checkbox:checked');
        var total = document.querySelectorAll('.zip-entry-checkbox');
        var counter = document.getElementById('zipSelectedCounter');
        if (counter) {
            counter.innerHTML = '<span class="text-primary font-weight-bold">' + checked.length + ' dari ' + total.length + ' file</span> dicentang';
        }
        updateSubmitButtonText(checked.length);
    }

    function updateSubmitButtonText(count) {
        var submitBtn = document.getElementById('btnKelolaGisSubmit');
        if (!submitBtn) return;
        if (count === 0) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-cloud-upload-alt mr-1"></i> Pilih Minimal 1 File';
        } else if (count === 1) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-cloud-upload-alt mr-1"></i> Mulai Unggah (1 File Terpilih)';
        } else {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-cloud-upload-alt mr-1"></i> Mulai Unggah (' + count + ' File Terpilih)';
        }
    }

    function clearSelectedFiles(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        var input = document.getElementById('inputUploadGeojson');
        if (input) input.value = '';
        activeZipInstance = null;
        activeZipEntries = [];
        var emptyState = document.getElementById('dropzoneEmptyState');
        var selectedState = document.getElementById('dropzoneSelectedState');
        if (emptyState) emptyState.style.display = 'block';
        if (selectedState) selectedState.style.display = 'none';
        
        var summarySub = document.getElementById('zipPickerSummary');
        var actionBtns = document.getElementById('zipActionButtons');
        var searchBox = document.getElementById('zipSearchContainer');
        var container = document.getElementById('zipEntriesContainer');
        var counter = document.getElementById('zipSelectedCounter');

        if (actionBtns) actionBtns.style.display = 'none';
        if (searchBox) searchBox.style.display = 'none';
        if (summarySub) summarySub.innerHTML = 'Pilih berkas .geojson atau .zip di sebelah kiri';
        if (counter) counter.innerHTML = 'Belum ada file dipilih';
        if (container) {
            container.innerHTML = '<div id="zipDefaultPlaceholder" class="h-100 d-flex flex-column justify-content-center align-items-center text-center p-3 text-muted" style="min-height:200px;">' +
                '<div class="mb-2 d-inline-flex align-items-center justify-content-center rounded-circle" style="width:48px;height:48px;background:#eff6ff;color:#2563eb;font-size:20px;">' +
                    '<i class="fas fa-folder-open"></i>' +
                '</div>' +
                '<h6 class="font-weight-bold text-dark mb-1" style="font-size:0.88rem;">Menunggu Berkas Unggahan</h6>' +
                '<p class="small text-muted mb-0" style="font-size:0.75rem;line-height:1.45;max-width:280px;">' +
                    'Pilih file <strong>.geojson</strong> satuan atau arsip <strong>.zip</strong> di sebelah kiri. Berkas di dalamnya akan langsung tampil di sini untuk Anda pilah.' +
                '</p>' +
            '</div>';
        }
        updateSubmitButtonText(0);
    }

    // Drag and drop event listeners untuk Dropzone
    document.addEventListener('DOMContentLoaded', function() {
        var dropzone = document.getElementById('dropzoneBox');
        if (!dropzone) return;

        ['dragenter', 'dragover'].forEach(function(eventName) {
            dropzone.addEventListener(eventName, function(e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.style.borderColor = '#1d4ed8';
                dropzone.style.background = '#eff6ff';
            }, false);
        });

        ['dragleave', 'drop'].forEach(function(eventName) {
            dropzone.addEventListener(eventName, function(e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.style.borderColor = '#93c5fd';
                dropzone.style.background = '#f8fafc';
            }, false);
        });

        dropzone.addEventListener('drop', function(e) {
            var dt = e.dataTransfer;
            var files = dt.files;
            var input = document.getElementById('inputUploadGeojson');
            if (input && files && files.length > 0) {
                input.files = files;
                handleFileChange(input);
            }
        }, false);
    });

    function openRenameModal(fileName) {
        document.getElementById('renameOldName').value = fileName;
        document.getElementById('renameOldNameDisplay').textContent = fileName;
        document.getElementById('renameNewName').value = fileName;
        $('#modalRename').modal('show');
    }

    function confirmDelete(fileName) {
        document.getElementById('deleteFileName').textContent = fileName;
        document.getElementById('deleteFileInput').value = fileName;
        $('#modalDelete').modal('show');
    }

    function toggleAllChecks(master) {
        document.querySelectorAll('.file-check').forEach(function(cb) {
            cb.checked = master.checked;
        });
        updateBulkCount();
    }

    function updateBulkCount() {
        var checked = document.querySelectorAll('.file-check:checked');
        var count = checked.length;
        var btn = document.getElementById('btnBulkDelete');
        var countSpan = document.getElementById('bulkCount');
        
        document.querySelectorAll('.file-check').forEach(function(cb) {
            var row = cb.closest('tr');
            if (row) {
                if (cb.checked) {
                    row.classList.add('row-selected');
                } else {
                    row.classList.remove('row-selected');
                }
            }
        });

        if (countSpan) countSpan.textContent = count;
        if (btn) {
            if (count > 0) {
                btn.style.display = 'inline-flex';
                btn.disabled = false;
            } else {
                btn.style.display = 'none';
                btn.disabled = true;
            }
        }
    }

    function submitBulkDelete() {
        var checked = document.querySelectorAll('.file-check:checked');
        if (checked.length === 0) return;
        if (!confirm('Yakin ingin menghapus ' + checked.length + ' file geospasial terpilih?')) return;

        var container = document.getElementById('bulkDeleteInputs');
        container.innerHTML = '';
        checked.forEach(function(cb) {
            var inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'file_names[]';
            inp.value = cb.value;
            container.appendChild(inp);
        });
        document.getElementById('formBulkDelete').submit();
    }

    // Handle Upload ZIP Shapefile & GeoJSON via shpjs / JSZip
    async function handleKelolaGisUpload(form, event) {
        event.preventDefault();
        var fileInput = document.getElementById('inputUploadGeojson');
        var files = fileInput.files;
        if (!files || files.length === 0) {
            alert('Silakan pilih file terlebih dahulu.');
            return false;
        }

        var submitBtn = document.getElementById('btnKelolaGisSubmit');
        var statusText = document.getElementById('kelolaGisUploadStatus');
        submitBtn.disabled = true;
        statusText.style.display = 'block';

        var uploadFiles = [];
        var csrfToken = form.querySelector('input[name="_token"]').value;
        var kategoriSelect = document.getElementById('selectKategoriUpload');
        var kategori = kategoriSelect ? kategoriSelect.value : 'auto';

        // KASUS 1: File ZIP dengan Pemilah Checkbox Aktif
        if (activeZipInstance && activeZipEntries.length > 0) {
            var checkedBoxes = document.querySelectorAll('.zip-entry-checkbox:checked');
            if (checkedBoxes.length === 0) {
                alert('Silakan centang minimal satu file dari dalam ZIP yang ingin diunggah.');
                submitBtn.disabled = false;
                statusText.style.display = 'none';
                return false;
            }

            statusText.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mengekstrak ' + checkedBoxes.length + ' file terpilih dari dalam ZIP...';

            for (var k = 0; k < checkedBoxes.length; k++) {
                var zipPath = checkedBoxes[k].value;
                var zipEntry = activeZipInstance.file(zipPath);
                if (zipEntry) {
                    var baseName = zipPath.split('/').pop();
                    var content = await zipEntry.async('string');
                    // Bersihkan karakter BOM (\uFEFF) di awal string jika ada
                    if (content.charCodeAt(0) === 0xFEFF) {
                        content = content.slice(1);
                    }
                    content = content.trim();
                    var cleanName = baseName.replace(/[^a-zA-Z0-9_\-.]/g, '_');
                    if (kategori && kategori !== 'auto' && !cleanName.toLowerCase().startsWith(kategori + '_')) {
                        cleanName = kategori + '_' + cleanName;
                    }
                    var blob = new Blob([content], { type: 'application/geo+json;charset=utf-8' });
                    uploadFiles.push({ file: blob, name: cleanName });
                }
            }
        } else {
            // KASUS 2: File Biasa (.geojson / .json tunggal atau multi-file)
            for (var i = 0; i < files.length; i++) {
                var file = files[i];
                var ext = file.name.split('.').pop().toLowerCase();

                if (ext === 'zip') {
                    statusText.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mengekstrak paket Shapefile ZIP: ' + file.name + '...';
                    try {
                        if (typeof shp !== 'undefined') {
                            var buffer = await file.arrayBuffer();
                            var geojson = await shp(buffer);

                            if (Array.isArray(geojson)) {
                                geojson.forEach(function(gj, idx) {
                                    var rawName = gj.fileName || (file.name.replace(/\.zip$/i, '') + (idx > 0 ? '_' + idx : ''));
                                    var cleanName = rawName.replace(/[^a-zA-Z0-9_\-]/g, '_') + '.geojson';
                                    if (kategori && kategori !== 'auto' && !cleanName.toLowerCase().startsWith(kategori + '_')) {
                                        cleanName = kategori + '_' + cleanName;
                                    }
                                    var blob = new Blob([JSON.stringify(gj)], { type: 'application/geo+json' });
                                    uploadFiles.push({ file: blob, name: cleanName });
                                });
                            } else if (geojson && geojson.type) {
                                var rawName = geojson.fileName || file.name.replace(/\.zip$/i, '');
                                var cleanName = rawName.replace(/[^a-zA-Z0-9_\-]/g, '_') + '.geojson';
                                if (kategori && kategori !== 'auto' && !cleanName.toLowerCase().startsWith(kategori + '_')) {
                                    cleanName = kategori + '_' + cleanName;
                                }
                                var blob = new Blob([JSON.stringify(geojson)], { type: 'application/geo+json' });
                                uploadFiles.push({ file: blob, name: cleanName });
                            } else {
                                uploadFiles.push({ file: file, name: file.name });
                            }
                        } else {
                            uploadFiles.push({ file: file, name: file.name });
                        }
                    } catch (err) {
                        console.warn('shpjs conversion fallback:', err);
                        uploadFiles.push({ file: file, name: file.name });
                    }
                } else {
                    uploadFiles.push({ file: file, name: file.name });
                }
            }
        }

        if (uploadFiles.length === 0) {
            alert('Tidak ada berkas GeoJSON yang berhasil disiapkan untuk diunggah.');
            submitBtn.disabled = false;
            statusText.style.display = 'none';
            return false;
        }

        try {
            var resData = await window.uploadGeojsonInBatches(
                form.action,
                csrfToken,
                kategori,
                uploadFiles,
                function(batch, totalBatches) {
                    statusText.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mengunggah kelompok ' + batch + ' dari ' + totalBatches + ' (' + uploadFiles.length + ' berkas)...';
                }
            );

            if (resData.pending) {
                submitBtn.disabled = false;
                statusText.className = 'alert alert-warning py-2 px-3 small font-weight-bold mt-3 mb-0';
                statusText.textContent = resData.message || (resData.submitted.length + ' berkas menunggu verifikasi Superadmin.');
                var submissionsLink = document.createElement('a');
                submissionsLink.href = '{{ route("admin.submissions.index") }}';
                submissionsLink.className = 'alert-link ml-1';
                submissionsLink.textContent = 'Lihat status pengiriman';
                statusText.appendChild(submissionsLink);
                return;
            }

            if (resData.uploaded.length > 0) {
                var uploadedList = resData.uploaded || [];
                var firstUploaded = uploadedList.length > 0 ? uploadedList[0] : '';
                var previewUrl = '{{ route("admin.preview-peta") }}' + (firstUploaded ? ('?highlight=' + encodeURIComponent(firstUploaded)) : '');

                switchUploadRightTab('map');
                setMiniMapMode('after');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-check mr-1"></i> Selesai &amp; Muat Ulang';
                submitBtn.type = 'button';
                submitBtn.onclick = function() { window.location.reload(); };

                statusText.className = 'alert alert-success py-2 px-3 small font-weight-bold text-success mt-3 mb-0 d-flex align-items-center justify-content-between flex-wrap';
                statusText.style.background = '#f0fdf4';
                statusText.style.borderColor = '#bbf7d0';
                statusText.style.gap = '8px';
                statusText.textContent = resData.message || (resData.uploaded.length + ' berkas berhasil aktif.');
                var previewLink = document.createElement('a');
                previewLink.href = previewUrl;
                previewLink.className = 'btn btn-sm btn-primary font-weight-bold ml-2';
                previewLink.style.borderRadius = '6px';
                previewLink.style.fontSize = '0.75rem';
                previewLink.textContent = 'Buka Peta Spasial';
                statusText.appendChild(previewLink);
            } else {
                throw new Error(resData.message || 'Server tidak mengaktifkan satu pun berkas yang dikirim.');
            }
        } catch (e) {
            alert('Terjadi kesalahan saat proses upload:\n\n' + (e.message || 'Koneksi terputus atau proses konversi memori melebihi batas.'));
            submitBtn.disabled = false;
            statusText.style.display = 'none';
        }
    }
</script>
@if(request()->boolean('open_upload'))
<script>
    $(function() {
        var uploadModal = $('#modalUpload');
        uploadModal.one('shown.bs.modal', function() {
            switchUploadRightTab('map');
            if (uploadMiniMap) {
                setTimeout(function() {
                    uploadMiniMap.invalidateSize(false);
                }, 120);
            }
        });
        uploadModal.modal('show');
    });
</script>
@endif
@endpush
