<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingEvent extends Model
{
    protected $fillable = ['shipment_id', 'provider_event_key', 'status', 'description', 'location', 'occurred_at', 'raw_payload'];
    protected function casts(): array { return ['occurred_at' => 'datetime', 'raw_payload' => 'array']; }
    public function shipment(): BelongsTo { return $this->belongsTo(Shipment::class); }
}
