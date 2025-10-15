<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceAvailability extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'date',
        'start_time',
        'end_time',
        'max_bookings',
        'current_bookings',
        'is_available'
    ];

    protected $casts = [
        'date' => 'date',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'is_available' => 'boolean'
    ];

    /**
     * Get the service that owns the availability.
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Check if the time slot is available for booking.
     */
    public function isAvailable(): bool
    {
        return $this->is_available && $this->current_bookings < $this->max_bookings;
    }

    /**
     * Increment bookings count and update availability.
     */
    public function incrementBookings(): void
    {
        $this->current_bookings++;
        
        if ($this->current_bookings >= $this->max_bookings) {
            $this->is_available = false;
        }
        
        $this->save();
    }

    /**
     * Decrement bookings count and update availability.
     */
    public function decrementBookings(): void
    {
        $this->current_bookings = max(0, $this->current_bookings - 1);
        
        if ($this->current_bookings < $this->max_bookings) {
            $this->is_available = true;
        }
        
        $this->save();
    }

    /**
     * Scope available slots
     */
    public function scopeAvailable($query)
    {
        return $query->where('is_available', true)
                    ->whereColumn('current_bookings', '<', 'max_bookings');
    }

    /**
     * Scope by date
     */
    public function scopeByDate($query, $date)
    {
        return $query->where('date', $date);
    }

    /**
     * Scope future dates
     */
    public function scopeFuture($query)
    {
        return $query->where('date', '>=', now()->toDateString());
    }
}