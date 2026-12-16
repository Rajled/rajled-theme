<?php
/**
 * Szczegóły zamówienia w koncie: status z etapami, paczki z terminami i numerami przesyłek, wiadomości od sklepu,
 * potem standardowe szczegóły WooCommerce (produkty, kwoty, adresy, „Zamów ponownie”, odstąpienie od umowy).
 *
 * @see woocommerce/templates/myaccount/view-order.php (10.1)
 * @var WC_Order $order
 * @var int      $order_id
 */
defined( 'ABSPATH' ) || exit;

$rl_state   = rl_order_state( $order );
$rl_parcels = rl_order_parcels( $order );
$rl_n       = count( $rl_parcels );
$notes      = $order->get_customer_order_notes();
?>
<p class="rl-acc-back"><a href="<?php echo esc_url( wc_get_endpoint_url( 'orders' ) ); ?>">← <?php esc_html_e( 'Wszystkie zamówienia', 'rajled' ); ?></a></p>

<section class="rl-acc-card rl-acc-view" aria-labelledby="rl-acc-view-h">
	<div class="rl-acc-card__top">
		<h2 class="rl-acc-card__h" id="rl-acc-view-h">
			<?php
			/* translators: %s: numer zamówienia */
			echo esc_html( sprintf( __( 'Zamówienie nr %s', 'rajled' ), $order->get_order_number() ) );
			?>
		</h2>
		<span class="rl-acc-status rl-acc-status--<?php echo esc_attr( $rl_state['tone'] ); ?>"><?php echo esc_html( $rl_state['label'] ); ?></span>
	</div>
	<p class="rl-acc-card__meta">
		<?php
		echo wp_kses_post(
			apply_filters(
				'woocommerce_order_details_status',
				sprintf(
					/* translators: 1: data zamówienia 2: kwota */
					esc_html__( 'Złożone %1$s · %2$s', 'rajled' ),
					esc_html( wc_format_datetime( $order->get_date_created() ) ),
					$order->get_formatted_order_total()
				),
				$order
			)
		);
		?>
	</p>
	<?php echo rl_order_steps_html( $rl_state['step'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<?php if ( $order->needs_payment() ) : ?>
		<p class="rl-acc-card__actions"><a class="rl-btn" href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>"><?php esc_html_e( 'Zapłać teraz', 'rajled' ); ?></a></p>
	<?php endif; ?>
</section>

<section class="rl-acc-card" aria-labelledby="rl-acc-parcels-h">
	<h2 class="rl-acc-card__h" id="rl-acc-parcels-h"><?php echo esc_html( $rl_n > 1 ? __( 'Paczki', 'rajled' ) : __( 'Przesyłka', 'rajled' ) ); ?></h2>
	<?php $rl_tracking = rl_order_tracking_html( $order ); ?>
	<?php if ( $rl_tracking ) : ?>
		<?php echo $rl_tracking; // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<?php elseif ( $rl_state['step'] >= 0 && $rl_state['step'] < 2 ) : ?>
		<p class="rl-acc-card__note"><?php esc_html_e( 'Numer przesyłki pojawi się tutaj i w e-mailu, gdy paczka wyjedzie z magazynu.', 'rajled' ); ?></p>
	<?php endif; ?>
	<ol class="rl-ty-parcels">
		<?php foreach ( $rl_parcels as $rl_p ) : ?>
			<li class="rl-ty-parcels__item">
				<p class="rl-ty-parcels__head">
					<strong>
						<?php
						/* translators: %d: numer paczki */
						echo esc_html( $rl_n > 1 ? sprintf( __( 'Paczka %d', 'rajled' ), (int) $rl_p['no'] ) : __( 'Zawartość', 'rajled' ) );
						?>
					</strong>
					<?php if ( ! empty( $rl_p['lead'] ) ) : ?>
						<span class="rl-badge"><?php echo esc_html( $rl_p['lead'] ); ?></span>
					<?php endif; ?>
				</p>
				<p class="rl-ty-parcels__items"><?php echo esc_html( implode( ', ', array_map( fn( $i ) => $i['name'] . ' × ' . $i['qty'], (array) $rl_p['items'] ) ) ); ?></p>
			</li>
		<?php endforeach; ?>
	</ol>
	<?php if ( $order->get_shipping_method() ) : ?>
		<p class="rl-acc-card__note">
			<?php
			/* translators: %s: metoda dostawy */
			echo esc_html( sprintf( __( 'Dostawa: %s', 'rajled' ), $order->get_shipping_method() ) );
			?>
		</p>
	<?php endif; ?>
</section>

<?php if ( $notes ) : ?>
	<section class="rl-acc-card" aria-labelledby="rl-acc-notes-h">
		<h2 class="rl-acc-card__h" id="rl-acc-notes-h"><?php esc_html_e( 'Wiadomości od sklepu', 'rajled' ); ?></h2>
		<ol class="rl-acc-notes">
			<?php foreach ( $notes as $note ) : ?>
				<li>
					<time datetime="<?php echo esc_attr( gmdate( 'c', strtotime( $note->comment_date_gmt ) ) ); ?>"><?php echo esc_html( date_i18n( 'j F Y, H:i', strtotime( $note->comment_date ) ) ); ?></time>
					<div><?php echo wp_kses_post( wpautop( wptexturize( $note->comment_content ) ) ); ?></div>
				</li>
			<?php endforeach; ?>
		</ol>
	</section>
<?php endif; ?>

<div class="rl-acc-details">
	<?php do_action( 'woocommerce_view_order', $order_id ); ?>
</div>
