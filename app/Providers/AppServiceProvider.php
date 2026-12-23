<?php

namespace App\Providers;

use App\Documents\PassageSearch;
use App\Documents\PdfReader;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PdfReader::class, fn (): PdfReader => new PdfReader(
            nodeBinary: config()->string('assistant.node_binary'),
            maxPages: config()->integer('assistant.max_pages'),
        ));
        $this->app->bind(PassageSearch::class, fn (): PassageSearch => new PassageSearch(
            limit: config()->integer('assistant.passages_per_search'),
            dimensions: config()->integer('assistant.embedding_dimensions'),
        ));
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        // By address and not by session: clearing the cookies must not give a new budget.
        RateLimiter::for('uploads', fn (Request $request): Limit => Limit::perHour(config()->integer('assistant.limits.uploads_per_hour'))
            ->by($request->ip())
            ->response($this->refuseWith('You have added many documents in a short time. Try again in an hour.')));

        RateLimiter::for('questions', fn (Request $request): array => [
            Limit::perMinute(config()->integer('assistant.limits.questions_per_minute'))
                ->by("minute:{$request->ip()}")
                ->response($this->refuseWith('That is a lot of questions at once. Wait a minute and ask again.')),
            Limit::perDay(config()->integer('assistant.limits.questions_per_day'))
                ->by("day:{$request->ip()}")
                ->response($this->refuseWith('You have reached the number of questions for today. Come back tomorrow.')),
            Limit::perDay(config()->integer('assistant.limits.questions_per_day_for_everyone'))
                ->by('everyone')
                ->response($this->refuseWith('This demo has reached its number of questions for today. Come back tomorrow.')),
        ]);
    }

    /** @return callable(Request, array<string, int>): JsonResponse */
    private function refuseWith(string $message): callable
    {
        return fn (Request $request, array $headers): JsonResponse => response()->json(['message' => $message], 429, $headers);
    }
}
