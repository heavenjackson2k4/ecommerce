@php
    $createErrors = $errors->getBag('default');
    $isCreateOldInput = old('form_context') === 'create';

    $hasCreateFieldErrors = $createErrors->hasAny(['creation_type', 'parent_id', 'entries']);
    if (! $hasCreateFieldErrors) {
        foreach ($createErrors->keys() as $errorKey) {
            if (str_starts_with((string) $errorKey, 'entries.')) {
                $hasCreateFieldErrors = true;
                break;
            }
        }
    }

    $shouldOpenCreateDialog = ($isCreateOldInput && $createErrors->any())
        || (old('form_context') === null && $hasCreateFieldErrors);

    $rawCreationType = $isCreateOldInput && is_scalar(old('creation_type')) && ! is_bool(old('creation_type'))
        ? trim((string) old('creation_type'))
        : 'root';
    $createMode = in_array($rawCreationType, ['root', 'child'], true) ? $rawCreationType : 'root';

    $oldParentId = $isCreateOldInput && is_scalar(old('parent_id')) && ! is_bool(old('parent_id'))
        ? trim((string) old('parent_id'))
        : '';

    $creatingParentRow = isset($creatingParent) && (is_array($creatingParent) || is_object($creatingParent))
        ? $creatingParent
        : null;
    $rawParentId = data_get($creatingParentRow, 'id');
    $rawParentName = data_get($creatingParentRow, 'name');
    $rawParentPath = data_get($creatingParentRow, 'path');

    $creatingParentId = is_scalar($rawParentId) && ! is_bool($rawParentId) ? trim((string) $rawParentId) : '';
    $creatingParentName = is_scalar($rawParentName) && ! is_bool($rawParentName) ? (string) $rawParentName : '';
    $creatingParentPath = is_scalar($rawParentPath) && ! is_bool($rawParentPath) ? (string) $rawParentPath : '';

    $effectiveParentId = $createMode === 'child'
        ? ($oldParentId !== '' ? $oldParentId : $creatingParentId)
        : '';
    $displayParentPath = $creatingParentPath !== '' ? $creatingParentPath : $creatingParentName;

    $maxCreateEntries = 20;
    $createEntries = [];

    if ($isCreateOldInput && is_array(old('entries'))) {
        $sliceLimit = $createMode === 'root' ? 1 : $maxCreateEntries;
        $rawEntries = array_slice(old('entries'), 0, $sliceLimit, true);

        foreach ($rawEntries as $rawKey => $rawEntry) {
            $entryArray = is_array($rawEntry) ? $rawEntry : [];
            $rawName = $entryArray['name'] ?? '';
            $rawStatus = $entryArray['status'] ?? 'active';
            $rawDescription = $entryArray['description'] ?? '';

            $entryName = is_scalar($rawName) && ! is_bool($rawName) ? (string) $rawName : '';
            $entryStatus = is_scalar($rawStatus) && ! is_bool($rawStatus) && in_array((string) $rawStatus, ['active', 'inactive'], true)
                ? (string) $rawStatus
                : 'active';
            $entryDescription = is_scalar($rawDescription) && ! is_bool($rawDescription) ? (string) $rawDescription : '';

            $errorIndex = (is_int($rawKey) || ctype_digit((string) $rawKey))
                ? (string) $rawKey
                : (string) count($createEntries);

            $createEntries[] = [
                'name' => $entryName,
                'status' => $entryStatus,
                'description' => $entryDescription,
                'error_index' => $errorIndex,
            ];
        }
    }

    if ($createEntries === []) {
        $createEntries[] = [
            'name' => '',
            'status' => 'active',
            'description' => '',
            'error_index' => '0',
        ];
    }

    $isChildMode = $createMode === 'child';
    $entryCount = count($createEntries);
@endphp

<dialog
    id="create-category-dialog"
    aria-labelledby="create-category-title"
    aria-modal="true"
    data-open-on-load="{{ $shouldOpenCreateDialog ? 'true' : 'false' }}"
    data-initial-mode="{{ $createMode }}"
    data-initial-parent-id="{{ $effectiveParentId }}"
    data-initial-parent-name="{{ $creatingParentName }}"
    data-initial-parent-path="{{ $displayParentPath }}"
    class="m-auto w-[calc(100%_-_1.5rem)] max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl border border-gray-200 bg-white p-0 text-left shadow-xl backdrop:bg-slate-900/50 sm:w-[calc(100%_-_2rem)]"
