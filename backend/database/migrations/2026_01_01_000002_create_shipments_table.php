<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void { Schema::create('shipments', function (Blueprint $table) {
        $table->id(); $table->foreignId('order_id')->constrained()->cascadeOnDelete(); $table->string('shipment_reference', 40)->unique();
        $table->string('recipient_name'); $table->string('recipient_email')->nullable(); $table->string('recipient_phone', 30); $table->string('address_line1'); $table->string('address_line2')->nullable(); $table->string('city'); $table->string('state'); $table->string('postal_code', 20); $table->string('country', 2)->default('IN');
        $table->string('package_description')->nullable(); $table->decimal('weight_kg', 8, 2)->nullable(); $table->decimal('length_cm', 8, 2)->nullable(); $table->decimal('width_cm', 8, 2)->nullable(); $table->decimal('height_cm', 8, 2)->nullable();
        $table->string('provider_code', 50); $table->string('provider_name'); $table->string('tracking_number', 100); $table->enum('status', ['booked','dispatched','in_transit','out_for_delivery','delivered','delivery_failed','returned'])->default('booked');
        $table->timestamp('booked_at'); $table->timestamp('last_tracking_at')->nullable(); $table->timestamps();
        $table->index(['status', 'created_at']); $table->index(['order_id', 'created_at']); $table->unique(['provider_code', 'tracking_number'], 'provider_tracking_unique');
    }); }
    public function down(): void { Schema::dropIfExists('shipments'); }
};
