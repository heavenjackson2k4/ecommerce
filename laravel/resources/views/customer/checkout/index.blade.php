@extends('layouts.customer')

@section('title', 'Thanh toán')

@section('breadcrumb')
    @include('customer.partials.breadcrumb', ['items' => [
        ['label' => 'Giỏ hàng', 'url' => route('cart.index')],
        ['label' => 'Thanh toán']
    ]])
@endsection

@section('content')
<div class="max-w-4xl mx-auto">
    <h1 class="text-2xl font-bold text-gray-900 mb-6">Thanh toán</h1>
    @if($pricesChanged)
        <p class="mb-6 rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm text-gray-600">Giá sản phẩm đã được cập nhật theo giá hiện tại. Vui lòng kiểm tra lại tóm tắt đơn hàng trước khi đặt.</p>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Form thông tin -->
        <div class="md:col-span-2">
            <div class="bg-white rounded-lg shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Thông tin giao hàng</h2>
                
                <form id="checkout-form">
                    @csrf
                    <input type="hidden" name="checkout_fingerprint" value="{{ $checkoutFingerprint }}">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Họ và tên <span class="text-red-500">*</span></label>
                            <input type="text" name="customer_name" id="customer_name" value="{{ old('customer_name', $checkoutData['customer_name'] ?? Auth::user()?->name ?? '') }}"
                                   class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-black focus:border-transparent" required>
                            <p class="text-red-500 text-sm mt-1 hidden error-message" id="customer_name_error"></p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email <span class="text-red-500">*</span></label>
                            <input type="email" name="customer_email" id="customer_email" value="{{ old('customer_email', $checkoutData['customer_email'] ?? Auth::user()?->email ?? '') }}"
                                   class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-black focus:border-transparent" required>
                            <p class="text-red-500 text-sm mt-1 hidden error-message" id="customer_email_error"></p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Số điện thoại <span class="text-red-500">*</span></label>
                            <input type="text" name="customer_phone" id="customer_phone" value="{{ old('customer_phone', $checkoutData['customer_phone'] ?? Auth::user()?->phone ?? '') }}"
                                   class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-black focus:border-transparent" required>
                            <p class="text-red-500 text-sm mt-1 hidden error-message" id="customer_phone_error"></p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Địa chỉ giao hàng <span class="text-red-500">*</span></label>
                            <textarea name="shipping_address" id="shipping_address" rows="3" 
                                      class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-black focus:border-transparent" required>{{ old('shipping_address', $checkoutData['shipping_address'] ?? '') }}</textarea>
                            <p class="text-red-500 text-sm mt-1 hidden error-message" id="shipping_address_error"></p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Ghi chú (tùy chọn)</label>
                            <textarea name="note" id="note" rows="2" 
                                      class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-black focus:border-transparent">{{ old('note', $checkoutData['note'] ?? '') }}</textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Phương thức thanh toán</label>
                            <select name="payment_method" id="payment_method" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-black focus:border-transparent">
                                <option value="cod" @selected(($checkoutData['payment_method'] ?? 'cod') === 'cod')>Thanh toán khi nhận hàng (COD)</option>
                                <option value="banking" @selected(($checkoutData['payment_method'] ?? '') === 'banking') disabled>Chuyển khoản ngân hàng (Sắp có)</option>
                                <option value="momo" @selected(($checkoutData['payment_method'] ?? '') === 'momo') disabled>MoMo (Sắp có)</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tóm tắt đơn hàng -->
        <div>
            <div class="bg-white rounded-lg shadow-sm p-6 sticky top-24">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Tóm tắt đơn hàng</h2>
                
                <div class="space-y-3 max-h-64 overflow-y-auto">
                    @foreach($cart->items as $item)
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">
                                {{ $item->product->name }} 
                                <span class="text-xs text-gray-400">x{{ $item->quantity }}</span>
                            </span>
                            <span class="font-medium text-gray-900">{{ number_format($item->price * $item->quantity, 0, ',', '.') }} ₫</span>
                        </div>
                    @endforeach
                </div>

                <div class="border-t border-gray-200 mt-4 pt-4 space-y-2">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Tạm tính</span>
                        <span class="font-medium text-gray-900">{{ number_format($cartTotal, 0, ',', '.') }} ₫</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Phí vận chuyển</span>
                        <span class="font-medium text-gray-900">0 ₫</span>
                    </div>
                    <div class="flex justify-between text-base font-bold pt-2 border-t border-gray-200">
                        <span>Tổng cộng</span>
                        <span id="order-total">{{ number_format($cartTotal, 0, ',', '.') }} ₫</span>
                    </div>
                </div>

                <button type="submit" form="checkout-form" id="place-order-btn" class="w-full mt-4 bg-black text-white px-6 py-3 rounded-lg hover:bg-gray-800 transition font-medium">
                    Đặt hàng
                </button>

                <div id="order-message" class="mt-3 hidden"></div>
            </div>
        </div>
    </div>
</div>

