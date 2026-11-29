<?php

namespace App\Console\Commands;

use App\Jobs\PublishRecommendationEvent;
use App\Models\RecommendationOutbox;
use Illuminate\Console\Command;

class ReplayRecommendationEvent extends Command
{
    protected $signature = 'recommendations:replay-event {event_id}';

    protected $description = 'Republish a stored recommendation event using its original event ID';

    public function handle(): int
    {
        $event = RecommendationOutbox::query()
            ->where('event_id', $this->argument('event_id'))
            ->firstOrFail();

        $event->forceFill([
            'queued_at' => now(),
            'published_at' => null,
        ])->save();

        PublishRecommendationEvent::dispatch($event->id);

        $this->info("Queued event {$event->event_id} for replay.");

        return self::SUCCESS;
    }
}
