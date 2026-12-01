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
    class="m-auto w-[calc(100%_-_2rem)] max-w-lg max-h-[90vh] overflow-y-auto rounded-2xl border border-gray-200 bg-white p-0 text-left shadow-xl backdrop:bg-slate-900/50"
>
    <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
        <h2 id="create-category-title" class="text-lg font-semibold text-[#1A1A1A]">Thêm danh mục</h2>
        <button
            type="button"
            data-close-category-dialog
            aria-label="Đóng hộp thoại"
            class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-[#F8F9FA] text-[#6B7280] transition hover:bg-gray-200/70 hover:text-[#1A1A1A] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#1E293B]"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <form action="{{ route('admin.categories.store') }}" method="POST" data-category-create-form class="space-y-5 p-6">
        @csrf
        <input type="hidden" name="form_context" value="create">

        <div>
            <label for="category-parent-id" class="mb-2 block text-sm font-medium text-[#1A1A1A]">
                Danh mục cha <span class="text-[#EF4444]">*</span>
            </label>
            <select
                id="category-parent-id"
                name="parent_id"
                required
                @disabled(empty($parentOptions))
                class="w-full max-w-full rounded-xl border {{ $createErrors->has('parent_id') ? 'border-[#EF4444]' : 'border-gray-300' }} bg-white px-3.5 py-2.5 text-sm text-[#1A1A1A] transition focus:border-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#1E293B]/10 disabled:bg-[#F8F9FA] disabled:text-[#6B7280]"
            >
                <option value="">-- Chọn danh mục cha --</option>
                @foreach ($parentOptions as $option)
                    <option value="{{ $option['id'] }}" data-category-name="{{ $option['name'] }}" @selected($createParentId !== '' && $createParentId === (string) $option['id'])>
                        {{ $option['label'] }}
                    </option>
                @endforeach
            </select>
            @if (empty($parentOptions))
                <p class="mt-1.5 text-sm text-[#F59E0B]">Chưa có danh mục cha đang hoạt động để tạo danh mục con.</p>
            @endif
            @error('parent_id')
                <p class="mt-1.5 text-sm text-[#EF4444]">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="category-name" class="mb-2 block text-sm font-medium text-[#1A1A1A]">
                Tên danh mục <span class="text-[#EF4444]">*</span>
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
                class="w-full rounded-xl border {{ $createErrors->has('name') ? 'border-[#EF4444]' : 'border-gray-300' }} bg-white px-3.5 py-2.5 text-sm text-[#1A1A1A] placeholder:text-gray-400 transition focus:border-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#1E293B]/10"
            >
            <p id="category-name-hint" data-category-name-hint class="mt-1.5 text-xs text-[#6B7280]">
                Chọn danh mục cha để gợi ý tiền tố tên; bạn có thể chỉnh sửa tự do.
            </p>
            @error('name')
                <p class="mt-1.5 text-sm text-[#EF4444]">{{ $message }}</p>
            @enderror
        </div>

        <fieldset>
            <legend class="mb-2 block text-sm font-medium text-[#1A1A1A]">
                Trạng thái <span class="text-[#EF4444]">*</span>
            </legend>
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 {{ $createErrors->has('status') ? 'rounded-xl ring-1 ring-[#EF4444] ring-offset-2' : '' }}">
                <label class="group relative block cursor-pointer">
                    <input
                        type="radio"
                        id="category-status-active"
                        name="status"
                        value="active"
                        required
                        @checked($createStatus === 'active')
                        @if ($createErrors->has('status')) aria-invalid="true" @endif
                        class="peer sr-only"
                    >
                    <span class="flex items-center justify-between gap-2.5 rounded-xl border border-gray-200 bg-white px-3.5 py-3 text-sm font-medium text-[#6B7280] transition hover:border-gray-300 hover:bg-[#F8F9FA] peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[#1E293B] peer-checked:border-[#10B981] peer-checked:bg-emerald-50/70 peer-checked:text-[#1A1A1A]">
                        <span class="flex items-center gap-2.5">
                            <span class="h-3.5 w-3.5 shrink-0 rounded-full border-2 border-gray-300 bg-white transition group-has-checked:border-[#10B981] group-has-checked:bg-[#10B981]" aria-hidden="true"></span>
                            <span class="group-has-checked:font-semibold">Đang hoạt động</span>
                        </span>
                        <svg class="h-4 w-4 shrink-0 text-[#10B981] opacity-0 transition group-has-checked:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.25" d="m5 13 4 4L19 7" />
                        </svg>
                    </span>
                </label>

                <label class="group relative block cursor-pointer">
                    <input
                        type="radio"
                        id="category-status-inactive"
                        name="status"
                        value="inactive"
                        required
                        @checked($createStatus === 'inactive')
                        @if ($createErrors->has('status')) aria-invalid="true" @endif
                        class="peer sr-only"
                    >
                    <span class="flex items-center justify-between gap-2.5 rounded-xl border border-gray-200 bg-white px-3.5 py-3 text-sm font-medium text-[#6B7280] transition hover:border-gray-300 hover:bg-[#F8F9FA] peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[#1E293B] peer-checked:border-[#1E293B] peer-checked:bg-[#F8F9FA] peer-checked:text-[#1A1A1A]">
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
            @error('status')
                <p class="mt-1.5 text-sm text-[#EF4444]">{{ $message }}</p>
            @enderror
        </fieldset>

        <div>
            <label for="category-description" class="mb-2 block text-sm font-medium text-[#1A1A1A]">
                Mô tả <span class="font-normal text-[#6B7280]">(không bắt buộc)</span>
            </label>
            <textarea
                id="category-description"
                name="description"
                rows="3"
                maxlength="10000"
                data-create-category-description
                placeholder="Ghi chú ngắn về danh mục"
                class="w-full rounded-xl border {{ $createErrors->has('description') ? 'border-[#EF4444]' : 'border-gray-300' }} bg-white px-3.5 py-2.5 text-sm text-[#1A1A1A] placeholder:text-gray-400 transition focus:border-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#1E293B]/10"
            >{{ $createDescription }}</textarea>
            @error('description')
                <p class="mt-1.5 text-sm text-[#EF4444]">{{ $message }}</p>
            @enderror
            <div class="mt-1.5 flex items-center justify-between text-xs text-[#6B7280]">
                <span>Tối đa 10.000 ký tự</span>
                <span data-create-description-count>{{ number_format(mb_strlen($createDescription), 0, ',', '.') }} / 10.000</span>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2.5 border-t border-gray-100 pt-4">
            <button
                type="button"
                data-close-category-dialog
                class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-[#1A1A1A] transition hover:bg-[#F8F9FA] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#1E293B]"
            >
                Hủy
            </button>
            <button
                type="submit"
                data-category-submit
                @disabled(empty($parentOptions))
                class="inline-flex items-center justify-center rounded-lg bg-[#1E293B] px-4 py-2 text-sm font-medium text-white transition hover:bg-black focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1E293B] disabled:cursor-not-allowed disabled:opacity-60"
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
        const descriptionField = dialog.querySelector('[data-create-category-description]');
        const descriptionCount = dialog.querySelector('[data-create-description-count]');
        const submitButton = dialog.querySelector('[data-category-submit]');
        let isSubmitting = false;

        const REGEX_SPECIAL_CHARS = /[.*+?^${}()|[\]\\]/g;
        const DUPLICATE_NAME_MESSAGE = 'Vui lòng nhập thêm tên phân biệt với danh mục cha.';

        function normalizeWhitespace(value) {
            return String(value ?? '')
                .normalize('NFC')
                .trim()
                .replace(/\s+/g, ' ');
        }

        function escapeRegExp(value) {
            return value.replace(REGEX_SPECIAL_CHARS, '\\$&');
        }

        function buildPrefixPattern(normalizedPrefix) {
            return normalizedPrefix
                .split(' ')
                .map(escapeRegExp)
                .join('\\s+');
        }

        function stripLeadingPrefix(text, normalizedPrefix) {
            if (!normalizedPrefix) {
                return { matched: false, remainder: text };
            }

            const pattern = buildPrefixPattern(normalizedPrefix);
            const regex = new RegExp(`^\\s*${pattern}(?:\\s+|$)`, 'iu');
            const match = text.match(regex);

            if (!match) {
                return { matched: false, remainder: text };
            }

            return {
                matched: true,
                remainder: text.slice(match[0].length),
            };
        }

        function isSameAsParent(name, parentName) {
            const normalizedName = normalizeWhitespace(name).toLowerCase();
            const normalizedParent = normalizeWhitespace(parentName).toLowerCase();
            return Boolean(normalizedParent) && normalizedName === normalizedParent;
        }

        function deduplicateCategoryPrefix(name, parentName) {
            const rawName = String(name ?? '');
            const normalizedParent = normalizeWhitespace(parentName);

            if (!rawName || !normalizedParent) {
                return rawName;
            }

            const normalizedName = rawName.normalize('NFC');
            const pattern = buildPrefixPattern(normalizedParent);
            const regex = new RegExp(`^\\s*(?:${pattern}\\s+)+${pattern}(?=\\s|$)`, 'iu');
            const match = normalizedName.match(regex);

            if (!match) {
                return rawName;
            }

            const remainder = normalizedName.slice(match[0].length);
            if (!remainder) {
                return normalizedParent;
            }

            const suffix = remainder.replace(/^\s+/, '');
            return suffix ? `${normalizedParent} ${suffix}` : `${normalizedParent} `;
        }

        function suggestCategoryName(currentName, previousParent, nextParent) {
            const rawName = String(currentName ?? '');
            const prev = normalizeWhitespace(previousParent);
            const next = normalizeWhitespace(nextParent);

            if (!prev && !next) {
                return rawName;
            }

            let working = rawName.normalize('NFC');
            if (prev) {
                working = deduplicateCategoryPrefix(working, prev);
            }
            if (next) {
                working = deduplicateCategoryPrefix(working, next);
            }

            const candidates = [prev, next]
                .filter(Boolean)
                .sort((a, b) => b.length - a.length);

            let suffix = working.trim();
            for (const candidate of candidates) {
                const stripped = stripLeadingPrefix(suffix, candidate);
                if (stripped.matched) {
                    suffix = stripped.remainder.trim();
                    break;
                }
            }

            if (next) {
                const strippedNext = stripLeadingPrefix(suffix, next);
                if (strippedNext.matched) {
                    suffix = strippedNext.remainder.trim();
                }
                return suffix ? `${next} ${suffix}` : `${next} `;
            }

            return suffix;
        }

        function initCategoryName(form) {
            if (!form || form.dataset.categoryNameInitialized === 'true') {
                return;
            }

            const parentSelect = form.querySelector('select[name="parent_id"]');
            const nameInput = form.querySelector('input[name="name"]');
            if (!parentSelect || !nameInput) {
                return;
            }

            form.dataset.categoryNameInitialized = 'true';

            function getSelectedParentName() {
                const selectedOption = parentSelect.options[parentSelect.selectedIndex];
                return normalizeWhitespace(selectedOption?.dataset?.categoryName ?? '');
            }

            function syncCustomValidity() {
                const message = isSameAsParent(nameInput.value, getSelectedParentName())
                    ? DUPLICATE_NAME_MESSAGE
                    : '';
                nameInput.setCustomValidity(message);
            }

            let previousParent = getSelectedParentName();
            let pendingCaretToEnd = false;

            syncCustomValidity();

            parentSelect.addEventListener('change', () => {
                const nextParent = getSelectedParentName();
                const suggested = suggestCategoryName(nameInput.value, previousParent, nextParent);
                nameInput.value = suggested;
                previousParent = nextParent;
                pendingCaretToEnd = Boolean(nextParent) && suggested === `${nextParent} `;
                syncCustomValidity();
            });

            nameInput.addEventListener('focus', () => {
                if (!pendingCaretToEnd) {
                    return;
                }
                pendingCaretToEnd = false;
                const end = nameInput.value.length;
                if (typeof nameInput.setSelectionRange === 'function') {
                    nameInput.setSelectionRange(end, end);
                }
            });

            nameInput.addEventListener('input', (event) => {
                pendingCaretToEnd = false;
                if (!event.isComposing) {
                    const deduped = deduplicateCategoryPrefix(nameInput.value, getSelectedParentName());
                    if (deduped !== nameInput.value) {
                        const selectionStart = typeof nameInput.selectionStart === 'number'
                            ? nameInput.selectionStart
                            : deduped.length;
                        const delta = nameInput.value.length - deduped.length;
                        nameInput.value = deduped;
                        if (typeof nameInput.setSelectionRange === 'function') {
                            const nextCaret = Math.max(0, Math.min(deduped.length, selectionStart - delta));
                            nameInput.setSelectionRange(nextCaret, nextCaret);
                        }
                    }
                }
                syncCustomValidity();
            });
        }

        function updateDescriptionCount() {
            if (!descriptionField || !descriptionCount) return;
            descriptionCount.textContent = `${descriptionField.value.length.toLocaleString('vi-VN')} / 10.000`;
        }

        initCategoryName(form);

        if (descriptionField) {
            descriptionField.addEventListener('input', updateDescriptionCount);
            updateDescriptionCount();
        }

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
