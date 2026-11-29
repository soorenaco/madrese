<?php

namespace App\Modules\Curriculum\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->id,
            'grade_id'              => $this->grade_id,
            'field_id'              => $this->field_id,
            'title'                 => $this->title,
            'code'                  => $this->code,
            'sort_order'            => $this->sort_order,
            'status'                => $this->status,
            'has_field'             => $this->field_id !== null,
            'grade'                 => $this->whenLoaded('grade', fn () => [
                'id'                    => $this->grade->id,
                'title'                 => $this->grade->title,
                'educational_level_id'  => $this->grade->educational_level_id,
            ]),
            'field'                 => $this->whenLoaded('field', fn () => $this->field ? [
                'id'    => $this->field->id,
                'title' => $this->field->title,
            ] : null),
            'chapters_count'        => $this->whenCounted('chapters', fn () => $this->chapters_count),
            'created_at'            => $this->created_at?->toIso8601String(),
        ];
    }
}
