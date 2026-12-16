<?php
/**
 * Menu konta z ikonami. Telefon: pasek zakładek przewijany w bok.
 *
 * @see woocommerce/templates/myaccount/navigation.php (9.3)
 */
defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_account_navigation' );
?>
<nav class="woocommerce-MyAccount-navigation rl-acc-nav" aria-label="<?php esc_attr_e( 'Strony konta', 'rajled' ); ?>">
	<ul>
		<?php foreach ( wc_get_account_menu_items() as $rl_endpoint => $rl_label ) : ?>
			<li class="<?php echo esc_attr( wc_get_account_menu_item_classes( $rl_endpoint ) ); ?>">
				<a href="<?php echo esc_url( wc_get_account_endpoint_url( $rl_endpoint ) ); ?>"<?php echo wc_is_current_account_menu_item( $rl_endpoint ) ? ' aria-current="page"' : ''; ?>>
					<?php echo rl_account_icon( $rl_endpoint ); // phpcs:ignore WordPress.Security.EscapeOutput -- SVG z motywu ?>
					<span><?php echo esc_html( $rl_label ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
<?php do_action( 'woocommerce_after_account_navigation' ); ?>
