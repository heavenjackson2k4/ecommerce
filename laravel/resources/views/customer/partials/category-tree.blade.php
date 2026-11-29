@foreach($nodes as $category)
    @php
        $isSelected = $selectedCategory === $category->slug;
        $hasChildren = $categoryGroups->has($category->id);
        $label = $category->name;
        if ($depth >= 2 && $parentName) {
            $words = explode(' ', $label);
            foreach (explode(' ', $parentName) as $word) {
                if (($words[0] ?? null) !== $word) {
                    break;
                }
                array_shift($words);
            }
            $label = implode(' ', $words) ?: $category->name;
        }
        $rowClass = 'flex items-center gap-2 rounded-md border-l-2 px-2 py-1.5 transition ' . ($isSelected
            ? 'border-slate-900 bg-gray-100 text-black font-medium'
            : 'border-transparent text-gray-600 hover:bg-gray-50 hover:text-black');
    @endphp
    <li>
        @if($hasChildren)
            <details class="[&[open]>summary>svg]:rotate-180" @if(in_array($category->id, $expandedCategoryIds, true)) open @endif>
                <summary class="{{ $rowClass }} list-none cursor-pointer [&::-webkit-details-marker]:hidden" title="{{ $category->name }}">
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="flex-1" title="{{ $category->name }}"
                       @if($isSelected) aria-current="page" @endif>
                        {{ $label }}
                    </a>
                    <svg class="h-4 w-4 flex-shrink-0 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m6 9 6 6 6-6" />
                    </svg>
                </summary>
                <ul class="mt-1 ml-3 space-y-1 border-l border-gray-200 pl-2">
                    @include('customer.partials.category-tree', [
                        'nodes' => $categoryGroups->get($category->id),
                        'categoryGroups' => $categoryGroups,
                        'expandedCategoryIds' => $expandedCategoryIds,
                        'depth' => $depth + 1,
                        'parentName' => $category->name,
                    ])
                </ul>
            </details>
        @else
            <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="{{ $rowClass }}" title="{{ $category->name }}"
               @if($isSelected) aria-current="page" @endif>
                @if($depth >= 2)
                    <span class="h-1 w-1 flex-shrink-0 rounded-full bg-gray-400" aria-hidden="true"></span>
                @endif
                <span>{{ $label }}</span>
            </a>
        @endif
    </li>
@endforeach
