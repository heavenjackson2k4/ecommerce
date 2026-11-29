<?php

namespace Tests\Feature;

use App\Jobs\PublishRecommendationEvent;
use App\Models\Product;
use App\Models\RecommendationOutbox;
use App\Services\RecommendationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RecommendationServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('recommendation_outbox', function (Blueprint $table): void {
            $table->id();
            $table->uuid('event_id')->unique();
            $table->string('type', 100);
            $table->unsignedSmallInteger('version')->default(1);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('session_id', 128)->nullable();
            $table->uuid('anonymous_id')->nullable();
            $table->json('payload');
            $table->timestamp('occurred_at');
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('recommendation_outbox');
        parent::tearDown();
    }

    public function test_it_writes_a_versioned_guest_event_to_the_outbox_and_pulls_recommendations(): void
    {
        config([
            'services.fastapi.url' => 'http://fastapi.test',
            'services.fastapi.token' => 'shared-secret',
        ]);
        Queue::fake();
        Http::fake([
            'http://fastapi.test/api/v1/recommendations/personalized/anonymous*' => Http::response([
                'items' => [
                    ['product_id' => 12, 'reason' => 'Cùng phong cách'],
                ],
            ]),
        ]);

        $product = new Product([
            'category_id' => 2,
            'name' => 'Áo bóng đá',
            'slug' => 'ao-bong-da',
            'product_type' => 'CLOTH',
            'base_price' => 250000,
            'description' => 'Áo thể thao',
        ]);
        $product->id = 7;
        $product->status = 'active';
        $product->setRelation('category', null);
        $product->setRelation('shoe', null);
        $product->setRelation('cloth', null);
        $product->setRelation('shoesVariants', collect());
        $product->setRelation('clothesVariants', collect());
        $request = Request::create('/');
        $request->attributes->set('anonymous_id', '123e4567-e89b-42d3-a456-426614174000');

        $recommendations = app(RecommendationService::class)
            ->trackAndRecommend($request, $product, null, 'product.viewed');

        $this->assertSame(12, $recommendations[0]['product_id']);
        $this->assertDatabaseHas('recommendation_outbox', [
            'type' => 'product.viewed',
            'user_id' => null,
            'anonymous_id' => '123e4567-e89b-42d3-a456-426614174000',
            'version' => 1,
        ]);
        $event = RecommendationOutbox::query()->firstOrFail();
        $this->assertSame(7, $event->payload['product_id']);
        $this->assertSame('Áo bóng đá', $event->payload['product']['name']);
        Queue::assertPushed(PublishRecommendationEvent::class);
        Http::assertSent(function (ClientRequest $request): bool {
            return str_ends_with(
                $request->url(),
                '/api/v1/recommendations/personalized/anonymous?limit=4&anonymous_id=123e4567-e89b-42d3-a456-426614174000',
            ) && $request->hasHeader('X-Service-Token', 'shared-secret');
        });
    }
}
