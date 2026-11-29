@props(['categories' => [], 'selectedCategory' => null])

<aside class="bg-white rounded-lg shadow-sm p-4 space-y-6">
    <!-- Categories -->
    <div>
        <h3 class="font-semibold text-gray-900 mb-3 text-sm sm:text-base">Danh mục</h3>
        <ul class="space-y-2 text-sm">
            <li>
                <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.index') && !request('category') ? 'text-black font-medium' : 'text-gray-600 hover:text-black' }}">
                    Tất cả sản phẩm
                </a>
            </li>
            @php
                $categoryGroups = collect($categories)->groupBy('parent_id');
                $categoriesById = collect($categories)->keyBy('id');
                $expandedCategoryIds = $categoryGroups->get('', collect())->pluck('id')->all();
                $selectedNode = collect($categories)->firstWhere('slug', $selectedCategory);
                if ($selectedNode && $selectedNode->parent_id) {
                    $selectedNode = $categoriesById->get($selectedNode->parent_id);
                }
                while ($selectedNode && !in_array($selectedNode->id, $expandedCategoryIds, true)) {
                    $expandedCategoryIds[] = $selectedNode->id;
                    $selectedNode = $categoriesById->get($selectedNode->parent_id);
                }
                $shoeSizes = ['39','40','41','42','43','44','45'];
                $clothSizes = ['XXS','XS','S','M','L','XL','XXL','XXXL'];
                $sizeOptions = match ($selectedNode?->slug) {
                    'giay' => $shoeSizes,
                    'quan-ao' => $clothSizes,
                    default => array_merge($shoeSizes, $clothSizes),
                };
                $selectedSizes = explode(',', (string) request('sizes', ''));
                $selectedStudTypes = explode(',', (string) request('stud_types', ''));
            @endphp
            @include('customer.partials.category-tree', [
                'nodes' => $categoryGroups->get('', collect()),
                'categoryGroups' => $categoryGroups,
                'expandedCategoryIds' => $expandedCategoryIds,
                'depth' => 0,
                'parentName' => null,
            ])
        </ul>
    </div>

    <!-- Price Range -->
    <div>
        <h3 class="font-semibold text-gray-900 mb-3 text-sm sm:text-base">Khoảng giá</h3>
        <div class="space-y-2 text-sm">
            <label class="flex items-center space-x-2 cursor-pointer">
                <input type="radio" name="price_range" value="" class="text-black" @checked(!request('price'))>
                <span class="text-gray-600">Tất cả</span>
            </label>
            <label class="flex items-center space-x-2 cursor-pointer">
                <input type="radio" name="price_range" value="0-500000" class="text-black" @checked(request('price') === '0-500000')>
                <span class="text-gray-600">Dưới 500.000 ₫</span>
            </label>
            <label class="flex items-center space-x-2 cursor-pointer">
                <input type="radio" name="price_range" value="500000-1000000" class="text-black" @checked(request('price') === '500000-1000000')>
                <span class="text-gray-600">500.000 - 1.000.000 ₫</span>
            </label>
            <label class="flex items-center space-x-2 cursor-pointer">
                <input type="radio" name="price_range" value="1000000-2000000" class="text-black" @checked(request('price') === '1000000-2000000')>
                <span class="text-gray-600">1.000.000 - 2.000.000 ₫</span>
            </label>
            <label class="flex items-center space-x-2 cursor-pointer">
                <input type="radio" name="price_range" value="2000000+" class="text-black" @checked(request('price') === '2000000+')>
                <span class="text-gray-600">Trên 2.000.000 ₫</span>
            </label>
        </div>
    </div>

    <!-- Size -->
    <div>
        <h3 class="font-semibold text-gray-900 mb-3 text-sm sm:text-base">Size</h3>
        <div class="grid grid-cols-4 gap-2 text-sm">
            @foreach($sizeOptions as $size)
                <label class="relative block cursor-pointer">
                    <input type="checkbox" name="sizes[]" value="{{ $size }}" class="sr-only peer" @checked(in_array($size, $selectedSizes, true))>
                    <span class="flex items-center justify-center rounded-lg border border-gray-300 py-1.5 text-gray-600 transition-colors hover:bg-gray-50 peer-checked:border-black peer-checked:bg-black peer-checked:text-white peer-checked:font-semibold peer-checked:hover:bg-gray-800 peer-focus-visible:ring-2 peer-focus-visible:ring-gray-400 peer-focus-visible:ring-offset-2">{{ $size }}</span>
                </label>
            @endforeach
        </div>
    </div>

    <!-- Stud Type -->
    <div>
        <h3 class="font-semibold text-gray-900 mb-3 text-sm sm:text-base">Loại đinh</h3>
        <div class="grid grid-cols-3 gap-2 text-sm">
            @foreach(['TF','FG','AG','IC','SG'] as $type)
                <label class="relative block cursor-pointer">
                    <input type="checkbox" name="stud_types[]" value="{{ $type }}" class="sr-only peer" @checked(in_array($type, $selectedStudTypes, true))>
                    <span class="flex items-center justify-center rounded-lg border border-gray-300 py-1.5 text-gray-600 transition-colors hover:bg-gray-50 peer-checked:border-black peer-checked:bg-black peer-checked:text-white peer-checked:font-semibold peer-checked:hover:bg-gray-800 peer-focus-visible:ring-2 peer-focus-visible:ring-gray-400 peer-focus-visible:ring-offset-2">{{ $type }}</span>
                </label>
            @endforeach
        </div>
    </div>

    <button id="apply-filters" class="w-full bg-black text-white py-2 rounded-lg hover:bg-gray-800 transition text-sm">
        Áp dụng bộ lọc
    </button>
</aside>