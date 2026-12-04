<?php
/**
 * Product catalog view.
 *
 * @package Custom_WooCommerce
 */

defined('ABSPATH') || exit;

$product_query = new WP_Query([
    'post_type'      => 'cwc_product',
    'post_status'    => 'publish',
    'posts_per_page' => 12,
    'paged'          => max(1, get_query_var('paged')),
]);
?>

<div class="cwc-shop-container">


<?php
$cart_pages = get_posts([
    'post_type'      => 'page',
    'post_status'    => 'publish',
    'posts_per_page' => 1,
    'meta_key'       => '_wp_page_template',
    'meta_value'     => 'cwc-cart.php',
]);

$cart_url = !empty($cart_pages)
    ? get_permalink($cart_pages[0]->ID)
    : '';
?>

<header class="cwc-shop-header">

    <div class="cwc-shop-header-content">
        <div class="cwc-shop-heading">
            <h1 class="cwc-shop-title">
                <?php esc_html_e('Our Products', 'custom-woocommerce'); ?>
            </h1>

            <p class="cwc-shop-description">
                <?php esc_html_e('Explore our products.', 'custom-woocommerce'); ?>
            </p>
        </div>

        <?php if ($cart_url) : ?>
            <a
                href="<?php echo esc_url($cart_url); ?>"
                class="cwc-shop-cart-button"
                aria-label="<?php esc_attr_e('Go to cart', 'custom-woocommerce'); ?>"
            >
                <svg
                    class="cwc-shop-cart-icon"
                    xmlns="http://www.w3.org/2000/svg"
                    width="22"
                    height="22"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <circle cx="9" cy="21" r="1"/>
                    <circle cx="20" cy="21" r="1"/>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                </svg>

                <span>
                    <?php esc_html_e('Go to cart', 'custom-woocommerce'); ?>
                </span>

                <span class="cwc-shop-cart-arrow" aria-hidden="true">
                    →
                </span>
            </a>
        <?php endif; ?>

    </div>

