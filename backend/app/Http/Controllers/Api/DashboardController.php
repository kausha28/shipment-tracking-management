<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $counts = Shipment::query()->selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');
        return response()->json(['data' => [
            'total_shipments' => (int) $counts->sum(), 'booked_shipments' => (int) ($counts['booked'] ?? 0),
            'pending_dispatch_shipments' => (int) ($counts['booked'] ?? 0), 'in_transit_shipments' => (int) (($counts['dispatched'] ?? 0) + ($counts['in_transit'] ?? 0) + ($counts['out_for_delivery'] ?? 0)),
            'delivered_shipments' => (int) ($counts['delivered'] ?? 0), 'failed_or_returned_shipments' => (int) (($counts['delivery_failed'] ?? 0) + ($counts['returned'] ?? 0)),
            'recent_shipments' => Shipment::with('order')->latest()->limit(8)->get(),
        ]]);
    }
}
