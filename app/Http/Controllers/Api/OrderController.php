<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Dish;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $query = $user->isAdmin() ? Order::query() : Order::query()->where('user_id', $user->id);

        $orders = $query->with('dishes')->latest()->paginate(15)->withQueryString();

        return OrderResource::collection($orders);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->create($request->user(), $request->validated());

        return (new OrderResource($order))->response()->setStatusCode(201);
    }

    public function show(Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load('dishes'));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): OrderResource
    {
        $order = $this->orderService->changeStatus($order, $request->validated('status'));

        return new OrderResource($order->load('dishes'));
    }

    public function stats(): JsonResponse
    {
        $byStatus = Order::query()
            ->select('status', DB::raw('COUNT(*) as orders_count'), DB::raw('COALESCE(SUM(total), 0) as revenue'))
            ->groupBy('status')
            ->get();

        $topDishes = Dish::query()
            ->select('dishes.id', 'dishes.name')
            ->withCount('orders')
            ->orderByDesc('orders_count')
            ->limit(5)
            ->get();

        return response()->json([
            'total_orders'  => (int) $byStatus->sum('orders_count'),
            'total_revenue' => (int) $byStatus->sum('revenue'),
            'by_status'     => $byStatus,
            'top_dishes'    => $topDishes,
        ]);
    }
}
