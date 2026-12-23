<?php

namespace Database\Factories;

use App\Enums\DocumentStatus;
use App\Models\Document;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Document> */
class DocumentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'workspace_id' => (string) Str::uuid(),
            'name' => 'handbook.pdf',
            'status' => DocumentStatus::Ready,
            'page_count' => 3,
        ];
    }
}
