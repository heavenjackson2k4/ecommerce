<?php

namespace App\Console\Commands;

use App\Jobs\PublishRecommendationEvent;
use App\Models\RecommendationOutbox;
use Illuminate\Console\Command;

class DispatchRecommendationOutbox extends Command
{
    protected $signature = 'recommendations:dispatch-outbox';

    protected $description = 'Queue unpublished recommendation outbox events for RabbitMQ delivery';

    public function handle(): int
    {
        RecommendationOutbox::query()
            ->whereNull('published_at')
            ->where(function ($query) {
                $query->whereNull('queued_at')
                    ->orWhere('queued_at', '<=', now()->subMinutes(15));
            })
            ->orderBy('id')
            ->limit(100)
            ->pluck('id')
            ->each(function (int $id): void {
                $updated = RecommendationOutbox::query()
                    ->whereKey($id)
                    ->whereNull('published_at')
                    ->where(function ($query) {
                        $query->whereNull('queued_at')
                            ->orWhere('queued_at', '<=', now()->subMinutes(15));
                    })
                    ->update(['queued_at' => now()]);

                if ($updated === 1) {
                    PublishRecommendationEvent::dispatch($id);
                }
            });

        return self::SUCCESS;
    }
}
