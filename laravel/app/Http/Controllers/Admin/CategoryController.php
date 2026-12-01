<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CategoryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    protected CategoryService $categoryService;

    public function __construct(CategoryService $categoryService)
    {
        $this->categoryService = $categoryService;
    }

    public function management()
    {
        return view('admin.categories.index', $this->categoryService->getCategoryManagementData());
    }

    public function storeFromForm(Request $request)
    {
        $data = $this->categoryService->getCategoryManagementData();
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'parent_id' => ['required', 'integer', Rule::in(array_column($data['parentOptions'], 'id'))],
            'description' => 'nullable|string',
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ], [
            'name.required' => 'Vui lòng nhập tên danh mục.',
            'name.max' => 'Tên danh mục không được vượt quá 100 ký tự.',
            'parent_id.required' => 'Vui lòng chọn danh mục cha.',
            'parent_id.in' => 'Danh mục cha phải đang hoạt động và thuộc Giày hoặc Quần áo.',
            'status.in' => 'Trạng thái danh mục không hợp lệ.',
        ]);

        try {
            $this->categoryService->createCategoryFromForm($validated);
        } catch (\DomainException $e) {
            throw ValidationException::withMessages(['name' => $e->getMessage()]);
        }

        return redirect()->route('admin.categories.index')->with('success', 'Thêm danh mục thành công.');
    }

    public function index()
    {
        $categories = $this->categoryService->getAllCategories();
        return response()->json(['data' => $categories]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'parent_id' => 'nullable|exists:categories,id',
            'name' => 'required|string|max:100',
            'slug' => 'required|string|max:100|unique:categories,slug',
            'description' => 'nullable|string',
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $category = $this->categoryService->createCategory($validated);
        return response()->json(['message' => 'Category created.', 'data' => $category], 201);
    }

    public function show($id)
    {
        $category = $this->categoryService->getCategoryById($id);
        return response()->json(['data' => $category]);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'parent_id' => 'nullable|exists:categories,id',
            'name' => 'sometimes|string|max:100',
            'slug' => 'sometimes|string|max:100|unique:categories,slug,' . $id,
            'description' => 'nullable|string',
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        $category = $this->categoryService->updateCategory($id, $validated);
        return response()->json(['message' => 'Category updated.', 'data' => $category]);
    }

    public function destroy($id)
    {
        $this->categoryService->deleteCategory($id);
        return response()->json(['message' => 'Category deleted.']);
    }
}