<?php

namespace CustomWooCommerce\Checkout;

defined('ABSPATH') || exit;

class CheckoutData
{
    /**
     * Validate and sanitize checkout customer data.
     *
     * @param array $data Raw checkout data.
     * @return array|\WP_Error
     */
    public function validate(array $data)
    {
        $billing_fields = [
            'first_name',
            'last_name',
            'company',
            'country',
            'address',
            'city',
            'state',
            'postcode',
            'phone',
            'email',
        ];

        $shipping_fields = [
            'first_name',
            'last_name',
            'address',
            'city',
            'state',
            'postcode',
            'country',
        ];

        $billing = [];

        foreach ($billing_fields as $field) {
            $key = 'billing_' . $field;
            $value = isset($data[$key])
                ? sanitize_text_field(wp_unslash($data[$key]))
                : '';

            $billing[$field] = $value;
        }

        $required_billing = [
            'first_name',
            'last_name',
            'country',
            'address',
            'city',
            'phone',
            'email',
        ];

        foreach ($required_billing as $field) {
            if ($billing[$field] === '') {
                return new \WP_Error(
                    'cwc_missing_billing_' . $field,
                    sprintf(
                        __('Billing %s is required.', 'custom-woocommerce'),
                        str_replace('_', ' ', $field)
                    )
                );
            }
        }

        if (!is_email($billing['email'])) {
            return new \WP_Error(
                'cwc_invalid_billing_email',
                __('Please enter a valid billing email address.', 'custom-woocommerce')
            );
        }

        if (!preg_match('/^[A-Z]{2}$/', strtoupper($billing['country']))) {
            return new \WP_Error(
                'cwc_invalid_billing_country',
                __('Invalid billing country.', 'custom-woocommerce')
            );
        }

        $billing['country'] = strtoupper($billing['country']);

        $ship_to_different_address =
            isset($data['ship_to_different_address']) &&
            sanitize_text_field(wp_unslash($data['ship_to_different_address'])) === '1';

        $shipping = [];

        if ($ship_to_different_address) {
            foreach ($shipping_fields as $field) {
                $key = 'shipping_' . $field;

                $shipping[$field] = isset($data[$key])
                    ? sanitize_text_field(wp_unslash($data[$key]))
                    : '';
            }

            $required_shipping = [
                'first_name',
                'last_name',
                'country',
                'address',
                'city',
            ];

            foreach ($required_shipping as $field) {
                if ($shipping[$field] === '') {
                    return new \WP_Error(
                        'cwc_missing_shipping_' . $field,
                        sprintf(
                            __('Shipping %s is required.', 'custom-woocommerce'),
                            str_replace('_', ' ', $field)
                        )
                    );
                }
            }

            if (!preg_match('/^[A-Z]{2}$/', strtoupper($shipping['country']))) {
                return new \WP_Error(
                    'cwc_invalid_shipping_country',
                    __('Invalid shipping country.', 'custom-woocommerce')
                );
            }

            $shipping['country'] = strtoupper($shipping['country']);
        } else {
            $shipping = [
                'first_name' => $billing['first_name'],
                'last_name'  => $billing['last_name'],
                'address'    => $billing['address'],
                'city'       => $billing['city'],
                'state'      => $billing['state'],
                'postcode'   => $billing['postcode'],
                'country'    => $billing['country'],
            ];
        }

        return [
            'billing'  => $billing,
            'shipping' => $shipping,
        ];
    }
}
