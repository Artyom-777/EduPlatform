<?php
/**
 * Custom WooCommerce Product Catalog Page.
 *
 * @package Custom_WooCommerce
 */

defined('ABSPATH') || exit;

get_header();

?>

<main id="cwc-product-catalog" class="cwc-product-archive">

    <?php
    require CWC_PLUGIN_DIR . 'views/archive-products.php';
    ?>

</main>

<?php
get_footer();
