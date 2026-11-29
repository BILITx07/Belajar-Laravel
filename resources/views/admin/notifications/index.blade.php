@extends('admin.layout')

@section('title', 'Pusat Notifikasi — SIPDIRA SPASIAL')

@push('styles')
<style>
.notif-item-card {
    background: #fff;
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px 18px;
    display: flex;
    align-items: flex-start;
    gap: 14px;
    transition: box-shadow 0.15s ease, border-color 0.15s ease;
    position: relative;
}
.notif-item-card:hover { box-shadow: 0 4px 14px rgba(15,23,42,0.08); border-color: #cbd5e1; }
.notif-item-card.unread { border-left: 3.5px solid #10143a; background: #fafcff; }
.notif-icon {
    width: 42px; height: 42px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1rem; flex-shrink: 0;
}
.notif-unread-dot {
    width: 8px; height: 8px;
    background: #10143a; border-radius: 50%;
    position: absolute; top: 18px; right: 18px;
}
.filter-pill { display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:20px;font-size:0.8rem;font-weight:600;border:1.5px solid #e2e8f0;background:#f8fafc;color:#64748b;text-decoration:none;transition:all 0.15s; }
.filter-pill:hover { background:#fff;border-color:#10143a;color:#10143a; }
.filter-pill.active { background:#10143a;color:#fff;border-color:#10143a; }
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

    {{-- ── Page Header ── --}}
    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between mb-4" style="gap:12px;">
        <div>
            <h4 class="font-weight-bold text-dark mb-1" style="font-size:1.3rem;letter-spacing:-0.3px;">
                <i class="fas fa-bell mr-2" style="color:#10143a;"></i>Pusat Notifikasi
            </h4>
            <p class="text-muted small mb-0">Riwayat pemberitahuan terkait upload file dan verifikasi data spasial.</p>
        </div>
        @if($stats['total'] > 0)
        <form action="{{ route('admin.notifications.destroy-all') }}" method="POST"
              onsubmit="return confirm('Hapus semua notifikasi?')">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-sm" style="background:#fef2f2;color:#dc2626;border:1px solid #fecaca;border-radius:8px;font-weight:600;font-size:0.82rem;">
                <i class="fas fa-trash mr-1"></i> Hapus Semua
            </button>
        </form>
        @endif
    </div>

    {{-- ── Stat Summary ── --}}
    <div class="row mb-4">
        @php
        $statItems = [
            ['Total','total','fa-bell','#eff6ff','#1d4ed8'],
            ['Upload Baru','new_upload','fa-cloud-upload-alt','#eff6ff','#3b82f6'],
            ['Disetujui','approved','fa-check-circle','#ecfdf5','#059669'],
            ['Ditolak','rejected','fa-times-circle','#fef2f2','#dc2626'],
        ];
        @endphp
        @foreach($statItems as $s)
        <div class="col-6 col-md-3 mb-3">
            <div style="background:#fff;border:1.5px solid #e2e8f0;border-radius:10px;padding:12px 16px;display:flex;align-items:center;gap:12px;">
                <div style="width:38px;height:38px;background:{{ $s[3] }};color:{{ $s[4] }};border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:0.95rem;flex-shrink:0;">
                    <i class="fas {{ $s[2] }}"></i>
                </div>
                <div>
                    <div class="font-weight-bold text-dark" style="font-size:1.3rem;line-height:1.1;">{{ $stats[$s[1]] }}</div>
                    <div class="text-muted" style="font-size:0.72rem;font-weight:600;">{{ $s[0] }}</div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ── Filter ── --}}
    <div class="d-flex flex-wrap mb-4" style="gap:6px;">
        @foreach(['all'=>'Semua','new_upload'=>'Upload Baru','approved'=>'Disetujui','rejected'=>'Ditolak'] as $key=>$label)
        <a href="{{ route('admin.notifications.index', ['type'=>$key]) }}"
           class="filter-pill {{ $filterType===$key?'active':'' }}">
            @if($key==='new_upload')<i class="fas fa-cloud-upload-alt"></i>
            @elseif($key==='approved')<i class="fas fa-check-circle"></i>
            @elseif($key==='rejected')<i class="fas fa-times-circle"></i>
            @else<i class="fas fa-list"></i>@endif
            {{ $label }}
        </a>
        @endforeach
    </div>

    {{-- ── Notification List ── --}}
    @if($notifications->isEmpty())
    <div class="card border-0 shadow-sm" style="border-radius:12px;">
        <div class="card-body text-center py-5">
            <i class="fas fa-bell-slash fa-3x text-muted mb-3 d-block" style="opacity:0.4;"></i>
            <div class="font-weight-bold text-dark mb-1">Tidak ada notifikasi</div>
            <div class="text-muted small">Notifikasi akan muncul saat ada activity terkait file Anda.</div>
        </div>
    </div>
    @else
    <div class="d-flex flex-column" style="gap:10px;">
        @foreach($notifications as $notif)
        <div class="notif-item-card {{ !$notif->is_read?'unread':'' }}">
            {{-- Icon --}}
            <div class="notif-icon" style="background:{{ $notif->bg }};color:{{ $notif->color }};">
                <i class="fas {{ $notif->icon }}"></i>
            </div>
            {{-- Content --}}
            <div class="flex-grow-1">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="font-weight-bold text-dark" style="font-size:0.85rem;">
                        @if($notif->type==='new_upload') File Baru Dikirim untuk Verifikasi
                        @elseif($notif->type==='approved') File Disetujui ✅
                        @elseif($notif->type==='rejected') File Ditolak ❌
                        @else Notifikasi Sistem
                        @endif
                    </span>
                    <span class="text-muted" style="font-size:0.72rem;">
                        {{ $notif->created_at->locale('id')->diffForHumans() }}
                    </span>
                </div>
                <div class="text-secondary" style="font-size:0.82rem;line-height:1.5;">
                    {{ $notif->message }}
                </div>
                @if($notif->submission)
                <div class="mt-2 d-flex flex-wrap" style="gap:6px;">
                    @if(auth()->user()->isSuperAdmin() && $notif->type==='new_upload')
                    <a href="{{ route('admin.review.index') }}" class="btn btn-sm" style="background:#eff6ff;color:#1d4ed8;border-radius:6px;font-size:0.76rem;font-weight:600;border:1px solid #bfdbfe;padding:4px 10px;">
                        <i class="fas fa-tasks mr-1"></i>Buka Panel Review
                    </a>
                    @else
                    <a href="{{ route('admin.submissions.index') }}" class="btn btn-sm" style="background:#f1f5f9;color:#334155;border-radius:6px;font-size:0.76rem;font-weight:600;border:1px solid #e2e8f0;padding:4px 10px;">
                        <i class="fas fa-list mr-1"></i>Lihat Riwayat
                    </a>
                    @endif
                </div>
                @endif
                <div class="mt-1 text-muted" style="font-size:0.7rem;">
                    {{ $notif->created_at->format('d M Y, H:i') }}
                </div>
            </div>
            {{-- Unread dot --}}
            @if(!$notif->is_read)
            <div class="notif-unread-dot" title="Belum dibaca"></div>
            @endif
        </div>
        @endforeach
    </div>

    {{-- Pagination --}}
    @if($notifications->lastPage() > 1)
    <div class="d-flex justify-content-between align-items-center pt-4 mt-2" style="font-size:0.82rem;">
        <div class="text-muted">Menampilkan {{ $notifications->firstItem() }}–{{ $notifications->lastItem() }} dari {{ $notifications->total() }} notifikasi</div>
        {{ $notifications->links() }}
    </div>
    @endif
    @endif
</div>
@endsection
