<?php
/**
 * Pulpit konta: powitanie, ostatnie zamówienie (etap, przesyłki), skróty.
 *
 * @see woocommerce/templates/myaccount/dashboard.php (4.4)
 * @var WP_User $current_user
 */
defined( 'ABSPATH' ) || exit;

$rl_name   = $current_user->first_name ?: $current_user->display_name;
$rl_orders = wc_get_orders(
	array(
		'customer_id' => $current_user->ID,
		'limit'       => 1,
		'orderby'     => 'date',
		'order'       => 'DESC',
		'status'      => array_keys( wc_get_order_statuses() ),
	)
);
$rl_last   = $rl_orders ? $rl_orders[0] : null;
?>
<p class="rl-acc__hello">
	<?php
	/* translators: %s: imię klienta */
	echo esc_html( sprintf( __( 'Cześć, %s!', 'rajled' ), $rl_name ) );
	?>
</p>

<?php if ( $rl_last ) : ?>
	<?php $rl_state = rl_order_state( $rl_last ); ?>
	<section class="rl-acc-card rl-acc-last" aria-labelledby="rl-acc-last">
		<div class="rl-acc-card__top">
			<h2 class="rl-acc-card__h" id="rl-acc-last">
				<?php
				/* translators: %s: numer zamówienia */
				echo esc_html( sprintf( __( 'Ostatnie zamówienie nr %s', 'rajled' ), $rl_last->get_order_number() ) );
				?>
			</h2>
			<span class="rl-acc-status rl-acc-status--<?php echo esc_attr( $rl_state['tone'] ); ?>"><?php echo esc_html( $rl_state['label'] ); ?></span>
		</div>
		<p class="rl-acc-card__meta">
			<?php echo esc_html( wc_format_datetime( $rl_last->get_date_created() ) ); ?> · <?php echo wp_kses_post( $rl_last->get_formatted_order_total() ); ?>
		</p>
		<?php echo rl_order_steps_html( $rl_state['step'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php echo rl_order_tracking_html( $rl_last ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<p class="rl-acc-card__actions">
			<a class="rl-btn" href="<?php echo esc_url( $rl_last->get_view_order_url() ); ?>"><?php esc_html_e( 'Szczegóły zamówienia', 'rajled' ); ?></a>
			<a class="rl-btn rl-btn--outline" href="<?php echo esc_url( wc_get_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'Wszystkie zamówienia', 'rajled' ); ?></a>
		</p>
	</section>
<?php else : ?>
	<section class="rl-acc-card rl-acc-empty">
		<h2 class="rl-acc-card__h"><?php esc_html_e( 'Nie masz jeszcze zamówień', 'rajled' ); ?></h2>
		<p><?php esc_html_e( 'Tu zobaczysz status zamówień, paczki z terminami i numery przesyłek.', 'rajled' ); ?></p>
		<a class="rl-btn" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Przejdź do sklepu', 'rajled' ); ?></a>
	</section>
<?php endif; ?>

<ul class="rl-acc-tiles">
	<li><a class="rl-acc-tile" href="<?php echo esc_url( wc_get_endpoint_url( 'orders' ) ); ?>"><?php echo rl_icon( 'paczka', 24 ); // phpcs:ignore ?><span><strong><?php esc_html_e( 'Zamówienia', 'rajled' ); ?></strong><?php esc_html_e( 'Status, paczki, ponowny zakup', 'rajled' ); ?></span></a></li>
	<li><a class="rl-acc-tile" href="<?php echo esc_url( wc_get_endpoint_url( 'edit-address' ) ); ?>"><?php echo rl_icon( 'adres', 24 ); // phpcs:ignore ?><span><strong><?php esc_html_e( 'Adresy i faktura', 'rajled' ); ?></strong><?php esc_html_e( 'Dostawa, dane firmy, NIP', 'rajled' ); ?></span></a></li>
	<li><a class="rl-acc-tile" href="<?php echo esc_url( wc_get_endpoint_url( 'edit-account' ) ); ?>"><?php echo rl_icon( 'user', 24 ); // phpcs:ignore ?><span><strong><?php esc_html_e( 'Dane konta', 'rajled' ); ?></strong><?php esc_html_e( 'Imię, e-mail, hasło', 'rajled' ); ?></span></a></li>
</ul>

<?php
do_action( 'woocommerce_account_dashboard' );
do_action( 'woocommerce_before_my_account' ); // phpcs:ignore WooCommerce.Commenting.CommentHooks -- przestarzałe akcje zostają dla zgodności
do_action( 'woocommerce_after_my_account' ); // phpcs:ignore WooCommerce.Commenting.CommentHooks
