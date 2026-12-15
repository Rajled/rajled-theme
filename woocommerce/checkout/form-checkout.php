<?php
/**
 * Zamówienie – „Dostawa i płatność” (makiety „Checkout” i „CheckoutMobile”).
 *
 * Lewa kolumna: 1. Dane do wysyłki, 2. Sposób dostawy, 3. Płatność. Prawa: Twoje zamówienie (paczki, kwoty,
 * potwierdzenie podziału, regulamin, „Kupuję i płacę”). Wszystkie akcje WooCommerce zostają wywołane.
 *
 * @see woocommerce/templates/checkout/form-checkout.php 9.4.0
 * @var WC_Checkout $checkout
 */
defined( 'ABSPATH' ) || exit;

rl_part( 'checkout-steps', array( 'current' => 2 ) );

do_action( 'woocommerce_before_checkout_form', $checkout );

if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'Aby złożyć zamówienie, zaloguj się.', 'rajled' ) ) );
	return;
}

$rl_parcels = rl_cart_parcels();
$rl_n       = count( $rl_parcels );
?>
<form name="checkout" method="post" class="checkout woocommerce-checkout rl-co" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php esc_attr_e( 'Zamówienie', 'rajled' ); ?>">

	<div class="rl-co__main">
		<?php if ( $checkout->get_checkout_fields() ) : ?>
			<section class="rl-co__sec" aria-labelledby="rl-co-1">
				<h2 class="rl-co__title" id="rl-co-1"><?php esc_html_e( '1. Dane do wysyłki', 'rajled' ); ?></h2>
				<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>
				<div id="customer_details" class="rl-co__details">
					<div class="rl-co__billing"><?php do_action( 'woocommerce_checkout_billing' ); ?></div>
					<div class="rl-co__shipping-address"><?php do_action( 'woocommerce_checkout_shipping' ); ?></div>
				</div>
				<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>
			</section>
		<?php endif; ?>

		<section class="rl-co__sec" aria-labelledby="rl-co-2">
			<h2 class="rl-co__title" id="rl-co-2"><?php esc_html_e( '2. Sposób dostawy', 'rajled' ); ?></h2>
			<?php if ( $rl_n > 1 ) : ?>
				<p class="rl-co-note">
					<?php
					/* translators: 1: liczba paczek, 2: „paczek” */
					echo esc_html( sprintf( __( 'Wybrana metoda dotyczy wszystkich %1$d %2$s.', 'rajled' ), $rl_n, rl_plural( $rl_n, __( 'paczki', 'rajled' ), __( 'paczek', 'rajled' ), __( 'paczek', 'rajled' ) ) ) );
					?>
				</p>
			<?php endif; ?>
			<?php echo rl_checkout_shipping_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- szablon WooCommerce i akcje wtyczek ?>
		</section>

		<section class="rl-co__sec" aria-labelledby="rl-co-3" id="order_review">
			<h2 class="rl-co__title" id="rl-co-3"><?php esc_html_e( '3. Płatność', 'rajled' ); ?></h2>
			<?php woocommerce_checkout_payment(); ?>
		</section>
	</div>

	<aside class="rl-co__aside" aria-labelledby="order_review_heading">
		<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>
		<h2 class="rl-co__title" id="order_review_heading"><?php esc_html_e( 'Twoje zamówienie', 'rajled' ); ?></h2>
		<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>

		<?php if ( $rl_parcels ) : ?>
			<ol class="rl-co-parcels">
				<?php foreach ( $rl_parcels as $rl_p ) : ?>
					<li class="rl-co-parcels__item<?php echo $rl_p['slow'] ? ' is-slow' : ''; ?>">
						<span class="rl-co-parcels__head">
							<?php
							/* translators: %d: numer paczki */
							echo esc_html( sprintf( __( 'Paczka %d', 'rajled' ), $rl_p['no'] ) );
							?>
							<span><?php echo esc_html( $rl_p['label'] ); ?></span>
						</span>
						<span class="rl-co-parcels__items">
							<?php
							$rl_names = array();
							foreach ( $rl_p['items'] as $rl_it ) {
								$rl_ci = WC()->cart->get_cart_item( $rl_it['key'] );
								if ( $rl_ci ) {
									$rl_names[] = $rl_ci['data']->get_name() . ' × ' . $rl_it['qty'];
								}
							}
							echo esc_html( implode( ', ', $rl_names ) );
							?>
						</span>
					</li>
				<?php endforeach; ?>
			</ol>
			<p class="rl-co-parcels__edit"><a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Zmień w koszyku', 'rajled' ); ?></a></p>
		<?php endif; ?>

		<?php woocommerce_order_review(); ?>
		<?php do_action( 'woocommerce_checkout_order_review' ); ?>

		<?php if ( $rl_n > 1 ) : ?>
			<?php if ( rl_checkout_split_confirmed( $rl_parcels ) ) : ?>
				<p class="rl-co-split is-ok">
					<?php
					/* translators: %d: liczba paczek */
					echo esc_html( sprintf( __( '✓ Potwierdzono w koszyku: %d osobne paczki, różne terminy dostawy.', 'rajled' ), $rl_n ) );
					?>
				</p>
			<?php else : ?>
				<label class="rl-co-split">
					<input type="checkbox" name="rl_split_confirm" value="1" required>
					<span>
						<?php
						/* translators: %d: liczba paczek */
						echo esc_html( sprintf( __( 'Rozumiem, że zamówienie zostanie wysłane w %d osobnych paczkach, które mogą dotrzeć w różnych terminach.', 'rajled' ), $rl_n ) );
						?>
					</span>
				</label>
			<?php endif; ?>
		<?php endif; ?>

		<div class="form-row place-order rl-co-place">
			<noscript>
				<button type="submit" class="rl-btn rl-btn--outline" name="woocommerce_checkout_update_totals" value="1"><?php esc_html_e( 'Przelicz sumę', 'rajled' ); ?></button>
			</noscript>
			<?php wc_get_template( 'checkout/terms.php' ); ?>
			<?php do_action( 'woocommerce_review_order_before_submit' ); ?>
			<?php
			$rl_btn = apply_filters( 'woocommerce_order_button_text', __( 'Kupuję i płacę', 'rajled' ) );
			echo apply_filters( 'woocommerce_order_button_html', '<button type="submit" class="button alt rl-btn rl-co-place__btn" name="woocommerce_checkout_place_order" id="place_order" value="' . esc_attr( $rl_btn ) . '" data-value="' . esc_attr( $rl_btn ) . '">' . esc_html( $rl_btn ) . '</button>' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?>
			<?php do_action( 'woocommerce_review_order_after_submit' ); ?>
			<?php wp_nonce_field( 'woocommerce-process_checkout', 'woocommerce-process-checkout-nonce' ); ?>
		</div>

		<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
	</aside>

	<div class="rl-cartbar rl-co-bar" data-rl-cobar>
		<span class="rl-cartbar__total"><span><?php esc_html_e( 'Do zapłaty', 'rajled' ); ?></span><strong data-rl-cobar-total></strong></span>
		<button type="button" class="rl-btn rl-cartbar__btn" data-rl-cobar-btn><?php echo esc_html( $rl_btn ); ?></button>
	</div>
</form>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
