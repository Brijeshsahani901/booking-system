<?php
// app/Models/ServiceBooking.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceBooking extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'booking_reference',
        'postal_code',
        'is_available',
        'area_price',
        'first_name',
        'last_name',
        'email',
        'phone',
        'address',
        'additional_info',
        'uploaded_files',
        'preferred_date',
        'preferred_time',
        'scheduled_price',
        'property_layout',
        'service_details',
        'additional_services',
        'payment_status',
        'total_amount',
        'payment_details',
        'status'
    ];

    protected $casts = [
        'address' => 'array',
        'uploaded_files' => 'array',
        'property_layout' => 'array',
        'service_details' => 'array',
        'additional_services' => 'array',
        'payment_details' => 'array',
        'preferred_date' => 'date',
        'area_price' => 'decimal:2',
        'scheduled_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'is_available' => 'boolean'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->booking_reference = 'BK' . date('Ymd') . strtoupper(uniqid());
        });
    }

    // Relationships
    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}