<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FileSubmission extends Model
{
    protected $fillable = [
        'user_id',
        'original_name',
        'stored_name',
        'kategori',
        'size',
        'file_type',
        'status',
        'rejection_reason',
        'catatan',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class, 'submission_id');
    }

    public function isPending(): bool  { return $this->status === 'pending'; }
    public function isApproved(): bool { return $this->status === 'approved'; }
    public function isRejected(): bool { return $this->status === 'rejected'; }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'pending'  => 'Menunggu',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default    => 'Tidak Diketahui',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'pending'  => '#f59e0b',
            'approved' => '#10b981',
            'rejected' => '#ef4444',
            default    => '#94a3b8',
        };
    }

    public function getSizeLabelAttribute(): string
    {
        $bytes = $this->size;
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 1) . ' MB';
        if ($bytes >= 1024)    return number_format($bytes / 1024, 1) . ' KB';
        return $bytes . ' B';
    }

    public function getKategoriLabelAttribute(): string
    {
        return match(strtolower($this->kategori)) {
            'baku'       => 'Lahan Baku Sawah',
            'fungsional' => 'Irigasi Fungsional',
            'potensial'  => 'Irigasi Potensial',
            'saluran'    => 'Saluran Irigasi',
            'bangunan'   => 'Bangunan Air',
            'ws_kapuas'  => 'Wilayah Sungai Kapuas',
            default      => 'Otomatis / Lainnya',
        };
    }
}
