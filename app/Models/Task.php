<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'tag',
        'description',
        'completed',
    ];

    protected $attributes = [
        'completed' => false,
    ];

    protected $casts = [
        'completed' => 'boolean',
        'completed_at' => 'datetime',
    ];

    public function completionDurationSeconds(): ?int
    {
        if (! $this->completed || ! $this->created_at || ! $this->completed_at) {
            return null;
        }

        return max(0, $this->completed_at->getTimestamp() - $this->created_at->getTimestamp());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
