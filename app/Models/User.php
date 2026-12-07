<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'student_number', 'course', 'year_level', 'section'])]
#[Hidden(['password', 'remember_token', 'qr_secret'])]

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'qr_secret' => 'encrypted', // saved encrypted with APP_KEY
        ];
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function excuseRequests()
    {
        return $this->hasMany(ExcuseRequest::class);
    }

    public function staffEvents()
    {
        return $this->belongsToMany(Event::class, 'event_staff')->withTimestamps();
    }

    public function createdEvents()
    {
        return $this->hasMany(Event::class, 'created_by');
    }

    // The private key used to make this student's QR (created the first time it is needed)
    public function qrSecret(): string
    {
        if (! $this->qr_secret) {
            $this->resetQrSecret();
        }

        return $this->qr_secret;
    }

    // New key: QR codes made with the old key stop working (e.g. a lost phone)
    public function resetQrSecret(): void
    {
        $this->forceFill(['qr_secret' => Str::random(40)])->save();
    }

    // Link to this user's photo (only shown to themselves, organizers, admins and gate staff)
    public function photoUrl(): ?string
    {
        return $this->photo_path
            ? route('users.photo', ['user' => $this, 'v' => substr(md5($this->photo_path), 0, 8)])
            : null;
    }

    protected static function booted(): void
    {
        static::creating(function ($user) {
            $user->qr_token = (string) Str::uuid();
        });
    }
}
