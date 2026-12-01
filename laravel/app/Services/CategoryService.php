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
        $parentOptions = [];
        $visited = [];

        foreach (['giay', 'quan-ao'] as $rootSlug) {
            $root = $categories->firstWhere('slug', $rootSlug);
            if (!$root || $root->parent_id !== null) {
                continue;
            }

            $pending = [[$root, 0, '', true]];
            while ($pending) {
                [$category, $depth, $parentPath, $ancestorsActive] = array_pop($pending);
                if (isset($visited[$category->id])) {
                    continue;
                }

                $visited[$category->id] = true;
                $path = $parentPath === '' ? $category->name : $parentPath . ' / ' . $category->name;
                $available = $ancestorsActive && $category->status === 'active';
                $categoryRows[] = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'description' => $category->description,
                    'status' => $category->status,
                    'effective_status' => $available ? 'active' : 'inactive',
                    'ancestors_active' => $ancestorsActive,
                    'is_root' => $depth === 0,
                    'path' => $path,
                    'depth' => $depth,
                    'root_slug' => $rootSlug,
                ];
                if ($available) {
                    $parentOptions[] = ['id' => $category->id, 'name' => $category->name, 'label' => $path, 'root_slug' => $rootSlug];
                }

                foreach ($children->get($category->id, collect())->reverse() as $child) {
                    $pending[] = [$child, $depth + 1, $path, $available];
                }
            }
        }

        return compact('categoryRows', 'parentOptions');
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

    public function createCategoryFromForm(array $data)
    {
        $baseSlug = Str::substr(Str::slug($data['name']) ?: 'danh-muc', 0, 85);
        $existingSlugs = Category::query()->where('slug', 'like', $baseSlug . '%')->pluck('slug')->all();
        $slug = $baseSlug;
        $suffix = 2;
        while (in_array($slug, $existingSlugs, true)) {
            $slug = $baseSlug . '-' . $suffix++;
        }

        $data['slug'] = $slug;
        try {
            return $this->createCategory($data);
        } catch (UniqueConstraintViolationException $e) {
            throw new \DomainException('Danh mục cùng tên vừa được tạo. Vui lòng thử lại.', 0, $e);
        }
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