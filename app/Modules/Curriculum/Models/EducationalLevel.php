<?php

namespace App\Modules\Curriculum\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EducationalLevel extends Model
{
    use HasUuids;

    protected $table = 'educational_levels';

    protected $fillable = [
        'title',
        'code',
        'requires_field',
        'sort_order',
        'status',
    ];

    protected $casts = [
        'requires_field' => 'boolean',
        'sort_order'     => 'integer',
    ];

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class, 'educational_level_id');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(Field::class, 'educational_level_id');
    }

    /**
     * آیا این مقطع نیازمند رشته است (مثل هنرستان / متوسطه دوم)؟
     */
    public function requiresField(): bool
    {
        return (bool) $this->requires_field;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
