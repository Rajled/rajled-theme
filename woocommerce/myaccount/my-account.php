<?php
/**
 * Moje konto – układ: menu (komputer: kolumna po lewej, telefon: przewijany pasek zakładek) + treść.
 *
 * @see woocommerce/templates/myaccount/my-account.php (11.3)
 */
defined( 'ABSPATH' ) || exit;
?>
<div class="rl-acc">
	<header class="rl-acc__head">
		<h1 class="rl-acc__title"><?php esc_html_e( 'Moje konto', 'rajled' ); ?></h1>
		<?php $rl_user = wp_get_current_user(); ?>
		<?php if ( $rl_user->exists() ) : ?>
			<p class="rl-acc__who"><?php echo esc_html( $rl_user->user_email ); ?></p>
		<?php endif; ?>
	</header>
	<div class="rl-acc__layout">
		<?php do_action( 'woocommerce_account_navigation' ); ?>
		<div class="woocommerce-MyAccount-content rl-acc__content">
			<?php do_action( 'woocommerce_account_content' ); ?>
		</div>
	</div>
</div>
