<?php
/**
 * Sekcja „Opinie” – slot product.reviews (domyślnie opinie WooCommerce; później Trusted Shops).
 *
 * @var array $args { product: WC_Product }
 */
defined( 'ABSPATH' ) || exit;

rl_section_open( 'opinie', __( 'Opinie', 'rajled' ), false );
rajled_slot( 'product.reviews', array( 'product' => $args['product'] ) );
rl_section_close();
