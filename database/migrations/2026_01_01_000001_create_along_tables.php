<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('make');
            $table->string('model');
            $table->unsignedSmallInteger('year')->default(2022);
            $table->string('color');
            $table->string('plate_number');
            $table->unsignedTinyInteger('max_seats')->default(4);
            $table->unsignedTinyInteger('trunk_capacity_units')->default(6);
            $table->string('trunk_description')->nullable();
            $table->timestamps();
        });

        Schema::create('rides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->string('origin_name');
            $table->double('origin_lat');
            $table->double('origin_lng');
            $table->string('destination_name');
            $table->double('destination_lat');
            $table->double('destination_lng');
            $table->dateTime('departure_time');
            $table->unsignedTinyInteger('total_seats');
            $table->unsignedTinyInteger('available_seats');
            $table->decimal('price_per_seat', 10, 2);
            $table->boolean('instant_booking')->default(true);
            $table->json('amenities')->nullable();
            $table->string('status', 20)->default('OPEN'); // OPEN, COMPLETED, CANCELLED
            $table->double('driver_lat')->nullable();
            $table->double('driver_lng')->nullable();
            $table->double('driver_heading')->nullable();
            $table->boolean('live_location_sharing_enabled')->default(true);
            $table->timestamp('driver_location_updated_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'origin_lat', 'origin_lng']);
            $table->index(['driver_id', 'status']);
            $table->index('departure_time');
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ride_id')->constrained('rides')->cascadeOnDelete();
            $table->foreignId('passenger_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('seats_booked')->default(1);
            $table->string('luggage_size', 20)->default('NONE'); // NONE, SMALL, MEDIUM, LARGE
            $table->string('status', 30)->default('PENDING'); // PENDING, COUNTER_OFFERED, CONFIRMED, REJECTED, CANCELLED_BY_PASSENGER, CANCELLED_BY_DRIVER
            $table->decimal('offered_price', 10, 2)->nullable();
            $table->decimal('counter_offer_price', 10, 2)->nullable();
            $table->decimal('agreed_price', 10, 2)->nullable();
            $table->string('pickup_name')->nullable();
            $table->double('pickup_lat')->nullable();
            $table->double('pickup_lng')->nullable();
            $table->string('pickup_stage', 30)->default('WAITING'); // WAITING, EN_ROUTE, ARRIVED, PASSENGER_COMING, BOARDED, COMPLETED
            $table->timestamp('arrived_at')->nullable();
            $table->timestamp('passenger_coming_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['ride_id', 'status']);
            $table->index(['passenger_id', 'status']);
        });

        Schema::create('standby_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ride_id')->constrained('rides')->cascadeOnDelete();
            $table->foreignId('passenger_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('seats_requested')->default(1);
            $table->string('status', 20)->default('WAITING'); // WAITING, OFFERED, CLAIMED, CANCELLED
            $table->timestamps();

            $table->index(['ride_id', 'status', 'created_at']);
        });

        Schema::create('chat_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ride_id')->constrained('rides')->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('passenger_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['ride_id', 'driver_id', 'passenger_id']);
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('chat_rooms')->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('content');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'read_at']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ride_id')->constrained('rides')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewee_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['ride_id', 'reviewer_id', 'reviewee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_rooms');
        Schema::dropIfExists('standby_requests');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('rides');
        Schema::dropIfExists('vehicles');
    }
};
