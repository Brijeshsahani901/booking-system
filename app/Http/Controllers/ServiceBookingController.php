<?php
// app/Http/Controllers/ServiceBookingController.php

namespace App\Http\Controllers;

use App\Models\ServiceBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ServiceBookingController extends Controller
{
    /**
     * Check service availability by postal code
     */
public function checkAvailability(Request $request)
{
    $validator = Validator::make($request->all(), [
        'service_id' => 'required|integer',
        'postal_code' => 'required|string|max:10'
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $validator->errors()
        ], 422);
    }

    $postalCode = strtoupper(trim($request->postal_code)); // Normalize input
    $serviceId = $request->service_id;

    // ✅ UK postal code regex
    $ukPostalCodeRegex = '/^(GIR ?0AA|[A-Z]{1,2}[0-9R][0-9A-Z]? ?[0-9][A-Z]{2})$/';

    if (!preg_match($ukPostalCodeRegex, $postalCode)) {
        // ❌ Not a valid UK postal code
        return response()->json([
            'success' => true,
            'data' => [
                'is_available' => false,
                'postal_code' => $postalCode,
                'base_price' => null,
                'message' => 'Service not available outside UK postal areas'
            ]
        ]);
    }

    // ✅ Proceed with actual availability check
    $isAvailable = $this->isServiceAvailable($postalCode, $serviceId);
    $basePrice = $this->calculateBasePrice($serviceId, $postalCode);

    return response()->json([
        'success' => true,
        'data' => [
            'is_available' => $isAvailable,
            'postal_code' => $postalCode,
            'base_price' => $basePrice,
            'message' => $isAvailable ?
                'Service is available in your area' :
                'Service not available in your area'
        ]
    ]);
}


    /**
     * Save service booking with all form data
     */
    public function storeBooking(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'service_id' => 'required|integer',
            'postal_code' => 'required|string|max:10',
            
            // Contact Details
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'phone' => 'required|string|max:20',
            'address' => 'required|array',
            'address.building' => 'required|string|max:100',
            'address.street' => 'required|string|max:200',
            'address.postcode' => 'required|string|max:10',
            'additional_info' => 'nullable|string',
            
            // Scheduling
            'preferred_date' => 'required|date|after:today',
            'preferred_time' => 'required|string',
            'scheduled_price' => 'required|numeric|min:0',
            
            // Service-specific data
            'property_layout' => 'nullable|array',
            'service_details' => 'nullable|array',
            'additional_services' => 'nullable|array',
            
            // Total amount
            'total_amount' => 'required|numeric|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Check availability again before booking
            if (!$this->isServiceAvailable($request->postal_code, $request->service_id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Service is not available in your area'
                ], 400);
            }

            // Create booking
            $booking = ServiceBooking::create([
                'service_id' => $request->service_id,
                'postal_code' => $request->postal_code,
                'is_available' => true,
                'area_price' => $this->calculateBasePrice($request->service_id, $request->postal_code),
                
                // Contact Details
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'address' => $request->address,
                'additional_info' => $request->additional_info,
                'uploaded_files' => $request->file('files') ? $this->handleFileUpload($request->file('files')) : null,
                
                // Scheduling
                'preferred_date' => $request->preferred_date,
                'preferred_time' => $request->preferred_time,
                'scheduled_price' => $request->scheduled_price,
                
                // Service-specific data
                'property_layout' => $request->property_layout,
                'service_details' => $request->service_details,
                'additional_services' => $request->additional_services,
                
                // Payment
                'total_amount' => $request->total_amount,
                'payment_details' => $request->payment_details,
                
                'status' => 'confirmed'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Booking created successfully',
                'data' => [
                    'booking_reference' => $booking->booking_reference,
                    'booking_id' => $booking->id,
                    'total_amount' => $booking->total_amount,
                    'preferred_date' => $booking->preferred_date,
                    'preferred_time' => $booking->preferred_time
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create booking',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get booking details by reference
     */
    public function getBooking($reference)
    {
        $booking = ServiceBooking::where('booking_reference', $reference)->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $booking
        ]);
    }

    /**
     * Check service availability logic
     */
    private function isServiceAvailable($postalCode, $serviceId)
    {
        // Extract area code from postal code (first 2-4 characters)
        $areaCode = strtoupper(substr(preg_replace('/\s+/', '', $postalCode), 0, 4));
        
        // Define unavailable areas (you can move this to database)
        $unavailableAreas = [
            'BT', // Northern Ireland
            'GY', // Guernsey
            'JE', // Jersey
            'IM', // Isle of Man
        ];
        
        // Check if area code is in unavailable areas
        foreach ($unavailableAreas as $unavailableArea) {
            if (strpos($areaCode, $unavailableArea) === 0) {
                return false;
            }
        }
        
        return true;
    }

    /**
     * Calculate base price based on service and area
     */
    private function calculateBasePrice($serviceId, $postalCode)
    {
        // Base prices from your servicesSlice.js
        $basePrices = [
            991 => 120, // End of Tenancy Cleaning
            155 => 80,  // Domestic Cleaning
            17 => 110,  // Pressure Washing
            9 => 70,    // Garden Maintenance
            10 => 120,  // Garden Clearance
            // Add all other service IDs and base prices
        ];

        $basePrice = $basePrices[$serviceId] ?? 100; // Default price
        
        // Adjust price based on area (London areas might be more expensive)
        $londonAreas = ['SW', 'SE', 'NW', 'N', 'E', 'W', 'EC', 'WC'];
        $areaCode = strtoupper(substr(preg_replace('/\s+/', '', $postalCode), 0, 2));
        
        if (in_array($areaCode, $londonAreas)) {
            $basePrice *= 1.2; // 20% higher for London
        }
        
        return round($basePrice, 2);
    }

    /**
     * Handle file uploads
     */
    private function handleFileUpload($files)
    {
        $uploadedFiles = [];
        
        foreach ($files as $file) {
            $fileName = time() . '_' . $file->getClientOriginalName();
            $filePath = $file->storeAs('booking_files', $fileName, 'public');
            $uploadedFiles[] = [
                'name' => $file->getClientOriginalName(),
                'path' => $filePath,
                'size' => $file->getSize(),
                'type' => $file->getMimeType()
            ];
        }
        
        return $uploadedFiles;
    }
}