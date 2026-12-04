(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('cwc-product-quick-view');
    
        // Stop Quick View initialization if modal is unavailable.
        if (!modal || typeof cwcQuickView === 'undefined') {
            return;
        }
    
        const attributesContainer = modal.querySelector(
            '.cwc-quick-view-attributes'
        );
    
        const quantity = modal.querySelector(
            '.cwc-quick-view-quantity'
        );

        const quantityInput = modal.querySelector(
            '.cwc-quantity-input'
        );
        
        const quantityDecrease = modal.querySelector(
            '.cwc-quantity-decrease'
        );
        
        const quantityIncrease = modal.querySelector(
            '.cwc-quantity-increase'
        );
        
        const availableStockValue = modal.querySelector(
            '.cwc-available-stock-value'
        );
    
        const addToCartButton = modal.querySelector(
            '.cwc-quick-view-add-to-cart'
        );
    
        if (!addToCartButton) {
            return;
        }
    
        addToCartButton.addEventListener('click', async function () {
            const productId = Number(addToCartButton.dataset.productId);
    
            if (!productId || typeof cwcCart === 'undefined') {
                return;
            }
    
            // Keep the existing Add to Cart logic below.
        
            const formData = new FormData();
        
            formData.append('action', 'cwc_add_to_cart');
            formData.append('nonce', cwcCart.nonce);
            formData.append('product_id', productId);
            formData.append('quantity', Number(quantityInput.value));
            formData.append('variation_id', selectedVariationId);
        
            addToCartButton.disabled = true;
        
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
                addToCartButton.disabled = false;
            }
        });

        let selectedVariationId = 0;

        let availableStock = null;

        function updateQuantity(stockQuantity) {
            const stock = Number(stockQuantity);

            availableStock = (
                stockQuantity !== '' &&
                stockQuantity !== null &&
                Number.isFinite(stock) &&
                stock >= 0
            ) ? stock : null;

            availableStockValue.textContent =
                availableStock !== null ? String(availableStock) : '—';

            if (availableStock !== null) {
                quantityInput.max = availableStock;
            } else {
                quantityInput.removeAttribute('max');
            }

            quantityInput.value = '1';
        }

        quantityDecrease.addEventListener('click', function () {
            const currentQuantity = Number(quantityInput.value) || 1;
        
            quantityInput.value = String(
                Math.max(1, currentQuantity - 1)
            );
        });
        
        quantityIncrease.addEventListener('click', function () {
            const currentQuantity = Number(quantityInput.value) || 1;
        
            const nextQuantity = currentQuantity + 1;
        
            if (
                availableStock !== null &&
                nextQuantity > availableStock
            ) {
                return;
            }
        
            quantityInput.value = String(nextQuantity);
        });
        
        quantityInput.addEventListener('change', function () {
            let selectedQuantity = parseInt(quantityInput.value, 10);
        
            if (!Number.isFinite(selectedQuantity) || selectedQuantity < 1) {
                selectedQuantity = 1;
            }
        
            if (availableStock !== null) {
                selectedQuantity = Math.min(
                    selectedQuantity,
                    availableStock
                );
            }
        
            quantityInput.value = String(selectedQuantity);
        });

        const overlay = modal.querySelector('.cwc-quick-view-overlay');
        const closeButton = modal.querySelector('.cwc-quick-view-close');

        const mainImage = modal.querySelector('.cwc-quick-view-main-image');
        const title = modal.querySelector('.cwc-quick-view-title');
        const price = modal.querySelector('.cwc-quick-view-price');
        const description = modal.querySelector('.cwc-quick-view-description');
        const sku = modal.querySelector('.cwc-quick-view-sku');
        const stock = modal.querySelector('.cwc-quick-view-stock');
        const variationsContainer = modal.querySelector(
            '.cwc-quick-view-variations'
        );

        let previousActiveElement = null;

        /**
         * Open the modal.
         */
        function openModal() {
            previousActiveElement = document.activeElement;

            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';

            closeButton.focus();
        }

        /**
         * Close the modal.
         */
        function closeModal() {
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';

            if (previousActiveElement) {
                previousActiveElement.focus();
            }
        }

        /**
         * Display a product or variation price.
         */
        function renderPrice(container, regularPrice, salePrice, currentPrice) {
            container.replaceChildren();
        
            const regular = Number(regularPrice);
            const sale = Number(salePrice);
        
            const hasDiscount =
                salePrice !== '' &&
                salePrice !== null &&
                Number.isFinite(regular) &&
                Number.isFinite(sale) &&
                regular > sale &&
                sale > 0;
        
            if (hasDiscount) {
                const discountPercent = Math.round(
                    ((regular - sale) / regular) * 100
                );
        
                const oldPrice = document.createElement('del');
                oldPrice.textContent = regularPrice;
        
                const newPrice = document.createElement('ins');
                newPrice.textContent = salePrice;
        
                const discountBadge = document.createElement('span');
                discountBadge.className = 'cwc-quick-view-discount';
                discountBadge.textContent = discountPercent + '% OFF';
        
                container.append(oldPrice, newPrice, discountBadge);
        
                return;
            }
        
            const displayedPrice = currentPrice || regularPrice;
            container.textContent = displayedPrice ? String(displayedPrice) : '';
        }

        function renderAttributes(attributes) {
            attributesContainer.replaceChildren();
        
            if (!Array.isArray(attributes) || attributes.length === 0) {
                return;
            }
        
            attributes.forEach(function (attribute) {
                const values = Array.isArray(attribute.options)
                    ? attribute.options
                    : (attribute.value ? [attribute.value] : []);
        
                if (values.length === 0) {
                    return;
                }
        
                const item = document.createElement('div');
                item.className = 'cwc-quick-view-attribute';
        
                const label = document.createElement('strong');
                label.className = 'cwc-quick-view-attribute-label';
                label.textContent = attribute.name + ':';
        
                const value = document.createElement('span');
                value.className = 'cwc-quick-view-attribute-value';
                value.textContent = values.join(', ');
        
                item.append(label, value);
                attributesContainer.appendChild(item);
            });
        }
        renderAttributes([]);

        /**
         * Update the main product image.
         */
        function updateMainImage(imageUrl, imageAlt) {
            if (!imageUrl) {
                mainImage.removeAttribute('src');
                mainImage.alt = '';
                mainImage.hidden = true;
                return;
            }

            mainImage.src = imageUrl;
            mainImage.alt = imageAlt || '';
            mainImage.hidden = false;
        }

        /**
         * Display product information.
         */
        function renderProduct(product) {
            title.textContent = product.title || '';

            description.textContent = product.description
                ? product.description.replace(/<[^>]*>/g, ' ').trim()
                : '';

            sku.textContent = product.sku
                ? 'SKU: ' + product.sku
                : '';

            renderStock(stock, product.stock_status);

            updateQuantity(product.stock_quantity);

            renderPrice(
                price,
                product.regular_price,
                product.sale_price,
                product.current_price
            );

            updateMainImage(product.image_url, product.title);
        }

        /**
         * Display variation thumbnails.
         */
        function renderVariations(variations, product) {
            variationsContainer.replaceChildren();
        
            // Main product button.
            const mainProductButton = document.createElement('button');
            mainProductButton.type = 'button';
            mainProductButton.className =
                'cwc-quick-view-main-product is-active';
        
            mainProductButton.setAttribute(
                'aria-label',
                'Main product'
            );
        
            const mainProductImage = document.createElement('img');
            mainProductImage.src = product.image_url || '';
            mainProductImage.alt = product.title || '';
        
            mainProductButton.appendChild(mainProductImage);
        
            mainProductButton.addEventListener('click', function () {
                selectedVariationId = 0;

                variationsContainer
                    .querySelectorAll('button')
                    .forEach(item => item.classList.remove('is-active'));
        
                mainProductButton.classList.add('is-active');
        
                // Restore main product information and attributes.
                renderProduct(product);
                renderAttributes(product.attributes || []);
            });
        
            variationsContainer.appendChild(mainProductButton);
        
            if (!Array.isArray(variations) || variations.length === 0) {
                return;
            }
        
            variations.forEach(function (variation, index) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'cwc-quick-view-variation';
        
                button.setAttribute(
                    'aria-label',
                    'Variation ' + (index + 1)
                );
        
                const image = document.createElement('img');
                image.src = variation.image_url || product.image_url || '';
                image.alt = 'Variation ' + (index + 1);
        
                button.appendChild(image);
        
                button.addEventListener('click', function () {
                    selectedVariationId = Number(variation.id);

                    variationsContainer
                        .querySelectorAll('button')
                        .forEach(item => item.classList.remove('is-active'));
        
                        button.classList.add('is-active');

                        updateMainImage(
                            variation.image_url || product.image_url,
                            product.title
                        ); 

                    renderPrice(
                        price,
                        variation.regular_price,
                        variation.sale_price,
                        variation.sale_price || variation.regular_price
                    );
        
                    sku.textContent = variation.sku
                        ? 'SKU: ' + variation.sku
                        : '';
        
                    renderStock(stock, variation.stock_status);
        
                    updateQuantity(variation.stock_quantity);
                });
        
                variationsContainer.appendChild(button);
            });
        }

        /**
         * Load product data through WordPress AJAX.
         */
        async function loadProduct(productId) {

            selectedVariationId = 0;
            addToCartButton.dataset.productId = productId;
            const formData = new FormData();

            formData.append('action', 'cwc_get_product_quick_view');
            formData.append('product_id', productId);
            formData.append('nonce', cwcQuickView.nonce);

            try {
                const response = await fetch(cwcQuickView.ajaxUrl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                });

                if (!response.ok) {
                    throw new Error('Request failed: ' + response.status);
                }

                const result = await response.json();

                if (!result.success) {
                    throw new Error(
                        result.data?.message || 'Unable to load product.'
                    );
                }

                const product = result.data.product;
                const variations = result.data.variations || [];

                renderProduct(product);
                renderVariations(variations, product);
                
                renderAttributes(product.attributes || []);
                
                openModal();

            } catch (error) {
                console.error('Quick View error:', error);
                alert('Unable to load product. Please try again.');
            }
        }

        /**
         * Product card click.
         */
