<?php

namespace App\Modules\Curriculum\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EducationalLevelResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'title'          => $this->title,
            'code'           => $this->code,
            'requires_field' => (bool) $this->requires_field,
            'sort_order'     => $this->sort_order,
            'status'         => $this->status,
            'grades_count'   => $this->whenCounted('grades', fn () => $this->grades_count),
            'fields_count'   => $this->whenCounted('fields', fn () => $this->fields_count),
            'created_at'     => $this->created_at?->toIso8601String(),
        ];
    }
}
