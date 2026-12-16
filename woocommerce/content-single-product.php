<?php
/**
 * Karta produktu (makieta „Main” i „Mobile”).
 *
 * Układ: galeria + zakup, nawigacja sekcji, sekcje (Opis, Parametry, Zestaw, Dokumenty, Opinie, FAQ), podobne produkty.
 * Na telefonie sekcje są rozwijane (details), na komputerze zawsze otwarte. Dane wyłącznie przez rajled_data().
 * Akcje WooCommerce zostają (wtyczki, dane strukturalne) – domyślne elementy WooCommerce są zdjęte w inc/product.php.
 */
defined( 'ABSPATH' ) || exit;

global $product;

do_action( 'woocommerce_before_single_product' );

if ( post_password_required() ) {
	echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput
	return;
}

$rl_data   = rajled_data();
$rl_desc   = $rl_data->description( $product );
$rl_params = $rl_data->parameters( $product );
$rl_docs   = $rl_data->documents( $product );
$rl_faq    = $rl_data->faq( $product );
$rl_kit    = $rl_data->recommendations( $product, 'bundle', 5 );
$rl_rev    = wc_reviews_enabled() && comments_open();

/* Sekcje w kolejności z makiety; nawigacja pokazuje tylko te, które mają treść. */
$rl_sections = array_filter( array(
	'opis'       => ( $rl_desc['lead'] || $rl_desc['sections'] || $rl_desc['html'] ) ? __( 'Opis', 'rajled' ) : '',
	'parametry'  => $rl_params ? __( 'Parametry', 'rajled' ) : '',
	'zestaw'     => $rl_kit ? __( 'Zestaw', 'rajled' ) : '',
	'dokumenty'  => ( $rl_docs['files'] || $rl_docs['eprel'] ) ? __( 'Dokumenty', 'rajled' ) : '',
	'opinie'     => $rl_rev ? __( 'Opinie', 'rajled' ) : '',
	'faq'        => $rl_faq ? __( 'FAQ', 'rajled' ) : '',
) );
?>
<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'rl-product', $product ); ?>>

	<?php
	woocommerce_breadcrumb( array(
		'wrap_before' => '<nav class="rl-breadcrumb" aria-label="' . esc_attr__( 'Okruszki', 'rajled' ) . '"><p>',
		'wrap_after'  => '</p></nav>',
		'delimiter'   => ' <span aria-hidden="true">/</span> ',
	) );
	?>

	<section class="rl-product__top">
		<?php rl_part( 'product/gallery', array( 'product' => $product ) ); ?>

		<div class="rl-product__summary">
			<?php rl_part( 'product/heading', array( 'product' => $product ) ); ?>
			<?php rajled_slot( 'product.key_features', array( 'product' => $product ) ); ?>
			<?php rl_part( 'product/buy', array( 'product' => $product ) ); ?>
			<?php rl_part( 'product/better', array( 'product' => $product ) ); ?>
			<?php rl_part( 'product/benefits' ); ?>

			<div class="rl-product__extra">
				<?php
				/* Elementy dodawane przez wtyczki (np. informacje prawne, dane strukturalne). */
				do_action( 'woocommerce_before_single_product_summary' );
				do_action( 'woocommerce_single_product_summary' );
				?>
			</div>
		</div>
	</section>

	<?php if ( count( $rl_sections ) > 1 ) : ?>
		<nav class="rl-product__tabs" aria-label="<?php esc_attr_e( 'Sekcje produktu', 'rajled' ); ?>">
			<?php foreach ( $rl_sections as $rl_id => $rl_label ) : ?>
				<a href="#<?php echo esc_attr( $rl_id ); ?>"><?php echo esc_html( $rl_label ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>

	<div class="rl-product__body" style="--rl-sec-rows: <?php echo (int) max( 1, count( $rl_sections ) - ( isset( $rl_sections['zestaw'] ) ? 1 : 0 ) ); ?>">
		<?php
		if ( isset( $rl_sections['opis'] ) ) {
			rl_part( 'product/description', array( 'desc' => $rl_desc ) );
		}
		if ( isset( $rl_sections['parametry'] ) ) {
			rl_part( 'product/parameters', array( 'groups' => $rl_params, 'product' => $product ) );
		}
		if ( isset( $rl_sections['zestaw'] ) ) {
			rl_part( 'product/kit', array( 'product' => $product, 'items' => $rl_kit ) );
		}
		if ( isset( $rl_sections['dokumenty'] ) ) {
			rl_part( 'product/documents', array( 'docs' => $rl_docs ) );
		}
		if ( isset( $rl_sections['opinie'] ) ) {
			rl_part( 'product/reviews', array( 'product' => $product ) );
		}
		if ( isset( $rl_sections['faq'] ) ) {
			rl_part( 'product/faq', array( 'faq' => $rl_faq ) );
		}
		?>
	</div>

	<?php rl_part( 'product/guides', array( 'product' => $product ) ); ?>
	<?php rl_part( 'product/similar', array( 'product' => $product ) ); ?>

	<?php do_action( 'woocommerce_after_single_product_summary' ); ?>

	<?php rl_part( 'product/sticky', array( 'product' => $product ) ); ?>
</div>

<?php do_action( 'woocommerce_after_single_product' ); ?>
