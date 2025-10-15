<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceArea extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_id',
        'postcode',
        'area_name',
        'is_available'
    ];

    protected $casts = [
        'is_available' => 'boolean'
    ];

    /**
     * Get the service that owns the service area.
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Scope available areas
     */
    public function scopeAvailable($query)
    {
        return $query->where('is_available', true);
    }

    /**
     * Scope by postcode prefix
     */
    public function scopeByPostcode($query, $postcode)
    {
        $postcodePrefix = substr($postcode, 0, 3);
        return $query->where('postcode', 'LIKE', $postcodePrefix . '%');
    }
}