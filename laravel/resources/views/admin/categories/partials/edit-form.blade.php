@php
    $editErrors = $errors->getBag('editCategory');
    $isEditContext = old('form_context') === 'edit';
    $shouldOpenEditDialog = $isEditContext && $editErrors->any() && $editingCategory !== null;
    $editAction = $editingCategory !== null ? route('admin.categories.update', $editingCategory['id']) : '';
    $editCategoryName = $editingCategory['name'] ?? '';
    $editCategoryPath = $editingCategory['path'] ?? '';
    $editStatus = $shouldOpenEditDialog && is_scalar(old('status'))
        ? (string) old('status')
        : ($editingCategory['status'] ?? 'active');
    $editDescription = $shouldOpenEditDialog && is_scalar(old('description'))
        ? (string) old('description')
        : '';

@endphp

<dialog
    id="edit-category-dialog"
    aria-labelledby="edit-category-title"
    data-open-on-load="{{ $shouldOpenEditDialog ? 'true' : 'false' }}"
    data-editing-category-id="{{ $editingCategory['id'] ?? '' }}"
    class="m-auto w-[calc(100%_-_2rem)] max-w-lg max-h-[90vh] overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 text-left shadow-xl backdrop:bg-slate-900/50"
>
    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
        <h2 id="edit-category-title" class="text-lg font-semibold text-gray-900">Chỉnh sửa danh mục</h2>
        <button
            type="button"
            data-close-edit-category-dialog
            aria-label="Đóng hộp thoại"
            class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-gray-900"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <form action="{{ $editAction }}" method="POST" data-category-edit-form class="space-y-4 p-6">
        @csrf
        @method('PATCH')
        <input type="hidden" name="form_context" value="edit">
        <input type="hidden" name="editing_category_id" value="{{ $editingCategory['id'] ?? '' }}" data-edit-category-id>

        <div class="rounded-lg border border-gray-200 bg-gray-50 px-3.5 py-3 space-y-1.5">
            <div>
                <p class="text-xs font-medium text-gray-500">Tên danh mục</p>
                <p data-edit-category-name class="mt-0.5 text-sm font-semibold text-gray-900 break-words">{{ $editCategoryName }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500">Đường dẫn</p>
                <p data-edit-category-path class="mt-0.5 text-xs text-gray-600 break-words">{{ $editCategoryPath }}</p>
            </div>
        </div>

        <div>
            <label for="edit-category-status" class="mb-1.5 block text-sm font-medium text-gray-900">
                Trạng thái <span class="text-red-500">*</span>
            </label>
            <select
                id="edit-category-status"
                name="status"
                required
                data-edit-category-status
                @if ($shouldOpenEditDialog && $editErrors->has('status')) aria-invalid="true" @endif
                class="w-full rounded-lg border {{ $shouldOpenEditDialog && $editErrors->has('status') ? 'border-red-500' : 'border-gray-300' }} bg-white px-3 py-2 text-sm text-gray-900 focus:border-gray-900 focus:outline-none"
            >
                <option value="active" @selected($editStatus === 'active')>Đang hoạt động</option>
                <option value="inactive" @selected($editStatus === 'inactive')>Ngừng hoạt động</option>
            </select>
            @if ($shouldOpenEditDialog && $editErrors->has('status'))
                <p data-edit-error class="mt-1 text-sm text-red-500">{{ $editErrors->first('status') }}</p>
            @endif
            <p class="mt-1.5 text-xs text-gray-500">
                Nhánh danh mục ngừng hoạt động sẽ không thể chọn khi nhập sản phẩm. Thay đổi trạng thái danh mục không tự động thay đổi trạng thái của các sản phẩm hiện có.
            </p>
        </div>

        <div>
            <label for="edit-category-description" class="mb-1.5 block text-sm font-medium text-gray-900">
                Mô tả <span class="font-normal text-gray-500">(không bắt buộc)</span>
            </label>
            <textarea
                id="edit-category-description"
                name="description"
                rows="5"
                maxlength="10000"
                data-edit-category-description
                placeholder="Nhập mô tả cho danh mục"
                @if ($shouldOpenEditDialog && $editErrors->has('description')) aria-invalid="true" @endif
                class="w-full rounded-lg border {{ $shouldOpenEditDialog && $editErrors->has('description') ? 'border-red-500' : 'border-gray-300' }} bg-white px-3 py-2 text-sm text-gray-900 focus:border-gray-900 focus:outline-none"
            >{{ $editDescription }}</textarea>
            @if ($shouldOpenEditDialog && $editErrors->has('description'))
                <p data-edit-error class="mt-1 text-sm text-red-500">{{ $editErrors->first('description') }}</p>
            @endif
            <p class="mt-1 text-xs text-gray-500">Tối đa 10.000 ký tự.</p>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-gray-200 pt-4">
            <button
                type="button"
                data-close-edit-category-dialog
                class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-gray-900"
            >
                Hủy
            </button>
            <button
                type="submit"
                data-category-edit-submit
                class="inline-flex items-center justify-center rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-black focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 disabled:cursor-not-allowed disabled:opacity-60"
            >
                Lưu thay đổi
            </button>
        </div>
    </form>
</dialog>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const dialog = document.getElementById('edit-category-dialog');
        if (!dialog || dialog.dataset.initialized === 'true') return;
        dialog.dataset.initialized = 'true';

        const form = dialog.querySelector('[data-category-edit-form]');
        const idInput = dialog.querySelector('[data-edit-category-id]');
        const nameDisplay = dialog.querySelector('[data-edit-category-name]');
        const pathDisplay = dialog.querySelector('[data-edit-category-path]');
        const statusSelect = dialog.querySelector('[data-edit-category-status]');
        const descriptionField = dialog.querySelector('[data-edit-category-description]');
        const submitButton = dialog.querySelector('[data-category-edit-submit]');
        let lastTrigger = null;
        let isSubmitting = false;

        function clearEditErrors() {
            dialog.querySelectorAll('[data-edit-error]').forEach(function (element) {
                element.remove();
            });
            [statusSelect, descriptionField].forEach(function (field) {
                if (!field) return;
                field.classList.remove('border-red-500');
                field.classList.add('border-gray-300');
                field.removeAttribute('aria-invalid');
            });
        }

        function resetSubmitState() {
            isSubmitting = false;
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.textContent = 'Lưu thay đổi';
            }
        }

        function findTriggerByCategoryId(categoryId) {
            if (!categoryId) return null;
            const buttons = document.querySelectorAll('[data-open-edit-category-dialog]');
            for (let i = 0; i < buttons.length; i += 1) {
                if (buttons[i].getAttribute('data-category-id') === categoryId) {
                    return buttons[i];
                }
            }
            return null;
        }

        document.addEventListener('click', function (event) {
            const trigger = event.target.closest('[data-open-edit-category-dialog]');
            if (!trigger || !form || isSubmitting) return;

            lastTrigger = trigger;
            clearEditErrors();
            resetSubmitState();

            form.setAttribute('action', trigger.getAttribute('data-update-url') ?? '');
            if (idInput) idInput.value = trigger.getAttribute('data-category-id') ?? '';
            if (nameDisplay) nameDisplay.textContent = trigger.getAttribute('data-category-name') ?? '';
            if (pathDisplay) pathDisplay.textContent = trigger.getAttribute('data-category-path') ?? '';
            if (statusSelect) {
                const statusValue = trigger.getAttribute('data-status');
                statusSelect.value = statusValue === 'inactive' ? 'inactive' : 'active';
            }
            if (descriptionField) {
                descriptionField.value = trigger.getAttribute('data-description') ?? '';
            }

            if (!dialog.open) dialog.showModal();
        });

        dialog.querySelectorAll('[data-close-edit-category-dialog]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (dialog.open) dialog.close();
            });
        });

        dialog.addEventListener('click', function (event) {
            if (event.target === dialog && dialog.open) dialog.close();
        });

        dialog.addEventListener('close', function () {
            if (lastTrigger && document.contains(lastTrigger)) {
                lastTrigger.focus();
            }
        });

        if (form && submitButton) {
            form.addEventListener('submit', function (event) {
                if (!form.getAttribute('action')) {
                    event.preventDefault();
                    return;
                }
                if (!form.checkValidity()) return;
                if (isSubmitting) {
                    event.preventDefault();
                    return;
                }
                isSubmitting = true;
                submitButton.disabled = true;
                submitButton.textContent = 'Đang lưu...';
            });
        }

        window.addEventListener('pageshow', function () {
            resetSubmitState();
        });

        if (dialog.dataset.openOnLoad === 'true' && !dialog.open) {
            lastTrigger = findTriggerByCategoryId(dialog.dataset.editingCategoryId || '');
            dialog.showModal();
        }
    });
</script>
@endpush
