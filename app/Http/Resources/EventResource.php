<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'venue' => $this->venue,
            'status' => $this->statusKey(),                         // live, upcoming or ended
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'check_in_opens_at' => $this->opensAt()->toIso8601String(),
            'late_after' => $this->lateAfter()->toIso8601String(),
            'requires_checkout' => (bool) $this->requires_checkout,
            'audience' => [
                'courses' => $this->target_courses ?: [],
                'year_levels' => $this->target_year_levels ?: [],
                'sections' => $this->target_sections ?: [],
            ],
            'organizer' => $this->whenLoaded('creator', fn () => $this->creator?->name),
        ];
    }
}
