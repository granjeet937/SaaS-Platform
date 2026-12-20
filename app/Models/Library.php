<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Library extends Model
{
    protected $fillable = [
        'library_code',
        'admission_token',
        'library_type',
        'library_name',
        'logo',
        'address',
        'city',
        'state',
        'pincode',
        'total_seats',
        'facilities',
        'status',
        'dashboard_mode',
    ];

    protected $casts = [
        'facilities' => 'array',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
    public function user()
    {
        return $this->hasOne(User::class, 'library_id');
    }
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function seats(): HasMany
    {
        return $this->hasMany(Seat::class);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(LibraryShift::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)
            ->where('status', 'active')
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->latestOfMany();
    }
}
