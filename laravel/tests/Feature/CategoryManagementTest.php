<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use App\Services\CategoryService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'session.driver' => 'array',
        ]);
        DB::purge('sqlite');
        $this->withoutVite();
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->text('description')->nullable();
            $table->string('status');
            $table->timestamps();
        });
        DB::table('categories')->insert([
            ['id' => 1, 'parent_id' => null, 'name' => 'Giày', 'slug' => 'giay', 'status' => 'active'],
            ['id' => 2, 'parent_id' => null, 'name' => 'Quần áo', 'slug' => 'quan-ao', 'status' => 'active'],
            ['id' => 3, 'parent_id' => 1, 'name' => 'Giày đá bóng', 'slug' => 'giay-da-bong', 'status' => 'active'],
            ['id' => 4, 'parent_id' => 3, 'name' => 'Nike', 'slug' => 'nike', 'status' => 'active'],
            ['id' => 5, 'parent_id' => 2, 'name' => 'Áo thun', 'slug' => 'ao-thun', 'status' => 'active'],
            ['id' => 6, 'parent_id' => 1, 'name' => 'Đã ngừng', 'slug' => 'da-ngung', 'status' => 'inactive'],
            ['id' => 7, 'parent_id' => 6, 'name' => 'Ẩn theo cha', 'slug' => 'an-theo-cha', 'status' => 'active'],
            ['id' => 8, 'parent_id' => null, 'name' => 'Phụ kiện', 'slug' => 'phu-kien', 'status' => 'active'],
            ['id' => 9, 'parent_id' => 99, 'name' => 'Mồ côi', 'slug' => 'mo-coi', 'status' => 'active'],
        ]);
    }

    public function test_only_admin_can_view_or_create_categories(): void
    {
        $this->get(route('admin.categories.index'))->assertRedirect(route('login'));
        $this->post(route('admin.categories.store'), $this->payload())->assertRedirect(route('login'));
        $this->actingAs(new User(['name' => 'Customer', 'role' => 'customer']));
        $this->get(route('admin.categories.index'))->assertForbidden();
        $this->post(route('admin.categories.store'), $this->payload())->assertForbidden();
        $this->assertDatabaseCount('categories', 9);
    }

    public function test_tree_and_parent_options_are_prepared_with_one_query_at_any_depth(): void
    {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $data = app(CategoryService::class)->getCategoryManagementData();

        $this->assertCount(1, DB::getQueryLog());
        $this->assertSame([1, 3, 4, 6, 7, 2, 5], array_column($data['categoryRows'], 'id'));
        $this->assertSame([1, 3, 4, 2, 5], array_column($data['parentOptions'], 'id'));
        $this->assertSame('Giày / Giày đá bóng / Nike', $data['parentOptions'][2]['label']);
        $this->assertSame(2, $data['categoryRows'][2]['depth']);
    }

    public function test_rendering_does_not_add_category_queries_and_escapes_names(): void
    {
        DB::table('categories')->where('id', 4)->update(['name' => '<script>alert(1)</script>']);
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        DB::enableQueryLog();
        DB::flushQueryLog();

        $response = $this->get(route('admin.categories.index'));

        $response->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        $response->assertDontSee('<script>alert(1)</script>', false);
        $queries = array_filter(DB::getQueryLog(), fn (array $query): bool => str_contains($query['query'], 'from "categories"'));
        $this->assertCount(1, $queries);
    }

    public function test_creating_under_root_or_grandchild_uses_the_correct_product_branch(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        $this->post(route('admin.categories.store'), $this->payload())
            ->assertRedirect(route('admin.categories.index'))->assertSessionHas('success');
        $created = Category::where('slug', 'vapor')->firstOrFail();
        $this->assertSame(4, $created->parent_id);
        $this->assertContains($created->id, app(CategoryService::class)->getActiveChildrenByParentSlug('giay')->pluck('id')->all());
        $this->assertNotContains($created->id, app(CategoryService::class)->getActiveChildrenByParentSlug('quan-ao')->pluck('id')->all());

        $this->post(route('admin.categories.store'), $this->payload(['name' => 'Áo polo', 'parent_id' => 2]))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['name' => 'Áo polo', 'parent_id' => 2]);
    }

    public function test_invalid_or_unavailable_parents_are_rejected_with_old_input(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        foreach ([null, 0, 6, 7, 8, 9, 999] as $parentId) {
            $this->from(route('admin.categories.index'))
                ->post(route('admin.categories.store'), $this->payload(['parent_id' => $parentId]))
                ->assertRedirect(route('admin.categories.index'))
                ->assertSessionHasErrors('parent_id')->assertSessionHasInput('name', 'Vapor');
        }
        $this->assertDatabaseCount('categories', 9);
    }

    public function test_slug_collisions_and_user_supplied_slug_do_not_overwrite_existing_categories(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        foreach ([1, 2] as $attempt) {
            $this->post(route('admin.categories.store'), $this->payload(['slug' => 'giay']))
                ->assertSessionHasNoErrors();
        }
        $this->assertDatabaseHas('categories', ['slug' => 'vapor', 'parent_id' => 4]);
        $this->assertDatabaseHas('categories', ['slug' => 'vapor-2', 'parent_id' => 4]);
        $this->assertDatabaseHas('categories', ['id' => 1, 'slug' => 'giay', 'parent_id' => null]);
        $this->post(route('admin.categories.store'), $this->payload(['name' => str_repeat('a', 101), 'status' => 'unknown']))
            ->assertSessionHasErrors(['name', 'status']);
        $this->assertDatabaseCount('categories', 11);
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Vapor',
            'parent_id' => 4,
            'status' => 'active',
            'description' => 'Giày đá bóng Nike',
        ], $overrides);
    }
}
