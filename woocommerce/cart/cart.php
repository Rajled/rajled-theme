<?php
/**
 * Koszyk (makiety „Cart” i „CartMobile”).
 *
 * Pozycje pogrupowane w przesyłki według źródła (decyzja 46). Pozycja rozdzielona między źródła ma pole ilości
 * w pierwszej (najszybszej) przesyłce, a w kolejnych tylko informację o części. Przy kilku paczkach
 * przejście dalej wymaga potwierdzenia podziału. Formularz WooCommerce (ilości, usuwanie, kupon) działa bez JS.
 *
 * @see woocommerce/templates/cart/cart.php – zachowane akcje i pola formularza.
 */
defined( 'ABSPATH' ) || exit;

$rl_cart     = WC()->cart;
$rl_items    = $rl_cart->get_cart();
$rl_parcels  = rl_cart_parcels();
$rl_multi    = count( $rl_parcels ) > 1;
$rl_count    = (int) $rl_cart->get_cart_contents_count();
$rl_goods    = (float) $rl_cart->get_displayed_subtotal();
$rl_total    = rl_cart_total_without_shipping();
$rl_free     = rajled_data()->free_shipping_threshold();
$rl_is_free  = $rl_free > 0 && $rl_goods >= $rl_free;
$rl_leads    = implode( ', ', array_map( fn( $p ) => mb_strtolower( $p['label'] ), $rl_parcels ) );
$rl_pk_word  = rl_plural( count( $rl_parcels ), __( 'paczka', 'rajled' ), __( 'paczki', 'rajled' ), __( 'paczek', 'rajled' ) );
$rl_shown    = array(); // pozycje, które mają już pole ilości