>
    <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-gray-100 bg-white px-4 py-4 sm:px-6">
        <h2 id="create-category-title" data-create-category-title class="min-w-0 break-words text-lg font-semibold text-[#1A1A1A]">
            {{ $isChildMode ? 'Thêm danh mục con' : 'Thêm danh mục gốc' }}
        </h2>
        <button
            type="button"
            data-close-category-dialog
            aria-label="Đóng hộp thoại"
            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#F8F9FA] text-[#6B7280] transition hover:bg-gray-200/70 hover:text-[#1A1A1A] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#1E293B]"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <form action="{{ route('admin.categories.store') }}" method="POST" data-category-create-form>
        @csrf
        <input type="hidden" name="form_context" value="create">
        <input type="hidden" name="creation_type" value="{{ $createMode }}" data-create-category-type>
        <input type="hidden" name="parent_id" value="{{ $effectiveParentId }}" data-create-category-parent-id>

        <div class="space-y-5 px-4 py-5 sm:px-6">
            @if ($createErrors->has('creation_type') || $createErrors->has('entries'))
                <div data-server-error role="alert" class="rounded-xl border border-[#EF4444]/30 bg-red-50/70 px-4 py-3 text-sm text-[#EF4444] space-y-1">
                    @error('creation_type')
                        <p>{{ $message }}</p>
                    @enderror
                    @error('entries')
                        <p>{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <div data-create-parent-summary class="{{ $isChildMode ? '' : 'hidden' }} space-y-1.5">
                <div class="rounded-xl border {{ $createErrors->has('parent_id') ? 'border-[#EF4444]' : 'border-gray-200' }} bg-[#F8F9FA] px-4 py-3">
                    <p class="text-xs font-medium uppercase tracking-wide text-[#6B7280]">Danh mục cha</p>
                    <p data-create-parent-path class="mt-1 break-words text-sm font-semibold text-[#1A1A1A]">
                        {{ $displayParentPath !== '' ? $displayParentPath : 'Chưa xác định danh mục cha' }}
                    </p>
                    <p class="mt-1 text-xs text-[#6B7280]">
                        Tất cả danh mục con trong lần lưu này sẽ thuộc trực tiếp danh mục cha trên.
                    </p>
                </div>
                @error('parent_id')
                    <p data-server-error class="text-sm text-[#EF4444]">{{ $message }}</p>
                @enderror
            </div>

            <div data-create-child-toolbar class="{{ $isChildMode ? '' : 'hidden' }} flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm font-medium text-[#1A1A1A]">Danh sách danh mục con</p>
                <span data-create-entry-count aria-live="polite" class="inline-flex items-center rounded-full border border-gray-200 bg-[#F8F9FA] px-2.5 py-0.5 text-xs font-medium text-[#6B7280]">
                    {{ $entryCount }} / {{ $maxCreateEntries }} dòng
                </span>
            </div>

            <div data-create-entries-list class="space-y-4">
                @foreach ($createEntries as $index => $entry)
                    @php
                        $errorIdx = $entry['error_index'];
                        $nameErrorKey = "entries.{$errorIdx}.name";
                        $statusErrorKey = "entries.{$errorIdx}.status";
                        $descriptionErrorKey = "entries.{$errorIdx}.description";
                        $hasNameError = $createErrors->has($nameErrorKey);
                        $hasStatusError = $createErrors->has($statusErrorKey);
                        $hasDescriptionError = $createErrors->has($descriptionErrorKey);
                        $nameId = "create-category-entry-{$index}-name";
                        $nameHintId = "create-category-entry-{$index}-name-hint";
                        $descId = "create-category-entry-{$index}-description";
                    @endphp
                    <section
                        data-create-entry-row
                        class="space-y-4 {{ $isChildMode ? 'rounded-xl border border-gray-200 bg-[#F8F9FA]/60 p-4' : '' }}"
                    >
                        <div data-entry-row-header class="flex items-center justify-between gap-2 {{ $isChildMode ? '' : 'hidden' }}">
                            <p class="text-xs font-semibold uppercase tracking-wide text-[#6B7280]">
                                Danh mục con #<span data-entry-row-number>{{ $index + 1 }}</span>
                            </p>
                            <button
                                type="button"
                                data-remove-category-entry
                                @disabled(! $isChildMode || $entryCount <= 1)
                                aria-label="Xóa dòng danh mục con số {{ $index + 1 }}"
                                class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-[#6B7280] transition hover:border-[#EF4444]/40 hover:bg-red-50/60 hover:text-[#EF4444] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#1E293B] disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:border-gray-200 disabled:hover:bg-white disabled:hover:text-[#6B7280]"
                            >
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>Xóa</span>
                            </button>
                        </div>

                        <div>
                            <label for="{{ $nameId }}" data-entry-name-label class="mb-2 block text-sm font-medium text-[#1A1A1A]">
                                Tên danh mục <span class="text-[#EF4444]">*</span>
                            </label>
                            <input
                                type="text"
                                id="{{ $nameId }}"
                                name="entries[{{ $index }}][name]"
                                value="{{ $entry['name'] }}"
                                required
                                maxlength="100"
                                autocomplete="off"
                                data-entry-name
                                aria-describedby="{{ $nameHintId }}"
                                @if ($hasNameError) aria-invalid="true" @endif
                                placeholder="{{ $isChildMode ? 'Ví dụ: Giày đá bóng sân cỏ nhân tạo' : 'Ví dụ: Phụ kiện thể thao' }}"
                                class="w-full rounded-xl border {{ $hasNameError ? 'border-[#EF4444]' : 'border-gray-300' }} bg-white px-3.5 py-2.5 text-sm text-[#1A1A1A] placeholder:text-gray-400 transition focus:border-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#1E293B]/10"
                            >
                            <p id="{{ $nameHintId }}" data-entry-name-hint class="mt-1.5 text-xs text-[#6B7280]">
                                {{ $isChildMode ? 'Gợi ý tiền tố theo tên danh mục cha; bạn có thể chỉnh sửa tự do nhưng không được trùng tên danh mục cha.' : 'Nhập tên danh mục gốc bất kỳ.' }}
                            </p>
                            @if ($hasNameError)
                                <p data-server-error class="mt-1.5 text-sm text-[#EF4444]">{{ $createErrors->first($nameErrorKey) }}</p>
                            @endif
                        </div>

                        <fieldset>
                            <legend class="mb-2 block text-sm font-medium text-[#1A1A1A]">
                                Trạng thái <span class="text-[#EF4444]">*</span>
                            </legend>
                            <div data-entry-status-group class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 {{ $hasStatusError ? 'rounded-xl ring-1 ring-[#EF4444] ring-offset-2' : '' }}">
                                <label class="group relative block cursor-pointer">
                                    <input
                                        type="radio"
                                        id="create-category-entry-{{ $index }}-status-active"
                                        name="entries[{{ $index }}][status]"
                                        value="active"
                                        required
                                        data-entry-status="active"
                                        @checked($entry['status'] === 'active')
                                        @if ($hasStatusError) aria-invalid="true" @endif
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
                                        id="create-category-entry-{{ $index }}-status-inactive"
                                        name="entries[{{ $index }}][status]"
                                        value="inactive"
                                        required
                                        data-entry-status="inactive"
                                        @checked($entry['status'] === 'inactive')
                                        @if ($hasStatusError) aria-invalid="true" @endif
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
                            @if ($hasStatusError)
                                <p data-server-error class="mt-1.5 text-sm text-[#EF4444]">{{ $createErrors->first($statusErrorKey) }}</p>
                            @endif
                        </fieldset>

                        <div>
                            <label for="{{ $descId }}" data-entry-description-label class="mb-2 block text-sm font-medium text-[#1A1A1A]">
                                Mô tả <span class="font-normal text-[#6B7280]">(không bắt buộc)</span>
                            </label>
                            <textarea
                                id="{{ $descId }}"
                                name="entries[{{ $index }}][description]"
                                rows="3"
                                maxlength="10000"
                                data-entry-description
                                @if ($hasDescriptionError) aria-invalid="true" @endif
                                placeholder="Ghi chú ngắn về danh mục"
                                class="w-full rounded-xl border {{ $hasDescriptionError ? 'border-[#EF4444]' : 'border-gray-300' }} bg-white px-3.5 py-2.5 text-sm text-[#1A1A1A] placeholder:text-gray-400 transition focus:border-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#1E293B]/10"
                            >{{ $entry['description'] }}</textarea>
                            @if ($hasDescriptionError)
                                <p data-server-error class="mt-1.5 text-sm text-[#EF4444]">{{ $createErrors->first($descriptionErrorKey) }}</p>
                            @endif
                            <div class="mt-1.5 flex items-center justify-between gap-2 text-xs text-[#6B7280]">
                                <span>Tối đa 10.000 ký tự</span>
                                <span data-entry-description-count>{{ number_format(mb_strlen($entry['description'], 'UTF-8'), 0, ',', '.') }} / 10.000</span>
                            </div>
                        </div>
                    </section>
                @endforeach
            </div>

            <div data-create-child-actions class="{{ $isChildMode ? '' : 'hidden' }} flex flex-wrap items-center justify-between gap-2">
                <button
                    type="button"
                    data-add-category-entry
                    @disabled(! $isChildMode || $entryCount >= $maxCreateEntries)
                    aria-label="Thêm dòng danh mục con"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-[#1A1A1A] transition hover:bg-[#F8F9FA] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#1E293B] disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Thêm dòng</span>
                </button>
                <p data-create-max-hint class="{{ $isChildMode && $entryCount >= $maxCreateEntries ? '' : 'hidden' }} text-xs text-[#F59E0B]">
                    Đã đạt tối đa {{ $maxCreateEntries }} danh mục con cho một lần lưu.
                </p>
            </div>
        </div>

        <div class="sticky bottom-0 z-10 flex items-center justify-end gap-2.5 border-t border-gray-100 bg-white px-4 py-4 sm:px-6">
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
                class="inline-flex items-center justify-center rounded-lg bg-[#1E293B] px-4 py-2 text-sm font-medium text-white transition hover:bg-black focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1E293B] disabled:cursor-not-allowed disabled:opacity-60"
            >
                Lưu danh mục
            </button>
        </div>
    </form>

    <template id="create-category-entry-template">
        <section data-create-entry-row class="space-y-4">
            <div data-entry-row-header class="flex items-center justify-between gap-2 hidden">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#6B7280]">
                    Danh mục con #<span data-entry-row-number>1</span>
                </p>
                <button
                    type="button"
                    data-remove-category-entry
                    disabled
                    aria-label="Xóa dòng danh mục con số 1"
                    class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-[#6B7280] transition hover:border-[#EF4444]/40 hover:bg-red-50/60 hover:text-[#EF4444] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#1E293B] disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:border-gray-200 disabled:hover:bg-white disabled:hover:text-[#6B7280]"
                >
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <span>Xóa</span>
                </button>
            </div>

            <div>
                <label for="create-category-entry-0-name" data-entry-name-label class="mb-2 block text-sm font-medium text-[#1A1A1A]">
                    Tên danh mục <span class="text-[#EF4444]">*</span>
                </label>
                <input
                    type="text"
                    id="create-category-entry-0-name"
                    name="entries[0][name]"
                    value=""
                    required
                    maxlength="100"
                    autocomplete="off"
                    data-entry-name
                    aria-describedby="create-category-entry-0-name-hint"
                    placeholder="Ví dụ: Phụ kiện thể thao"
                    class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-[#1A1A1A] placeholder:text-gray-400 transition focus:border-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#1E293B]/10"
                >
                <p id="create-category-entry-0-name-hint" data-entry-name-hint class="mt-1.5 text-xs text-[#6B7280]">
                    Nhập tên danh mục gốc bất kỳ.
                </p>
            </div>

            <fieldset>
                <legend class="mb-2 block text-sm font-medium text-[#1A1A1A]">
                    Trạng thái <span class="text-[#EF4444]">*</span>
                </legend>
                <div data-entry-status-group class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <label class="group relative block cursor-pointer">
                        <input
                            type="radio"
                            id="create-category-entry-0-status-active"
                            name="entries[0][status]"
                            value="active"
                            required
                            checked
                            data-entry-status="active"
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
                            id="create-category-entry-0-status-inactive"
                            name="entries[0][status]"
                            value="inactive"
                            required
                            data-entry-status="inactive"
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
            </fieldset>

            <div>
                <label for="create-category-entry-0-description" data-entry-description-label class="mb-2 block text-sm font-medium text-[#1A1A1A]">
                    Mô tả <span class="font-normal text-[#6B7280]">(không bắt buộc)</span>
                </label>
                <textarea
                    id="create-category-entry-0-description"
                    name="entries[0][description]"
                    rows="3"
                    maxlength="10000"
                    data-entry-description
                    placeholder="Ghi chú ngắn về danh mục"
                    class="w-full rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-[#1A1A1A] placeholder:text-gray-400 transition focus:border-[#1E293B] focus:outline-none focus:ring-2 focus:ring-[#1E293B]/10"
                ></textarea>
                <div class="mt-1.5 flex items-center justify-between gap-2 text-xs text-[#6B7280]">
                    <span>Tối đa 10.000 ký tự</span>
                    <span data-entry-description-count>0 / 10.000</span>
                </div>
            </div>
        </section>
    </template>
</dialog>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const dialog = document.getElementById('create-category-dialog');
    if (!dialog || dialog.dataset.createDialogInitialized === 'true') {
        return;
    }
    dialog.dataset.createDialogInitialized = 'true';

    const form = dialog.querySelector('[data-category-create-form]');
    const titleEl = dialog.querySelector('[data-create-category-title]');
    const typeInput = dialog.querySelector('[data-create-category-type]');
    const parentIdInput = dialog.querySelector('[data-create-category-parent-id]');
    const parentSummaryEl = dialog.querySelector('[data-create-parent-summary]');
    const parentPathEl = dialog.querySelector('[data-create-parent-path]');
    const childToolbarEl = dialog.querySelector('[data-create-child-toolbar]');
    const entryCountEl = dialog.querySelector('[data-create-entry-count]');
    const entriesList = dialog.querySelector('[data-create-entries-list]');
    const childActionsEl = dialog.querySelector('[data-create-child-actions]');
    const addRowBtn = dialog.querySelector('[data-add-category-entry]');
    const maxHintEl = dialog.querySelector('[data-create-max-hint]');
    const submitBtn = dialog.querySelector('[data-category-submit]');
    const entryTemplate = dialog.querySelector('#create-category-entry-template');
    const rootTrigger = document.getElementById('open-create-category-dialog');

    if (!form || !entriesList || !entryTemplate) {
        return;
    }

    const MAX_ENTRIES = 20;
    const DEFAULT_SUBMIT_TEXT = 'Lưu danh mục';
    const SUBMITTING_TEXT = 'Đang lưu...';
    const ROOT_TITLE = 'Thêm danh mục gốc';
    const CHILD_TITLE = 'Thêm danh mục con';
    const ROOT_NAME_HINT = 'Nhập tên danh mục gốc bất kỳ.';
    const CHILD_NAME_HINT = 'Gợi ý tiền tố theo tên danh mục cha; bạn có thể chỉnh sửa tự do nhưng không được trùng tên danh mục cha.';
    const ROOT_NAME_PLACEHOLDER = 'Ví dụ: Phụ kiện thể thao';
    const CHILD_NAME_PLACEHOLDER = 'Ví dụ: Giày đá bóng sân cỏ nhân tạo';
    const CHILD_ROW_CLASSES = ['rounded-xl', 'border', 'border-gray-200', 'bg-[#F8F9FA]/60', 'p-4'];

    let currentMode = dialog.dataset.initialMode === 'child' ? 'child' : 'root';
    let currentParentId = dialog.dataset.initialParentId || '';
    let currentParentName = dialog.dataset.initialParentName || '';
    let currentParentPath = dialog.dataset.initialParentPath || '';
    let lastTrigger = null;
    let isSubmitting = false;
    let pointerDownOnBackdrop = false;

    function normalizeText(value) {
        let text = String(value || '');
        if (typeof text.normalize === 'function') {
            text = text.normalize('NFC');
        }
        return text.replace(/\s+/g, ' ').trim();
    }

    function normalizeForCompare(value) {
        return normalizeText(value).toLocaleLowerCase('vi');
    }

    function buildChildSuggestion(parentName) {
        const base = normalizeText(parentName);
        return base !== '' ? base + ' ' : '';
    }

    function formatDescriptionCount(value) {
        return Array.from(String(value || '')).length.toLocaleString('vi-VN') + ' / 10.000';
    }

    function isTriggerDisabled(el) {
        return !el || Boolean(el.disabled) || el.hasAttribute('disabled') || el.getAttribute('aria-disabled') === 'true';
    }

    function focusNameInput(input, placeCaretAtEnd) {
        if (!input) {
            return;
        }
        input.focus();
        if (placeCaretAtEnd && typeof input.setSelectionRange === 'function') {
            const end = input.value.length;
            input.setSelectionRange(end, end);
        }
    }

    function findFallbackTrigger() {
        if (currentMode === 'child' && currentParentId !== '') {
            const childButtons = document.querySelectorAll('[data-open-create-child-category]');
            for (let i = 0; i < childButtons.length; i += 1) {
                if ((childButtons[i].dataset.parentId || '') === currentParentId && !isTriggerDisabled(childButtons[i])) {
                    return childButtons[i];
                }
            }
        }
        return !isTriggerDisabled(rootTrigger) ? rootTrigger : null;
    }

    function clearServerErrors() {
        const errorNodes = dialog.querySelectorAll('[data-server-error]');
        for (let i = 0; i < errorNodes.length; i += 1) {
            errorNodes[i].remove();
        }
    }

    function updateDescriptionCounter(row) {
        const textarea = row.querySelector('[data-entry-description]');
        const counter = row.querySelector('[data-entry-description-count]');
        if (textarea && counter) {
            counter.textContent = formatDescriptionCount(textarea.value);
        }
    }

    function applyModeUI() {
        const isChild = currentMode === 'child';

        if (titleEl) {
            titleEl.textContent = isChild ? CHILD_TITLE : ROOT_TITLE;
        }
        if (typeInput) {
            typeInput.value = isChild ? 'child' : 'root';
        }
        if (parentIdInput) {
            parentIdInput.value = isChild ? currentParentId : '';
        }
        if (parentSummaryEl) {
            parentSummaryEl.classList.toggle('hidden', !isChild);
        }
        if (parentPathEl) {
            parentPathEl.textContent = isChild
                ? (currentParentPath || currentParentName || 'Chưa xác định danh mục cha')
                : '';
        }
        if (childToolbarEl) {
            childToolbarEl.classList.toggle('hidden', !isChild);
        }
        if (childActionsEl) {
            childActionsEl.classList.toggle('hidden', !isChild);
        }
    }

    function syncRows() {
        const rows = Array.prototype.slice.call(entriesList.querySelectorAll('[data-create-entry-row]'));
        const isChild = currentMode === 'child';

        for (let index = 0; index < rows.length; index += 1) {
            const row = rows[index];
            for (let c = 0; c < CHILD_ROW_CLASSES.length; c += 1) {
                row.classList.toggle(CHILD_ROW_CLASSES[c], isChild);
            }

            const header = row.querySelector('[data-entry-row-header]');
            if (header) {
                header.classList.toggle('hidden', !isChild);
            }

            const rowNumber = row.querySelector('[data-entry-row-number]');
            if (rowNumber) {
                rowNumber.textContent = String(index + 1);
            }

            const removeBtn = row.querySelector('[data-remove-category-entry]');
            if (removeBtn) {
                removeBtn.disabled = !isChild || rows.length <= 1 || isSubmitting;
                removeBtn.setAttribute('aria-label', 'Xóa dòng danh mục con số ' + (index + 1));
            }

            const nameId = 'create-category-entry-' + index + '-name';
            const hintId = 'create-category-entry-' + index + '-name-hint';
            const nameLabel = row.querySelector('[data-entry-name-label]');
            const nameInput = row.querySelector('[data-entry-name]');
            const nameHint = row.querySelector('[data-entry-name-hint]');

            if (nameLabel) {
                nameLabel.htmlFor = nameId;
            }
            if (nameInput) {
                nameInput.id = nameId;
                nameInput.name = 'entries[' + index + '][name]';
                nameInput.placeholder = isChild ? CHILD_NAME_PLACEHOLDER : ROOT_NAME_PLACEHOLDER;
                nameInput.setAttribute('aria-describedby', hintId);
            }
            if (nameHint) {
                nameHint.id = hintId;
                nameHint.textContent = isChild ? CHILD_NAME_HINT : ROOT_NAME_HINT;
            }

            const activeRadio = row.querySelector('[data-entry-status="active"]');
            const inactiveRadio = row.querySelector('[data-entry-status="inactive"]');
            const selectedStatus = inactiveRadio && inactiveRadio.checked ? 'inactive' : 'active';
            const statusName = 'entries[' + index + '][status]';

            if (activeRadio) {
                activeRadio.id = 'create-category-entry-' + index + '-status-active';
                activeRadio.name = statusName;
                activeRadio.checked = selectedStatus !== 'inactive';
            }
            if (inactiveRadio) {
                inactiveRadio.id = 'create-category-entry-' + index + '-status-inactive';
                inactiveRadio.name = statusName;
                inactiveRadio.checked = selectedStatus === 'inactive';
            }

            const descId = 'create-category-entry-' + index + '-description';
            const descLabel = row.querySelector('[data-entry-description-label]');
            const descTextarea = row.querySelector('[data-entry-description]');

            if (descLabel) {
                descLabel.htmlFor = descId;
            }
            if (descTextarea) {
                descTextarea.id = descId;
                descTextarea.name = 'entries[' + index + '][description]';
            }

            updateDescriptionCounter(row);
        }

        if (entryCountEl) {
            entryCountEl.textContent = rows.length + ' / ' + MAX_ENTRIES + ' dòng';
        }
        if (addRowBtn) {
            addRowBtn.disabled = !isChild || rows.length >= MAX_ENTRIES || isSubmitting;
        }
        if (maxHintEl) {
            maxHintEl.classList.toggle('hidden', !isChild || rows.length < MAX_ENTRIES);
        }
    }

    function createRowElement(initialName) {
        const fragment = entryTemplate.content.cloneNode(true);
        const row = fragment.querySelector('[data-create-entry-row]');
        const nameInput = row ? row.querySelector('[data-entry-name]') : null;
        if (row) {
            const index = entriesList.querySelectorAll('[data-create-entry-row]').length;
            row.querySelectorAll('[data-entry-status]').forEach(function (radio) {
                radio.name = 'entries[' + index + '][status]';
            });
        }
        if (nameInput && typeof initialName === 'string') {
            nameInput.value = initialName;
        }
        return row;
    }

    function resetSubmitState() {
        isSubmitting = false;
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.removeAttribute('aria-busy');
            submitBtn.textContent = DEFAULT_SUBMIT_TEXT;
        }
        syncRows();
    }

    function openFreshDialog(mode, parentInfo) {
        isSubmitting = false;
        clearServerErrors();

        currentMode = mode === 'child' ? 'child' : 'root';
        currentParentId = currentMode === 'child' && parentInfo ? String(parentInfo.id || '') : '';
        currentParentName = currentMode === 'child' && parentInfo ? String(parentInfo.name || '') : '';
        currentParentPath = currentMode === 'child' && parentInfo ? String(parentInfo.path || parentInfo.name || '') : '';

        entriesList.replaceChildren();
        const initialName = currentMode === 'child' ? buildChildSuggestion(currentParentName) : '';
        const firstRow = createRowElement(initialName);
        if (firstRow) {
            entriesList.appendChild(firstRow);
        }

        applyModeUI();
        resetSubmitState();

        if (!dialog.open && typeof dialog.showModal === 'function') {
            dialog.showModal();
        }

        if (firstRow) {
            focusNameInput(firstRow.querySelector('[data-entry-name]'), currentMode === 'child');
        }
    }

    function validateBeforeSubmit() {
        const normalizedParent = currentMode === 'child' ? normalizeForCompare(currentParentName) : '';
        const nameInputs = entriesList.querySelectorAll('[data-entry-name]');

        for (let i = 0; i < nameInputs.length; i += 1) {
            const input = nameInputs[i];
            if (typeof input.value.normalize === 'function') {
                input.value = input.value.normalize('NFC');
            }

            const normalizedValue = normalizeText(input.value);
            if (normalizedValue === '') {
                input.setCustomValidity('Vui lòng nhập tên danh mục.');
            } else if (currentMode === 'child' && normalizedParent !== '' && normalizedValue.toLocaleLowerCase('vi') === normalizedParent) {
                input.setCustomValidity('Tên danh mục con không được trùng với tên danh mục cha.');
            } else {
                input.setCustomValidity('');
            }
        }

        return form.checkValidity();
    }

    if (rootTrigger) {
        rootTrigger.addEventListener('click', function () {
            if (isTriggerDisabled(rootTrigger)) {
                return;
            }
            lastTrigger = rootTrigger;
            openFreshDialog('root', null);
        });
    }

    document.addEventListener('click', function (event) {
        const childTrigger = event.target.closest('[data-open-create-child-category]');
        if (!childTrigger || isTriggerDisabled(childTrigger)) {
            return;
        }

        const parentId = (childTrigger.dataset.parentId || '').trim();
        if (parentId === '') {
            return;
        }

        lastTrigger = childTrigger;
        openFreshDialog('child', {
            id: parentId,
            name: childTrigger.dataset.parentName || '',
            path: childTrigger.dataset.parentPath || ''
        });
    });

    const closeButtons = dialog.querySelectorAll('[data-close-category-dialog]');
    for (let i = 0; i < closeButtons.length; i += 1) {
        closeButtons[i].addEventListener('click', function () {
            if (dialog.open) {
                dialog.close();
            }
        });
    }

    if (addRowBtn) {
        addRowBtn.addEventListener('click', function () {
            if (currentMode !== 'child' || isSubmitting) {
                return;
            }
            const currentRows = entriesList.querySelectorAll('[data-create-entry-row]');
            if (currentRows.length >= MAX_ENTRIES) {
                return;
            }

            const newRow = createRowElement(buildChildSuggestion(currentParentName));
            if (!newRow) {
                return;
            }
            entriesList.appendChild(newRow);
            syncRows();

            const newNameInput = newRow.querySelector('[data-entry-name]');
            if (newNameInput) {
                newRow.scrollIntoView({ block: 'nearest' });
                focusNameInput(newNameInput, true);
            }
        });
    }

    entriesList.addEventListener('click', function (event) {
        const removeBtn = event.target.closest('[data-remove-category-entry]');
        if (!removeBtn || removeBtn.disabled || currentMode !== 'child' || isSubmitting) {
            return;
        }

        const rows = Array.prototype.slice.call(entriesList.querySelectorAll('[data-create-entry-row]'));
        if (rows.length <= 1) {
            return;
        }

        const targetRow = removeBtn.closest('[data-create-entry-row]');
        if (!targetRow) {
            return;
        }

        const removedIndex = rows.indexOf(targetRow);
        targetRow.remove();
        syncRows();

        const remainingRows = entriesList.querySelectorAll('[data-create-entry-row]');
        const nextFocusIndex = Math.min(removedIndex, remainingRows.length - 1);
        const nextRow = remainingRows[nextFocusIndex];
        if (nextRow) {
            focusNameInput(nextRow.querySelector('[data-entry-name]'), false);
        }
    });

    entriesList.addEventListener('input', function (event) {
        const target = event.target;
        if (target.matches('[data-entry-name]')) {
            target.setCustomValidity('');
        } else if (target.matches('[data-entry-description]')) {
            const row = target.closest('[data-create-entry-row]');
            if (row) {
                updateDescriptionCounter(row);
            }
        }
    });

    dialog.addEventListener('mousedown', function (event) {
        pointerDownOnBackdrop = event.target === dialog;
    });

    dialog.addEventListener('click', function (event) {
        if (pointerDownOnBackdrop && event.target === dialog && dialog.open) {
            dialog.close();
        }
        pointerDownOnBackdrop = false;
    });

    dialog.addEventListener('close', function () {
        pointerDownOnBackdrop = false;
        const returnTarget = lastTrigger && document.contains(lastTrigger) && !isTriggerDisabled(lastTrigger)
            ? lastTrigger
            : findFallbackTrigger();
        if (returnTarget && typeof returnTarget.focus === 'function') {
            returnTarget.focus();
        }
    });

    form.addEventListener('submit', function (event) {
        if (isSubmitting) {
            event.preventDefault();
            return;
        }

        if (!validateBeforeSubmit()) {
            event.preventDefault();
            form.reportValidity();
            return;
        }

        isSubmitting = true;
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.setAttribute('aria-busy', 'true');
            submitBtn.textContent = SUBMITTING_TEXT;
        }
        syncRows();
    });

    window.addEventListener('pageshow', function () {
        resetSubmitState();
    });

    applyModeUI();
    syncRows();

    if (dialog.dataset.openOnLoad === 'true' && !dialog.open && typeof dialog.showModal === 'function') {
        lastTrigger = findFallbackTrigger();
        dialog.showModal();
        const firstInvalid = dialog.querySelector('[aria-invalid="true"]');
        const firstNameInput = entriesList.querySelector('[data-entry-name]');
        if (firstInvalid && typeof firstInvalid.focus === 'function') {
            firstInvalid.focus();
        } else {
            focusNameInput(firstNameInput, false);
        }
    }
});
</script>
@endpush
