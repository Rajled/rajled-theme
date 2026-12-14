<?php
/**
 * Sekcja „Uzupełnij zestaw”: ten produkt + akcesoria z checkboxami, suma, „Dodaj zestaw do koszyka”.
 * Formularz działa bez JavaScriptu (obsługa w inc/product.php); JS tylko liczy sumę.
 * Produkty z wariantami nie mają checkboxa – link do ich karty.
 *
 * @var array $args { product: WC_Product, items: array<int, array{id:int,qty?:int,note?:string}> }
 */
defined( 'ABSPATH' ) || exit;

$rl_p    = $args['product'];
$rl_rows = array();

if ( $rl_p->is_type( 'simple' ) && $rl_p->is_purchasable() && $rl_p->is_in_stock() ) {
	$rl_rows[] = array( 'product' => $rl_p, 'qty' => 1, 'note' => __( 'Ten produkt', 'rajled' ), 'main' => true );
}
foreach ( $args['items'] as $rl_it ) {
	$rl_x = wc_get_product( $rl_it['id'] );
	if ( $rl_x && $rl_x->is_visible() && $rl_x->get_id() !== $rl_p->get_id() ) {
		$rl_rows[] = array( 'product' => $rl_x, 'qty' => max( 1, (int) ( $rl_it['qty'] ?? 1 ) ), 'note' => (string) ( $rl_it['note'] ?? '' ), 'main' => false );
	}
}
if ( ! array_filter( $rl_rows, fn( $r ) => ! $r['main'] ) ) {
	return; // same „ten produkt” bez akcesoriów – nie ma czego zestawiać
}

rl_section_open( 'zestaw', __( 'Uzupełnij zestaw', 'rajled' ), true, 'rl-sec--kit' );
?>
<p class="rl-sec__intro"><?php esc_html_e( 'Produkty dobrane do tego modelu. Odznacz te, których nie potrzebujesz.', 'rajled' ); ?></p>
<form class="rl-kit" method="post" action="<?php echo esc_url( $rl_p->get_permalink() ); ?>" data-rl-kit>
	<?php wp_nonce_field( 'rl_kit', 'rl_kit_nonce' ); ?>
	<ul class="rl-kit__list">
		<?php foreach ( $rl_rows as $rl_i => $rl_r ) : ?>
			<?php
			$rl_x     = $rl_r['product'];
			$rl_ok    = $rl_x->is_type( 'simple' ) && $rl_x->is_purchasable() && $rl_x->is_in_stock();
			$rl_price = (float) wc_get_price_to_display( $rl_x ) * $rl_r['qty'];
			$rl_fid   = 'rl-kit-' . $rl_x->get_id();
			?>
			<li class="rl-kit__item">
				<?php if ( $rl_ok ) : ?>
					<input type="checkbox" id="<?php echo esc_attr( $rl_fid ); ?>" name="rl_kit[<?php echo (int) $rl_x->get_id(); ?>]" value="<?php echo (int) $rl_r['qty']; ?>" data-price="<?php echo esc_attr( (string) $rl_price ); ?>" checked<?php echo $rl_r['main'] ? ' disabled' : ''; ?>>
					<?php if ( $rl_r['main'] ) : ?>
						<input type="hidden" name="rl_kit[<?php echo (int) $rl_x->get_id(); ?>]" value="1">
					<?php endif; ?>
				<?php else : ?>
					<span class="rl-kit__nocheck" aria-hidden="true"></span>
				<?php endif; ?>
				<span class="rl-kit__img"><?php echo $rl_x->get_image( 'thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<span class="rl-kit__body">
					<?php if ( $rl_r['main'] ) : ?>
						<label for="<?php echo esc_attr( $rl_fid ); ?>" class="rl-kit__name"><?php echo esc_html( $rl_x->get_name() ); ?></label>
					<?php elseif ( $rl_ok ) : ?>
						<label for="<?php echo esc_attr( $rl_fid ); ?>" class="rl-kit__name"><?php echo esc_html( $rl_x->get_name() ); ?></label>
						<a class="rl-kit__more" href="<?php echo esc_url( $rl_x->get_permalink() ); ?>"><?php esc_html_e( 'Zobacz produkt', 'rajled' ); ?></a>
					<?php else : ?>
						<a class="rl-kit__name" href="<?php echo esc_url( $rl_x->get_permalink() ); ?>"><?php echo esc_html( $rl_x->get_name() ); ?></a>
					<?php endif; ?>
					<span class="rl-kit__note">
						<?php
						echo esc_html( trim( ( $rl_r['qty'] > 1 ? '× ' . $rl_r['qty'] . ' ' : '' ) . $rl_r['note'] ) );
						if ( ! $rl_ok ) {
							echo esc_html( ( $rl_r['note'] || $rl_r['qty'] > 1 ? ' · ' : '' ) . ( $rl_x->is_type( 'variable' ) ? __( 'wybierz wariant na karcie produktu', 'rajled' ) : __( 'chwilowo niedostępny', 'rajled' ) ) );
						}
						?>
					</span>
				</span>
				<span class="rl-kit__price"><?php echo $rl_price > 0 ? esc_html( rl_money( $rl_price ) ) : ''; ?></span>
			</li>
		<?php endforeach; ?>
	</ul>
	<p class="rl-kit__total">
		<span><?php esc_html_e( 'Razem', 'rajled' ); ?> <span data-rl-kit-count></span></span>
		<strong data-rl-kit-total></strong>
	</p>
	<button type="submit" name="rl_kit_add" value="1" class="rl-btn rl-btn--outline rl-kit__submit"><?php esc_html_e( 'Dodaj zestaw do koszyka', 'rajled' ); ?></button>
</form>
<?php
rl_section_close();
