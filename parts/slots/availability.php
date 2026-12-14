<?php
/**
 * Slot product.availability – dostępność i termin (dane z rajled_data()->availability()).
 *
 * @var array $args { product: WC_Product, data: array }
 */
defined( 'ABSPATH' ) || exit;

$rl_d = $args['data'] ?? array();
if ( ! $rl_d ) {
	return;
}
$rl_status = $rl_d['status'] ?? 'outofstock';

/* Źródła dla JS (przeliczenie przy zmianie ilości na karcie produktu). */
$rl_js = array_map( fn( $s ) => array( 'qty' => (int) $s['qty'], 'lead' => rl_lead_label( $s['lead'] ), 'key' => $s['lead']['unit'] . $s['lead']['max'] ), $rl_d['sources'] ?? array() );
?>
<div class="rl-avail rl-avail--<?php echo esc_attr( $rl_d['is_split'] ? 'split' : $rl_status ); ?>" data-rl-avail="<?php echo esc_attr( (string) wp_json_encode( array( 'status' => $rl_status, 'sources' => $rl_js ) ) ); ?>" aria-live="polite">
	<?php if ( 'instock' === $rl_status && empty( $rl_d['is_split'] ) ) : ?>
		<p class="rl-avail__title"><?php echo esc_html( rl_lead_label( $rl_d['fastest'] ) ); ?></p>
	<?php elseif ( 'instock' === $rl_status ) : ?>
		<p class="rl-avail__title"><?php esc_html_e( 'Dostawa w częściach', 'rajled' ); ?></p>
		<ul class="rl-avail__parts">
			<?php foreach ( $rl_d['split'] as $rl_part ) : ?>
				<li>
					<?php
					/* translators: 1: liczba sztuk, 2: termin */
					echo esc_html( sprintf( __( '%1$d szt. – %2$s', 'rajled' ), (int) $rl_part['qty'], mb_strtolower( rl_lead_label( $rl_part['lead'] ) ) ) );
					?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php elseif ( 'backorder' === $rl_status ) : ?>
		<p class="rl-avail__title"><?php esc_html_e( 'Na zamówienie', 'rajled' ); ?></p>
	<?php else : ?>
		<p class="rl-avail__title"><?php esc_html_e( 'Chwilowo niedostępny', 'rajled' ); ?></p>
		<?php if ( ! empty( $rl_d['restock_date'] ) ) : ?>
			<p class="rl-avail__note">
				<?php
				/* translators: %s: data */
				echo esc_html( sprintf( __( 'Spodziewana dostawa do hurtowni: %s', 'rajled' ), $rl_d['restock_date'] ) );
				?>
			</p>
		<?php endif; ?>
	<?php endif; ?>
</div>
