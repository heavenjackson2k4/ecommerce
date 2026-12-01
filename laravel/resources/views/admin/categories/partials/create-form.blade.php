@php
    $createErrors = $errors->getBag('default');
    $isCreateOldInput = old('form_context') === 'create';
    $shouldOpenCreateDialog = $createErrors->any() && old('form_context') !== 'edit';
    $createName = $isCreateOldInput && is_scalar(old('name')) ? (string) old('name') : '';
    $createParentId = $isCreateOldInput && is_scalar(old('parent_id')) ? (string) old('parent_id') : '';
    $createStatus = $isCreateOldInput && is_scalar(old('status')) ? (string) old('status') : 'active';
    $createDescription = $isCreateOldInput && is_scalar(old('description')) ? (string) old('description') : '';
@endphp

<dialog
    id="create-category-dialog"
    aria-labelledby="create-category-title"
    data-open-on-load="{{ $shouldOpenCreateDialog ? 'true' : 'false' }}"
    class="m-auto w-[calc(100%_-_2rem)] max-w-lg max-h-[90vh] overflow-y-auto rounded-xl border border-gray-200 bg-white p-0 text-left shadow-xl backdrop:bg-slate-900/50"
>
    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
        <h2 id="create-category-title" class="text-lg font-semibold text-gray-900">Thêm danh mục</h2>
        <button
            type="button"
            data-close-category-dialog
            aria-label="Đóng hộp thoại"
            class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-gray-900"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <form action="{{ route('admin.categories.store') }}" method="POST" data-category-create-form class="space-y-4 p-6">
        @csrf
        <input type="hidden" name="form_context" value="create">

        <div>
            <label for="category-parent-id" class="mb-1.5 block text-sm font-medium text-gray-900">
                Danh mục cha <span class="text-red-500">*</span>
            </label>
            <select
                id="category-parent-id"
                name="parent_id"
                required
                @disabled(empty($parentOptions))
                class="w-full max-w-full rounded-lg border {{ $createErrors->has('parent_id') ? 'border-red-500' : 'border-gray-300' }} bg-white px-3 py-2 text-sm text-gray-900 focus:border-gray-900 focus:outline-none disabled:bg-gray-100 disabled:text-gray-500"
            >
                <option value="">-- Chọn danh mục cha --</option>
                @foreach ($parentOptions as $option)
                    <option value="{{ $option['id'] }}" data-category-name="{{ $option['name'] }}" @selected($createParentId !== '' && $createParentId === (string) $option['id'])>
                        {{ $option['label'] }}
                    </option>
                @endforeach
            </select>
            @if (empty($parentOptions))
                <p class="mt-1 text-sm text-amber-600">Chưa có danh mục cha đang hoạt động để tạo danh mục con.</p>
            @endif
            @error('parent_id')
                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="category-name" class="mb-1.5 block text-sm font-medium text-gray-900">
                Tên danh mục <span class="text-red-500">*</span>
            </label>
            <input
                type="text"
                id="category-name"
                name="name"
                value="{{ $createName }}"
                required
                maxlength="100"
                autocomplete="off"
                aria-describedby="category-name-hint"
                placeholder="Ví dụ: Giày đá bóng sân cỏ nhân tạo"
                class="w-full rounded-lg border {{ $createErrors->has('name') ? 'border-red-500' : 'border-gray-300' }} bg-white px-3 py-2 text-sm text-gray-900 focus:border-gray-900 focus:outline-none"
            >
            <p id="category-name-hint" data-category-name-hint class="mt-1 text-xs text-gray-500">
                Chọn danh mục cha để gợi ý tiền tố tên; bạn có thể chỉnh sửa tự do.
            </p>
            @error('name')
                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="category-status" class="mb-1.5 block text-sm font-medium text-gray-900">
                Trạng thái <span class="text-red-500">*</span>
            </label>
            <select
                id="category-status"
                name="status"
                required
                class="w-full rounded-lg border {{ $createErrors->has('status') ? 'border-red-500' : 'border-gray-300' }} bg-white px-3 py-2 text-sm text-gray-900 focus:border-gray-900 focus:outline-none"
            >
                <option value="active" @selected($createStatus === 'active')>Đang hoạt động</option>
                <option value="inactive" @selected($createStatus === 'inactive')>Ngừng hoạt động</option>
            </select>
            @error('status')
                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="category-description" class="mb-1.5 block text-sm font-medium text-gray-900">
                Mô tả <span class="font-normal text-gray-500">(không bắt buộc)</span>
            </label>
            <textarea
                id="category-description"
                name="description"
                rows="3"
                maxlength="10000"
                placeholder="Ghi chú ngắn về danh mục"
                class="w-full rounded-lg border {{ $createErrors->has('description') ? 'border-red-500' : 'border-gray-300' }} bg-white px-3 py-2 text-sm text-gray-900 focus:border-gray-900 focus:outline-none"
            >{{ $createDescription }}</textarea>
            @error('description')
                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-gray-200 pt-4">
            <button
                type="button"
                data-close-category-dialog
                class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-gray-900"
            >
                Hủy
            </button>
            <button
                type="submit"
                data-category-submit
                @disabled(empty($parentOptions))
                class="inline-flex items-center justify-center rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-black focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 disabled:cursor-not-allowed disabled:opacity-60"
            >
                Lưu danh mục
            </button>
        </div>
    </form>
</dialog>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const dialog = document.getElementById('create-category-dialog');
        const trigger = document.getElementById('open-create-category-dialog');
        if (!dialog || dialog.dataset.initialized === 'true') return;
        dialog.dataset.initialized = 'true';

        const form = dialog.querySelector('[data-category-create-form]');
        const submitButton = dialog.querySelector('[data-category-submit]');
        let isSubmitting = false;

        if (trigger) {
            trigger.addEventListener('click', function () {
                if (!dialog.open) dialog.showModal();
            });
        }

        dialog.querySelectorAll('[data-close-category-dialog]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (dialog.open) dialog.close();
            });
        });

        dialog.addEventListener('click', function (event) {
            if (event.target === dialog && dialog.open) dialog.close();
        });

        dialog.addEventListener('close', function () {
            if (trigger) trigger.focus();
        });

        if (form && submitButton) {
            form.addEventListener('submit', function (event) {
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
            isSubmitting = false;
            submitButton.disabled = form.elements.parent_id.disabled;
            submitButton.textContent = 'Lưu danh mục';
        });

        if (dialog.dataset.openOnLoad === 'true' && !dialog.open) {
            dialog.showModal();
        }
    });
</script>
@endpush
