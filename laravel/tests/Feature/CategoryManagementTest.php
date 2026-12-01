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
        $this->patch(route('admin.categories.update', 4), ['status' => 'inactive'])->assertRedirect(route('login'));
        $this->actingAs(new User(['name' => 'Customer', 'role' => 'customer']));
        $this->get(route('admin.categories.index'))->assertForbidden();
        $this->post(route('admin.categories.store'), $this->payload())->assertForbidden();
        $this->patch(route('admin.categories.update', 4), ['status' => 'inactive'])->assertForbidden();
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
        foreach (['Vapor!', 'Vapor?'] as $name) {
            $this->post(route('admin.categories.store'), $this->payload(['name' => $name, 'slug' => 'giay']))
                ->assertSessionHasNoErrors();
        }
        $this->assertDatabaseHas('categories', ['slug' => 'vapor', 'parent_id' => 4]);
        $this->assertDatabaseHas('categories', ['slug' => 'vapor-2', 'parent_id' => 4]);
        $this->assertDatabaseHas('categories', ['id' => 1, 'slug' => 'giay', 'parent_id' => null]);
        $this->post(route('admin.categories.store'), $this->payload(['name' => str_repeat('a', 101), 'status' => 'unknown']))
            ->assertSessionHasErrors(['name', 'status']);
        $this->assertDatabaseCount('categories', 11);
    }

    public function test_edit_updates_only_description_and_status_with_a_fixed_query_count(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        $description = "Dòng một\n\"Mô tả\" <script>alert(9)</script>";
        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->patch(route('admin.categories.update', 4), [
            'description' => $description,
            'status' => 'inactive',
            'name' => 'Attempted rename',
            'slug' => 'attempted-slug',
            'parent_id' => 2,
        ])->assertRedirect(route('admin.categories.index'))->assertSessionHas('success');

        $this->assertCount(3, DB::getQueryLog());
        $this->assertDatabaseHas('categories', [
            'id' => 4, 'name' => 'Nike', 'slug' => 'nike', 'parent_id' => 3,
            'description' => $description, 'status' => 'inactive',
        ]);
        $html = $this->get(route('admin.categories.index'))->assertOk()->assertDontSee('<script>alert(9)</script>', false)->getContent();
        $document = new \DOMDocument();
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);
        $trigger = $xpath->query('//button[@data-category-id="4"]')->item(0);
        $this->assertSame($description, $trigger->getAttribute('data-description'));
    }

    public function test_stopping_a_parent_hides_the_branch_and_preserves_individual_statuses_and_products(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        DB::table('categories')->insert([
            ['id' => 10, 'parent_id' => 3, 'name' => 'Adidas đã ngưng', 'slug' => 'adidas-da-ngung', 'status' => 'inactive'],
            ['id' => 11, 'parent_id' => 10, 'name' => 'Ẩn theo Adidas', 'slug' => 'an-theo-adidas', 'status' => 'active'],
        ]);
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->string('status');
        });
        DB::table('products')->insert(['id' => 1, 'category_id' => 4, 'status' => 'active']);
        $this->patch(route('admin.categories.update', 3), ['description' => 'Nhóm bóng đá', 'status' => 'inactive'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['id' => 4, 'status' => 'active']);
        $this->assertDatabaseHas('categories', ['id' => 10, 'status' => 'inactive']);
        $this->assertDatabaseHas('products', ['id' => 1, 'category_id' => 4, 'status' => 'active']);

        $service = app(CategoryService::class);
        $data = $service->getCategoryManagementData();
        $child = collect($data['categoryRows'])->firstWhere('id', 4);
        $this->assertSame('active', $child['status']);
        $this->assertSame('inactive', $child['effective_status']);
        $this->assertFalse($child['is_root']);
        $this->assertTrue($data['categoryRows'][0]['is_root']);
        $this->assertNotContains(4, array_column($data['parentOptions'], 'id'));
        $this->assertNotContains(4, $service->getActiveCategories()->pluck('id')->all());
        $this->assertTrue($service->getActiveChildrenByParentSlug('giay-da-bong')->isEmpty());

        $this->patch(route('admin.categories.update', 3), ['description' => 'Nhóm bóng đá', 'status' => 'active'])
            ->assertSessionHasNoErrors();
        $this->assertContains(4, $service->getActiveCategories()->pluck('id')->all());
        $this->assertNotContains(10, $service->getActiveCategories()->pluck('id')->all());
        $this->assertNotContains(11, $service->getActiveCategories()->pluck('id')->all());
        $this->assertDatabaseHas('products', ['id' => 1, 'status' => 'active']);
    }

    public function test_both_roots_cannot_be_stopped_from_the_form_and_errors_keep_the_edit_context(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        foreach ([1, 2] as $id) {
            $this->from(route('admin.categories.index'))->patch(route('admin.categories.update', $id), [
                'description' => 'Không được lưu khi có lỗi', 'status' => 'inactive',
            ])->assertRedirect(route('admin.categories.index'))
                ->assertSessionHasErrors(['status'], null, 'editCategory')
                ->assertSessionHasInput('form_context', 'edit')
                ->assertSessionHasInput('editing_category_id', $id);
            $this->assertDatabaseHas('categories', ['id' => $id, 'status' => 'active', 'description' => null]);
            $html = $this->get(route('admin.categories.index'))->assertOk()
                ->assertSee('Hai danh mục gốc Giày và Quần áo phải luôn hoạt động.')->getContent();
            $document = new \DOMDocument();
            @$document->loadHTML($html);
            $xpath = new \DOMXPath($document);
            $active = $xpath->query('//dialog[@id="edit-category-dialog"]//input[@type="radio" and @name="status" and @value="active"]')->item(0);
            $inactive = $xpath->query('//dialog[@id="edit-category-dialog"]//input[@type="radio" and @name="status" and @value="inactive"]')->item(0);
            $this->assertTrue($active->hasAttribute('checked'));
            $this->assertFalse($active->hasAttribute('disabled'));
            $this->assertTrue($inactive->hasAttribute('disabled'));
            $this->assertFalse($inactive->hasAttribute('checked'));
            $description = $xpath->query('//dialog[@id="edit-category-dialog"]//textarea[@name="description"]')->item(0);
            $this->assertFalse($description->hasAttribute('disabled'));
            $this->assertSame('Không được lưu khi có lỗi', $description->textContent);
        }
        $this->patch(route('admin.categories.update', 1), ['description' => 'Mô tả nhóm giày', 'status' => 'active'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['id' => 1, 'description' => 'Mô tả nhóm giày', 'status' => 'active']);
    }

    public function test_category_badges_distinguish_saved_status_from_inherited_unavailability(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        DB::table('categories')->where('id', 3)->update(['status' => 'inactive']);
        DB::table('categories')->insert([
            'id' => 10, 'parent_id' => 3, 'name' => 'Adidas đã ngưng', 'slug' => 'adidas-da-ngung', 'status' => 'inactive',
        ]);
        $data = app(CategoryService::class)->getCategoryManagementData();
        $child = collect($data['categoryRows'])->firstWhere('id', 10);
        $this->assertFalse($child['ancestors_active']);
        $this->assertSame('inactive', $child['status']);

        $html = $this->get(route('admin.categories.index'))->assertOk()->getContent();
        $document = new \DOMDocument();
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);
        foreach ([1 => 'Đang hoạt động', 3 => 'Ngừng hoạt động', 4 => 'Ngừng hoạt động', 10 => 'Ngừng hoạt động'] as $id => $label) {
            $row = $xpath->query('//tr[.//button[@data-category-id="' . $id . '"]]')->item(0);
            $this->assertStringContainsString($label, $row->textContent);
        }
        $rootTrigger = $xpath->query('//button[@data-category-id="1"]')->item(0);
        $childTrigger = $xpath->query('//button[@data-category-id="4"]')->item(0);
        $inactiveChildTrigger = $xpath->query('//button[@data-category-id="10"]')->item(0);
        $this->assertSame('true', $rootTrigger->getAttribute('data-is-root'));
        $this->assertSame('false', $childTrigger->getAttribute('data-is-root'));
        $this->assertSame('false', $childTrigger->getAttribute('data-ancestors-active'));
        $this->assertSame('active', $childTrigger->getAttribute('data-status'));
        $this->assertSame('inactive', $childTrigger->getAttribute('data-effective-status'));
        $this->assertSame('inactive', $inactiveChildTrigger->getAttribute('data-status'));
        $this->assertSame('false', $inactiveChildTrigger->getAttribute('data-ancestors-active'));
        $this->assertDatabaseHas('categories', ['id' => 4, 'status' => 'active']);
    }

    public function test_inherited_stopped_form_preserves_saved_status_when_updating_description(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        DB::table('categories')->where('id', 3)->update(['status' => 'inactive']);
        DB::table('categories')->insert([
            'id' => 10, 'parent_id' => 3, 'name' => 'Adidas đã ngưng', 'slug' => 'adidas-da-ngung', 'status' => 'inactive',
        ]);
        foreach ([4 => 'active', 10 => 'inactive'] as $id => $savedStatus) {
            $oldDescription = str_repeat('a', 10001);
            $this->from(route('admin.categories.index'))->patch(route('admin.categories.update', $id), [
                'status' => 'invalid', 'description' => $oldDescription,
            ])->assertSessionHasErrors(['status', 'description'], null, 'editCategory');
            $html = $this->get(route('admin.categories.index'))->assertOk()->getContent();
            $document = new \DOMDocument();
            @$document->loadHTML($html);
            $xpath = new \DOMXPath($document);
            $form = '//dialog[@id="edit-category-dialog"]//form';
            $active = $xpath->query($form . '//input[@type="radio" and @name="status" and @value="active"]')->item(0);
            $inactive = $xpath->query($form . '//input[@type="radio" and @name="status" and @value="inactive"]')->item(0);
            $this->assertTrue($active->hasAttribute('disabled'));
            $this->assertFalse($active->hasAttribute('checked'));
            $this->assertTrue($inactive->hasAttribute('disabled'));
            $this->assertTrue($inactive->hasAttribute('checked'));
            $successful = $xpath->query($form . '//input[@name="status" and not(@disabled) and (@type="hidden" or (@type="radio" and @checked))]');
            $this->assertSame(1, $successful->length);
            $this->assertSame($savedStatus, $successful->item(0)->getAttribute('value'));
            $description = $xpath->query($form . '//textarea[@name="description"]')->item(0);
            $this->assertFalse($description->hasAttribute('disabled'));
            $this->assertSame($oldDescription, $description->textContent);
            $note = $xpath->query('//*[@data-edit-ancestor-note]')->item(0);
            $this->assertFalse($note->hasAttribute('hidden'));
            $this->assertStringNotContainsString('hidden', $note->getAttribute('class'));

            $this->patch(route('admin.categories.update', $id), [
                'description' => 'Mô tả đã sửa', 'status' => $successful->item(0)->getAttribute('value'),
            ])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('categories', ['id' => $id, 'description' => 'Mô tả đã sửa', 'status' => $savedStatus]);
        }
        $this->patch(route('admin.categories.update', 3), ['description' => '', 'status' => 'active'])->assertSessionHasNoErrors();
        $ids = app(CategoryService::class)->getActiveCategories()->pluck('id')->all();
        $this->assertContains(4, $ids);
        $this->assertNotContains(10, $ids);
    }

    public function test_direct_api_updates_cannot_stop_roots_or_apply_partial_changes(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        foreach ([1, 2] as $id) {
            $this->patchJson('/api/admin/categories/' . $id, [
                'status' => 'inactive', 'parent_id' => 3, 'description' => 'Không được lưu',
            ])->assertUnprocessable()->assertJsonValidationErrors('status');
            $this->assertDatabaseHas('categories', ['id' => $id, 'status' => 'active', 'parent_id' => null, 'description' => null]);
        }
        $this->patchJson('/api/admin/categories/3', ['status' => 'inactive'])->assertOk();
        $this->assertDatabaseHas('categories', ['id' => 3, 'status' => 'inactive']);
        $this->assertNotContains(4, app(CategoryService::class)->getActiveCategories()->pluck('id')->all());
    }

    public function test_unavailable_category_urls_do_not_bypass_inactive_ancestors(): void
    {
        DB::table('categories')->where('id', 3)->update(['status' => 'inactive']);
        foreach (['giay-da-bong', 'nike', 'an-theo-cha'] as $slug) {
            $this->get(route('products.index', ['category' => $slug]))->assertNotFound();
        }
    }

    public function test_invalid_edit_keeps_its_error_bag_values_and_route_identity(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        $description = str_repeat('a', 10001);
        $this->from(route('admin.categories.index'))->patch(route('admin.categories.update', 4), [
            'description' => $description, 'status' => 'invalid',
            'form_context' => 'create', 'editing_category_id' => 999,
        ])->assertRedirect(route('admin.categories.index'))
            ->assertSessionHasErrors(['description', 'status'], null, 'editCategory')
            ->assertSessionHasInput('form_context', 'edit')
            ->assertSessionHasInput('editing_category_id', 4);
        $this->assertDatabaseHas('categories', ['id' => 4, 'description' => null, 'status' => 'active']);

        $html = $this->get(route('admin.categories.index'))->assertOk()->getContent();
        $document = new \DOMDocument();
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);
        $createDescription = $xpath->query('//dialog[@id="create-category-dialog"]//textarea[@name="description"]')->item(0);
        $editDescription = $xpath->query('//dialog[.//input[@name="_method" and @value="PATCH"]]//textarea[@name="description"]')->item(0);
        $this->assertNotNull($createDescription);
        $this->assertNotNull($editDescription);
        $this->assertSame('', $createDescription->textContent);
        $this->assertSame($description, $editDescription->textContent);
    }

    public function test_failed_creation_retains_create_values_without_prefilling_edit_form(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        $this->from(route('admin.categories.index'))->post(route('admin.categories.store'), [
            'name' => '', 'parent_id' => 3, 'description' => 'Bản nhập mới', 'status' => 'active',
        ])->assertSessionHasErrors('name')->assertSessionHasInput('form_context', 'create');

        $html = $this->get(route('admin.categories.index'))->assertOk()->getContent();
        $document = new \DOMDocument();
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);
        $createDescription = $xpath->query('//dialog[@id="create-category-dialog"]//textarea[@name="description"]')->item(0);
        $editDescription = $xpath->query('//dialog[.//input[@name="_method" and @value="PATCH"]]//textarea[@name="description"]')->item(0);
        $this->assertSame('Bản nhập mới', $createDescription->textContent);
        $this->assertSame('', $editDescription->textContent);
    }

    public function test_edits_cannot_target_missing_or_unmanaged_categories(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        foreach ([8, 9, 999] as $id) {
            $this->patch(route('admin.categories.update', $id), ['description' => 'No change', 'status' => 'inactive'])
                ->assertNotFound();
        }
        $this->assertDatabaseHas('categories', ['id' => 8, 'status' => 'active', 'description' => null]);
        $this->assertDatabaseHas('categories', ['id' => 9, 'status' => 'active', 'description' => null]);
    }

    public function test_description_can_be_cleared_and_repeated_edits_do_not_create_categories(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        DB::table('categories')->where('id', 4)->update(['description' => 'Old description']);
        $this->patch(route('admin.categories.update', 4), ['description' => '', 'status' => 'active'])->assertSessionHasNoErrors();
        $this->patch(route('admin.categories.update', 4), ['description' => '', 'status' => 'active'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['id' => 4, 'description' => null, 'status' => 'active']);
        $this->assertDatabaseCount('categories', 9);
    }

    public function test_malformed_array_input_renders_validation_errors_without_crashing(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        $this->from(route('admin.categories.index'))->post(route('admin.categories.store'), [
            'name' => ['invalid'], 'parent_id' => [1], 'description' => ['invalid'], 'status' => ['active'],
        ])->assertSessionHasErrors(['name', 'parent_id', 'description', 'status']);
        $this->get(route('admin.categories.index'))->assertOk();

        $this->from(route('admin.categories.index'))->patch(route('admin.categories.update', 4), [
            'description' => ['invalid'], 'status' => ['active'],
        ])->assertSessionHasErrors(['description', 'status'], null, 'editCategory');
        $this->get(route('admin.categories.index'))->assertOk();
        $this->assertDatabaseHas('categories', ['id' => 4, 'description' => null, 'status' => 'active']);
    }

    public function test_parent_field_comes_first_and_exposes_own_name_separately_from_breadcrumb(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        $data = app(CategoryService::class)->getCategoryManagementData();
        $option = collect($data['parentOptions'])->firstWhere('id', 4);
        $this->assertSame('Nike', $option['name']);
        $this->assertSame('Giày / Giày đá bóng / Nike', $option['label']);

        $html = $this->get(route('admin.categories.index'))->assertOk()->getContent();
        $document = new \DOMDocument();
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);
        $fields = $xpath->query('//form[@data-category-create-form]//*[self::select or self::input][@name="parent_id" or @name="name"]');
        $this->assertSame('parent_id', $fields->item(0)->getAttribute('name'));
        $this->assertSame('name', $fields->item(1)->getAttribute('name'));
        $parent = $xpath->query('//select[@name="parent_id"]/option[@value="4"]')->item(0);
        $this->assertSame('Nike', $parent->getAttribute('data-category-name'));
    }

    public function test_creation_rejects_a_name_that_is_only_the_selected_parent(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        foreach ([[3, 'Giày đá bóng'], [3, '  GIÀY    ĐÁ BÓNG  '], [4, 'NIKE'], [1, 'giày']] as [$parent, $name]) {
            $this->from(route('admin.categories.index'))->post(route('admin.categories.store'), $this->payload([
                'parent_id' => $parent, 'name' => $name,
            ]))->assertSessionHasErrors('name')->assertSessionHasInput('form_context', 'create');
        }
        $this->assertDatabaseCount('categories', 9);
    }

    public function test_category_names_normalize_spaces_and_still_allow_custom_names(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        $this->post(route('admin.categories.store'), $this->payload([
            'parent_id' => 3, 'name' => '  Giày  đá   bóng    Adidas  ',
        ]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['name' => 'Giày đá bóng Adidas', 'parent_id' => 3]);

        $this->post(route('admin.categories.store'), $this->payload([
            'parent_id' => 3, 'name' => 'Adidas',
        ]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['name' => 'Adidas', 'parent_id' => 3]);
    }

    public function test_repeated_names_are_rejected_despite_case_spaces_or_unicode_accent_encoding(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        $name = 'Giày cầu lông Nike';
        $this->post(route('admin.categories.store'), $this->payload(['parent_id' => 1, 'name' => $name]))
            ->assertSessionHasNoErrors();
        foreach ([$name, mb_strtoupper($name), "  Giày   cầu\t lông Nike  ", \Normalizer::normalize($name, \Normalizer::FORM_D)] as $duplicate) {
            $this->from(route('admin.categories.index'))->post(route('admin.categories.store'), $this->payload([
                'parent_id' => 1, 'name' => $duplicate, 'description' => 'Giữ nguyên mô tả đã nhập',
            ]))->assertRedirect(route('admin.categories.index'))->assertSessionHasErrors('name')
                ->assertSessionHasInput('description', 'Giữ nguyên mô tả đã nhập')
                ->assertSessionHasInput('form_context', 'create');
        }
        $html = $this->get(route('admin.categories.index'))->assertOk()->getContent();
        $this->assertStringContainsString('Tên danh mục đã tồn tại trong danh mục cha này.', $html);
        $this->assertDatabaseCount('categories', 10);
        $this->assertDatabaseHas('categories', ['name' => $name, 'parent_id' => 1]);
    }

    public function test_inactive_legacy_names_are_checked_without_rewriting_existing_data(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        $legacyName = \Normalizer::normalize('  GIÀY   CẦU LÔNG Nike  ', \Normalizer::FORM_D);
        DB::table('categories')->insert([
            'id' => 10, 'parent_id' => 1, 'name' => $legacyName, 'slug' => 'legacy-inactive-nike', 'status' => 'inactive',
        ]);
        $this->post(route('admin.categories.store'), $this->payload(['parent_id' => 1, 'name' => 'Giày cầu lông Nike']))
            ->assertSessionHasErrors('name');
        $this->assertDatabaseCount('categories', 10);
        $this->assertDatabaseHas('categories', ['id' => 10, 'name' => $legacyName, 'status' => 'inactive']);
    }

    public function test_different_full_names_and_names_in_separate_parent_branches_remain_allowed(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        foreach (['Giày cầu lông Nike', 'Giày đá bóng Nike'] as $name) {
            $this->post(route('admin.categories.store'), $this->payload(['parent_id' => 1, 'name' => $name]))
                ->assertSessionHasNoErrors();
        }
        $this->post(route('admin.categories.store'), $this->payload(['parent_id' => 5, 'name' => 'Nike']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['name' => 'Nike', 'parent_id' => 3]);
        $this->assertDatabaseHas('categories', ['name' => 'Nike', 'parent_id' => 5]);
        $this->assertDatabaseCount('categories', 12);
    }

    public function test_api_creation_and_rename_or_parent_changes_cannot_bypass_duplicate_name_checks(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        $this->postJson('/api/admin/categories', [
            'parent_id' => 3, 'name' => '  NIKE  ', 'slug' => 'a-different-slug', 'status' => 'active',
        ])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->patchJson('/api/admin/categories/5', [
            'parent_id' => 3, 'name' => 'nike', 'description' => 'Không được lưu khi trùng',
        ])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertDatabaseHas('categories', ['id' => 5, 'name' => 'Áo thun', 'parent_id' => 2, 'description' => null]);

        $this->postJson('/api/admin/categories', [
            'parent_id' => 5, 'name' => '  Nike  ', 'slug' => 'nike-shirts', 'status' => 'active',
        ])->assertCreated();
        $created = Category::where('slug', 'nike-shirts')->firstOrFail();
        $this->assertSame('Nike', $created->name);
        $this->patchJson('/api/admin/categories/' . $created->id, ['parent_id' => 3])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertDatabaseHas('categories', ['id' => $created->id, 'name' => 'Nike', 'parent_id' => 5]);
        $this->patchJson('/api/admin/categories/4', ['name' => '  NIKE  '])->assertOk();
        $this->assertDatabaseHas('categories', ['id' => 4, 'name' => 'NIKE', 'parent_id' => 3]);
    }

    public function test_root_names_are_unique_and_failed_writes_roll_back_cleanly(): void
    {
        $this->actingAs(new User(['name' => 'Admin', 'role' => 'admin']));
        $this->postJson('/api/admin/categories', ['name' => '  giày  ', 'slug' => 'duplicate-shoes-root', 'status' => 'active'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->patchJson('/api/admin/categories/2', ['name' => 'GIÀY', 'description' => 'Không được lưu'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertDatabaseHas('categories', ['id' => 2, 'name' => 'Quần áo', 'description' => null]);
        $this->assertDatabaseCount('categories', 9);
        $this->post(route('admin.categories.store'), $this->payload(['name' => 'Vapor mới']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['name' => 'Vapor mới', 'parent_id' => 4]);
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
