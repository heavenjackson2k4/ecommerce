<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\RecommendationEventService;
use App\Services\RecommendationService;
use Illuminate\Console\Command;

class SyncRecommendationCatalog extends Command
{
    protected $signature = 'recommendations:sync-catalog {--chunk=100}';

    protected $description = 'Queue product snapshots for the recommendation index';

    public function handle(
        RecommendationEventService $events,
        RecommendationService $recommendations,
    ): int {
        $chunkSize = max(1, (int) $this->option('chunk'));
        $processed = 0;

        Product::query()
            ->with([
                'category',
                'shoe',
                'cloth',
                'shoesVariants',
                'clothesVariants',
            ])
            ->orderBy('id')
            ->chunkById($chunkSize, function ($products) use (
                $events,
                $recommendations,
                &$processed,
            ): void {
                foreach ($products as $product) {
                    $events->record(
                        null,
                        'catalog.product_synced',
                        ['product' => $recommendations->productSnapshot($product)],
                    );
                    $processed++;
                }
            });

        $this->info("Queued {$processed} product snapshots for recommendation indexing.");

        return self::SUCCESS;
    }
}
