<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedSmallInteger('minutes');
            $table->unsignedInteger('price_cents');
        });

        Schema::create('barbers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->uuid('visitor_id')->index();
            $table->foreignId('barber_id')->constrained();
            $table->foreignId('service_id')->constrained();
            $table->string('client_name');
            $table->dateTime('starts_at');
            $table->dateTime('cancelled_at')->nullable();
            $table->string('idempotency_key')->nullable();
            $table->timestamps();
            $table->unique(['visitor_id', 'idempotency_key']);
        });

        Schema::create('booked_slots', function (Blueprint $table) {
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('barber_id')->constrained();
            $table->dateTime('starts_at');
            $table->primary(['barber_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booked_slots');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('barbers');
        Schema::dropIfExists('services');
    }
};
