<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

// Student face photos, used to check a student's identity when they use their school ID
class PhotoController extends Controller
{
    // Show a photo: to the student, organizers, admins, and gate staff only
    public function show(Request $request, User $user)
    {
        $viewer = $request->user();

        $allowed = $viewer->id === $user->id
            || in_array($viewer->role, [Role::Admin->value, Role::Organizer->value])
            || $viewer->staffEvents()->exists();

        abort_unless($allowed, 403);
        abort_unless($user->photo_path, 404);

        return $this->disk()->response($user->photo_path, null, ['Cache-Control' => 'private, max-age=600']);
    }

    // Student: upload their photo once. After that only an admin can change it.
    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->photo_path) {
            return back()->withErrors(['photo' => 'Your photo is already saved. Ask an admin if it needs to change.']);
        }

        $this->save($request, $user);

        return back()->with('status', 'photo-saved');
    }

    // Admin: upload or replace any user's photo
    public function update(Request $request, User $user)
    {
        $this->save($request, $user);

        ActivityLog::record('photo.updated', "Changed the photo of {$user->name}", target: $user);

        return back()->with('success', "Photo of {$user->name} saved.");
    }

    private function save(Request $request, User $user): void
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'], // up to 5 MB
        ]);

        $old = $user->photo_path;

        // Random file name, so nobody can guess the address of another student's photo
        $user->forceFill(['photo_path' => $request->file('photo')->store('photos', config('campus.photo_disk'))])->save();

        if ($old) {
            $this->disk()->delete($old);
        }
    }

    private function disk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(config('campus.photo_disk'));

        return $disk;
    }
}
