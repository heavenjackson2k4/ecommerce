<?php

namespace App\Services;

use App\Jobs\PublishRecommendationEvent;
use App\Models\RecommendationOutbox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class RecommendationEventService
{
    public function record(
        ?Request $request,
        string $type,
        array $payload,
        ?int $userId = null,
    ): RecommendationOutbox {
        $event = RecommendationOutbox::create([
            'event_id' => (string) Str::uuid(),
            'type' => $type,
            'version' => 1,
            'user_id' => $userId,
            'session_id' => $request?->hasSession() ? $request->session()->getId() : null,
            'anonymous_id' => $request?->attributes->get('anonymous_id'),
            'payload' => $payload,
            'occurred_at' => now('UTC'),
            'queued_at' => now('UTC'),
        ]);

        DB::afterCommit(function () use ($event): void {
            try {
                PublishRecommendationEvent::dispatch($event->id);
            } catch (Throwable $exception) {
                $event->forceFill(['queued_at' => null])->save();
                Log::error('Recommendation event remains in the outbox after queue dispatch failed.', [
                    'event_id' => $event->event_id,
                    'exception' => $exception,
                ]);
            }
        });

        return $event;
    }
}
