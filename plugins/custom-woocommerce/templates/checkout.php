<?php

defined('ABSPATH') || exit;

get_header();

?>

<div class="cwc-checkout-page">
    <div class="cwc-checkout-container">

        <h1 class="cwc-checkout-title">
            <?php esc_html_e('Checkout', 'custom-woocommerce'); ?>
        </h1>

        <form
            class="cwc-checkout-form"
            id="cwc-checkout-form"
            method="post"
        >
        
        <input
            type="hidden"
            name="ship_to_different_address"
            id="ship-to-different-address"
            value="0"
        >

            <div class="cwc-checkout-content">

                <!-- Billing and Shipping -->
                <div class="cwc-checkout-form-wrapper">

                    <!-- Billing Details -->
                    <section class="cwc-checkout-section cwc-billing-section">

                        <h2>
                            <?php esc_html_e('Billing Details', 'custom-woocommerce'); ?>
                        </h2>

                        <div class="cwc-form-row">

                            <div class="cwc-form-group">
                                <label for="billing-first-name">
                                    <?php esc_html_e('First Name', 'custom-woocommerce'); ?>
                                </label>

                                <input
                                    type="text"
                                    id="billing-first-name"
                                    name="billing_first_name"
                                    autocomplete="given-name"
                                    required
                                >
                            </div>

                            <div class="cwc-form-group">
                                <label for="billing-last-name">
                                    <?php esc_html_e('Last Name', 'custom-woocommerce'); ?>
                                </label>

                                <input
                                    type="text"
                                    id="billing-last-name"
                                    name="billing_last_name"
                                    autocomplete="family-name"
                                    required
                                >
                            </div>

                        </div>

                        <div class="cwc-form-group">
                            <label for="billing-company">
                                <?php esc_html_e('Company Name (Optional)', 'custom-woocommerce'); ?>
                            </label>

                            <input
                                type="text"
                                id="billing-company"
                                name="billing_company"
                                autocomplete="organization"
                            >
                        </div>

                        <div class="cwc-form-group">
                            <label for="billing-country">
                                <?php esc_html_e('Country / Region', 'custom-woocommerce'); ?>
                            </label>

                            <select
                                id="billing-country"
                                name="billing_country"
                                autocomplete="country"
                                required
                            >
                                <option value="">
                                    <?php esc_html_e('Select a country', 'custom-woocommerce'); ?>
                                </option>

                                <option value="AM">
                                    <?php esc_html_e('Armenia', 'custom-woocommerce'); ?>
                                </option>
                            </select>
                        </div>

                        <div class="cwc-form-group">
                            <label for="billing-address">
                                <?php esc_html_e('Street Address', 'custom-woocommerce'); ?>
                            </label>

                            <input
                                type="text"
                                id="billing-address"
                                name="billing_address"
                                placeholder="<?php esc_attr_e('House number and street name', 'custom-woocommerce'); ?>"
                                autocomplete="address-line1"
                                required
                            >
                        </div>

                        <div class="cwc-form-group">
                            <label for="billing-city">
                                <?php esc_html_e('Town / City', 'custom-woocommerce'); ?>
                            </label>

                            <input
                                type="text"
                                id="billing-city"
                                name="billing_city"
                                autocomplete="address-level2"
                                required
                            >
                        </div>

                        <div class="cwc-form-row">

                            <div class="cwc-form-group">
                                <label for="billing-state">
                                    <?php esc_html_e('State / Province', 'custom-woocommerce'); ?>
                                </label>

                                <input
                                    type="text"
                                    id="billing-state"
                                    name="billing_state"
                                    autocomplete="address-level1"
                                >
                            </div>

                            <div class="cwc-form-group">
                                <label for="billing-postcode">
                                    <?php esc_html_e('Postcode / ZIP', 'custom-woocommerce'); ?>
                                </label>

                                <input
                                    type="text"
                                    id="billing-postcode"
                                    name="billing_postcode"
                                    autocomplete="postal-code"
                                >
                            </div>

                        </div>

                        <div class="cwc-form-group">
                            <label for="billing-phone">
                                <?php esc_html_e('Phone', 'custom-woocommerce'); ?>
                            </label>

                            <input
                                type="tel"
                                id="billing-phone"
                                name="billing_phone"
                                autocomplete="tel"
                                required
                            >
                        </div>

                        <div class="cwc-form-group">
                            <label for="billing-email">
                                <?php esc_html_e('Email Address', 'custom-woocommerce'); ?>
                            </label>

                            <input
                                type="email"
                                id="billing-email"
                                name="billing_email"
                                autocomplete="email"
                                required
                            >
                        </div>

                    </section>

                    <!-- Shipping Details -->
                    <section class="cwc-checkout-section cwc-shipping-section">

                        <h2>
                            <?php esc_html_e('Shipping Details', 'custom-woocommerce'); ?>
                        </h2>

                        <button
                            type="button"
                            class="cwc-shipping-toggle"
                            aria-expanded="false"
                            aria-controls="cwc-shipping-fields"
                        >
                            <span>
                                <?php esc_html_e('Ship to a different address?', 'custom-woocommerce'); ?>
                            </span>

                            <span class="cwc-shipping-toggle-icon" aria-hidden="true">
                                +
                            </span>
                        </button>

                        <div
                            class="cwc-shipping-fields"
                            id="cwc-shipping-fields"
                            hidden
                        >

                            <div class="cwc-form-row">

                                <div class="cwc-form-group">
                                    <label for="shipping-first-name">
                                        <?php esc_html_e('First Name', 'custom-woocommerce'); ?>
                                    </label>

                                    <input
                                        type="text"
                                        id="shipping-first-name"
                                        name="shipping_first_name"
                                        autocomplete="shipping given-name"
                                    >
                                </div>

                                <div class="cwc-form-group">
                                    <label for="shipping-last-name">
                                        <?php esc_html_e('Last Name', 'custom-woocommerce'); ?>
                                    </label>

                                    <input
                                        type="text"
                                        id="shipping-last-name"
                                        name="shipping_last_name"
                                        autocomplete="shipping family-name"
                                    >
                                </div>

                            </div>

                            <div class="cwc-form-group">
                                <label for="shipping-address">
                                    <?php esc_html_e('Street Address', 'custom-woocommerce'); ?>
                                </label>

                                <input
                                    type="text"
                                    id="shipping-address"
                                    name="shipping_address"
                                    autocomplete="shipping address-line1"
                                >
                            </div>

                            <div class="cwc-form-group">
                                <label for="shipping-city">
                                    <?php esc_html_e('Town / City', 'custom-woocommerce'); ?>
                                </label>

                                <input
                                    type="text"
                                    id="shipping-city"
                                    name="shipping_city"
                                    autocomplete="shipping address-level2"
                                >
                            </div>

                            <div class="cwc-form-row">

                                <div class="cwc-form-group">
                                    <label for="shipping-state">
                                        <?php esc_html_e('State / Province', 'custom-woocommerce'); ?>
                                    </label>

                                    <input
                                        type="text"
                                        id="shipping-state"
                                        name="shipping_state"
                                        autocomplete="shipping address-level1"
                                    >
                                </div>

                                <div class="cwc-form-group">
                                    <label for="shipping-postcode">
                                        <?php esc_html_e('Postcode / ZIP', 'custom-woocommerce'); ?>
                                    </label>

                                    <input
                                        type="text"
                                        id="shipping-postcode"
                                        name="shipping_postcode"
                                        autocomplete="shipping postal-code"
                                    >
                                </div>

                            </div>

                            <div class="cwc-form-group">
                                <label for="shipping-country">
                                    <?php esc_html_e('Country / Region', 'custom-woocommerce'); ?>
                                </label>

                                <select
                                    id="shipping-country"
                                    name="shipping_country"
                                    autocomplete="shipping country"
                                >
                                    <option value="">
                                        <?php esc_html_e('Select a country', 'custom-woocommerce'); ?>
                                    </option>

                                    <option value="AM">
                                        <?php esc_html_e('Armenia', 'custom-woocommerce'); ?>
                                    </option>
                                </select>
                            </div>

                        </div>

                    </section>

                </div>

                <!-- Order Summary and Payment -->
                <aside class="cwc-checkout-summary">

                    <h2>
                        <?php esc_html_e('Your Order', 'custom-woocommerce'); ?>
                    </h2>

                    <div class="cwc-checkout-summary-content">
                        <?php esc_html_e('Order details will appear here.', 'custom-woocommerce'); ?>
                    </div>

                    <!-- Payment Details -->
                    <section class="cwc-checkout-section cwc-payment-section">

                        <h2>
                            <?php esc_html_e('Payment', 'custom-woocommerce'); ?>
                        </h2>

                        <div
                            id="cwc-payment-element"
                            class="cwc-payment-element"
                        ></div>

                        <div
                            id="cwc-payment-message"
                            class="cwc-payment-message"
                            role="alert"
                            aria-live="polite"
                        ></div>

                        <button
                            type="submit"
                            id="cwc-place-order"
                            class="cwc-place-order-button"
                            disabled
                        >
                            <?php esc_html_e('Pay Now', 'custom-woocommerce'); ?>
                        </button>

                    </section>

                </aside>

            </div><!-- .cwc-checkout-content -->

        </form>

    </div><!-- .cwc-checkout-container -->
</div><!-- .cwc-checkout-page -->

<?php get_footer(); ?>
