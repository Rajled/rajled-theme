<?php
/**
 * Strona główna (makiety „HomeSwitch” i „HomeSwitchMobile”).
 * Hero w wariancie jasnym/ciemnym (data-theme, inc/theme-mode.php), hasła z Trusted Shops, pomieszczenia,
 * kategorie, asystent doboru, „Polecamy”, poradniki, opinie. Treści z pól ACF „Strona główna” (inc/home.php).
 */
defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="rl-home">
	<?php
	rajled_slot( 'home.hero' );
	rl_part( 'home/slogans' );
	?>
	<div class="rl-wrap rl-home__body">
		<?php
		rl_part( 'home/rooms' );
		rl_part( 'home/categories' );
		rl_part( 'home/assistant' );
		rl_part( 'home/products' );
		rl_part( 'home/guides' );
		rl_part( 'home/reviews' );
		?>
	</div>
</div>
<?php
get_footer();
