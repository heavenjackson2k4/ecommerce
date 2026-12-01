@extends('layouts.admin')

@section('title', 'Danh mục sản phẩm')
@section('page-title', 'Danh mục sản phẩm')

@section('content')
<div class="max-w-6xl mx-auto">
    @include('admin.partials.toast')

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Danh mục sản phẩm</h1>
        </div>
        <button
            type="button"
            id="open-create-category-dialog"
            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-gray-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-black focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Thêm danh mục
        </button>
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="border-b border-gray-200 bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 font-medium text-gray-500">Tên danh mục</th>
                        <th class="px-4 py-3 font-medium text-gray-500">Đường dẫn</th>
                        <th class="px-4 py-3 font-medium text-gray-500">Mô tả</th>
                        <th class="px-4 py-3 font-medium text-gray-500">Trạng thái</th>
                        <th class="w-24 px-4 py-3 text-center font-medium text-gray-500 whitespace-nowrap">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($categoryRows as $row)
                        @php
                            $indentLevel = min(max((int) ($row['depth'] ?? 0), 0), 6);
                            $effectiveStatus = ($row['effective_status'] ?? $row['status']) === 'active' ? 'active' : 'inactive';
                            $isRoot = (bool) ($row['is_root'] ?? false);
                            $ancestorsActive = (bool) ($row['ancestors_active'] ?? true);
                            $descriptionPreview = \Illuminate\Support\Str::squish((string) ($row['description'] ?? ''));
                            $hasDescription = $descriptionPreview !== '';
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 align-top">
                                <div class="flex items-start gap-2" style="padding-left: {{ $indentLevel * 1.25 }}rem;">
                                    @if ($indentLevel > 0)
                                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 4v10a2 2 0 0 0 2 2h10" />
                                        </svg>
                                    @endif
                                    <span class="{{ $indentLevel === 0 ? 'font-semibold text-gray-900' : 'font-medium text-gray-900' }} break-words">
                                        {{ $row['name'] }}
                                    </span>
                                    @if ($indentLevel === 0)
                                        <span class="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-600">Gốc</span>
                                    @endif
                                </div>
                            </td>
                            <td class="max-w-md px-4 py-3 align-top text-gray-600 break-words">
                                {{ $row['path'] }}
                            </td>
                            <td class="max-w-sm px-4 py-3 align-top text-gray-600">
                                @if ($hasDescription)
                                    <p
                                        class="line-clamp-2 min-w-[12rem] max-w-xs leading-5 [overflow-wrap:anywhere]"
                                        title="{{ $descriptionPreview }}"
                                    >{{ $descriptionPreview }}</p>
                                @else
                                    <span class="text-gray-500">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 align-middle whitespace-nowrap">
                                @if ($effectiveStatus === 'active')
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium leading-4 text-emerald-700">
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500" aria-hidden="true"></span>
                                        Đang hoạt động
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-100 px-3 py-1 text-xs font-medium leading-4 text-slate-600">
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-slate-400" aria-hidden="true"></span>
                                        Ngừng hoạt động
                                    </span>
                                @endif
                            </td>
                            <td class="w-24 px-4 py-3 align-middle whitespace-nowrap text-center">
                                <button
                                    type="button"
                                    data-open-edit-category-dialog
                                    data-category-id="{{ $row['id'] }}"
                                    data-category-name="{{ $row['name'] }}"
                                    data-category-path="{{ $row['path'] }}"
                                    data-description="{{ $row['description'] ?? '' }}"
                                    data-status="{{ $row['status'] }}"
                                    data-effective-status="{{ $effectiveStatus }}"
                                    data-is-root="{{ $isRoot ? 'true' : 'false' }}"
                                    data-ancestors-active="{{ $ancestorsActive ? 'true' : 'false' }}"
                                    data-update-url="{{ route('admin.categories.update', $row['id']) }}"
                                    aria-label="Chỉnh sửa {{ $row['name'] }}"
                                    title="Chỉnh sửa {{ $row['name'] }}"
                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 transition hover:bg-gray-50 hover:text-gray-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900"
                                >
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-5m-1.414-9.414a2 2 0 1 1 2.828 2.828L11.828 15H9v-2.828l8.586-8.586Z" />
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-gray-500">
                                Chưa có danh mục sản phẩm nào.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@include('admin.categories.partials.create-form', ['parentOptions' => $parentOptions])
@include('admin.categories.partials.edit-form', ['editingCategory' => $editingCategory])
@endsection
