<?php

namespace App\Modules\Curriculum\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChapterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'subject_id'  => $this->subject_id,
            'title'       => $this->title,
            'number'      => $this->number,
            'description' => $this->description,
            'status'      => $this->status,
            'subject'     => $this->whenLoaded('subject', fn () => [
                'id'        => $this->subject->id,
                'title'     => $this->subject->title,
                'code'      => $this->subject->code,
                'grade_id'  => $this->subject->grade_id,
                'field_id'  => $this->subject->field_id,
            ]),
            'created_at'  => $this->created_at?->toIso8601String(),
        ];
    }
}
