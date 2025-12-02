<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\PropertyPhoto;
use App\Models\Facility;
use App\Models\Booking;
use App\Models\PropertyAlert;

class Property extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id',
        'title',
        'description',
        'price',
        'location',
        'type',
        'stay_type',
        'availability',
        'is_approved',   // make sure this is present so we can set on create/admin actions
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'availability' => 'boolean',
        'is_approved' => 'boolean',
        'price' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    // relationships
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function photos()
    {
        return $this->hasMany(PropertyPhoto::class);
    }

    public function facilities()
    {
        return $this->belongsToMany(Facility::class, 'property_facility');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function alerts()
    {
        return $this->hasMany(PropertyAlert::class);
    }
}