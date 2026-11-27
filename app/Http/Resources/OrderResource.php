<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'status'      => $this->status?->value,
            'address'     => $this->address,
            'phone'       => $this->phone,
            'comment'     => $this->comment,
            'total_price' => (float) $this->total_price,
            'user'        => new UserResource($this->whenLoaded('user')),
            'dishes'      => $this->whenLoaded('dishes', function () {
                return $this->dishes->map(fn ($dish) => [
                    'id'       => $dish->id,
                    'name'     => $dish->name,
                    'quantity' => (int) $dish->pivot->quantity,
                    'price'    => (float) $dish->pivot->price,
                    'subtotal' => (float) ($dish->pivot->price * $dish->pivot->quantity),
                ])->values();
            }),
            'created_at'  => $this->created_at?->toISOString(),
        ];
    }
}
