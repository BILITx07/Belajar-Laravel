<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'message',
        'submission_id',
        'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(FileSubmission::class, 'submission_id');
    }

    public function getIconAttribute(): string
    {
        return match($this->type) {
            'new_upload' => 'fa-cloud-upload-alt',
            'approved'   => 'fa-check-circle',
            'rejected'   => 'fa-times-circle',
            default      => 'fa-bell',
        };
    }

    public function getColorAttribute(): string
    {
        return match($this->type) {
            'new_upload' => '#3b82f6',
            'approved'   => '#10b981',
            'rejected'   => '#ef4444',
            default      => '#6b7280',
        };
    }

    public function getBgAttribute(): string
    {
        return match($this->type) {
            'new_upload' => '#eff6ff',
            'approved'   => '#ecfdf5',
            'rejected'   => '#fef2f2',
            default      => '#f1f5f9',
        };
    }
}
