<?php
/**
 * Strona „Dziękujemy” (makiety „ThankYou” i „ThankYouMobile”).
 *
 * Nagłówek z numerem i stanem płatności, dane do przelewu (akcja bramki), paczki z terminami (meta _rl_parcels),
 * podsumowanie kwot i danych, konto (gość), slot oceny zakupów (Trusted Shops). Akcje WooCommerce zostają.
 *
 * @see woocommerce/templates/checkout/thankyou.php
 * @var WC_Order|false $order
 */
defined( 'ABSPATH' ) || exit;

if ( ! $order ) {
	wc_get_template( 'checkout/order-received.php', array( 'order' => false ) );
	return;
}

do_action( 'woocommerce_before_thankyou', $order->get_id() );

if ( $order->has_status( 'failed' ) ) :
	?>
	<div class="rl-ty rl-ty--failed">
		<h1 class="rl-ty__title"><?php esc_html_e( 'Płatność nie powiodła się', 'rajled' ); ?></h1>
		<p class="rl-ty__lead"><?php echo wp_kses_post( apply_filters( 'woocommerce_thankyou_order_failed_text', __( 'Bank lub operator płatności odrzucił transakcję. Zamówienie czeka – możesz spróbować zapłacić jeszcze raz.', 'rajled' ), $order ) ); ?></p>
		<p class="rl-ty__actions">
			<a class="rl-btn" href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>"><?php esc_html_e( 'Zapłać ponownie', 'rajled' ); ?></a>
			<?php if ( is_user_logged_in() ) : ?>
				<a class="rl-btn rl-btn--outline" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'Moje konto', 'rajled' ); ?></a>
			<?php endif; ?>
		</p>
	</div>
	<?php
	do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() );
	do_action( 'woocommerce_thankyou', $order->get_id() );
	return;
endif;

