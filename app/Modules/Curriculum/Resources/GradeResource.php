<?php

namespace App\Modules\Curriculum\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GradeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->id,
            'educational_level_id'  => $this->educational_level_id,
            'title'                 => $this->title,
            'code'                  => $this->code,
            'sort_order'            => $this->sort_order,
            'status'                => $this->status,
            'requires_field'        => $this->when(
                $this->relationLoaded('educationalLevel'),
                fn () => $this->educationalLevel?->requires_field
            ),
            'educational_level'     => $this->whenLoaded('educationalLevel', fn () => [
                'id'    => $this->educationalLevel->id,
                'title' => $this->educationalLevel->title,
                'code'  => $this->educationalLevel->code,
            ]),
            'subjects_count'        => $this->whenCounted('subjects', fn () => $this->subjects_count),
            'created_at'            => $this->created_at?->toIso8601String(),
        ];
    }
}
