<?php

namespace CustomWooCommerce\Products;

use CustomWooCommerce\Attributes\AttributeRepository;

defined('ABSPATH') || exit;

class ProductAttribute
{
    private AttributeRepository $repository;

    public function __construct()
    {
        $this->repository = new AttributeRepository();
    }

    /**
     * Sanitize product attributes.
     */
    public function sanitize_attributes($attributes): array
    {
        if (!is_array($attributes)) {
            return [];
        }

        $sanitized = [];

        foreach ($attributes as $attribute) {
            if (!is_array($attribute)) {
                continue;
            }

            $attribute_id = absint($attribute['attribute_id'] ?? 0);

            if (!$attribute_id) {
                continue;
            }

            $global_attributes = $this->repository->get_attributes();

            $exists = false;

            foreach ($global_attributes as $global_attribute) {
                if ((int) $global_attribute['attribute_id'] === $attribute_id) {
                    $exists = true;
                    break;
                }
            }

            if (!$exists) {
                continue;
            }

            $available_terms = $this->repository->get_terms($attribute_id);

            $available_term_ids = array_map(
                'intval',
                array_column($available_terms, 'term_id')
            );

            $selected_term_ids = isset($attribute['options'])
                && is_array($attribute['options'])
                    ? array_map('absint', $attribute['options'])
                    : [];

            $selected_term_ids = array_values(
                array_intersect(
                    $selected_term_ids,
                    $available_term_ids
                )
            );

            if (empty($selected_term_ids)) {
                continue;
            }

            $sanitized[] = [
                'attribute_id' => $attribute_id,
                'options'      => $selected_term_ids,
                'visible'      => !empty($attribute['visible']),
                'variation'    => !empty($attribute['variation']),
            ];
        }

        return $sanitized;
    }

   
    /**
     * Save product attributes.
     */
    public function save_attributes(
        int $product_id,
        array $attributes,
        string $product_type = ''
    ): bool {
        if (get_post_type($product_id) !== 'cwc_product') {
            return false;
        }

        if ($product_type === '') {
            $product_type = get_post_meta(
                $product_id,
                '_cwc_product_type',
                true
            );
        }

        if (!in_array($product_type, ['simple', 'variable'], true)) {
            return false;
        }

        $sanitized = $this->sanitize_attributes($attributes);

        update_post_meta(
            $product_id,
            $this->get_attributes_meta_key($product_type),
            $sanitized
        );

        return true;
    }

    /**
     * Get product attributes.
     */
    public function get_attributes(
        int $product_id,
        ?string $product_type = null
    ): array {
        if (get_post_type($product_id) !== 'cwc_product') {
            return [];
        }

        if ($product_type === null) {
            $product_type = get_post_meta(
                $product_id,
                '_cwc_product_type',
                true
            );
        }

        if (!in_array($product_type, ['simple', 'variable'], true)) {
            return [];
        }

        $meta_key = $this->get_attributes_meta_key($product_type);

        $attributes = get_post_meta(
            $product_id,
            $meta_key,
            true
        );

     // Migrate legacy attributes only once to the current product type.
    if (!metadata_exists('post', $product_id, $meta_key)) {
        $legacy_attributes = get_post_meta(
            $product_id,
            '_cwc_product_attributes',
            true
        );

        if (is_array($legacy_attributes)) {
            update_post_meta(
                $product_id,
                $meta_key,
                $legacy_attributes
            );

            $attributes = $legacy_attributes;
        } else {
            $attributes = [];
        }
    }

        if (!is_array($attributes)) {
            return [];
        }

        foreach ($attributes as &$attribute) {
            $global_attribute = $this->get_global_attribute(
                (int) ($attribute['attribute_id'] ?? 0)
            );

            if (!$global_attribute) {
                continue;
            }

            $terms = $this->repository->get_terms(
                (int) $attribute['attribute_id']
            );

            $selected_ids = array_map(
                'intval',
                $attribute['options'] ?? []
            );

            $attribute['name'] = $global_attribute['attribute_label'];

            $attribute['options'] = array_values(
                array_filter(
                    $terms,
                    static fn($term) => in_array(
                        (int) $term['term_id'],
                        $selected_ids,
                        true
                    )
                )
            );
        }

        unset($attribute);

        return $attributes;
    }

    /**
     * Get the correct meta key for the product type.
     */
    private function get_attributes_meta_key(string $product_type): string
    {
        return $product_type === 'variable'
            ? '_cwc_variable_product_attributes'
            : '_cwc_simple_product_attributes';
    }


        /**
         * Get one global attribute.
         */
        private function get_global_attribute(int $attribute_id): ?array
        {
            foreach ($this->repository->get_attributes() as $attribute) {
                if ((int) $attribute['attribute_id'] === $attribute_id) {
                    return $attribute;
                }
            }

            return null;
        }
    }