$rl_parcels = rl_order_parcels( $order );
$rl_n       = count( $rl_parcels );
$rl_paid    = $order->is_paid();
$rl_await   = function_exists( 'rl_order_awaits_payment' ) && rl_order_awaits_payment( $order );
$rl_ship    = $order->get_shipping_method();
$rl_invoice = 'yes' === $order->get_meta( '_rajled_invoice_vat' );
?>
<div class="rl-ty">
	<?php woocommerce_output_all_notices(); ?>
	<?php rl_part( 'checkout-steps', array( 'current' => 4, 'last' => __( 'Zamówienie przyjęte', 'rajled' ) ) ); ?>

	<header class="rl-ty__head<?php echo $rl_await ? ' rl-ty__head--await' : ''; ?>">
		<span class="rl-ty__check" aria-hidden="true"><?php echo $rl_await ? '' : '✓'; ?></span>
		<div>
			<h1 class="rl-ty__title">
				<?php
				/* translators: %s: numer zamówienia */
				echo esc_html( sprintf( __( 'Dziękujemy! Zamówienie nr %s przyjęte', 'rajled' ), $order->get_order_number() ) );
				?>
			</h1>
			<p class="rl-ty__lead">
				<?php
				if ( $rl_await ) {
					printf(
						'<span class="rl-ty__await" role="status" data-rl-await="%1$s" data-rl-timeout="%2$s">%3$s</span> ',
						esc_url( add_query_arg( array( 'id' => $order->get_id(), 'key' => $order->get_order_key() ), rest_url( 'rajled/v1/zamowienie-status' ) ) ),
						esc_attr__( 'Potwierdzenie płatności jeszcze do nas nie dotarło. Jeśli zapłata się udała, nie płać ponownie – potwierdzenie wyślemy e-mailem, gdy tylko je dostaniemy.', 'rajled' ),
						/* translators: %s: metoda płatności */
						esc_html( sprintf( __( 'Czekamy na potwierdzenie płatności (%s) – zwykle trwa to kilka sekund, strona odświeży się sama.', 'rajled' ), $order->get_payment_method_title() ) )
					);
				} elseif ( $rl_paid ) {
					/* translators: %s: metoda płatności */
					echo esc_html( sprintf( __( 'Płatność (%s) została potwierdzona.', 'rajled' ), $order->get_payment_method_title() ) ) . ' ';
				} elseif ( 'bacs' === $order->get_payment_method() ) {
					echo esc_html__( 'Czekamy na przelew – dane do wpłaty są poniżej. Wysyłkę przygotujemy po zaksięgowaniu wpłaty.', 'rajled' ) . ' ';
				} elseif ( 'cod' === $order->get_payment_method() ) {
					echo esc_html__( 'Zapłacisz przy odbiorze.', 'rajled' ) . ' ';
				}
				if ( $order->get_billing_email() ) {
					printf(
						/* translators: %s: adres e-mail */
						esc_html__( 'Potwierdzenie wysłaliśmy na %s.', 'rajled' ),
						'<strong>' . esc_html( $order->get_billing_email() ) . '</strong>'
					);
				}
				if ( $rl_n > 1 ) {
					echo ' ';
					printf(
						/* translators: %s: „3 paczkach” */
						esc_html__( 'Zamówienie dotrze w %s – numery przesyłek dostaniesz e-mailem, gdy każda z nich wyjedzie.', 'rajled' ),
						'<strong>' . esc_html( $rl_n . ' ' . __( 'paczkach', 'rajled' ) ) . '</strong>'
					);
				}
				?>
			</p>
		</div>
	</header>

	<?php
	/* Dane do przelewu i inne informacje bramki płatności. */
	ob_start();
	do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() );
	$rl_gateway = trim( (string) ob_get_clean() );
	if ( $rl_gateway ) {
		echo '<section class="rl-ty__card rl-ty__pay">' . $rl_gateway . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput -- treść bramki WooCommerce
	}
	?>

	<div class="rl-ty__layout">
		<div class="rl-ty__main">
			<section class="rl-ty__card" aria-labelledby="rl-ty-parcels">
				<h2 class="rl-ty__h2" id="rl-ty-parcels"><?php echo esc_html( $rl_n > 1 ? __( 'Kiedy dotrą paczki', 'rajled' ) : __( 'Twoja przesyłka', 'rajled' ) ); ?></h2>
				<ol class="rl-ty-parcels">
					<?php foreach ( $rl_parcels as $rl_p ) : ?>
						<li class="rl-ty-parcels__item">
							<p class="rl-ty-parcels__head">
								<strong>
									<?php
									/* translators: %d: numer paczki */
									echo esc_html( $rl_n > 1 ? sprintf( __( 'Paczka %d', 'rajled' ), (int) $rl_p['no'] ) : __( 'Przesyłka', 'rajled' ) );
									?>
								</strong>
								<?php if ( ! empty( $rl_p['lead'] ) ) : ?>
									<span class="rl-badge"><?php echo esc_html( $rl_p['lead'] ); ?></span>
								<?php endif; ?>
							</p>
							<p class="rl-ty-parcels__items"><?php echo esc_html( implode( ', ', array_map( fn( $i ) => $i['name'] . ' × ' . $i['qty'], (array) $rl_p['items'] ) ) ); ?></p>
							<?php if ( $rl_ship ) : ?>
								<p class="rl-ty-parcels__ship">
									<?php
									/* translators: %s: metoda dostawy */
									echo esc_html( sprintf( __( '%s · numer przesyłki pojawi się po nadaniu', 'rajled' ), $rl_ship ) );
									?>
								</p>
							<?php endif; ?>
							<ol class="rl-ty-status" aria-label="<?php esc_attr_e( 'Status', 'rajled' ); ?>">
								<li class="is-current"><?php esc_html_e( 'Przyjęta', 'rajled' ); ?></li>
								<li><?php esc_html_e( 'W przygotowaniu', 'rajled' ); ?></li>
								<li><?php esc_html_e( 'Wysłana', 'rajled' ); ?></li>
								<li><?php esc_html_e( 'Doręczona', 'rajled' ); ?></li>
							</ol>
						</li>
					<?php endforeach; ?>
				</ol>
			</section>

			<?php rajled_slot( 'thankyou.guides', array( 'order' => $order ) ); ?>
		</div>

		<aside class="rl-ty__aside">
			<section class="rl-ty__card" aria-labelledby="rl-ty-sum">
				<h2 class="rl-ty__h2" id="rl-ty-sum"><?php esc_html_e( 'Podsumowanie', 'rajled' ); ?></h2>
				<dl class="rl-ty-sum">
					<?php foreach ( $order->get_order_item_totals() as $rl_key => $rl_total ) : ?>
						<?php
						if ( in_array( $rl_key, array( 'payment_method' ), true ) ) {
							continue;
						}
						?>
						<div class="rl-ty-sum__row rl-ty-sum__row--<?php echo esc_attr( $rl_key ); ?>">
							<dt><?php echo esc_html( 'order_total' === $rl_key ? ( $rl_paid ? __( 'Zapłacono', 'rajled' ) : __( 'Do zapłaty', 'rajled' ) ) : rtrim( wp_strip_all_tags( $rl_total['label'] ), ':' ) ); ?></dt>
							<dd><?php echo wp_kses_post( $rl_total['value'] ); ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>
				<dl class="rl-ty-info">
					<?php $rl_addr = $order->get_formatted_shipping_address() ?: $order->get_formatted_billing_address(); ?>
					<?php if ( $rl_addr ) : ?>
						<div><dt><?php esc_html_e( 'Adres:', 'rajled' ); ?></dt><dd><?php echo wp_kses_post( str_replace( '<br/>', ', ', $rl_addr ) ); ?></dd></div>
					<?php endif; ?>
					<?php if ( $rl_ship ) : ?>
						<div><dt><?php esc_html_e( 'Dostawa:', 'rajled' ); ?></dt><dd><?php echo esc_html( $rl_ship ); ?></dd></div>
					<?php endif; ?>
					<div><dt><?php esc_html_e( 'Płatność:', 'rajled' ); ?></dt><dd><?php echo wp_kses_post( $order->get_payment_method_title() ); ?></dd></div>
					<div>
						<dt><?php esc_html_e( 'Dokument:', 'rajled' ); ?></dt>
						<dd>
							<?php
							if ( $rl_invoice ) {
								$rl_nip = (string) $order->get_meta( '_billing_nip' );
								/* translators: %s: NIP */
								echo esc_html( $rl_nip ? sprintf( __( 'faktura VAT (NIP %s)', 'rajled' ), $rl_nip ) : __( 'faktura VAT', 'rajled' ) );
							} else {
								esc_html_e( 'paragon', 'rajled' );
							}
							?>
						</dd>
					</div>
				</dl>
			</section>

			<?php if ( ! $order->get_user_id() && ! is_user_logged_in() && 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ) ) : ?>
				<section class="rl-ty__card rl-ty__account" aria-labelledby="rl-ty-acc">
					<h2 class="rl-ty__h2" id="rl-ty-acc"><?php esc_html_e( 'Śledź paczki w jednym miejscu', 'rajled' ); ?></h2>
					<?php if ( email_exists( $order->get_billing_email() ) ) : ?>
						<p><?php esc_html_e( 'Masz już u nas konto na ten adres. Zaloguj się – zamówienie pojawi się na nim automatycznie.', 'rajled' ); ?></p>
						<a class="rl-btn rl-btn--outline" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'Zaloguj się', 'rajled' ); ?></a>
					<?php else : ?>
						<p>
							<?php
							/* translators: %s: adres e-mail */
							echo esc_html( sprintf( __( 'Załóż konto na %s jednym kliknięciem – zobaczysz status paczek i numery przesyłek, a następne zakupy zrobisz szybciej. Hasło ustawisz z linku w e-mailu.', 'rajled' ), $order->get_billing_email() ) );
							?>
						</p>
						<form method="post" class="rl-ty__accform">
							<input type="hidden" name="rl_create_account" value="1">
							<input type="hidden" name="rl_order" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
							<input type="hidden" name="rl_key" value="<?php echo esc_attr( $order->get_order_key() ); ?>">
							<?php wp_nonce_field( 'rl_create_account_' . $order->get_id(), '_rl_acc' ); ?>
							<button type="submit" class="rl-btn"><?php esc_html_e( 'Załóż konto jednym kliknięciem', 'rajled' ); ?></button>
						</form>
					<?php endif; ?>
				</section>
			<?php endif; ?>

			<?php rajled_slot( 'thankyou.review', array( 'order' => $order ) ); ?>
		</aside>
	</div>

	<?php do_action( 'woocommerce_thankyou', $order->get_id() ); ?>

	<p class="rl-ty__back"><a class="rl-btn rl-btn--outline" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Wróć do sklepu', 'rajled' ); ?></a></p>
</div>