</header>


    <?php if ($product_query->have_posts()) : ?>

        <div class="cwc-products-grid">

            <?php while ($product_query->have_posts()) : ?>

                <?php
                $product_query->the_post();

                $product_id = get_the_ID();

                $regular_price = get_post_meta(
                    $product_id,
                    '_cwc_regular_price',
                    true
                );

                $current_price = get_post_meta(
                    $product_id,
                    '_cwc_price',
                    true
                );

                if ($current_price === '') {
                    $current_price = $regular_price;
                }

                $stock_status = get_post_meta(
                    $product_id,
                    '_cwc_stock_status',
                    true
                );
                ?>

                                
                    <article
                        class="cwc-product-card"
                        data-product-id="<?php echo esc_attr($product_id); ?>"
                    >

                        <button
                            type="button"
                            class="cwc-product-quick-view"
                            aria-label="<?php echo esc_attr(sprintf(
                                __('View %s', 'custom-woocommerce'),
                                get_the_title()
                            )); ?>"
                        >

                            <span class="cwc-product-image">
                                <?php if (has_post_thumbnail()) : ?>

                                    <?php
                                    the_post_thumbnail(
                                        'medium_large',
                                        ['class' => 'cwc-product-thumbnail']
                                    );
                                    ?>

                                <?php else : ?>

                                    <span class="cwc-product-placeholder">
                                        <?php esc_html_e('No image', 'custom-woocommerce'); ?>
                                    </span>

                                <?php endif; ?>
                            </span>

                            <span class="cwc-product-content">

                                <span class="cwc-product-name">
                                    <?php the_title(); ?>
                                </span>

                                <span class="cwc-product-price">

                                    <?php if (
                                        $regular_price !== '' &&
                                        $current_price !== '' &&
                                        (float) $current_price < (float) $regular_price
                                    ) : ?>

                                        <del>
                                            <?php echo esc_html(number_format_i18n((float) $regular_price, 2)); ?>
                                        </del>

                                        <ins>
                                            <?php echo esc_html(number_format_i18n((float) $current_price, 2)); ?>
                                        </ins>

                                    <?php elseif ($current_price !== '') : ?>

                                        <span>
                                            <?php echo esc_html(number_format_i18n((float) $current_price, 2)); ?>
                                        </span>

                                    <?php endif; ?>

                                </span>

                                <?php
                                    $stock_labels = [
                                        'instock'     => __('In stock', 'custom-woocommerce'),
                                        'outofstock'  => __('Out of stock', 'custom-woocommerce'),
                                        'onbackorder' => __('On backorder', 'custom-woocommerce'),
                                    ];

                                    if (isset($stock_labels[$stock_status])) :
                                    ?>
                                        <span class="cwc-product-stock cwc-stock-<?php echo esc_attr($stock_status); ?>">
                                            <?php echo esc_html($stock_labels[$stock_status]); ?>
                                        </span>
                                    <?php endif; ?>

                            </span>
                            </button>

                                <?php
                                $product_type = get_post_meta(
                                    $product_id,
                                    '_cwc_product_type',
                                    true
                                );

                                if ($product_type === '') {
                                    $product_type = 'simple';
                                }
                                ?>

                                <?php if ($stock_status === 'outofstock') : ?>

                                    <button
                                        type="button"
                                        class="cwc-add-to-cart"
                                        disabled
                                    >
                                        <?php esc_html_e('Out of stock', 'custom-woocommerce'); ?>
                                    </button>

                                <?php endif; ?>

                                </article>


            <?php endwhile; ?>
        
        </div>

            <!-- Product Quick View Modal -->
            <div
                id="cwc-product-quick-view"
                class="cwc-quick-view"
                aria-hidden="true"
                hidden
            >
                <div class="cwc-quick-view-overlay"></div>

                <div
                    class="cwc-quick-view-dialog"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="cwc-quick-view-title"
                >

                    <button
                        type="button"
                        class="cwc-quick-view-close"
                        aria-label="<?php esc_attr_e('Close', 'custom-woocommerce'); ?>"
                    >
                        &times;
                    </button>

                    <!-- Main Product Content -->
                    <div class="cwc-quick-view-main">

                        <!-- Left: Product Image -->
                        <div class="cwc-quick-view-gallery">
                        <img
                            class="cwc-quick-view-main-image"
                            data-role="main-image"
                            src=""
                            alt=""
                            hidden
                        >
                        </div>

                        <!-- Right: Product Details -->
                        <div class="cwc-quick-view-details">

                            <h2
                                id="cwc-quick-view-title"
                                class="cwc-quick-view-title"
                                data-role="product-title"
                            ></h2>

                            <div
                                class="cwc-quick-view-price"
                                data-role="product-price"
                            ></div>

                            <div
                                class="cwc-quick-view-description"
                                data-role="product-description"
                            ></div>

                            <div
                                class="cwc-quick-view-sku"
                                data-role="product-sku"
                            ></div>

                            <div
                                class="cwc-quick-view-stock"
                                data-role="product-stock"
                            ></div>

                            <div
                                class="cwc-quick-view-quantity"
                                data-role="product-quantity"
                            >
                                <div class="cwc-available-stock">
                                    Available quantity:
                                    <span class="cwc-available-stock-value">0</span>
                                </div>

                                <div class="cwc-quantity-selector">
                                    <button
                                        type="button"
                                        class="cwc-quantity-decrease"
                                        aria-label="Decrease quantity"
                                    >
                                        &minus;
                                    </button>

                                    <input
                                        type="number"
                                        class="cwc-quantity-input"
                                        value="1"
                                        min="1"
                                        step="1"
                                        aria-label="Product quantity"
                                    >

                                    <button
                                        type="button"
                                        class="cwc-quantity-increase"
                                        aria-label="Increase quantity"
                                    >
                                        &plus;
                                    </button>
                                </div>
                            </div>

                            <div
                                class="cwc-quick-view-attributes"
                                data-role="product-attributes"
                            ></div>

                        </div>

                    </div>

                    <!-- Product Variations -->
                    <div class="cwc-quick-view-variations-section">

                        <h3 class="cwc-quick-view-variations-title">
                            <?php esc_html_e('Available Variations', 'custom-woocommerce'); ?>
                        </h3>

                        <div
                            class="cwc-quick-view-variations"
                            data-role="product-variations"
                        ></div>

                        </div>

                        <div class="cwc-quick-view-cart-actions">

                        <button
                            type="button"
                            class="cwc-quick-view-add-to-cart"
                            data-product-id=""
                        >
                            <span class="cwc-quick-view-cart-button-text">
                                <?php esc_html_e('Add to cart', 'custom-woocommerce'); ?>
                            </span>
                            <span class="cwc-quick-view-cart-button-icon" aria-hidden="true">
                                →
                            </span>
                        </button>

                    </div>

                </div>
            </div>

            <?php
            wp_reset_postdata();
            ?>

    <?php else : ?>

        <p class="cwc-no-products">
            <?php esc_html_e('No products found.', 'custom-woocommerce'); ?>
        </p>

    <?php endif; ?>

</div>
