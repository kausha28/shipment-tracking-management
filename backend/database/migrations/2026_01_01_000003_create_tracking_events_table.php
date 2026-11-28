<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void { Schema::create('tracking_events', function (Blueprint $table) {
        $table->id(); $table->foreignId('shipment_id')->constrained()->cascadeOnDelete(); $table->string('provider_event_key', 120); $table->string('status', 40); $table->string('description'); $table->string('location')->nullable(); $table->timestamp('occurred_at'); $table->json('raw_payload')->nullable(); $table->timestamps();
        $table->unique(['shipment_id', 'provider_event_key'], 'shipment_provider_event_unique'); $table->index(['shipment_id', 'occurred_at']);
    }); }
    public function down(): void { Schema::dropIfExists('tracking_events'); }
};
