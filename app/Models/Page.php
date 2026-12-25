<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A content page. The body holds an introduction and titled sections of
 * items, which pages show as paragraphs or an accordion.
 *
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property array{intro?: string, placeholder?: bool, sections?: list<array{title: string, items: list<array{title: string, body: string}>}>} $body
 */
#[Fillable(['slug', 'title', 'body'])]
class Page extends Model
{
    protected function casts(): array
    {
        return ['body' => 'array'];
    }
}