do_action( 'woocommerce_before_cart' );
?>
<div class="rl-cart">
	<?php rl_part( 'checkout-steps', array( 'current' => 1 ) ); ?>

	<h1 class="rl-cart__title">
		<?php esc_html_e( 'Koszyk', 'rajled' ); ?>
		<span class="rl-cart__count">(<?php echo esc_html( $rl_count . ' ' . __( 'szt.', 'rajled' ) ); ?>)</span>
	</h1>

	<div class="rl-cart__layout">
		<div class="rl-cart__main">
			<?php rajled_slot( 'cart.notices' ); ?>

			<form class="woocommerce-cart-form rl-cart__form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post" data-rl-cart-form>
				<?php do_action( 'woocommerce_before_cart_table' ); ?>
				<?php do_action( 'woocommerce_before_cart_contents' ); ?>

				<?php foreach ( $rl_parcels as $rl_parcel ) : ?>
					<section class="rl-parcel<?php echo $rl_parcel['slow'] ? ' rl-parcel--slow' : ''; ?>" aria-labelledby="rl-parcel-<?php echo (int) $rl_parcel['no']; ?>">
						<header class="rl-parcel__head">
							<h2 class="rl-parcel__title" id="rl-parcel-<?php echo (int) $rl_parcel['no']; ?>">
								<?php
								/* translators: 1: numer przesyłki, 2: termin */
								echo esc_html( sprintf( __( 'Przesyłka %1$d · %2$s', 'rajled' ), $rl_parcel['no'], $rl_parcel['label'] ) );
								?>
							</h2>
							<?php if ( $rl_is_free ) : ?>
								<span class="rl-parcel__ship"><?php esc_html_e( 'Dostawa gratis', 'rajled' ); ?></span>
							<?php endif; ?>
						</header>

						<ul class="rl-lines">
							<?php
							foreach ( $rl_parcel['items'] as $rl_part ) :
								$rl_key  = $rl_part['key'];
								$rl_item = $rl_items[ $rl_key ] ?? null;
								if ( ! $rl_item ) {
									continue;
								}
								$rl_p = apply_filters( 'woocommerce_cart_item_product', $rl_item['data'], $rl_item, $rl_key );
								if ( ! $rl_p || ! $rl_p->exists() || $rl_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_cart_item_visible', true, $rl_item, $rl_key ) ) {
									continue;
								}
								$rl_link  = apply_filters( 'woocommerce_cart_item_permalink', $rl_p->is_visible() ? $rl_p->get_permalink( $rl_item ) : '', $rl_item, $rl_key );
								$rl_name  = apply_filters( 'woocommerce_cart_item_name', $rl_p->get_name(), $rl_item, $rl_key );
								$rl_first = ! isset( $rl_shown[ $rl_key ] );
								$rl_shown[ $rl_key ] = true;
								?>
								<li class="rl-line<?php echo $rl_first ? '' : ' rl-line--part'; ?> <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $rl_item, $rl_key ) ); ?>">
									<span class="rl-line__img">
										<?php echo apply_filters( 'woocommerce_cart_item_thumbnail', $rl_p->get_image( 'thumbnail', array( 'alt' => '' ) ), $rl_item, $rl_key ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
									</span>

									<div class="rl-line__body">
										<p class="rl-line__name">
											<?php echo $rl_link ? '<a href="' . esc_url( $rl_link ) . '">' . wp_kses_post( $rl_name ) . '</a>' : wp_kses_post( $rl_name ); ?>
										</p>
										<?php echo wc_get_formatted_cart_item_data( $rl_item ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

										<?php if ( $rl_first ) : ?>
											<p class="rl-line__unit">
												<?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_price', $rl_cart->get_product_price( $rl_p ), $rl_item, $rl_key ) ); ?>
												<span><?php esc_html_e( '/ szt.', 'rajled' ); ?></span>
											</p>
											<?php if ( $rl_part['partial'] ) : ?>
												<p class="rl-line__note">
													<?php
													/* translators: 1: ilość w tej przesyłce, 2: ilość w koszyku */
													echo esc_html( sprintf( __( 'W tej przesyłce %1$d z %2$d szt., reszta w kolejnej.', 'rajled' ), $rl_part['qty'], $rl_item['quantity'] ) );
													?>
												</p>
												<?php if ( $rl_multi && ! $rl_parcel['slow'] ) : ?>
													<button type="button" class="rl-line__fix" data-rl-setqty="<?php echo esc_attr( $rl_key ); ?>" data-qty="<?php echo (int) $rl_part['qty']; ?>">
														<?php
														/* translators: %d: ilość */
														echo esc_html( sprintf( __( 'Nie chcesz czekać? Zmniejsz do %d szt.', 'rajled' ), $rl_part['qty'] ) );
														?>
													</button>
												<?php endif; ?>
											<?php endif; ?>
										<?php else : ?>
											<p class="rl-line__note">
												<?php
												/* translators: 1: ilość w tej przesyłce, 2: ilość w koszyku */
												echo esc_html( sprintf( __( '%1$d z %2$d szt. tej pozycji – ilość zmienisz wyżej.', 'rajled' ), $rl_part['qty'], $rl_item['quantity'] ) );
												?>
											</p>
										<?php endif; ?>
									</div>

									<?php if ( $rl_first ) : ?>
										<div class="rl-line__qty">
											<?php
											if ( $rl_p->is_sold_individually() ) {
												printf( '1 <input type="hidden" name="cart[%s][qty]" value="1" />', esc_attr( $rl_key ) );
											} else {
												$rl_qty_html = woocommerce_quantity_input(
													array(
														'input_name'   => "cart[{$rl_key}][qty]",
														'input_value'  => $rl_item['quantity'],
														'max_value'    => $rl_p->get_max_purchase_quantity(),
														'min_value'    => '0',
														'product_name' => $rl_p->get_name(),
													),
													$rl_p,
													false
												);
												echo apply_filters( 'woocommerce_cart_item_quantity', $rl_qty_html, $rl_key, $rl_item ); // phpcs:ignore WordPress.Security.EscapeOutput
											}
											?>
										</div>
										<p class="rl-line__sum"><?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_subtotal', $rl_cart->get_product_subtotal( $rl_p, $rl_item['quantity'] ), $rl_item, $rl_key ) ); ?></p>
										<?php
										echo apply_filters( // phpcs:ignore WordPress.Security.EscapeOutput
											'woocommerce_cart_item_remove_link',
											sprintf(
												'<a href="%s" class="rl-line__remove remove" aria-label="%s" data-product_id="%s">✕</a>',
												esc_url( wc_get_cart_remove_url( $rl_key ) ),
												/* translators: %s: nazwa produktu */
												esc_attr( sprintf( __( 'Usuń z koszyka: %s', 'rajled' ), wp_strip_all_tags( $rl_p->get_name() ) ) ),
												esc_attr( $rl_p->get_id() )
											),
											$rl_key
										);
										?>
									<?php else : ?>
										<p class="rl-line__qty rl-line__qty--static"><?php echo esc_html( $rl_part['qty'] . ' ' . __( 'szt.', 'rajled' ) ); ?></p>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endforeach; ?>

				<?php do_action( 'woocommerce_cart_contents' ); ?>

				<div class="rl-cart__actions">
					<?php if ( wc_coupons_enabled() ) : ?>
						<details class="rl-coupon">
							<summary><?php esc_html_e( 'Masz kod rabatowy?', 'rajled' ); ?></summary>
							<div class="rl-coupon__row">
								<label for="coupon_code" class="rl-visually-hidden"><?php esc_html_e( 'Kod rabatowy', 'rajled' ); ?></label>
								<input type="text" name="coupon_code" class="input-text" id="coupon_code" value="" placeholder="<?php esc_attr_e( 'Kod rabatowy', 'rajled' ); ?>" autocomplete="off" />
								<button type="submit" class="rl-btn rl-btn--outline" name="apply_coupon" value="1"><?php esc_html_e( 'Zastosuj', 'rajled' ); ?></button>
								<?php do_action( 'woocommerce_cart_coupon' ); ?>
							</div>
						</details>
					<?php endif; ?>
					<button type="submit" class="rl-btn rl-btn--ghost rl-cart__update" name="update_cart" value="1" data-rl-update><?php esc_html_e( 'Zaktualizuj koszyk', 'rajled' ); ?></button>
					<?php do_action( 'woocommerce_cart_actions' ); ?>
					<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
				</div>

				<?php do_action( 'woocommerce_after_cart_contents' ); ?>
				<?php do_action( 'woocommerce_after_cart_table' ); ?>
			</form>

			<?php
			$rl_sugg = rl_cart_suggestions( 4 );
			if ( $rl_sugg ) :
				$rl_left = max( 0, $rl_free - $rl_goods );
				?>
				<section class="rl-cart__fill" aria-labelledby="rl-fill-title">
					<h2 class="rl-cart__fill-title" id="rl-fill-title">
						<?php
						if ( $rl_free > 0 && $rl_left > 0 ) {
							/* translators: %s: kwota */
							echo esc_html( sprintf( __( 'Dorzuć coś – do darmowej dostawy brakuje %s', 'rajled' ), rl_money( $rl_left ) ) );
						} else {
							esc_html_e( 'Pasuje do Twojego koszyka', 'rajled' );
						}
						?>
					</h2>
					<ul class="rl-cards rl-cards--scroll rl-cart__fill-list">
						<?php foreach ( $rl_sugg as $rl_x ) : ?>
							<li><?php rl_part( 'product-card', array( 'product' => $rl_x, 'heading' => 'h3', 'list' => 'Koszyk – propozycje' ) ); ?></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>
		</div>

		<aside class="rl-summary" aria-labelledby="rl-summary-title">
			<h2 class="rl-summary__title" id="rl-summary-title"><?php esc_html_e( 'Podsumowanie', 'rajled' ); ?></h2>
			<dl class="rl-summary__rows">
				<div><dt><?php esc_html_e( 'Produkty', 'rajled' ); ?></dt><dd><?php echo esc_html( rl_money( $rl_goods ) ); ?></dd></div>
				<?php foreach ( $rl_cart->get_coupons() as $rl_code => $rl_coupon ) : ?>
					<div class="rl-summary__discount">
						<dt>
							<?php
							/* translators: %s: kod rabatowy */
							echo esc_html( sprintf( __( 'Kod %s', 'rajled' ), $rl_code ) );
							?>
							<a href="<?php echo esc_url( add_query_arg( 'remove_coupon', rawurlencode( $rl_code ), wc_get_cart_url() ) ); ?>" class="rl-summary__remove"><?php esc_html_e( 'usuń', 'rajled' ); ?></a>
						</dt>
						<dd>− <?php echo esc_html( rl_money( (float) $rl_cart->get_coupon_discount_amount( $rl_code, 'incl' !== get_option( 'woocommerce_tax_display_cart' ) ) ) ); ?></dd>
					</div>
				<?php endforeach; ?>
				<?php foreach ( $rl_cart->get_fees() as $rl_fee ) : ?>
					<div><dt><?php echo esc_html( $rl_fee->name ); ?></dt><dd><?php echo esc_html( rl_money( (float) $rl_fee->total + ( 'incl' === get_option( 'woocommerce_tax_display_cart' ) ? (float) $rl_fee->tax : 0 ) ) ); ?></dd></div>
				<?php endforeach; ?>
				<div>
					<dt>
						<?php
						/* translators: 1: liczba, 2: „paczka/paczki/paczek” */
						echo esc_html( sprintf( __( 'Dostawa (%1$d %2$s)', 'rajled' ), count( $rl_parcels ), $rl_pk_word ) );
						?>
					</dt>
					<dd><?php echo $rl_is_free ? esc_html__( 'gratis', 'rajled' ) : esc_html__( 'w następnym kroku', 'rajled' ); ?></dd>
				</div>
			</dl>

			<?php rajled_slot( 'cart.shipping_progress' ); ?>

			<p class="rl-summary__total">
				<span><?php echo $rl_is_free ? esc_html__( 'Razem', 'rajled' ) : esc_html__( 'Razem (bez dostawy)', 'rajled' ); ?></span>
				<strong data-rl-total><?php echo esc_html( rl_money( $rl_total ) ); ?></strong>
			</p>

			<form class="rl-proceed" id="rl-proceed" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" method="get">
				<?php if ( $rl_multi ) : ?>
					<input type="hidden" name="rl_podzial" value="<?php echo esc_attr( rl_cart_parcels_signature( $rl_parcels ) ); ?>">
					<label class="rl-proceed__consent">
						<input type="checkbox" required data-rl-consent>
						<span>
							<?php
							printf(
								/* translators: 1: liczba paczek, 2: terminy */
								esc_html__( 'Rozumiem, że zamówienie zostanie wysłane w %1$s, które mogą dotrzeć w różnych terminach (%2$s).', 'rajled' ),
								'<strong>' . esc_html( count( $rl_parcels ) . ' ' . rl_plural( count( $rl_parcels ), __( 'paczce', 'rajled' ), __( 'osobnych paczkach', 'rajled' ), __( 'osobnych paczkach', 'rajled' ) ) ) . '</strong>',
								esc_html( $rl_leads )
							);
							?>
						</span>
					</label>
				<?php endif; ?>
				<button type="submit" class="rl-btn rl-proceed__btn"><?php esc_html_e( 'Przejdź do dostawy i płatności', 'rajled' ); ?></button>
				<?php if ( $rl_multi ) : ?>
					<p class="rl-proceed__hint" data-rl-consent-hint><?php esc_html_e( 'Zaznacz potwierdzenie podziału na paczki, żeby przejść dalej.', 'rajled' ); ?></p>
				<?php endif; ?>
			</form>
			<p class="rl-summary__note"><?php esc_html_e( 'Koszt dostawy zależy od metody wybranej w następnym kroku.', 'rajled' ); ?></p>

			<?php do_action( 'woocommerce_cart_collaterals' ); ?>
		</aside>
	</div>

	<div class="rl-cartbar" data-rl-cartbar>
		<span class="rl-cartbar__total">
			<span><?php esc_html_e( 'Razem', 'rajled' ); ?></span>
			<strong><?php echo esc_html( rl_money( $rl_total ) ); ?></strong>
		</span>
		<button type="submit" form="rl-proceed" class="rl-btn rl-cartbar__btn"><?php esc_html_e( 'Dostawa i płatność', 'rajled' ); ?></button>
	</div>
</div>
<?php do_action( 'woocommerce_after_cart' ); ?>
