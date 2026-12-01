@extends('layouts.admin')

@section('title', 'Danh mục sản phẩm')
@section('page-title', 'Danh mục sản phẩm')

@section('content')
<div class="max-w-6xl mx-auto">
    @include('admin.partials.toast')

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Danh mục sản phẩm</h1>
            <p class="mt-1 text-sm text-gray-600">Sắp xếp danh mục Giày và Quần áo để nhập sản phẩm.</p>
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
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="border-b border-gray-200 bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 font-medium text-gray-500">Tên danh mục</th>
                        <th class="px-4 py-3 font-medium text-gray-500">Đường dẫn</th>
                        <th class="px-4 py-3 font-medium text-gray-500">Slug</th>
                        <th class="px-4 py-3 font-medium text-gray-500">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($categoryRows as $row)
                        @php($indentLevel = min(max((int) ($row['depth'] ?? 0), 0), 6))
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
                            <td class="px-4 py-3 align-top font-mono text-xs text-gray-600 break-all">
                                {{ $row['slug'] }}
                            </td>
                            <td class="px-4 py-3 align-top whitespace-nowrap">
                                @if ($row['status'] === 'active')
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        Đang hoạt động
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-500/20">
                                        Ngừng hoạt động
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-gray-500">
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
@endsection
