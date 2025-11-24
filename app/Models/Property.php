<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\PropertyPhoto;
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
    ];

    protected $casts = [
        'availability' => 'boolean',
        'price' => 'decimal:2',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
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
}