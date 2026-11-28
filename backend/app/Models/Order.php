<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;
    protected $fillable = ['order_number', 'customer_name', 'customer_email', 'customer_phone', 'shipping_address_line1', 'shipping_address_line2', 'shipping_city', 'shipping_state', 'shipping_postal_code', 'shipping_country', 'status', 'fulfillment_status', 'processed_at'];
    protected function casts(): array { return ['processed_at' => 'datetime']; }
    public function shipments(): HasMany { return $this->hasMany(Shipment::class); }
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
}
