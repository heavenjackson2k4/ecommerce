<?php

namespace Tests\Unit;

use App\Services\CategoryService;
use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\Rule;
use PHPUnit\Framework\TestCase;

class CategoryServiceTest extends TestCase
{
    private Manager $database;
    private $previousResolver;
    private CategoryService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousResolver = Model::getConnectionResolver();
        $this->database = new Manager();
        $this->database->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->database->bootEloquent();
        $this->database->getConnection()->getSchemaBuilder()->create('categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('status');
        });
        $this->database->getConnection()->table('categories')->insert([
            ['id' => 1, 'parent_id' => null, 'name' => 'Shoes', 'slug' => 'giay', 'status' => 'active'],
            ['id' => 2, 'parent_id' => null, 'name' => 'Clothes', 'slug' => 'quan-ao', 'status' => 'active'],
            ['id' => 3, 'parent_id' => 1, 'name' => 'Football shoes', 'slug' => 'football-shoes', 'status' => 'active'],
            ['id' => 4, 'parent_id' => 3, 'name' => 'Nike shoes', 'slug' => 'nike-shoes', 'status' => 'active'],
            ['id' => 5, 'parent_id' => 2, 'name' => 'Football shirts', 'slug' => 'football-shirts', 'status' => 'active'],
            ['id' => 6, 'parent_id' => 5, 'name' => 'Nike shirts', 'slug' => 'nike-shirts', 'status' => 'active'],
            ['id' => 7, 'parent_id' => 1, 'name' => 'Inactive shoes', 'slug' => 'inactive-shoes', 'status' => 'inactive'],
            ['id' => 8, 'parent_id' => 7, 'name' => 'Hidden descendant', 'slug' => 'hidden-descendant', 'status' => 'active'],
            ['id' => 9, 'parent_id' => null, 'name' => 'Accessories', 'slug' => 'accessories', 'status' => 'active'],
            ['id' => 10, 'parent_id' => 9, 'name' => 'Bags', 'slug' => 'bags', 'status' => 'active'],
            ['id' => 11, 'parent_id' => 4, 'name' => 'Vapor', 'slug' => 'vapor', 'status' => 'active'],
            ['id' => 12, 'parent_id' => null, 'name' => 'Inactive root', 'slug' => 'inactive-root', 'status' => 'inactive'],
            ['id' => 13, 'parent_id' => 12, 'name' => 'Other hidden child', 'slug' => 'other-hidden-child', 'status' => 'active'],
            ['id' => 14, 'parent_id' => 3, 'name' => 'Inactive brand', 'slug' => 'inactive-brand', 'status' => 'inactive'],
        ]);
        $this->service = new CategoryService();
    }

    protected function tearDown(): void
    {
        $this->database->getConnection()->disconnect();
        if ($this->previousResolver) {
            Model::setConnectionResolver($this->previousResolver);
        } else {
            Model::unsetConnectionResolver();
        }
        parent::tearDown();
    }

    public function test_shoes_include_all_active_descendant_levels_and_exclude_roots(): void
    {
        $categories = $this->service->getActiveChildrenByParentSlug('giay');

        $this->assertSame([3, 4, 11], $categories->pluck('id')->all());
        $this->assertSame([0, 1, 2], $categories->keys()->all());
    }

    public function test_clothes_do_not_include_shoe_or_unrelated_categories(): void
    {
        $this->assertSame([5, 6], $this->service->getActiveChildrenByParentSlug('quan-ao')->pluck('id')->all());
    }

    public function test_inactive_ancestors_and_their_active_descendants_are_excluded(): void
    {
        $ids = $this->service->getActiveChildrenByParentSlug('giay')->pluck('id')->all();

        foreach ([7, 8, 12, 13, 14] as $id) {
            $this->assertNotContains($id, $ids);
        }
    }

    public function test_missing_inactive_or_leaf_parents_return_empty_collections(): void
    {
        foreach (['missing', 'inactive-root', 'vapor'] as $slug) {
            $this->assertTrue($this->service->getActiveChildrenByParentSlug($slug)->isEmpty());
        }
    }

    public function test_descendant_traversal_executes_one_query_for_all_levels(): void
    {
        $connection = $this->database->getConnection();
        $connection->enableQueryLog();
        $connection->flushQueryLog();

        $this->assertSame([3, 4, 11], $this->service->getActiveChildrenByParentSlug('giay')->pluck('id')->all());
        $this->assertCount(1, $connection->getQueryLog());
    }

    public function test_preloaded_categories_are_reused_without_additional_queries(): void
    {
        $categories = \App\Models\Category::orderBy('name')->get();
        $connection = $this->database->getConnection();
        $connection->enableQueryLog();
        $connection->flushQueryLog();

        $this->assertSame([3, 4, 11], $this->service->getActiveChildrenByParentSlug('giay', $categories)->pluck('id')->all());
        $this->assertSame([5, 6], $this->service->getActiveChildrenByParentSlug('quan-ao', $categories)->pluck('id')->all());
        $this->assertTrue($this->service->getActiveChildrenByParentSlug('inactive-root', $categories)->isEmpty());
        $this->assertCount(0, $connection->getQueryLog());
    }

    public function test_active_categories_exclude_inactive_branches_orphans_and_cycles_in_one_query(): void
    {
        $connection = $this->database->getConnection();
        $connection->table('categories')->insert([
            ['id' => 15, 'parent_id' => 8, 'name' => 'Hidden grandchild', 'slug' => 'hidden-grandchild', 'status' => 'active'],
            ['id' => 16, 'parent_id' => 999, 'name' => 'Orphan', 'slug' => 'orphan', 'status' => 'active'],
            ['id' => 17, 'parent_id' => 18, 'name' => 'Cycle A', 'slug' => 'cycle-a', 'status' => 'active'],
            ['id' => 18, 'parent_id' => 17, 'name' => 'Cycle B', 'slug' => 'cycle-b', 'status' => 'active'],
        ]);
        $connection->enableQueryLog();
        $connection->flushQueryLog();
        $ids = $this->service->getActiveCategories()->pluck('id')->all();
        $this->assertCount(1, $connection->getQueryLog());
        $this->assertEqualsCanonicalizing([1, 2, 3, 4, 5, 6, 9, 10, 11], $ids);
        $this->assertTrue($this->service->getActiveChildrenByParentSlug('hidden-descendant')->isEmpty());
    }

    public function test_preloaded_active_categories_still_exclude_children_of_missing_inactive_parents_without_queries(): void
    {
        $categories = \App\Models\Category::where('status', 'active')->orderBy('name')->get();
        $connection = $this->database->getConnection();
        $connection->enableQueryLog();
        $connection->flushQueryLog();
        $this->assertNotContains(8, $this->service->getActiveCategories($categories)->pluck('id')->all());
        $this->assertNotContains(13, $this->service->getActiveCategories($categories)->pluck('id')->all());
        $this->assertSame([3, 4, 11], $this->service->getActiveChildrenByParentSlug('giay', $categories)->pluck('id')->all());
        $this->assertCount(0, $connection->getQueryLog());
    }

    public function test_existing_in_rule_accepts_grandchildren_and_rejects_the_wrong_branch(): void
    {
        $factory = new Factory(new Translator(new ArrayLoader(), 'en'));
        foreach ([['giay', 4, 6], ['quan-ao', 6, 4]] as [$root, $allowed, $wrongBranch]) {
            $ids = $this->service->getActiveChildrenByParentSlug($root)->pluck('id')->all();
            $rules = ['category_id' => ['required', 'integer', Rule::in($ids)]];

            $this->assertTrue($factory->make(['category_id' => $allowed], $rules)->passes());
            $this->assertTrue($factory->make(['category_id' => $wrongBranch], $rules)->fails());
            $this->assertTrue($factory->make(['category_id' => 1], $rules)->fails());
            $this->assertTrue($factory->make(['category_id' => 2], $rules)->fails());
        }
    }
}
