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
        return Category::create($data);
    }

    public function updateCategory($id, array $data){
        $category = Category::findOrFail($id);
        if ($category->parent_id === null && in_array($category->slug, ['giay', 'quan-ao'], true)
            && ($data['status'] ?? $category->status) !== 'active') {
            throw new \DomainException('Hai danh mục gốc Giày và Quần áo phải luôn hoạt động.');
        }
        $category->update($data);
        return $category;
    }

    public function deleteCategory($id){
        $category = Category::findOrFail($id);
        if($category->products()->count()>0){
            throw new Exception("Không thể xóa danh mục này vì danh mục đang tồn tại sản phẩm");
        }
        return $category->delete();
    }
}