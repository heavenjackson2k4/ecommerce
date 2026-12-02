@php
    $editErrors = $errors->getBag('editCategory');
    $isEditContext = old('form_context') === 'edit';
    $shouldOpenEditDialog = $isEditContext && $editErrors->any() && $editingCategory !== null;
    $editAction = $editingCategory !== null ? route('admin.categories.update', $editingCategory['id']) : '';
    $editCategoryName = $editingCategory['name'] ?? '';
    $editCategoryPath = $editingCategory['path'] ?? '';
    $editIsRoot = (bool) ($editingCategory['is_protected_root'] ?? false);
    $editAncestorsActive = (bool) ($editingCategory['ancestors_active'] ?? true);
    $isInheritedInactive = !$editIsRoot && !$editAncestorsActive;
    $showEditAncestorNote = $isInheritedInactive;
    $editSavedStatus = $editIsRoot
        ? 'active'
        : (($editingCategory['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active');
    $editStatus = $editIsRoot
        ? 'active'
        : ($isInheritedInactive
            ? 'inactive'
            : ($shouldOpenEditDialog && is_scalar(old('status'))
                ? (string) old('status')
                : ($editingCategory['status'] ?? 'active')));
    $editDescription = $shouldOpenEditDialog && is_scalar(old('description'))
        ? (string) old('description')
        : '';

@endphp

<dialog
    id="edit-category-dialog"
    aria-labelledby="edit-category-title"
    data-open-on-load="{{ $shouldOpenEditDialog ? 'true' : 'false' }}"
    data-editing-category-id="{{ $editingCategory['id'] ?? '' }}"
    data-editing-is-root="{{ $editIsRoot ? 'true' : 'false' }}"
    data-editing-ancestors-active="{{ $editAncestorsActive ? 'true' : 'false' }}"
    data-editing-saved-status="{{ $editSavedStatus }}"
    class="m-auto w-[calc(100%_-_2rem)] max-w-lg max-h-[90vh] overflow-y-auto rounded-2xl border border-gray-200 bg-white p-0 text-left shadow-xl backdrop:bg-slate-900/50"
>
    <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
        <h2 id="edit-category-title" class="text-lg font-semibold text-[#1A1A1A]">Chỉnh sửa danh mục</h2>
        <button
            type="button"
            data-close-edit-category-dialog
            aria-label="Đóng hộp thoại"
            class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-[#F8F9FA] text-[#6B7280] transition hover:bg-gray-200/70 hover:text-[#1A1A1A] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#1E293B]"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <form action="{{ $editAction }}" method="POST" data-category-edit-form class="space-y-5 p-6">
        @csrf
        @method('PATCH')
        <input type="hidden" name="form_context" value="edit">
        <input type="hidden" name="editing_category_id" value="{{ $editingCategory['id'] ?? '' }}" data-edit-category-id>
        <input
            type="hidden"
            name="status"
            value="{{ $editSavedStatus }}"
            data-edit-category-saved-status
            @disabled(!$isInheritedInactive)
        >

        <div class="flex items-center gap-3.5 rounded-xl border border-gray-200 bg-[#F8F9FA] p-4">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-gray-200/70 text-[#6B7280]">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z" />
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-medium text-[#6B7280]">Danh mục</p>
                <p data-edit-category-name class="mt-0.5 text-base font-semibold text-[#1A1A1A] break-words">{{ $editCategoryName }}</p>
                <p data-edit-category-path class="mt-0.5 text-xs text-[#6B7280] break-words">{{ $editCategoryPath }}</p>
            </div>
        </div>

        <fieldset>
            <legend class="mb-2 block text-sm font-medium text-[#1A1A1A]">
                Trạng thái <span class="text-[#EF4444]">*</span>
            </legend>
            <div
                data-edit-status-group
                class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 {{ $shouldOpenEditDialog && $editErrors->has('status') ? 'rounded-xl ring-1 ring-[#EF4444] ring-offset-2' : '' }}"
            >
                <label
                    data-edit-status-active-label
                    class="group relative block {{ $isInheritedInactive ? 'cursor-not-allowed' : 'cursor-pointer' }}"
                >
                    <input
                        type="radio"
                        id="edit-category-status-active"
                        name="status"
                        value="active"
                        required
                        data-edit-category-status
                        @checked($editStatus === 'active')
                        @disabled($isInheritedInactive)
                        @if ($shouldOpenEditDialog && $editErrors->has('status')) aria-invalid="true" @endif
                        class="peer sr-only"
                    >
                    <span class="flex items-center justify-between gap-2.5 rounded-xl border border-gray-200 bg-white px-3.5 py-3 text-sm font-medium text-[#6B7280] transition hover:border-gray-300 hover:bg-[#F8F9FA] peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[#1E293B] peer-checked:border-[#10B981] peer-checked:bg-emerald-50/70 peer-checked:text-[#1A1A1A] peer-disabled:cursor-not-allowed peer-disabled:border-gray-200 peer-disabled:bg-[#F8F9FA] peer-disabled:text-gray-400 peer-disabled:opacity-60 peer-disabled:hover:border-gray-200 peer-disabled:hover:bg-[#F8F9FA]">
                        <span class="flex items-center gap-2.5">
                            <span class="h-3.5 w-3.5 shrink-0 rounded-full border-2 border-gray-300 bg-white transition group-has-checked:border-[#10B981] group-has-checked:bg-[#10B981]" aria-hidden="true"></span>
                            <span class="group-has-checked:font-semibold">Đang hoạt động</span>
                        </span>
                        <svg class="h-4 w-4 shrink-0 text-[#10B981] opacity-0 transition group-has-checked:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.25" d="m5 13 4 4L19 7" />
                        </svg>
                    </span>
                </label>

                <label
                    data-edit-status-inactive-label
                    class="group relative block {{ $editIsRoot || $isInheritedInactive ? 'cursor-not-allowed' : 'cursor-pointer' }}"
                >
                    <input
                        type="radio"
                        id="edit-category-status-inactive"
                        name="status"
                        value="inactive"
                        required
                        data-edit-category-status
                        @checked($editStatus === 'inactive')
                        @disabled($editIsRoot || $isInheritedInactive)
                        @if ($shouldOpenEditDialog && $editErrors->has('status')) aria-invalid="true" @endif
                        class="peer sr-only"
                    >
                    <span class="flex items-center justify-between gap-2.5 rounded-xl border border-gray-200 bg-white px-3.5 py-3 text-sm font-medium text-[#6B7280] transition hover:border-gray-300 hover:bg-[#F8F9FA] peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[#1E293B] peer-checked:border-[#1E293B] peer-checked:bg-[#F8F9FA] peer-checked:text-[#1A1A1A] peer-disabled:cursor-not-allowed peer-disabled:border-gray-200 peer-disabled:bg-[#F8F9FA] peer-disabled:text-gray-400 peer-disabled:opacity-60 peer-disabled:hover:border-gray-200 peer-disabled:hover:bg-[#F8F9FA] peer-checked:peer-disabled:border-slate-400 peer-checked:peer-disabled:bg-[#F8F9FA] peer-checked:peer-disabled:text-[#1A1A1A] peer-checked:peer-disabled:opacity-90 peer-checked:peer-disabled:hover:border-slate-400 peer-checked:peer-disabled:hover:bg-[#F8F9FA]">
                        <span class="flex items-center gap-2.5">
                            <span class="h-3.5 w-3.5 shrink-0 rounded-full border-2 border-gray-300 bg-white transition group-has-checked:border-[#1E293B] group-has-checked:bg-[#1E293B]" aria-hidden="true"></span>
                            <span class="group-has-checked:font-semibold">Ngừng hoạt động</span>
                        </span>
                        <svg class="h-4 w-4 shrink-0 text-[#1E293B] opacity-0 transition group-has-checked:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.25" d="m5 13 4 4L19 7" />
                        </svg>
                    </span>
                </label>
            </div>
            @if ($shouldOpenEditDialog && $editErrors->has('status'))
                <p data-edit-error class="mt-1.5 text-sm text-[#EF4444]">{{ $editErrors->first('status') }}</p>
            @endif
            <div
                data-edit-root-note
                @if (!$editIsRoot) hidden @endif
                class="mt-2.5 {{ $editIsRoot ? 'flex' : 'hidden' }} items-start gap-2.5 rounded-lg border border-slate-200 bg-[#F8F9FA] px-3.5 py-2.5 text-xs leading-relaxed text-[#6B7280]"
            >
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#6B7280]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16.5 10.5V7.875a4.5 4.5 0 1 0-9 0V10.5m-.75 0h10.5A1.5 1.5 0 0 1 18.75 12v6.75a1.5 1.5 0 0 1-1.5 1.5H6.75a1.5 1.5 0 0 1-1.5-1.5V12a1.5 1.5 0 0 1 1.5-1.5Z" />
                </svg>
                <p>
                    Danh mục gốc luôn ở trạng thái đang hoạt động và không thể ngừng hoạt động. Bạn vẫn có thể chỉnh sửa mô tả.
                </p>
            </div>
            <div
                data-edit-ancestor-note
                @if (!$showEditAncestorNote) hidden @endif
                class="mt-2.5 {{ $showEditAncestorNote ? 'flex' : 'hidden' }} items-start gap-2.5 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs leading-relaxed text-amber-800"
            >
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#F59E0B]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 9v4m0 4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <p>
                    Danh mục cha đang ngừng hoạt động nên danh mục này hiện chưa thể sử dụng. Để sử dụng, danh mục này và các danh mục cha đều phải đang hoạt động.
                </p>
            </div>
            <div class="mt-2.5 flex items-start gap-2.5 rounded-lg border border-gray-200 bg-[#F8F9FA] px-3.5 py-2.5 text-xs leading-relaxed text-[#6B7280]">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#6B7280]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 16v-4m0-4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <p>
                    Nhánh danh mục ngừng hoạt động sẽ không thể chọn khi nhập sản phẩm. Thay đổi trạng thái danh mục không tự động thay đổi trạng thái của các sản phẩm hiện có.
                </p>
            </div>
        </fieldset>

        <div>
            <label for="edit-category-description" class="mb-2 block text-sm font-medium text-[#1A1A1A]">
                Mô tả <span class="font-normal text-[#6B7280]">(không bắt buộc)</span>
            </label>
            <textarea
                id="edit-category-description"
                name="description"
                rows="4"
                maxlength="10000"
                data-edit-category-description
                placeholder="Nhập mô tả cho danh mục"
                @if ($shouldOpenEditDialog && $editErrors->has('description')) aria-invalid="true" @endif
                class="w-full rounded-xl border {{ $shouldOpenEditDialog && $editErrors->has('description') ? 'border-[#EF4444]' : 'border-gray-300' }} bg-white px-3.5 py-2.5 text-sm text-[#1A1A1A] placeholder:text-gray-400 transition focus:border-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#1E293B]/10"
            >{{ $editDescription }}</textarea>
            @if ($shouldOpenEditDialog && $editErrors->has('description'))
                <p data-edit-error class="mt-1.5 text-sm text-[#EF4444]">{{ $editErrors->first('description') }}</p>
            @endif
            <div class="mt-1.5 flex items-center justify-between text-xs text-[#6B7280]">
                <span>Tối đa 10.000 ký tự</span>
                <span data-edit-description-count>{{ number_format(mb_strlen($editDescription), 0, ',', '.') }} / 10.000</span>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2.5 border-t border-gray-100 pt-4">
            <button
                type="button"
                data-close-edit-category-dialog
                class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-[#1A1A1A] transition hover:bg-[#F8F9FA] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#1E293B]"
            >
                Hủy
            </button>
            <button
                type="submit"
                data-category-edit-submit
                class="inline-flex items-center justify-center rounded-lg bg-[#1E293B] px-4 py-2 text-sm font-medium text-white transition hover:bg-black focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1E293B] disabled:cursor-not-allowed disabled:opacity-60"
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
        const savedStatusInput = dialog.querySelector('[data-edit-category-saved-status]');
        const nameDisplay = dialog.querySelector('[data-edit-category-name]');
        const pathDisplay = dialog.querySelector('[data-edit-category-path]');
        const statusGroup = dialog.querySelector('[data-edit-status-group]');
        const statusInputs = dialog.querySelectorAll('[data-edit-category-status]');
        const activeStatusInput = dialog.querySelector('#edit-category-status-active');
        const inactiveStatusInput = dialog.querySelector('#edit-category-status-inactive');
        const activeStatusLabel = dialog.querySelector('[data-edit-status-active-label]');
        const inactiveStatusLabel = dialog.querySelector('[data-edit-status-inactive-label]');
        const rootNote = dialog.querySelector('[data-edit-root-note]');
        const ancestorNote = dialog.querySelector('[data-edit-ancestor-note]');
        const descriptionField = dialog.querySelector('[data-edit-category-description]');
        const descriptionCount = dialog.querySelector('[data-edit-description-count]');
        const submitButton = dialog.querySelector('[data-category-edit-submit]');
        let lastTrigger = null;
        let isSubmitting = false;

        function normalizeSavedStatus(statusValue) {
            return statusValue === 'inactive' ? 'inactive' : 'active';
        }

        function setLabelCursor(label, locked) {
            if (!label) return;
            label.classList.toggle('cursor-not-allowed', locked);
            label.classList.toggle('cursor-pointer', !locked);
        }

        function setNoteVisibility(element, visible) {
            if (!element) return;
            element.hidden = !visible;
            element.classList.toggle('hidden', !visible);
            element.classList.toggle('flex', visible);
        }

        function applyCategoryStatusState(isRoot, ancestorsActive, savedStatusValue, preserveDisplayedStatus) {
            const isInheritedInactive = !isRoot && !ancestorsActive;
            const normalizedSavedStatus = isRoot ? 'active' : normalizeSavedStatus(savedStatusValue);

            if (activeStatusInput) {
                activeStatusInput.disabled = isInheritedInactive;
            }
            if (inactiveStatusInput) {
                inactiveStatusInput.disabled = isRoot || isInheritedInactive;
            }
            setLabelCursor(activeStatusLabel, isInheritedInactive);
            setLabelCursor(inactiveStatusLabel, isRoot || isInheritedInactive);

            if (savedStatusInput) {
                savedStatusInput.value = normalizedSavedStatus;
                savedStatusInput.disabled = !isInheritedInactive;
            }

            if (isRoot) {
                if (activeStatusInput) activeStatusInput.checked = true;
                if (inactiveStatusInput) inactiveStatusInput.checked = false;
            } else if (isInheritedInactive) {
                if (activeStatusInput) activeStatusInput.checked = false;
                if (inactiveStatusInput) inactiveStatusInput.checked = true;
            } else if (!preserveDisplayedStatus) {
                statusInputs.forEach(function (input) {
                    input.checked = input.value === normalizedSavedStatus;
                });
            }

            setNoteVisibility(rootNote, isRoot);
            setNoteVisibility(ancestorNote, isInheritedInactive);
        }

        function updateDescriptionCount() {
            if (!descriptionField || !descriptionCount) return;
            descriptionCount.textContent = `${descriptionField.value.length.toLocaleString('vi-VN')} / 10.000`;
        }

        function clearEditErrors() {
            dialog.querySelectorAll('[data-edit-error]').forEach(function (element) {
                element.remove();
            });
            if (statusGroup) {
                statusGroup.classList.remove('rounded-xl', 'ring-1', 'ring-[#EF4444]', 'ring-offset-2');
            }
            statusInputs.forEach(function (input) {
                input.removeAttribute('aria-invalid');
            });
            if (descriptionField) {
                descriptionField.classList.remove('border-[#EF4444]');
                descriptionField.classList.add('border-gray-300');
                descriptionField.removeAttribute('aria-invalid');
            }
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
            const isRoot = trigger.getAttribute('data-is-root') === 'true';
            const ancestorsActive = trigger.getAttribute('data-ancestors-active') !== 'false';
            const savedStatusValue = normalizeSavedStatus(trigger.getAttribute('data-status'));
            applyCategoryStatusState(isRoot, ancestorsActive, savedStatusValue, false);
            if (descriptionField) {
                descriptionField.value = trigger.getAttribute('data-description') ?? '';
                updateDescriptionCount();
            }

            if (!dialog.open) dialog.showModal();
        });

        if (descriptionField) {
            descriptionField.addEventListener('input', updateDescriptionCount);
            updateDescriptionCount();
        }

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
            applyCategoryStatusState(
                dialog.dataset.editingIsRoot === 'true',
                dialog.dataset.editingAncestorsActive !== 'false',
                dialog.dataset.editingSavedStatus,
                true
            );
            lastTrigger = findTriggerByCategoryId(dialog.dataset.editingCategoryId || '');
            dialog.showModal();
        }
    });
</script>
@endpush
