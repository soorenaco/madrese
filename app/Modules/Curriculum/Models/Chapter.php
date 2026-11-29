<?php

namespace App\Modules\Curriculum\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Chapter extends Model
{
    use HasUuids;

    protected $table = 'chapters';

    protected $fillable = [
        'subject_id',
        'title',
        'number',
        'description',
        'status',
    ];

    protected $casts = [
        'number' => 'integer',
    ];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
