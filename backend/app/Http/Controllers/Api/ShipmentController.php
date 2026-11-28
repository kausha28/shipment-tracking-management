<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\ShipmentService;
use App\Services\Tracking\TrackingProviderInterface;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShipmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Shipment::query()->with('order')->when($request->filled('search'), function ($q) use ($request) {
            $term = '%'.$request->string('search')->toString().'%';
            $q->where(fn ($sub) => $sub->where('shipment_reference', 'like', $term)->orWhere('tracking_number', 'like', $term)->orWhere('recipient_name', 'like', $term)->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', $term)));
        })->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))->latest();
        return response()->json($query->paginate(min(max((int) $request->input('per_page', 10), 1), 100)));
    }

    public function store(Request $request, ShipmentService $service)
    {
        $data = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'recipient_name' => ['required', 'string', 'max:255'], 'recipient_email' => ['nullable', 'email', 'max:255'],
            'recipient_phone' => ['required', 'string', 'max:30'], 'address_line1' => ['required', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'], 'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'], 'postal_code' => ['required', 'string', 'max:20'], 'country' => ['required', 'string', 'size:2'],
            'package_description' => ['nullable', 'string', 'max:255'], 'weight_kg' => ['nullable', 'numeric', 'gt:0', 'max:999999'],
            'length_cm' => ['nullable', 'numeric', 'gt:0'], 'width_cm' => ['nullable', 'numeric', 'gt:0'], 'height_cm' => ['nullable', 'numeric', 'gt:0'],
            'provider_code' => ['required', 'string', 'max:50'], 'provider_name' => ['required', 'string', 'max:100'], 'tracking_number' => ['required', 'string', 'max:100', \Illuminate\Validation\Rule::unique('shipments', 'tracking_number')->where(fn ($query) => $query->where('provider_code', $request->input('provider_code')))],
        ]);
        $shipment = $service->create($data);
        return response()->json(['message' => 'Shipment created successfully.', 'data' => $shipment], 201);
    }

    public function show(Shipment $shipment)
    {
        return response()->json(['data' => $shipment->load(['order', 'trackingEvents'])]);
    }

    public function refresh(Shipment $shipment, ShipmentService $service, TrackingProviderInterface $provider)
    {
        try {
            return response()->json(['message' => 'Tracking information refreshed.', 'data' => $service->refresh($shipment, $provider)]);
        } catch (\Throwable $exception) {
            report($exception);
            return response()->json(['message' => 'Unable to refresh tracking information. Please try again.'], 502);
        }
    }
}
