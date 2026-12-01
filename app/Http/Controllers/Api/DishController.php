<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilterDishRequest;
use App\Http\Requests\StoreDishRequest;
use App\Http\Requests\UpdateDishRequest;
use App\Http\Resources\DishResource;
use App\Models\Dish;
use App\Services\DishService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class DishController extends Controller
{
    public function __construct(private readonly DishService $dishService)
    {
    }

    public function index(FilterDishRequest $request): AnonymousResourceCollection
    {
        $dishes = Dish::query()
            ->with('category')
            ->filter($request->validated())
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return DishResource::collection($dishes);
    }

    public function show(Dish $dish): DishResource
    {
        return new DishResource($dish->load('category'));
    }

    public function store(StoreDishRequest $request): JsonResponse
    {
        $dish = $this->dishService->create($request->validated());

        return (new DishResource($dish))->response()->setStatusCode(201);
    }

    public function update(UpdateDishRequest $request, Dish $dish): DishResource
    {
        $dish = $this->dishService->update($dish, $request->validated());

        return new DishResource($dish);
    }

    public function destroy(Dish $dish): Response
    {
        $this->dishService->delete($dish);

        return response()->noContent();
    }
}
