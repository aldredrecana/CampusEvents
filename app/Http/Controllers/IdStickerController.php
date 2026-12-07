<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use App\Support\IdSticker;
use Illuminate\Http\Request;

// Printable QR stickers for the back of the school ID
class IdStickerController extends Controller
{
    // Student: print their own sticker
    public function mine(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === Role::Student->value, 403);

        return $this->sheet(collect([$user]), 'My ID sticker', copies: 4);
    }

    // Admin: print stickers for a whole program, year or section
    public function admin(Request $request)
    {
        $filters = $request->validate([
            'course' => ['nullable', 'string', 'max:20'],
            'year_level' => ['nullable', 'integer', 'between:1,6'],
            'section' => ['nullable', 'string', 'max:10'],
        ]);

        $students = User::where('role', Role::Student->value)
            ->whereNotNull('student_number')
            ->when($filters['course'] ?? null, fn ($q, $v) => $q->where('course', $v))
            ->when($filters['year_level'] ?? null, fn ($q, $v) => $q->where('year_level', $v))
            ->when($filters['section'] ?? null, fn ($q, $v) => $q->where('section', strtoupper($v)))
            ->orderBy('course')->orderBy('year_level')->orderBy('section')->orderBy('name')
            ->limit(500)
            ->get();

        return $this->sheet($students, 'ID stickers', copies: 1, filters: $filters);
    }

    private function sheet($students, string $title, int $copies, array $filters = [])
    {
        $stickers = $students->flatMap(fn ($s) => array_fill(0, $copies, [
            'code' => IdSticker::make($s),
            'name' => $s->name,
            'number' => $s->student_number,
            'details' => trim("{$s->course} {$s->year_level}-{$s->section}", ' -'),
        ]));

        return view('id-stickers', compact('stickers', 'title', 'filters'));
    }
}
