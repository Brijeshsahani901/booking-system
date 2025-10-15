<?php
// routes/api.php

use App\Http\Controllers\ServiceBookingController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchedulingController;

Route::prefix('v1')->group(function () {
    // Service Availability Check
    Route::post('/check-availability', [ServiceBookingController::class, 'checkAvailability']);
    
    // Service Booking
    Route::post('/book-service', [ServiceBookingController::class, 'storeBooking']);
    
    // Get Booking Details
    Route::get('/booking/{reference}', [ServiceBookingController::class, 'getBooking']);
       Route::post('/available-slots', [SchedulingController::class, 'getAvailableSlots']);
    Route::post('/check-time-availability', [SchedulingController::class, 'checkDateTimeAvailability']);
});