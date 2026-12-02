<?php

namespace App\Services;

use App\Models\Category;
use Exception;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class CategoryService{


    public function getAllCategories(){
        return Category::with('parent')->get();
    }

    public function getCategoryManagementData(): array
    {
        $categories = Category::query()
            ->select(['id', 'parent_id', 'name', 'slug', 'description', 'status'])
            ->orderBy('name')
            ->get();
        $children = $categories->groupBy('parent_id');
        $categoryRows = [];
        $categorySections = [];
        $parentOptions = [];
        $visited = [];

        foreach ($children->get('', collect()) as $root) {
            $rootSlug = $root->slug;

            $sectionRows = [];
            $pending = [[$root, 0, '', true]];
            while ($pending) {
                [$category, $depth, $parentPath, $ancestorsActive] = array_pop($pending);
                if (isset($visited[$category->id])) {
                    continue;
                }

                $visited[$category->id] = true;
                $path = $parentPath === '' ? $category->name : $parentPath . ' / ' . $category->name;
                $available = $ancestorsActive && $category->status === 'active';
                $row = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'description' => $category->description,
                    'status' => $category->status,
                    'effective_status' => $available ? 'active' : 'inactive',
                    'ancestors_active' => $ancestorsActive,
                    'is_root' => $depth === 0,
                    'is_protected_root' => $depth === 0 && in_array($rootSlug, ['giay', 'quan-ao'], true),
                    'path' => $path,
                    'depth' => $depth,
                    'root_slug' => $rootSlug,
                ];
                $categoryRows[] = $row;
                $sectionRows[] = $row;
                if ($available) {
                    $parentOptions[] = ['id' => $category->id, 'name' => $category->name, 'label' => $path, 'root_slug' => $rootSlug];
                }

                foreach ($children->get($category->id, collect())->reverse() as $child) {
                    $pending[] = [$child, $depth + 1, $path, $available];
                }
            }
            $categorySections[] = ['root' => $sectionRows[0], 'rows' => $sectionRows];
        }

        return compact('categoryRows', 'categorySections', 'parentOptions');
    }

    public function getCategorySidebarData(Collection $categories, ?string $selectedCategory, array $filters = []): array
    {
        $categoryGroups = $categories->groupBy('parent_id');
        $categoriesById = $categories->keyBy('id');
        $rootCategories = $categoryGroups->get('', collect());
        $expandedCategoryIds = $rootCategories->pluck('id')->all();
        $selectedNode = $categories->firstWhere('slug', $selectedCategory);
        if ($selectedNode && $selectedNode->parent_id) {
            $selectedNode = $categoriesById->get($selectedNode->parent_id);
        }
        while ($selectedNode && !in_array($selectedNode->id, $expandedCategoryIds, true)) {
            $expandedCategoryIds[] = $selectedNode->id;
            $selectedNode = $categoriesById->get($selectedNode->parent_id);
        }

        $categoryLabels = [];
        foreach ($categories as $category) {
            $label = $category->name;
            $parent = $categoriesById->get($category->parent_id);
            if ($parent && $parent->parent_id !== null && $parent->name) {
                $words = explode(' ', $label);
                foreach (explode(' ', $parent->name) as $word) {
                    if (($words[0] ?? null) !== $word) {
                        break;
                    }
                    array_shift($words);
                }
                $label = implode(' ', $words) ?: $category->name;
            }
            $categoryLabels[$category->id] = $label;
        }

        $shoeSizes = ['39','40','41','42','43','44','45'];
        $clothSizes = ['XXS','XS','S','M','L','XL','XXL','XXXL'];
        $sizeOptions = match ($selectedNode?->slug) {
            'giay' => $shoeSizes,
            'quan-ao' => $clothSizes,
            default => array_merge($shoeSizes, $clothSizes),
        };
        $selectedSizes = explode(',', (string) ($filters['sizes'] ?? ''));
        $selectedStudTypes = explode(',', (string) ($filters['stud_types'] ?? ''));

        return compact('categoryGroups', 'rootCategories', 'expandedCategoryIds', 'categoryLabels', 'sizeOptions', 'selectedSizes', 'selectedStudTypes', 'selectedCategory');
    }

    public function normalizeCategoryName(string $name): string
    {
        $name = Str::squish($name);
        return \Normalizer::normalize($name, \Normalizer::FORM_C) ?: $name;
    }

    public function createCategoriesFromForm(array $data): int
    {
        $parentId = $data['creation_type'] === 'child' ? (int) $data['parent_id'] : null;

        try {
            return DB::transaction(function () use ($data, $parentId) {
                $parent = $parentId !== null ? $this->lockActiveParentForCreation($parentId) : null;
                $existingNames = Category::where('parent_id', $parentId)
                    ->orderBy('id')->lockForUpdate()->pluck('name');
                $names = [];
                foreach ($existingNames as $name) {
                    $names[mb_strtolower($this->normalizeCategoryName($name))] = true;
                }

                $entries = [];
                foreach ($data['entries'] as $index => $entry) {
                    $name = $this->normalizeCategoryName($entry['name']);
                    $key = mb_strtolower($name);
                    if ($parent && $key === mb_strtolower($this->normalizeCategoryName($parent->name))) {
                        throw ValidationException::withMessages(["entries.{$index}.name" => 'Vui lòng nhập tên riêng cho danh mục con, khác với tên danh mục cha.']);
                    }
                    if (isset($names[$key])) {
                        throw ValidationException::withMessages(["entries.{$index}.name" => 'Tên danh mục đã tồn tại trong danh mục cha này hoặc bị trùng trong danh sách vừa nhập.']);
                    }
                    $names[$key] = true;
                    $baseSlug = Str::substr(Str::slug($name) ?: 'danh-muc', 0, 85);
                    if ($parentId === null && in_array($baseSlug, ['giay', 'quan-ao'], true) && $entry['status'] !== 'active') {
                        throw ValidationException::withMessages(["entries.{$index}.status" => 'Hai danh mục gốc Giày và Quần áo phải luôn hoạt động.']);
                    }
                    $entries[] = ['name' => $name, 'base_slug' => $baseSlug, 'status' => $entry['status'], 'description' => $entry['description'] ?? null];
                }

                $baseSlugs = array_values(array_unique(array_column($entries, 'base_slug')));
                $existingSlugs = Category::query()->where(function ($query) use ($baseSlugs) {
                    foreach ($baseSlugs as $baseSlug) {
                        $query->orWhere('slug', 'like', $baseSlug . '%');
                    }
                })->pluck('slug')->all();
                $usedSlugs = array_fill_keys($existingSlugs, true);
                if ($parentId !== null) {
                    $usedSlugs['giay'] = true;
                    $usedSlugs['quan-ao'] = true;
                }

                $rows = [];
                $now = now();
                foreach ($entries as $index => $entry) {
                    $slug = $entry['base_slug'];
                    if ($parentId === null && in_array($slug, ['giay', 'quan-ao'], true) && isset($usedSlugs[$slug])) {
                        throw ValidationException::withMessages(["entries.{$index}.name" => 'Nhóm Giày hoặc Quần áo đã tồn tại. Vui lòng sử dụng danh mục đã có.']);
                    }
                    $suffix = 2;
                    while (isset($usedSlugs[$slug])) {
                        $slug = $entry['base_slug'] . '-' . $suffix++;
                    }
                    $usedSlugs[$slug] = true;
                    $rows[] = ['parent_id' => $parentId, 'name' => $entry['name'], 'slug' => $slug, 'status' => $entry['status'], 'description' => $entry['description'], 'created_at' => $now, 'updated_at' => $now];
                }

                Category::insert($rows);
                return count($rows);
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            throw new \DomainException('Một danh mục cùng tên vừa được tạo. Vui lòng tải lại trang và thử lại.', 0, $e);
        }
    }

    private function lockActiveParentForCreation(int $parentId): Category
    {
        $categories = Category::query()->get(['id', 'parent_id', 'name', 'status'])->keyBy('id');
        $ancestorIds = [];
        $category = $categories->get($parentId);
        if (!$category) {
            throw ValidationException::withMessages(['parent_id' => 'Danh mục cha không còn tồn tại. Vui lòng tải lại trang.']);
        }

        while ($category) {
            if (isset($ancestorIds[$category->id])) {
                throw ValidationException::withMessages(['parent_id' => 'Nhánh danh mục không hợp lệ. Vui lòng kiểm tra lại.']);
            }
            $ancestorIds[$category->id] = $category->id;
            if ($category->parent_id === null) {
                break;
            }
            $category = $categories->get($category->parent_id);
            if (!$category) {
                throw ValidationException::withMessages(['parent_id' => 'Nhánh danh mục không đầy đủ. Vui lòng tải lại trang.']);
            }
        }

        $locked = Category::whereKey(array_values($ancestorIds))->orderBy('id')
            ->lockForUpdate()->get(['id', 'parent_id', 'name', 'status'])->keyBy('id');
        foreach ($ancestorIds as $id) {
            $current = $locked->get($id);
            if (!$current || $current->parent_id !== $categories->get($id)->parent_id || $current->name !== $categories->get($id)->name) {
                throw ValidationException::withMessages(['parent_id' => 'Danh mục cha vừa thay đổi. Vui lòng tải lại trang và thử lại.']);
            }
            if ($current->status !== 'active') {
                throw ValidationException::withMessages(['parent_id' => 'Danh mục cha và các danh mục cấp trên phải đang hoạt động để thêm danh mục con.']);
            }
        }

        return $locked->get($parentId);
    }

    public function updateCategoryFromForm(int $id, array $data)
    {
        $categoryIds = array_column($this->getCategoryManagementData()['categoryRows'], 'id');
        if (!in_array($id, $categoryIds, true)) {
            throw (new ModelNotFoundException())->setModel(Category::class, [$id]);
        }

        return $this->updateCategory($id, [
            'description' => $data['description'] ?? null,
            'status' => $data['status'],
        ]);
    }

    public function getActiveCategories(?Collection $categories = null): Collection
    {
        $categories = $categories ?? Category::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();
        $categories = $categories->where('status', 'active');
        $children = $categories->groupBy('parent_id');
        $pending = $children->get('', collect())->pluck('id')->all();
        $activeIds = [];

        while ($pending) {
            $id = array_pop($pending);
            if (isset($activeIds[$id])) {
                continue;
            }

            $activeIds[$id] = true;
            foreach ($children->get($id, collect()) as $child) {
                $pending[] = $child->id;
            }
        }

        return $categories->filter(fn ($category) => isset($activeIds[$category->id]))->values();
    }

public function getActiveChildrenByParentSlug(string $parentSlug, ?Collection $categories = null)
{
    $categories = $this->getActiveCategories($categories);
    $parent = $categories->firstWhere('slug', $parentSlug);

    if (!$parent) {
        return $categories->take(0);
    }

    $categoryIds = [$parent->id];
    $parentIds = [$parent->id];
    while (!empty($parentIds)) {
        $parentIds = $categories->whereIn('parent_id', $parentIds)
            ->whereNotIn('id', $categoryIds)
            ->pluck('id')->all();
        $categoryIds = array_merge($categoryIds, $parentIds);
    }

    return $categories->whereIn('id', $categoryIds)
        ->where('id', '!=', $parent->id)
        ->values();
}

    public function getCategoryById($id){
        return Category::with('parent','children')->findOrFail($id);
    }

    public function createCategory(array $data){
        return DB::transaction(function () use ($data) {
            $data['name'] = $this->normalizeCategoryName($data['name']);
            $this->assertCategoryNameAvailable($data['name'], $data['parent_id'] ?? null);
            return Category::create($data);
        }, 3);
    }

    public function updateCategory($id, array $data){
        return DB::transaction(function () use ($id, $data) {
            $category = Category::lockForUpdate()->findOrFail($id);
            if ($category->parent_id === null && in_array($category->slug, ['giay', 'quan-ao'], true)) {
                if (array_key_exists('slug', $data) && $data['slug'] !== $category->slug) {
                    throw ValidationException::withMessages(['slug' => 'Không thể thay đổi slug của hai danh mục gốc Giày và Quần áo.']);
                }
                if (array_key_exists('parent_id', $data) && $data['parent_id'] !== null) {
                    throw ValidationException::withMessages(['parent_id' => 'Hai danh mục gốc Giày và Quần áo không được có danh mục cha.']);
                }
                if (($data['status'] ?? $category->status) !== 'active') {
                    throw new \DomainException('Hai danh mục gốc Giày và Quần áo phải luôn hoạt động.');
                }
            }
            if (array_key_exists('name', $data) || array_key_exists('parent_id', $data)) {
                $name = $this->normalizeCategoryName($data['name'] ?? $category->name);
                $parentId = array_key_exists('parent_id', $data) ? $data['parent_id'] : $category->parent_id;
                $this->assertCategoryNameAvailable($name, $parentId, $category->id);
                $data['name'] = $name;
            }
            $category->update($data);
            return $category;
        }, 3);
    }

    private function assertCategoryNameAvailable(string $name, ?int $parentId, ?int $exceptId = null): void
    {
        if ($parentId !== null) {
            Category::whereKey($parentId)->lockForUpdate()->firstOrFail(['id']);
        } else {
            Category::whereNull('parent_id')->orderBy('id')->lockForUpdate()->get(['id']);
        }
        $names = Category::where('parent_id', $parentId)
            ->when($exceptId !== null, fn ($query) => $query->where('id', '!=', $exceptId))
            ->pluck('name');
        $normalizedName = mb_strtolower($name);
        if ($names->contains(fn ($existingName) => mb_strtolower($this->normalizeCategoryName($existingName)) === $normalizedName)) {
            throw ValidationException::withMessages([
                'name' => 'Tên danh mục đã tồn tại trong danh mục cha này. Nếu danh mục đang ngừng hoạt động, vui lòng sử dụng lại danh mục đã có.',
            ]);
        }
    }

    public function deleteCategory($id){
        $category = Category::findOrFail($id);
        if($category->products()->count()>0){
            throw new Exception("Không thể xóa danh mục này vì danh mục đang tồn tại sản phẩm");
        }
        return $category->delete();
    }
}