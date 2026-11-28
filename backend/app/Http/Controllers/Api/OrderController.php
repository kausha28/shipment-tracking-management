<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::query()->withCount('shipments')->when($request->filled('search'), function ($q) use ($request) {
            $term = '%'.$request->string('search')->toString().'%';
            $q->where(fn ($sub) => $sub->where('order_number', 'like', $term)->orWhere('customer_name', 'like', $term)->orWhere('customer_email', 'like', $term));
        })->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))->latest();
        return response()->json($query->paginate(min(max((int) $request->input('per_page', 10), 1), 100)));
    }

    public function eligible()
    {
        $orders = Order::query()->where('status', 'processed')->withCount('shipments')->with(['items.shipmentItems'])->orderByDesc('processed_at')->get();
        $orders->each(function (Order $order): void {
            $order->setRelation('items', $order->items->map(function ($item) {
                $allocated = (int) $item->shipmentItems->sum('quantity');
                $item->setAttribute('allocated_quantity', $allocated);
                $item->setAttribute('remaining_quantity', max(0, $item->quantity - $allocated));
                return $item;
            })->filter(fn ($item) => $item->remaining_quantity > 0)->values());
        });
        return response()->json(['data' => $orders->filter(fn (Order $order) => $order->items->isNotEmpty())->values()]);
    }
}