@push('before-footer')
<section id="checkout-recommendations" class="hidden border-t border-gray-200 bg-gray-50 py-8 sm:py-10">
    <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <h2 class="text-xl font-bold text-gray-900 sm:text-2xl">Có thể bạn cũng thích</h2>
        <p class="mt-1 text-sm text-gray-600">Một số sản phẩm được chọn dành cho bạn.</p>
        <div id="checkout-recommendations-grid" class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4"></div>
    </div>
</section>
@endpush

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('checkout-form');
    const submitBtn = document.getElementById('place-order-btn');
    const messageDiv = document.getElementById('order-message');
    const recommendationSection = document.getElementById('checkout-recommendations');
    const recommendationGrid = document.getElementById('checkout-recommendations-grid');
    const wasAuthenticated = @json(Auth::check());

    function showSessionExpiredMessage() {
        messageDiv.className = 'mt-3 p-3 bg-red-100 border border-red-400 text-red-700 rounded-lg';
        messageDiv.textContent = wasAuthenticated
            ? 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.'
            : 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang để tiếp tục.';

        const action = document.createElement(wasAuthenticated ? 'a' : 'button');
        action.className = 'mt-2 block font-medium underline';
        action.textContent = wasAuthenticated ? 'Đăng nhập lại' : 'Tải lại trang';
        if (wasAuthenticated) {
            action.href = '{{ route('login') }}';
        } else {
            action.type = 'button';
            action.addEventListener('click', function() {
                window.location.reload();
            });
        }
        messageDiv.appendChild(action);
        submitBtn.disabled = true;
        submitBtn.textContent = 'Phiên đã hết hạn';
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        if (submitBtn.disabled) return;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Đang xử lý...';

        // Clear old errors
        document.querySelectorAll('.error-message').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.border-red-500').forEach(el => el.classList.remove('border-red-500'));
        messageDiv.replaceChildren();
        messageDiv.classList.add('hidden');

        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());

        fetch('{{ route("checkout.place") }}', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify(data),
        })
        .then(response => {
            if (response.status === 419 || (response.status === 401 && wasAuthenticated)) {
                showSessionExpiredMessage();
                return null;
            }

            return response.json();
        })
        .then(data => {
            if (!data) return;

            if (data.requires_auth && data.redirect_url) {
                window.showAuthRequiredModal?.({
                    title: 'Đăng ký để thanh toán',
                    message: 'Giỏ hàng và thông tin giao hàng của bạn đã được lưu.',
                    primaryText: 'Đăng ký',
                    primaryUrl: data.redirect_url,
                    secondaryText: 'Đăng nhập',
                    secondaryUrl: '{{ route('login') }}',
                });
                submitBtn.disabled = false;
                submitBtn.textContent = 'Đặt hàng';
                return;
            }

            if (data.success) {
                messageDiv.className = 'mt-3 p-3 bg-green-100 border border-green-400 text-green-700 rounded-lg';
                messageDiv.innerHTML = `
                    ${data.message}<br>
                    Mã đơn hàng: <strong>${data.order_code}</strong>
                `;
                messageDiv.classList.remove('hidden');

                const renderRecommendationCards = recommendations => {
                    if (!Array.isArray(recommendations) || recommendations.length === 0) return;
                    recommendationGrid.replaceChildren();
                    const productUrlTemplate = @json(route('products.show', ['slug' => '__PRODUCT_SLUG__']));
                    const feedbackUrl = @json(route('recommendation.events'));
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                    const sendFeedback = (type, productId) => {
                        fetch(feedbackUrl, {
                            method: 'POST',
                            keepalive: true,
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ type, product_id: Number(productId) }),
                        }).catch(error => console.warn('Recommendation feedback was not recorded.', error));
                    };
                    const observer = 'IntersectionObserver' in window
                        ? new IntersectionObserver(entries => {
                            entries.forEach(entry => {
                                if (!entry.isIntersecting) return;
                                sendFeedback('recommendation.impressed', entry.target.dataset.productId);
                                observer.unobserve(entry.target);
                            });
                        }, { threshold: 0.25 })
                        : null;
                    recommendations.forEach(item => {
                        if (!item || typeof item.slug !== 'string' || typeof item.name !== 'string'
                            || !Number.isInteger(Number(item.product_id))) return;
                        const card = document.createElement('article');
                        card.dataset.productId = String(item.product_id);
                        card.className = 'overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm';
                        const link = document.createElement('a');
                        link.dataset.recommendationClick = String(item.product_id);
                        link.href = productUrlTemplate.replace(
                            '__PRODUCT_SLUG__',
                            encodeURIComponent(item.slug)
                        );
                        const image = document.createElement('img');
                        image.src = typeof item.image === 'string'
                            ? item.image
                            : @json(asset('images/placeholder.jpg'));
                        image.alt = item.name;
                        image.loading = 'lazy';
                        image.className = 'aspect-square w-full object-cover bg-gray-100';
                        link.appendChild(image);
                        card.appendChild(link);

                        const details = document.createElement('div');
                        details.className = 'p-3';
                        const name = document.createElement('a');
                        name.href = link.href;
                        name.dataset.recommendationClick = String(item.product_id);
                        name.className = 'font-semibold text-sm text-gray-900';
                        name.textContent = item.name;
                        details.appendChild(name);
                        if (typeof item.category === 'string' && item.category !== '') {
                            const category = document.createElement('p');
                            category.className = 'mt-1 text-xs text-gray-500';
                            category.textContent = item.category;
                            details.appendChild(category);
                        }
                        const price = document.createElement('p');
                        price.className = 'mt-2 font-bold';
                        price.textContent = `${new Intl.NumberFormat('vi-VN').format(Number(item.price) || 0)} đ`;
                        details.appendChild(price);
                        const description = document.createElement('p');
                        description.className = 'mt-1 line-clamp-2 text-xs text-gray-600';
                        description.textContent = typeof item.description === 'string' ? item.description : '';
                        details.appendChild(description);
                        const options = document.createElement('p');
                        options.className = 'mt-1 text-xs text-gray-500';
                        options.textContent = [
                            Array.isArray(item.colors) && item.colors.length ? `Màu: ${item.colors.join(', ')}` : '',
                            Array.isArray(item.sizes) && item.sizes.length ? `Size: ${item.sizes.join(', ')}` : '',
                        ].filter(Boolean).join(' · ');
                        details.appendChild(options);
                        const stock = document.createElement('p');
                        stock.className = `mt-1 text-xs ${Number(item.stock) > 0 ? 'text-green-700' : 'text-red-600'}`;
                        stock.textContent = Number(item.stock) > 0 ? `Còn hàng (${item.stock})` : 'Hết hàng';
                        details.appendChild(stock);
                        if (typeof item.reason === 'string' && item.reason !== '') {
                            const reason = document.createElement('p');
                            reason.className = 'mt-2 text-xs text-gray-600';
                            reason.textContent = item.reason;
                            details.appendChild(reason);
                        }
                        card.appendChild(details);
                        recommendationGrid.appendChild(card);
                        if (observer) observer.observe(card);
                        else sendFeedback('recommendation.impressed', item.product_id);
                    });
                    recommendationGrid.addEventListener('click', event => {
                        const link = event.target instanceof Element
                            ? event.target.closest('[data-recommendation-click]')
                            : null;
                        if (link) {
                            sendFeedback('recommendation.clicked', link.dataset.recommendationClick);
                        }
                    });
                    if (recommendationGrid.childElementCount > 0) {
                        recommendationSection.classList.remove('hidden');
                    }
                };
                if (data.recommendation_seed_product_id) {
                    const pullUrl = new URL(
                        @json(route('recommendations.pull')),
                        window.location.origin
                    );
                    pullUrl.searchParams.set('product_id', data.recommendation_seed_product_id);
                    fetch(pullUrl, { headers: { 'Accept': 'application/json' } })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error(`Recommendation request failed (${response.status}).`);
                            }
                            return response.json();
                        })
                        .then(result => renderRecommendationCards(result.items))
                        .catch(error => console.warn('Post-checkout recommendations are unavailable.', error));
                }

                submitBtn.textContent = 'Đặt hàng thành công!';
                submitBtn.disabled = true;
                
                // Chuyển hướng sau 3 giây
                // setTimeout(() => {
                //     window.location.href = '/customer/orders';
                // }, 3000);
            } else {
                if (data.refresh_checkout) {
                    messageDiv.className = 'mt-3 p-3 bg-red-100 border border-red-400 text-red-700 rounded-lg';
                    messageDiv.textContent = data.message;
                    window.showToast?.(data.message, 'error');

                    const action = document.createElement('a');
                    action.className = 'mt-2 block font-medium underline';
                    action.href = data.redirect_url;
                    action.textContent = 'Kiểm tra lại đơn hàng';
                    messageDiv.appendChild(action);
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Cần kiểm tra lại đơn hàng';
                    return;
                }

                if (data.errors) {
                    // Hiển thị lỗi validation
                    Object.keys(data.errors).forEach(key => {
                        const errorEl = document.getElementById(key + '_error');
                        const inputEl = document.getElementById(key);
                        if (errorEl) {
                            errorEl.textContent = data.errors[key][0];
                            errorEl.classList.remove('hidden');
                        }
                        if (inputEl) {
                            inputEl.classList.add('border-red-500');
                        }
                    });
                } else {
                    messageDiv.className = 'mt-3 p-3 bg-red-100 border border-red-400 text-red-700 rounded-lg';
                    messageDiv.textContent = data.message || 'Có lỗi xảy ra. Vui lòng thử lại.';
                    messageDiv.classList.remove('hidden');
                }
                submitBtn.disabled = false;
                submitBtn.textContent = 'Đặt hàng';
            }
        })
        .catch(error => {
            messageDiv.className = 'mt-3 p-3 bg-red-100 border border-red-400 text-red-700 rounded-lg';
            messageDiv.textContent = 'Có lỗi xảy ra. Vui lòng thử lại.';
            messageDiv.classList.remove('hidden');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Đặt hàng';
            console.error('Error:', error);
        });
    });
});
</script>
@endsection