<?php
/**
 * Nagłówek strony.
 */
defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?> data-theme="light">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="rl-skip" href="#main"><?php esc_html_e( 'Przejdź do treści', 'rajled' ); ?></a>
<?php rl_part( 'header' ); ?>
<main id="main" class="rl-main">
