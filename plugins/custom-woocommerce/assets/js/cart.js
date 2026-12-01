document.addEventListener('DOMContentLoaded', function () {
    async function sendCartRequest(action, nonce, data = {}) {
        const formData = new FormData();
    
        formData.append('action', action);
        formData.append('nonce', nonce);
    
        Object.entries(data).forEach(([key, value]) => {
            formData.append(key, value);
        });
    
        const response = await fetch(cwcCart.ajaxUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
        });
    
        const result = await response.json();
    
        if (!response.ok || !result.success) {
            throw new Error(
                result.data?.message || 'Cart request failed.'
            );
        }
    
        document.querySelectorAll('.cwc-cart-count').forEach(function (element) {
            element.textContent = result.data.cart_count;
        });
    
        return result.data;
    }
    function formatCartPrice(price) {
        return Number(price).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }
    
    function updateCartDisplay(data, cartItemKey) {
        // Find updated cart item.
        const cartItem = document.querySelector(
            `[data-cart-item-key="${CSS.escape(cartItemKey)}"]`
        );
    
        const updatedItem = Object.values(data.cart_items || {}).find(
            item => item.cart_item_key === cartItemKey
        );
    
        if (cartItem && updatedItem) {
            const quantityInput = cartItem.querySelector('.cwc-cart-quantity');
            const lineSubtotal = cartItem.querySelector(
                '[data-role="line-subtotal"]'
            );
    
            if (quantityInput) {
                quantityInput.value = updatedItem.quantity;
            }
    
            if (lineSubtotal) {
                lineSubtotal.textContent = formatCartPrice(
                    updatedItem.line_subtotal
                );
            }
        }
    
        // Update cart totals.
        const subtotal = document.querySelector(
            '[data-role="cart-subtotal"]'
        );
    
        const total = document.querySelector(
            '[data-role="cart-total"]'
        );
    
        if (subtotal) {
            subtotal.textContent = formatCartPrice(
                data.cart_totals.subtotal
            );
        }
    
        if (total) {
            total.textContent = formatCartPrice(
                data.cart_totals.total
            );
        }
    }
    // Update cart item quantity.
// Update cart item quantity without reloading the page.
document.addEventListener('change', async function (event) {
    const input = event.target.closest('.cwc-cart-quantity');

    if (!input) {
        return;
    }

    const cartItem = input.closest('[data-cart-item-key]');
    const cartItemKey = cartItem?.dataset.cartItemKey;

    const previousQuantity = input.dataset.previousQuantity ?? input.value;
    const quantity = Number(input.value);

    if (
        !cartItemKey ||
        !Number.isInteger(quantity) ||
        quantity < 1
    ) {
        input.value = previousQuantity;
        return;
    }

    input.disabled = true;

    try {
        const data = await sendCartRequest(
            'cwc_update_cart',
            cwcCart.updateNonce,
            {
                cart_item_key: cartItemKey,
                quantity: quantity,
            }
        );

        updateCartDisplay(data, cartItemKey);

        input.dataset.previousQuantity = String(quantity);

    } catch (error) {
        input.value = previousQuantity;
        window.alert(error.message);

    } finally {
        input.disabled = false;
    }
});

// Remove cart item.
document.addEventListener('click', async function (event) {
    const button = event.target.closest('.cwc-remove-item');

    if (!button) {
        return;
    }

    event.preventDefault();

    const cartItem = button.closest('[data-cart-item-key]');
    const cartItemKey = cartItem?.dataset.cartItemKey;

    if (!cartItemKey) {
        return;
    }

    button.disabled = true;

    try {
        await sendCartRequest(
            'cwc_remove_from_cart',
            cwcCart.removeNonce,
            {
                cart_item_key: cartItemKey,
            }
        );

        window.location.reload();
    } catch (error) {
        window.alert(error.message);
        button.disabled = false;
    }
});
    document.addEventListener('click', async function (event) {
        const button = event.target.closest('.cwc-add-to-cart');

        if (!button) {
            return;
        }

        event.preventDefault();

        if (typeof cwcCart === 'undefined') {
            console.error('Cart configuration is missing.');
            return;
        }

        const productId = Number(button.dataset.productId);
        const quantityInput = button
        .closest('.cwc-product-card, .product')
        ?.querySelector('input[name="quantity"]');

        const quantity = quantityInput
            ? Number(quantityInput.value)
            : 1;

        const variationInput = button
            .closest('.cwc-product-card, .product')
            ?.querySelector('input[name="variation_id"]');

        const variationId = variationInput
            ? Number(variationInput.value)
            : 0;

        if (!productId || quantity <= 0) {
            return;
        }

        const formData = new FormData();

        formData.append('action', 'cwc_add_to_cart');
        formData.append('nonce', cwcCart.nonce);
        formData.append('product_id', productId);
        formData.append('quantity', quantity);
        formData.append('variation_id', variationId);

        button.disabled = true;

        try {
            const response = await fetch(cwcCart.ajaxUrl, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.data?.message || 'Could not add product to cart.'
                );
            }

            document.querySelectorAll('.cwc-cart-count').forEach(function (element) {
                element.textContent = result.data.cart_count;
            });

            window.alert(result.data.message);

        } catch (error) {
            window.alert(error.message);
        } finally {
            button.disabled = false;
        }
    });
});
