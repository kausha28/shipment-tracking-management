<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void { Schema::create('orders', function (Blueprint $table) {
        $table->id(); $table->string('order_number', 40)->unique(); $table->string('customer_name'); $table->string('customer_email'); $table->string('customer_phone', 30);
        $table->string('shipping_address_line1'); $table->string('shipping_address_line2')->nullable(); $table->string('shipping_city'); $table->string('shipping_state'); $table->string('shipping_postal_code', 20); $table->string('shipping_country', 2)->default('IN');
        $table->enum('status', ['pending','processed','cancelled','completed'])->default('pending'); $table->timestamp('processed_at')->nullable(); $table->timestamps();
        $table->index(['status', 'created_at']);
    }); }
    public function down(): void { Schema::dropIfExists('orders'); }
};
