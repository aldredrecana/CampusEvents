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
#[Hidden(['password', 'remember_token'])]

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

    protected static function booted(): void
    {
        static::creating(function ($user) {
            $user->qr_token = (string) Str::uuid();
        });
    }
}
