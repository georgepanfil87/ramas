<?php

namespace App\Http\Resources;

use App\Models\Category;
use App\Support\ResourceUsage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'kind' => $this->kind,
            'icon' => $this->icon,
            'color' => $this->color,
            'archived_at' => $this->archived_at?->toIso8601String(),
            'deletable' => ! ResourceUsage::categoryIsUsed($this->resource),
        ];
    }
}
