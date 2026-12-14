<?php
/**
 * Galeria produktu: miniatury z boku (komputer), przewijane zdjęcia z licznikiem (telefon).
 * Kolejność: zdjęcie główne, galeria, rysunek techniczny, etykieta energetyczna (pola ACF).
 *
 * @var array $args { product: WC_Product }
 */
defined( 'ABSPATH' ) || exit;

$rl_p   = $args['product'];
$rl_ids = array_filter( array_merge( array( $rl_p->get_image_id() ), $rl_p->get_gallery_image_ids() ) );
$rl_lab = array();

foreach ( array( 'rl_rysunek' => __( 'Rysunek', 'rajled' ), 'rl_etykieta' => __( 'Etykieta', 'rajled' ) ) as $rl_field => $rl_label ) {
	$rl_extra = (int) rl_field( $rl_field, $rl_p->get_id() );
	if ( $rl_extra && ! in_array( $rl_extra, $rl_ids, true ) ) {
		$rl_ids[]             = $rl_extra;
		$rl_lab[ $rl_extra ] = $rl_label;
	}
}
$rl_ids   = array_values( array_unique( array_map( 'intval', $rl_ids ) ) );
$rl_count = count( $rl_ids );
$rl_name  = $rl_p->get_name();
?>
<div class="rl-gallery" data-rl-gallery>
	<?php if ( $rl_count > 1 ) : ?>
		<div class="rl-gallery__thumbs" role="list">
			<?php foreach ( $rl_ids as $rl_i => $rl_id ) : ?>
				<button type="button" class="rl-gallery__thumb" role="listitem" data-rl-goto="<?php echo (int) $rl_i; ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: numer, 2: liczba */ __( 'Zdjęcie %1$d z %2$d', 'rajled' ), $rl_i + 1, $rl_count ) ); ?>"<?php echo 0 === $rl_i ? ' aria-current="true"' : ''; ?>>
					<?php echo wp_get_attachment_image( $rl_id, 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ); ?>
					<?php if ( isset( $rl_lab[ $rl_id ] ) ) : ?>
						<span class="rl-gallery__tag"><?php echo esc_html( $rl_lab[ $rl_id ] ); ?></span>
					<?php endif; ?>
				</button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<div class="rl-gallery__stage">
		<div class="rl-gallery__track" data-rl-track tabindex="0" aria-label="<?php esc_attr_e( 'Zdjęcia produktu', 'rajled' ); ?>">
			<?php if ( ! $rl_ids ) : ?>
				<div class="rl-gallery__slide"><?php echo wc_placeholder_img( 'rl-gallery' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<?php endif; ?>
			<?php foreach ( $rl_ids as $rl_i => $rl_id ) : ?>
				<?php $rl_full = wp_get_attachment_image_url( $rl_id, 'full' ); ?>
				<a class="rl-gallery__slide" href="<?php echo esc_url( (string) $rl_full ); ?>" target="_blank" rel="noopener">
					<?php
					echo wp_get_attachment_image( $rl_id, 'rl-gallery', false, array(
						'alt'           => get_post_meta( $rl_id, '_wp_attachment_image_alt', true ) ?: ( $rl_name . ( $rl_i ? ' – ' . ( $rl_lab[ $rl_id ] ?? ( $rl_i + 1 ) ) : '' ) ),
						'loading'       => 0 === $rl_i ? 'eager' : 'lazy',
						'fetchpriority' => 0 === $rl_i ? 'high' : 'auto',
						'sizes'         => '(max-width: 900px) 100vw, 640px',
					) );
					?>
				</a>
			<?php endforeach; ?>
		</div>
		<?php if ( $rl_p->is_on_sale() ) : ?>
			<span class="rl-badge rl-badge--sale rl-gallery__badge"><?php esc_html_e( 'Promocja', 'rajled' ); ?></span>
		<?php endif; ?>
		<?php if ( $rl_count > 1 ) : ?>
			<span class="rl-gallery__counter" aria-hidden="true"><span data-rl-current>1</span>/<?php echo (int) $rl_count; ?></span>
		<?php endif; ?>
	</div>
</div>
