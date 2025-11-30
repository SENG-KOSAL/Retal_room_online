<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PropertyAlert extends Model
{
    use HasFactory;

    protected $fillable = [
        'property_id',
        'reasons',
        'status',
        'action',
        'admin_id',
        'admin_notes',
        'resolved_at',
    ];

    protected $casts = [
        'reasons' => 'array',
        'resolved_at' => 'datetime',
    ];

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}