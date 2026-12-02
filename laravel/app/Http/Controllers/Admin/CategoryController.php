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

        $creatingParentId = $request->old('parent_id');
        $data['creatingParent'] = $request->old('form_context') === 'create' && $request->old('creation_type') === 'child' && is_scalar($creatingParentId)
            ? collect($data['categoryRows'])->firstWhere('id', (int) $creatingParentId)
            : null;

        return view('admin.categories.index', $data);
    }

    public function storeFromForm(Request $request)
    {
        $request->merge(['form_context' => 'create']);
        $entries = $request->input('entries');
        if (is_array($entries)) {
            $entries = array_values($entries);
            foreach ($entries as &$entry) {
                if (is_array($entry) && is_string($entry['name'] ?? null)) {
                    $entry['name'] = $this->categoryService->normalizeCategoryName($entry['name']);
                }
            }
            unset($entry);
            $request->merge(['entries' => $entries]);
        }

        $validated = $request->validate([
            'creation_type' => ['required', Rule::in(['root', 'child'])],
            'parent_id' => ['nullable', 'required_if:creation_type,child', 'prohibited_if:creation_type,root', 'integer', Rule::exists('categories', 'id')],
            'entries' => ['required', 'array', 'min:1', 'max:' . ($request->input('creation_type') === 'root' ? 1 : 20)],
            'entries.*' => 'required|array:name,status,description',
            'entries.*.name' => 'required|string|max:100',
            'entries.*.status' => ['required', Rule::in(['active', 'inactive'])],
            'entries.*.description' => 'nullable|string|max:10000',
        ], [
            'creation_type.required' => 'Vui lòng chọn cách thêm danh mục.',
            'creation_type.in' => 'Cách thêm danh mục không hợp lệ.',
            'parent_id.required_if' => 'Vui lòng mở lại nút thêm con tại danh mục cha.',
            'parent_id.prohibited_if' => 'Danh mục gốc không được có danh mục cha.',
            'parent_id.exists' => 'Danh mục cha không còn tồn tại. Vui lòng tải lại trang.',
            'entries.required' => 'Vui lòng nhập ít nhất một danh mục.',
            'entries.max' => 'Mỗi lần được thêm một danh mục gốc hoặc tối đa 20 danh mục con.',
            'entries.*.name.required' => 'Vui lòng nhập tên danh mục.',
            'entries.*.name.max' => 'Tên danh mục không được vượt quá 100 ký tự.',
            'entries.*.status.in' => 'Trạng thái danh mục không hợp lệ.',
            'entries.*.description.max' => 'Mô tả không được vượt quá 10.000 ký tự.',
        ]);

        try {
            $count = $this->categoryService->createCategoriesFromForm($validated);
        } catch (\DomainException $e) {
            throw ValidationException::withMessages(['entries' => $e->getMessage()]);
        }

        return redirect()->route('admin.categories.index')
            ->with('success', $count === 1 ? 'Thêm danh mục thành công.' : "Đã thêm {$count} danh mục thành công.");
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