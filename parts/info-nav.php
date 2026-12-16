<?php
/**
 * Menu działu stron informacyjnych (grupy z menu stopki).
 *
 * @var array $args { groups: array }
 */
defined( 'ABSPATH' ) || exit;
?>
<?php foreach ( $args['groups'] as $rl_g ) : ?>
	<p class="rl-info__nav-h"><?php echo esc_html( $rl_g['title'] ); ?></p>
	<ul>
		<?php foreach ( $rl_g['items'] as $rl_i ) : ?>
			<li><a href="<?php echo esc_url( $rl_i['url'] ); ?>"<?php echo $rl_i['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $rl_i['title'] ); ?></a></li>
		<?php endforeach; ?>
	</ul>
<?php endforeach; ?>
