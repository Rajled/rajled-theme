<?php
/**
 * Lista produktów – jeden szablon dla sklepu, kategorii, atrybutów („Zastosowanie”), tagów, marek i wyszukiwania
 * (decyzja 48). Makiety „Category” i „CategoryMobile”.
 *
 * Komputer: filtry w lewej kolumnie. Telefon: pasek „Filtry / Sortuj”, filtry w panelu na cały ekran
 * (bez JS panel otwiera się przez kotwicę #rl-filters).
 */
defined( 'ABSPATH' ) || exit;

$rl_ctx    = rl_archive_context();
$rl_found  = (int) $GLOBALS['wp_query']->found_posts;
$rl_active = rl_active_filters_count();
$rl_fast   = (bool) rajled_data()->fast_shipping_meta_query();
$rl_dobor  = (string) rl_option( 'rl_link_dobor', '' );
$rl_count  = $rl_found . ' ' . rl_plural( $rl_found, __( 'produkt', 'rajled' ), __( 'produkty', 'rajled' ), __( 'produktów', 'rajled' ) );
?>
<div class="rl-archive">
	<?php
	woocommerce_breadcrumb( array(
		'wrap_before' => '<nav class="rl-breadcrumb" aria-label="' . esc_attr__( 'Okruszki', 'rajled' ) . '"><p>',
		'wrap_after'  => '</p></nav>',
		'delimiter'   => ' <span aria-hidden="true">/</span> ',
	) );
	woocommerce_output_all_notices();
	?>

	<header class="rl-archive__head">
		<h1 class="rl-archive__title"><?php echo esc_html( $rl_ctx['title'] ); ?></h1>
		<?php if ( $rl_ctx['intro'] || ( 'category' === $rl_ctx['type'] && $rl_dobor ) ) : ?>
			<p class="rl-archive__intro">
				<?php echo esc_html( $rl_ctx['intro'] ); ?>
				<?php if ( 'category' === $rl_ctx['type'] && $rl_dobor ) : ?>
					<a href="<?php echo esc_url( $rl_dobor ); ?>"><?php esc_html_e( 'Nie wiesz, co wybrać? Dobierz z doradcą', 'rajled' ); ?></a>
				<?php endif; ?>
			</p>
		<?php endif; ?>

		<?php if ( $rl_ctx['chips'] ) : ?>
			<nav class="rl-chips" aria-label="<?php esc_attr_e( 'Kategorie', 'rajled' ); ?>">
				<?php foreach ( $rl_ctx['chips'] as $rl_chip ) : ?>
					<a class="rl-chip" href="<?php echo esc_url( $rl_chip['url'] ); ?>"<?php echo $rl_chip['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $rl_chip['label'] ); ?></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>
	</header>

	<div class="rl-archive__layout">
		<aside class="rl-filters" id="rl-filters" aria-labelledby="rl-filters-title" data-rl-filters>
			<div class="rl-filters__head">
				<h2 class="rl-filters__title" id="rl-filters-title"><?php esc_html_e( 'Filtry', 'rajled' ); ?></h2>
				<?php if ( $rl_active ) : ?>
					<a class="rl-filters__clear" href="<?php echo esc_url( rl_clear_filters_url() ); ?>"><?php esc_html_e( 'Wyczyść', 'rajled' ); ?></a>
				<?php endif; ?>
				<a class="rl-filters__close" href="#" data-rl-filters-close aria-label="<?php esc_attr_e( 'Zamknij filtry', 'rajled' ); ?>">✕</a>
			</div>

			<div class="rl-filters__body">
				<?php if ( $rl_fast ) : ?>
					<?php $rl_fast_on = rl_fast_only(); ?>
					<a class="rl-switch" role="switch" aria-checked="<?php echo $rl_fast_on ? 'true' : 'false'; ?>" href="<?php echo esc_url( $rl_fast_on ? remove_query_arg( array( 'szybka', 'paged', 'product-page' ) ) : add_query_arg( 'szybka', '1', remove_query_arg( array( 'paged', 'product-page' ) ) ) ); ?>">
						<span class="rl-switch__label"><?php esc_html_e( 'Wysyłka w 48 h', 'rajled' ); ?></span>
						<span class="rl-switch__track" aria-hidden="true"></span>
					</a>
				<?php endif; ?>
				<?php rajled_slot( 'archive.filters' ); ?>
			</div>

			<div class="rl-filters__foot">
				<a class="rl-btn rl-filters__apply" href="#" data-rl-filters-close>
					<?php
					/* translators: %s: „312 produktów” */
					echo esc_html( sprintf( __( 'Pokaż %s', 'rajled' ), $rl_count ) );
					?>
				</a>
			</div>
		</aside>

		<div class="rl-archive__main">
			<div class="rl-toolbar">
				<a class="rl-toolbar__filters" href="#rl-filters" data-rl-filters-open aria-controls="rl-filters">
					<?php esc_html_e( 'Filtry', 'rajled' ); ?>
					<?php if ( $rl_active ) : ?>
						<span class="rl-toolbar__badge"><?php echo (int) $rl_active; ?></span>
					<?php endif; ?>
				</a>
				<p class="rl-toolbar__count"><?php echo esc_html( $rl_count ); ?></p>
				<div class="rl-toolbar__sort">
					<?php woocommerce_catalog_ordering(); ?>
				</div>
			</div>

			<?php if ( woocommerce_product_loop() ) : ?>
				<ul class="rl-cards rl-grid" data-rl-grid>
					<?php
					$rl_i = 0;
					while ( have_posts() ) :
						the_post();
						$rl_prod = wc_get_product( get_the_ID() );
						if ( ! $rl_prod || ! $rl_prod->is_visible() ) {
							continue;
						}
						?>
						<li><?php rl_part( 'product-card', array( 'product' => $rl_prod, 'heading' => 'h2', 'eager' => $rl_i++ < 4, 'list' => ( is_search() ? 'Wyniki wyszukiwania' : ( is_tax() ? single_term_title( '', false ) : 'Sklep' ) ) ) ); ?></li>
					<?php endwhile; ?>
				</ul>

				<?php $rl_next = get_next_posts_page_link( (int) $GLOBALS['wp_query']->max_num_pages ); ?>
				<?php if ( $rl_next && get_query_var( 'paged', 1 ) < $GLOBALS['wp_query']->max_num_pages ) : ?>
					<p class="rl-more">
						<a class="rl-btn rl-btn--outline rl-more__btn" href="<?php echo esc_url( $rl_next ); ?>" data-rl-more><?php esc_html_e( 'Pokaż kolejne produkty', 'rajled' ); ?></a>
					</p>
				<?php endif; ?>
				<div data-rl-pagination><?php woocommerce_pagination(); ?></div>
			<?php else : ?>
				<div class="rl-empty">
					<p class="rl-empty__title">
						<?php echo $rl_active ? esc_html__( 'Brak produktów dla wybranych filtrów.', 'rajled' ) : esc_html__( 'Nie znaleźliśmy produktów.', 'rajled' ); ?>
					</p>
					<?php if ( $rl_active ) : ?>
						<a class="rl-btn rl-btn--outline" href="<?php echo esc_url( rl_clear_filters_url() ); ?>"><?php esc_html_e( 'Wyczyść filtry', 'rajled' ); ?></a>
					<?php elseif ( 'search' === $rl_ctx['type'] ) : ?>
						<p><?php esc_html_e( 'Sprawdź pisownię albo wpisz krótszą frazę, np. samą moc lub trzonek („GU10”, „10 W”).', 'rajled' ); ?></p>
						<?php get_product_search_form(); ?>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<?php rl_part( 'archive/seo', array( 'ctx' => $rl_ctx ) ); ?>
</div>
