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

    public function management(Request $request)
    {
        $data = $this->categoryService->getCategoryManagementData();
        $editingCategoryId = $request->old('editing_category_id');
        $data['editingCategory'] = $request->old('form_context') === 'edit' && is_scalar($editingCategoryId)
            ? collect($data['categoryRows'])->firstWhere('id', (int) $editingCategoryId)
            : null;

        return view('admin.categories.index', $data);
    }

    public function storeFromForm(Request $request)
    {
        $request->merge(['form_context' => 'create']);
        if (is_string($request->input('name'))) {
            $request->merge(['name' => $this->categoryService->normalizeCategoryName($request->input('name'))]);
        }
        $data = $this->categoryService->getCategoryManagementData();
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'parent_id' => ['required', 'integer', Rule::in(array_column($data['parentOptions'], 'id'))],
            'description' => 'nullable|string|max:10000',
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ], [
            'name.required' => 'Vui lòng nhập tên danh mục.',
            'name.max' => 'Tên danh mục không được vượt quá 100 ký tự.',
            'parent_id.required' => 'Vui lòng chọn danh mục cha.',
            'parent_id.in' => 'Danh mục cha phải đang hoạt động và thuộc Giày hoặc Quần áo.',
            'description.max' => 'Mô tả không được vượt quá 10.000 ký tự.',
            'status.in' => 'Trạng thái danh mục không hợp lệ.',
        ]);

        $parent = collect($data['parentOptions'])->firstWhere('id', (int) $validated['parent_id']);
        if (mb_strtolower($validated['name']) === mb_strtolower($this->categoryService->normalizeCategoryName($parent['name']))) {
            throw ValidationException::withMessages(['name' => 'Vui lòng nhập tên riêng cho danh mục con, khác với tên danh mục cha.']);
        }

        try {
            $this->categoryService->createCategoryFromForm($validated);
        } catch (\DomainException $e) {
            throw ValidationException::withMessages(['name' => $e->getMessage()]);
        }

        return redirect()->route('admin.categories.index')->with('success', 'Thêm danh mục thành công.');
    }

    public function updateFromForm(Request $request, int $id)
    {
        $request->merge(['form_context' => 'edit', 'editing_category_id' => $id]);
        $validated = $request->validateWithBag('editCategory', [
            'description' => 'nullable|string|max:10000',
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ], [
            'description.max' => 'Mô tả không được vượt quá 10.000 ký tự.',
            'status.required' => 'Vui lòng chọn trạng thái danh mục.',
            'status.in' => 'Trạng thái danh mục không hợp lệ.',
        ]);

        try {
            $this->categoryService->updateCategoryFromForm($id, $validated);
        } catch (\DomainException $e) {
            throw ValidationException::withMessages(['status' => $e->getMessage()])->errorBag('editCategory');
        }

        return redirect()->route('admin.categories.index')->with('success', 'Cập nhật danh mục thành công.');
    }

    public function index()
    {
        $categories = $this->categoryService->getAllCategories();
        return response()->json(['data' => $categories]);
    }

    public function store(Request $request)
    {
        if (is_string($request->input('name'))) {
            $request->merge(['name' => $this->categoryService->normalizeCategoryName($request->input('name'))]);
        }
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
        if (is_string($request->input('name'))) {
            $request->merge(['name' => $this->categoryService->normalizeCategoryName($request->input('name'))]);
        }
        $validated = $request->validate([
            'parent_id' => 'nullable|exists:categories,id',
            'name' => 'sometimes|string|max:100',
            'slug' => 'sometimes|string|max:100|unique:categories,slug,' . $id,
            'description' => 'nullable|string',
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
        ]);

        try {
            $category = $this->categoryService->updateCategory($id, $validated);
        } catch (\DomainException $e) {
            throw ValidationException::withMessages(['status' => $e->getMessage()]);
        }
        return response()->json(['message' => 'Category updated.', 'data' => $category]);
    }

    public function destroy($id)
    {
        $this->categoryService->deleteCategory($id);
        return response()->json(['message' => 'Category deleted.']);
    }
}