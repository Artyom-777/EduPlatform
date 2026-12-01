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

    <header class="cwc-shop-header">
        <h1 class="cwc-shop-title">
            <?php esc_html_e('Our Products', 'custom-woocommerce'); ?>
        </h1>

        <p class="cwc-shop-description">
            <?php esc_html_e('Explore our products.', 'custom-woocommerce'); ?>
        </p>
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

                                <?php elseif ($product_type === 'simple') : ?>

                                    <button
                                        type="button"
                                        class="cwc-add-to-cart"
                                        data-product-id="<?php echo esc_attr($product_id); ?>"
                                    >
                                        <?php esc_html_e('Add to cart', 'custom-woocommerce'); ?>
                                    </button>

                                <?php elseif ($product_type === 'variable') : ?>

                                    <a
                                        href="<?php echo esc_url(get_permalink($product_id)); ?>"
                                        class="cwc-select-options"
                                    >
                                        <?php esc_html_e('Select options', 'custom-woocommerce'); ?>
                                    </a>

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
                            ></div>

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

                        <button
                            type="button"
                            class="cwc-quick-view-add-to-cart"
                            data-product-id=""
                        >
                            <?php esc_html_e('Add to cart', 'custom-woocommerce'); ?>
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
