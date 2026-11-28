<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    protected $fillable = ['order_id', 'shipment_reference', 'recipient_name', 'recipient_email', 'recipient_phone', 'address_line1', 'address_line2', 'city', 'state', 'postal_code', 'country', 'package_description', 'weight_kg', 'length_cm', 'width_cm', 'height_cm', 'provider_code', 'provider_name', 'tracking_number', 'status', 'booked_at', 'last_tracking_at'];
    protected function casts(): array { return ['weight_kg' => 'decimal:2', 'length_cm' => 'decimal:2', 'width_cm' => 'decimal:2', 'height_cm' => 'decimal:2', 'booked_at' => 'datetime', 'last_tracking_at' => 'datetime']; }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function trackingEvents(): HasMany { return $this->hasMany(TrackingEvent::class)->orderByDesc('occurred_at'); }
    public function items(): HasMany { return $this->hasMany(ShipmentItem::class)->with('orderItem'); }
}
