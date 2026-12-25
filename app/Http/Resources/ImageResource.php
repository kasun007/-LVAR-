<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A photograph with what the ProductImage component needs to reserve its
 * space and pick a size (DESIGN section 5).
 *
 * @mixin ProductImage
 */
final class ImageResource extends JsonResource
{
    /** @return array{id: int, colourId: int|null, view: string, url: string, srcset: string, width: int, height: int, alt: string} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'colourId' => $this->colour_id,
            'view' => $this->view->value,
            'url' => $this->url(),
            'srcset' => $this->srcset(),
            'width' => $this->width,
            'height' => $this->height,
            'alt' => $this->alt,
        ];
    }
}
