<?php

namespace App\Http\Resources;

use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Document */
class DocumentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'isSample' => $this->is_sample,
            'status' => $this->status->value,
            'failureReason' => $this->failure_reason,
            'pageCount' => $this->page_count,
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
