<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\AsVector;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $document_id
 * @property int $position
 * @property int $page_number
 * @property string $heading
 * @property string $text
 * @property list<array{float, float, float, float}> $boxes Left, top, width and height of every line as shares of the page.
 */
class Passage extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['boxes' => 'array', 'embedding' => AsVector::class];
    }
}
