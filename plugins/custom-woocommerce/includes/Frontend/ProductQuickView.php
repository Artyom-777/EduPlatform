<?php

namespace CustomWooCommerce\Frontend;

use CustomWooCommerce\Products\ProductVariation;
use CustomWooCommerce\Products\ProductAttribute;

defined('ABSPATH') || exit;

class ProductQuickView
{
    private ProductVariation $product_variation;
    private ProductAttribute $product_attribute;

    public function __construct()
    {
        $this->product_variation = new ProductVariation();
        $this->product_attribute = new ProductAttribute();

        add_action(
            'wp_ajax_cwc_get_product_quick_view',
            [$this, 'get_product_data']
        );

        add_action(
            'wp_ajax_nopriv_cwc_get_product_quick_view',
            [$this, 'get_product_data']
        );
    }

    /**
     * Return product data for Quick View.
     */
    public function get_product_data(): void
    {
        check_ajax_referer('cwc_quick_view', 'nonce');

        $product_id = isset($_POST['product_id'])
            ? absint($_POST['product_id'])
            : 0;

        if (
            !$product_id ||
            get_post_type($product_id) !== 'cwc_product' ||
            get_post_status($product_id) !== 'publish'
        ) {
            wp_send_json_error([
                'message' => __('Product not found.', 'custom-woocommerce'),
            ], 404);
        }

        $product = get_post($product_id);

        $regular_price = get_post_meta(
            $product_id,
            '_cwc_regular_price',
            true
        );

        $sale_price = get_post_meta(
            $product_id,
            '_cwc_sale_price',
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

        $image_id = get_post_thumbnail_id($product_id);

        $image_url = $image_id
            ? wp_get_attachment_image_url($image_id, 'large')
            : '';

        $variations = $this->product_variation->get_product_variations(
            $product_id
        );

        $variation_data = [];

        $product_attribute = new ProductAttribute();
        $product_attributes = $product_attribute->get_attributes(
            $product_id
        );

        foreach ($variations as $variation) {
            $variation_image_id = (int) get_post_meta(
                $variation['id'],
                '_cwc_variation_image_id',
                true
            );

            $variation_image_url = $variation_image_id
                ? wp_get_attachment_image_url(
                    $variation_image_id,
                    'large'
                )
                : '';

            $variation['image_url'] = $variation_image_url ?: $image_url;

            $attribute_labels = [];

            foreach ($variation['attributes'] as $attribute_key => $term_id) {
                $attribute_id = (int) str_replace(
                    'attribute_',
                    '',
                    $attribute_key
                );

                foreach ($product_attributes as $attribute) {
                    if ((int) $attribute['attribute_id'] !== $attribute_id) {
                        continue;
                    }

                    foreach ($attribute['options'] as $term) {
                        if ((int) $term['term_id'] === (int) $term_id) {
                            $attribute_labels[] = [
                                'name'  => $attribute['name'],
                                'value' => $term['name'],
                            ];

                            break;
                        }
                    }

                    break;
                }
            }

            $variation['attribute_labels'] = $attribute_labels;

            $variation_data[] = $variation;
        }

        $product_attributes = $this->product_attribute->get_attributes(
            $product_id,
            'simple'
        );

        $visible_attributes = [];
        
        foreach ($product_attributes as $attribute) {
            if (empty($attribute['visible'])) {
                continue;
            }
        
            $visible_attributes[] = [
                'name' => $attribute['name'],
                'options' => array_values(
                    array_map(
                        static fn($term) => $term['name'],
                        $attribute['options']
                    )
                ),
            ];
        }

        wp_send_json_success([
            'product' => [
                'id'             => $product_id,
                'title'          => get_the_title($product_id),
                'description'    => apply_filters(
                    'the_content',
                    $product->post_content
                ),
                'sku'            => get_post_meta(
                    $product_id,
                    '_cwc_sku',
                    true
                ),
                'regular_price'  => $regular_price,
                'sale_price'     => $sale_price,
                'current_price'  => $current_price,
                'stock_status' => get_post_meta($product_id, '_cwc_stock_status', true),
                'stock_quantity' => get_post_meta($product_id, '_cwc_stock_quantity', true),
                'image_url' => $image_url,
                'attributes' => $visible_attributes,
                
            ],

            'variations' => $variation_data,
        ]);
    }
}