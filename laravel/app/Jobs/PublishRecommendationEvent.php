<?php

namespace App\Jobs;

use App\Models\RecommendationOutbox;
use App\Services\RecommendationEventPublisher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class PublishRecommendationEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 10;

    public function __construct(public int $outboxId)
    {
        $this->onConnection('database')->onQueue('recommendations');
    }

    public function backoff(): array
    {
        return [5, 15, 30, 60, 120];
    }

    public function handle(RecommendationEventPublisher $publisher): void
    {
        $event = RecommendationOutbox::query()
            ->whereKey($this->outboxId)
            ->whereNull('published_at')
            ->first();

        if (! $event) {
            return;
        }

        $publisher->publish($event);
        $event->forceFill(['published_at' => now()])->save();
    }

    public function failed(Throwable $exception): void
    {
        RecommendationOutbox::query()
            ->whereKey($this->outboxId)
            ->whereNull('published_at')
            ->update(['queued_at' => null]);

        report($exception);
    }
}
