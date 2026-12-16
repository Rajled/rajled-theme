<?php
/**
 * Lista zamówień jako karty: numer, data, status, kwota, miniatury produktów, paczki, akcje WooCommerce.
 *
 * @see woocommerce/templates/myaccount/orders.php (9.5)
 * @var bool     $has_orders
 * @var stdClass $customer_orders
 * @var int      $current_page
 */
defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_account_orders', $has_orders );
?>
<h2 class="rl-acc__h2"><?php esc_html_e( 'Zamówienia', 'rajled' ); ?></h2>

<?php if ( $has_orders ) : ?>
	<ul class="rl-acc-orders">
		<?php foreach ( $customer_orders->orders as $rl_customer_order ) : ?>
			<?php
			$rl_order = wc_get_order( $rl_customer_order );
			if ( ! $rl_order ) {
				continue;
			}
			$rl_state   = rl_order_state( $rl_order );
			$rl_count   = $rl_order->get_item_count() - $rl_order->get_item_count_refunded();
			$rl_parcels = (int) $rl_order->get_meta( '_rl_parcels_count' );
			$rl_thumbs  = array();
			foreach ( $rl_order->get_items() as $rl_item ) {
				$rl_product = $rl_item instanceof WC_Order_Item_Product ? $rl_item->get_product() : null;
				if ( $rl_product && count( $rl_thumbs ) < 4 ) {
					$rl_thumbs[] = $rl_product->get_image( 'woocommerce_gallery_thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) );
				}
			}
			?>
			<li class="rl-acc-order rl-acc-order--<?php echo esc_attr( $rl_order->get_status() ); ?>">
				<div class="rl-acc-order__top">
					<h3 class="rl-acc-order__nr">
						<a href="<?php echo esc_url( $rl_order->get_view_order_url() ); ?>">
							<?php
							/* translators: %s: numer zamówienia */
							echo esc_html( sprintf( __( 'Zamówienie nr %s', 'rajled' ), $rl_order->get_order_number() ) );
							?>
						</a>
					</h3>
					<span class="rl-acc-status rl-acc-status--<?php echo esc_attr( $rl_state['tone'] ); ?>"><?php echo esc_html( $rl_state['label'] ); ?></span>
				</div>
				<p class="rl-acc-order__meta">
					<time datetime="<?php echo esc_attr( $rl_order->get_date_created()->date( 'c' ) ); ?>"><?php echo esc_html( wc_format_datetime( $rl_order->get_date_created() ) ); ?></time>
					· <?php echo esc_html( sprintf( rl_plural( $rl_count, __( '%d produkt', 'rajled' ), __( '%d produkty', 'rajled' ), __( '%d produktów', 'rajled' ) ), $rl_count ) ); ?>
					<?php if ( $rl_parcels > 1 ) : ?>
						· <?php echo esc_html( sprintf( rl_plural( $rl_parcels, __( '%d paczka', 'rajled' ), __( '%d paczki', 'rajled' ), __( '%d paczek', 'rajled' ) ), $rl_parcels ) ); ?>
					<?php endif; ?>
					· <strong><?php echo wp_kses_post( $rl_order->get_formatted_order_total() ); ?></strong>
				</p>
				<?php if ( $rl_thumbs ) : ?>
					<div class="rl-acc-order__thumbs" aria-hidden="true"><?php echo implode( '', $rl_thumbs ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<?php endif; ?>
				<?php echo rl_order_tracking_html( $rl_order ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<p class="rl-acc-order__actions">
					<a class="rl-btn rl-btn--sm" href="<?php echo esc_url( $rl_order->get_view_order_url() ); ?>"><?php esc_html_e( 'Szczegóły', 'rajled' ); ?></a>
					<?php foreach ( wc_get_account_orders_actions( $rl_order ) as $rl_key => $rl_action ) : ?>
						<?php
						if ( 'view' === $rl_key ) {
							continue;
						}
						?>
						<a class="rl-btn rl-btn--outline rl-btn--sm <?php echo esc_attr( sanitize_html_class( $rl_key ) ); ?>" href="<?php echo esc_url( $rl_action['url'] ); ?>"
							aria-label="<?php echo esc_attr( $rl_action['aria-label'] ?? sprintf( '%1$s – %2$s', $rl_action['name'], $rl_order->get_order_number() ) ); ?>"><?php echo esc_html( $rl_action['name'] ); ?></a>
					<?php endforeach; ?>
				</p>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php do_action( 'woocommerce_before_account_orders_pagination' ); ?>

	<?php if ( 1 < $customer_orders->max_num_pages ) : ?>
		<nav class="rl-acc-pager" aria-label="<?php esc_attr_e( 'Strony zamówień', 'rajled' ); ?>">
			<?php if ( 1 !== $current_page ) : ?>
				<a class="rl-btn rl-btn--outline" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page - 1 ) ); ?>"><?php esc_html_e( 'Nowsze', 'rajled' ); ?></a>
			<?php endif; ?>
			<?php if ( (int) $customer_orders->max_num_pages !== $current_page ) : ?>
				<a class="rl-btn rl-btn--outline" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page + 1 ) ); ?>"><?php esc_html_e( 'Starsze', 'rajled' ); ?></a>
			<?php endif; ?>
		</nav>
	<?php endif; ?>
<?php else : ?>
	<section class="rl-acc-card rl-acc-empty">
		<h3 class="rl-acc-card__h"><?php esc_html_e( 'Nie masz jeszcze zamówień', 'rajled' ); ?></h3>
		<p><?php esc_html_e( 'Kupiłeś bez logowania na ten sam adres e-mail? Takie zamówienia przypiszemy do konta przy następnym logowaniu.', 'rajled' ); ?></p>
		<a class="rl-btn" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>"><?php esc_html_e( 'Przejdź do sklepu', 'rajled' ); ?></a>
	</section>
<?php endif; ?>

<?php do_action( 'woocommerce_after_account_orders', $has_orders ); ?>
