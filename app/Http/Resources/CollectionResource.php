<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin Collection
 */
final class CollectionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'story' => $this->story,
            'url' => route('collections.show', $this->slug, absolute: false),
            'heroUrl' => $this->hero_path === null
                ? null
                : Storage::disk((string) config('store.image_disk'))->url($this->hero_path),
        ];
    }
}