document.addEventListener('click', function (event) {
            const productButton = event.target.closest(
                '.cwc-product-quick-view'
            );

            if (!productButton) {
                return;
            }

            const productCard = productButton.closest('.cwc-product-card');

            if (!productCard) {
                return;
            }

            const productId = productCard.dataset.productId;

            if (!productId) {
                return;
            }

            loadProduct(productId);
        });

        closeButton.addEventListener('click', closeModal);
        overlay.addEventListener('click', closeModal);

        document.addEventListener('keydown', function (event) {
            if (
                event.key === 'Escape' &&
                modal.getAttribute('aria-hidden') === 'false'
            ) {
                closeModal();
            }
        });
    });

    function renderStock(container, status) {
        container.classList.remove(
            'cwc-stock-instock',
            'cwc-stock-outofstock',
            'cwc-stock-onbackorder'
        );
    
        const stockLabels = {
            instock: 'In stock',
            outofstock: 'Out of stock',
            onbackorder: 'On backorder'
        };
    
        if (!stockLabels[status]) {
            container.textContent = '';
            return;
        }
    
        container.textContent = stockLabels[status];
        container.classList.add('cwc-stock-' + status);
    }
    })();

    // Toggle shipping address form.
document.addEventListener('click', function (event) {
    const toggle = event.target.closest('.cwc-shipping-toggle');

    if (!toggle) {
        return;
    }

    const fields = document.getElementById('cwc-shipping-fields');

    if (!fields) {
        return;
    }

    const isExpanded = toggle.getAttribute('aria-expanded') === 'true';

    document.querySelector('#ship-to-different-address').value =
    isExpanded ? '1' : '0'; 

    toggle.setAttribute('aria-expanded', String(!isExpanded));
    fields.hidden = isExpanded;
});