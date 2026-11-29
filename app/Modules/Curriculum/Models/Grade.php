<?php

namespace App\Modules\Curriculum\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grade extends Model
{
    use HasUuids;

    protected $table = 'grades';

    protected $fillable = [
        'educational_level_id',
        'title',
        'code',
        'sort_order',
        'status',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function educationalLevel(): BelongsTo
    {
        return $this->belongsTo(EducationalLevel::class, 'educational_level_id');
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class, 'grade_id');
    }

    /**
     * آیا پایه به مقطع نیازمندِ رشته تعلق دارد؟
     * (برای اعتبارسنجی درس‌ها و انتخاب رشته در UI استفاده می‌شود.)
     */
    public function requiresField(): bool
    {
        return $this->educationalLevel?->requiresField() ?? false;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
