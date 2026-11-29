<?php

namespace App\Services;

use App\Models\Category;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CategoryService{


    public function getAllCategories(){
        return Category::with('parent')->get();
    }

public function getActiveChildrenByParentSlug(string $parentSlug, ?Collection $categories = null)
{
    $categories = $categories ?? Category::query()
        ->where('status', 'active')
        ->orderBy('name')
        ->get();
    $categories = $categories->where('status', 'active');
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