<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// What other systems see about a user (never the password or QR secret)
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'student_number' => $this->student_number,
            'course' => $this->course,
            'year_level' => $this->year_level,
            'section' => $this->section,
        ];
    }
}
