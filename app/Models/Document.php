<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $workspace_id
 * @property string $name
 * @property bool $is_sample
 * @property DocumentStatus $status
 * @property ?string $failure_reason Written for the person who uploaded the file.
 * @property ?int $page_count
 * @property ?Carbon $created_at
 */
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory, HasUuids;

    protected $guarded = [];

    protected $attributes = ['is_sample' => false, 'failure_reason' => null, 'page_count' => null];

    protected function casts(): array
    {
        return ['status' => DocumentStatus::class, 'is_sample' => 'boolean'];
    }

    /** @return HasMany<Passage, $this> */
    public function passages(): HasMany
    {
        return $this->hasMany(Passage::class);
    }

    /** @return HasMany<Question, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    /** Where the PDF is kept on the private disk. */
    public function filePath(): string
    {
        return "documents/{$this->id}.pdf";
    }

    /**
     * A document opens only in the workspace that uploaded it; anywhere else it does not exist (404).
     *
     * @param  Builder<Document>  $query
     * @return Builder<Document>
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)->where('workspace_id', session('workspace_id'));
    }
}
