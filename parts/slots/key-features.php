<?php
/**
 * Slot product.key_features – kluczowe cechy produktu.
 *
 * @var array $args { features: array<int, array{key:string,label:string,value:string}> }
 */
defined( 'ABSPATH' ) || exit;
?>
<ul class="rl-features">
	<?php foreach ( (array) ( $args['features'] ?? array() ) as $rl_f ) : ?>
		<li class="rl-features__item" data-key="<?php echo esc_attr( $rl_f['key'] ); ?>">
			<span class="rl-features__label"><?php echo esc_html( $rl_f['label'] ); ?></span>
			<span class="rl-features__value"><?php echo esc_html( $rl_f['value'] ); ?></span>
		</li>
	<?php endforeach; ?>
</ul>
