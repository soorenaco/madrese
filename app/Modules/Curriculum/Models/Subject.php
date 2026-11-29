<?php

namespace App\Modules\Curriculum\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    use HasUuids;

    protected $table = 'subjects';

    protected $fillable = [
        'grade_id',
        'field_id',
        'title',
        'code',
        'sort_order',
        'status',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class, 'grade_id');
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class, 'field_id');
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class, 'subject_id');
    }

    /**
     * آیا این درس به رشته خاصی تعلق دارد (field_id پر شده)؟
     */
    public function hasField(): bool
    {
        return $this->field_id !== null;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
