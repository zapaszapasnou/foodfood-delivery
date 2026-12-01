<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Dish extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'image_url',
        'is_available',
    ];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_available' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'dish_tag');
    }

    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'dish_order')
            ->withPivot(['quantity', 'price']);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $query
            ->when(
                $filters['category_id'] ?? null,
                fn (Builder $q, $categoryId) => $q->where('category_id', $categoryId)
            )
            ->when(
                isset($filters['price_min']) && $filters['price_min'] !== '',
                fn (Builder $q) => $q->where('price', '>=', $filters['price_min'])
            )
            ->when(
                isset($filters['price_max']) && $filters['price_max'] !== '',
                fn (Builder $q) => $q->where('price', '<=', $filters['price_max'])
            )
            ->when(
                $filters['search'] ?? null,
                function (Builder $q, $search) {
                    $escaped = addcslashes((string) $search, '%_\\');

                    $q->where(function (Builder $sub) use ($escaped) {
                        $sub->where('name', 'like', "%{$escaped}%")
                            ->orWhere('description', 'like', "%{$escaped}%");
                    });
                }
            );

        $allowedSorts = ['price', 'name', 'created_at'];
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        if (! in_array($sortBy, $allowedSorts, true)) {
            $sortBy = 'created_at';
        }

        return $query->orderBy($sortBy, $sortDir);
    }
}
