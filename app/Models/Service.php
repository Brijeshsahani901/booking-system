<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'detailed_description',
        'base_price',
        'price_per_bedroom',
        'price_per_bathroom',
        'price_per_living_room',
        'duration',
        'icon',
        'category',
        'forms',
        'steps',
        'summary_component',
        'is_active'
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'price_per_bedroom' => 'decimal:2',
        'price_per_bathroom' => 'decimal:2',
        'price_per_living_room' => 'decimal:2',
        'forms' => 'array',
        'steps' => 'array',
        'is_active' => 'boolean'
    ];

    /**
     * Get the service areas for the service.
     */
    public function serviceAreas(): HasMany
    {
        return $this->hasMany(ServiceArea::class);
    }

    /**
     * Get the availability slots for the service.
     */
    public function availability(): HasMany
    {
        return $this->hasMany(ServiceAvailability::class);
    }

    /**
     * Get the bookings for the service.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(ServiceBooking::class);
    }

    /**
     * Check if service is available in a specific postcode area.
     */
    public function isAvailableInArea(string $postcode): bool
    {
        return $this->serviceAreas()
            ->where('postcode', 'LIKE', substr($postcode, 0, 3) . '%')
            ->where('is_available', true)
            ->exists();
    }

    /**
     * Get available time slots for a specific date.
     */
    public function getAvailableSlots(string $date)
    {
        return $this->availability()
            ->where('date', $date)
            ->where('is_available', true)
            ->where('current_bookings', '<', 'max_bookings')
            ->get()
            ->map(function ($slot) {
                return [
                    'id' => $slot->id,
                    'start_time' => $slot->start_time,
                    'end_time' => $slot->end_time,
                    'max_bookings' => $slot->max_bookings,
                    'current_bookings' => $slot->current_bookings,
                    'is_available' => $slot->isAvailable()
                ];
            });
    }

    /**
     * Scope active services
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope by category
     */
    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Get unique categories
     */
    public static function getCategories()
    {
        return self::active()->distinct()->pluck('category');
    }
}