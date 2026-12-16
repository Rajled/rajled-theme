<?php
/**
 * Adresy: dane do faktury / rozliczenia i adres dostawy jako karty.
 *
 * @see woocommerce/templates/myaccount/my-address.php (9.3)
 */
defined( 'ABSPATH' ) || exit;

$customer_id = get_current_user_id();
$rl_ship     = ! wc_ship_to_billing_address_only() && wc_shipping_enabled();
$rl_types    = $rl_ship
	? array( 'billing' => __( 'Dane do faktury i rozliczenia', 'rajled' ), 'shipping' => __( 'Adres dostawy', 'rajled' ) )
	: array( 'billing' => __( 'Dane do faktury i rozliczenia', 'rajled' ) );
$get_addresses = apply_filters( 'woocommerce_my_account_get_addresses', $rl_types, $customer_id ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName -- nazwa jak w WooCommerce
?>
<h2 class="rl-acc__h2"><?php esc_html_e( 'Adresy i faktura', 'rajled' ); ?></h2>
<p class="rl-acc__lead"><?php echo esc_html( apply_filters( 'woocommerce_my_account_my_address_description', __( 'Te dane podpowiemy przy kolejnym zamówieniu – zmienisz je też w trakcie zakupów.', 'rajled' ) ) ); ?></p>

<div class="rl-acc-addresses woocommerce-Addresses">
	<?php foreach ( $get_addresses as $rl_name => $rl_title ) : ?>
		<?php $rl_address = wc_get_account_formatted_address( $rl_name ); ?>
		<section class="rl-acc-card woocommerce-Address">
			<div class="rl-acc-card__top">
				<h3 class="rl-acc-card__h"><?php echo esc_html( $rl_title ); ?></h3>
				<a class="rl-btn rl-btn--outline rl-btn--sm" href="<?php echo esc_url( wc_get_endpoint_url( 'edit-address', $rl_name ) ); ?>">
					<?php echo esc_html( $rl_address ? __( 'Zmień', 'rajled' ) : __( 'Dodaj', 'rajled' ) ); ?>
					<span class="screen-reader-text"><?php echo esc_html( $rl_title ); ?></span>
				</a>
			</div>
			<address>
				<?php
				echo $rl_address ? wp_kses_post( $rl_address ) : esc_html__( 'Nie masz jeszcze zapisanych danych.', 'rajled' );
				$rl_nip = 'billing' === $rl_name ? (string) get_user_meta( $customer_id, 'billing_nip', true ) : '';
				if ( $rl_nip && $rl_address && false === strpos( wp_strip_all_tags( $rl_address ), $rl_nip ) ) {
					/* translators: %s: NIP */
					echo '<br>' . esc_html( sprintf( __( 'NIP: %s', 'rajled' ), $rl_nip ) );
				}
				do_action( 'woocommerce_my_account_after_my_address', $rl_name );
				?>
			</address>
		</section>
	<?php endforeach; ?>
</div>
