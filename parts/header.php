<?php
/**
 * Nagłówek: pasek informacyjny, logo, „Dobierz światło”, wyszukiwarka, przełącznik wyglądu, konto, koszyk, menu kategorii.
 */
defined( 'ABSPATH' ) || exit;

$rl_topbar = (string) rl_option( 'rl_pasek_gorny', '' );
$rl_dobor  = (string) rl_option( 'rl_link_dobor', '' );
$rl_logo_l = (int) rl_option( 'rl_logo_jasne', 0 );
$rl_logo_d = (int) rl_option( 'rl_logo_ciemne', 0 );
$rl_acc    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
$rl_cart   = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' );
?>
<?php if ( $rl_topbar ) : ?>
<div class="rl-topbar"><?php echo esc_html( $rl_topbar ); ?></div>
<?php endif; ?>
<header class="rl-header">
	<div class="rl-header__row rl-wrap">
		<button type="button" class="rl-iconbtn rl-menubtn" aria-expanded="false" aria-controls="rl-menu" data-rl-menu-toggle>
			<?php echo rl_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="rl-visually-hidden"><?php esc_html_e( 'Menu', 'rajled' ); ?></span>
		</button>

		<a class="rl-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			<?php if ( rl_logo_variant() ) : ?>
				<?php get_template_part( 'parts/logo/' . rl_logo_variant() ); ?>
			<?php elseif ( $rl_logo_l ) : ?>
				<?php echo wp_get_attachment_image( $rl_logo_l, 'full', false, array( 'class' => 'rl-logo__img rl-logo__img--light', 'alt' => '' ) ); ?>
				<?php echo wp_get_attachment_image( $rl_logo_d ?: $rl_logo_l, 'full', false, array( 'class' => 'rl-logo__img rl-logo__img--dark', 'alt' => '' ) ); ?>
			<?php elseif ( has_custom_logo() ) : ?>
				<?php echo wp_get_attachment_image( (int) get_theme_mod( 'custom_logo' ), 'full', false, array( 'class' => 'rl-logo__img', 'alt' => '' ) ); ?>
			<?php else : ?>
				<span class="rl-logo__text"><?php bloginfo( 'name' ); ?></span>
			<?php endif; ?>
		</a>

		<?php if ( $rl_dobor ) : ?>
			<a class="rl-pill" href="<?php echo esc_url( $rl_dobor ); ?>"><?php esc_html_e( 'Dobierz światło', 'rajled' ); ?></a>
		<?php endif; ?>

		<div class="rl-search">
			<?php
			if ( shortcode_exists( 'fibosearch' ) ) {
				echo do_shortcode( '[fibosearch]' ); // wyszukiwarka FiboSearch (zostaje w v1)
			} elseif ( function_exists( 'get_product_search_form' ) ) {
				get_product_search_form();
			} else {
				get_search_form();
			}
			?>
		</div>

		<nav class="rl-utility" aria-label="<?php esc_attr_e( 'Linki pomocnicze', 'rajled' ); ?>">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'utility',
				'container'      => false,
				'menu_class'     => 'rl-utility__menu',
				'depth'          => 1,
				'fallback_cb'    => false,
			) );
			?>
		</nav>

		<div class="rl-header__actions">
			<?php rajled_slot( 'header.trust' ); ?>
			<?php if ( rl_theme_toggle_enabled() ) : ?>
				<button type="button" class="rl-iconbtn rl-theme-toggle" data-rl-theme-toggle aria-label="<?php esc_attr_e( 'Zmień wygląd: jasny lub ciemny', 'rajled' ); ?>">
					<span class="rl-theme-toggle__moon"><?php echo rl_icon( 'moon' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<span class="rl-theme-toggle__sun"><?php echo rl_icon( 'sun' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				</button>
			<?php endif; ?>
			<a class="rl-iconbtn" href="<?php echo esc_url( $rl_acc ); ?>" aria-label="<?php esc_attr_e( 'Moje konto', 'rajled' ); ?>"><?php echo rl_icon( 'user' ); // phpcs:ignore ?></a>
			<a class="rl-cartlink" href="<?php echo esc_url( $rl_cart ); ?>">
				<?php echo rl_icon( 'cart' ); // phpcs:ignore ?>
				<span class="rl-visually-hidden"><?php esc_html_e( 'Koszyk', 'rajled' ); ?></span>
				<span class="rl-cart-count"><?php echo (int) rl_cart_count(); ?></span>
			</a>
		</div>
	</div>

	<?php /* Na komputerze: pasek kategorii. Na telefonie: panel z lewej (przycisk „Menu”); bez JS – przewijany pasek. */ ?>
	<div class="rl-menu" id="rl-menu" data-rl-menu>
		<div class="rl-menu__head">
			<p class="rl-menu__title"><?php esc_html_e( 'Menu', 'rajled' ); ?></p>
			<button type="button" class="rl-iconbtn rl-menu__close" data-rl-menu-close aria-label="<?php esc_attr_e( 'Zamknij menu', 'rajled' ); ?>"><?php echo rl_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		</div>
		<nav class="rl-catnav rl-wrap" aria-label="<?php esc_attr_e( 'Kategorie', 'rajled' ); ?>">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'rl-catnav__menu',
				'depth'          => 2,
				'fallback_cb'    => false,
			) );
			?>
		</nav>
		<div class="rl-menu__extra">
			<?php if ( $rl_dobor ) : ?>
				<a class="rl-pill rl-menu__dobor" href="<?php echo esc_url( $rl_dobor ); ?>"><?php esc_html_e( 'Dobierz światło', 'rajled' ); ?></a>
			<?php endif; ?>
			<?php
			wp_nav_menu( array(
				'theme_location' => 'utility',
				'container'      => false,
				'menu_class'     => 'rl-menu__links',
				'depth'          => 1,
				'fallback_cb'    => false,
			) );
			?>
			<a class="rl-menu__account" href="<?php echo esc_url( $rl_acc ); ?>"><?php esc_html_e( 'Moje konto', 'rajled' ); ?></a>
		</div>
	</div>
	<div class="rl-menu__backdrop" data-rl-menu-close hidden></div>
</header>
