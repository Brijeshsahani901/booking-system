<?php
// database/migrations/2024_01_01_create_service_bookings_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateServiceBookingsTable extends Migration
{
    public function up()
    {
        Schema::create('service_bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('service_id');
            $table->string('booking_reference')->unique();
            
            // Postal Code & Availability
            $table->string('postal_code');
            $table->boolean('is_available')->default(true);
            $table->decimal('area_price', 10, 2)->nullable();
            
            // Contact Details
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email');
            $table->string('phone');
            $table->json('address');
            $table->text('additional_info')->nullable();
            $table->json('uploaded_files')->nullable();
            
            // Scheduling
            $table->date('preferred_date');
            $table->time('preferred_time');
            $table->decimal('scheduled_price', 10, 2);
            
            // Service-specific data
            $table->json('property_layout')->nullable();
            $table->json('service_details')->nullable();
            $table->json('additional_services')->nullable();
            
            // Payment
            $table->string('payment_status')->default('pending');
            $table->decimal('total_amount', 10, 2);
            $table->json('payment_details')->nullable();
            
            // Status
            $table->string('status')->default('pending');
            $table->timestamps();
            
            $table->index(['service_id', 'status']);
            $table->index('postal_code');
        });
    }

    public function down()
    {
        Schema::dropIfExists('service_bookings');
    }
}