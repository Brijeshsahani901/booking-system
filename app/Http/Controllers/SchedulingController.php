<?php
// app/Http/Controllers/SchedulingController.php

namespace App\Http\Controllers;

use App\Models\ServiceBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class SchedulingController extends Controller
{
    /**
     * Get available time slots for a service on specific dates
     */
    public function getAvailableSlots(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'service_id' => 'required|integer',
            'postal_code' => 'required|string|max:10',
            'year' => 'required|integer',
            'month' => 'required|integer|between:1,12'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $year = $request->year;
            $month = $request->month;
            $serviceId = $request->service_id;
            $postalCode = $request->postal_code;

            // Generate available slots for the month
            $availableSlots = $this->generateAvailableSlots($year, $month, $serviceId, $postalCode);

            return response()->json([
                'success' => true,
                'data' => [
                    'year' => $year,
                    'month' => $month,
                    'available_slots' => $availableSlots
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch available slots',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check specific date and time availability
     */
    public function checkDateTimeAvailability(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'service_id' => 'required|integer',
            'postal_code' => 'required|string|max:10',
            'date' => 'required|date',
            'time' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $serviceId = $request->service_id;
            $postalCode = $request->postal_code;
            $date = $request->date;
            $time = $request->time;

            $isAvailable = $this->isDateTimeAvailable($date, $time, $serviceId, $postalCode);
            $price = $this->calculateTimeSlotPrice($date, $time);
            
            // Get booking count for more detailed info
            $existingBookingsCount = $this->getExistingBookingsCount($date, $time, $serviceId, $postalCode);
            $maxBookingsPerSlot = 3;

            return response()->json([
                'success' => true,
                'data' => [
                    'date' => $date,
                    'time' => $time,
                    'is_available' => $isAvailable,
                    'price' => $price,
                    'booking_count' => $existingBookingsCount,
                    'max_bookings' => $maxBookingsPerSlot,
                    'message' => $isAvailable ? 
                        'Time slot is available' : 
                        'Time slot is fully booked'
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to check availability',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate available slots for a month
     */
    private function generateAvailableSlots($year, $month, $serviceId, $postalCode)
    {
        $slots = [];
        $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;
        
        // Define operating hours
        $operatingHours = [
            '08:00', '09:00', '10:00', '11:00', 
            '13:00', '14:00', '15:00', '16:00'
        ];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $dateString = Carbon::create($year, $month, $day)->format('Y-m-d');
            $date = Carbon::create($year, $month, $day);
            
            // Skip past dates
            if ($date->isPast()) {
                $slots[$dateString] = [];
                continue;
            }

            $dayOfWeek = $date->dayOfWeek;
            $isWeekend = $dayOfWeek === 0 || $dayOfWeek === 6; // Sunday = 0, Saturday = 6
            $basePrice = $isWeekend ? 140 : 122;

            $timeSlots = [];
            foreach ($operatingHours as $time) {
                $isAvailable = $this->isDateTimeAvailable($dateString, $time, $serviceId, $postalCode);
                $existingBookingsCount = $this->getExistingBookingsCount($dateString, $time, $serviceId, $postalCode);
                $maxBookingsPerSlot = 3;
                
                $timeSlots[] = [
                    'time' => $time,
                    'available' => $isAvailable,
                    'price' => $basePrice,
                    'booking_count' => $existingBookingsCount,
                    'max_bookings' => $maxBookingsPerSlot,
                    'status' => $isAvailable ? 'available' : ($existingBookingsCount >= $maxBookingsPerSlot ? 'fully_booked' : 'unavailable')
                ];
            }

            $slots[$dateString] = $timeSlots;
        }

        return $slots;
    }

    /**
     * Check if specific date and time is available
     */
    private function isDateTimeAvailable($date, $time, $serviceId, $postalCode)
    {
        $dateTime = Carbon::parse($date . ' ' . $time);
        
        // Skip past dates/times
        if ($dateTime->isPast()) {
            return false;
        }

        // Check if it's within operating hours
        if (!$this->isWithinOperatingHours($time)) {
            return false;
        }

        // Check for existing bookings
        $existingBookingsCount = $this->getExistingBookingsCount($date, $time, $serviceId, $postalCode);

        // Assume max 3 bookings per time slot
        $maxBookingsPerSlot = 3;
        
        return $existingBookingsCount < $maxBookingsPerSlot;
    }

    /**
     * Get count of existing bookings for a specific time slot
     */
    private function getExistingBookingsCount($date, $time, $serviceId, $postalCode)
    {
        return ServiceBooking::where('service_id', $serviceId)
            ->where('postal_code', 'LIKE', substr($postalCode, 0, 2) . '%')
            ->where('preferred_date', $date)
            ->where('preferred_time', $time)
            ->whereIn('status', ['confirmed', 'pending'])
            ->count();
    }

    /**
     * Check if time is within operating hours
     */
    private function isWithinOperatingHours($time)
    {
        $operatingHours = ['08:00', '09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'];
        return in_array($time, $operatingHours);
    }

    /**
     * Calculate price for time slot
     */
    private function calculateTimeSlotPrice($date, $time)
    {
        $dateObj = Carbon::parse($date);
        $isWeekend = $dateObj->isWeekend();
        
        return $isWeekend ? 140 : 122;
    }
}