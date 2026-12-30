<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once get_template_directory() . '/inc/plugin-bridge.php';
require_once get_template_directory() . '/inc/blog-sidebar.php';
require_once get_template_directory() . '/inc/legacy-shortcodes.php';
require_once get_template_directory() . '/inc/contact-blocks.php';
require_once get_template_directory() . '/inc/krv-lang.php';
require_once get_template_directory() . '/inc/admin-sticky.php';
require_once get_template_directory() . '/inc/plugin-page-shell.php';
require_once get_template_directory() . '/inc/enqueue-assets.php';
require_once get_template_directory() . '/inc/performance-frontend.php';
require_once get_template_directory() . '/inc/krv-assistant.php';
require_once get_template_directory() . '/inc/krv-rag-demo.php';
require_once get_template_directory() . '/inc/krv-cookie.php';
require_once get_template_directory() . '/inc/krv-video-facade.php';
require_once get_template_directory() . '/inc/auto-toc.php';
require_once get_template_directory() . '/inc/entry-meta.php';
require_once get_template_directory() . '/inc/service-offer.php';
require_once get_template_directory() . '/inc/ny-header.php';

/**
 * Header Telegram social link: channel (subscribe), not personal DM.
 */
add_filter( 'render_block', 'drslon_header_telegram_channel_a11y', 10, 2 );
function drslon_header_telegram_channel_a11y( $block_content, $block ) {
	if ( empty( $block['blockName'] ) || 'core/social-link' !== $block['blockName'] ) {
		return $block_content;
	}

	if ( empty( $block['attrs']['service'] ) || 'telegram' !== $block['attrs']['service'] ) {
		return $block_content;
	}

	if ( false === strpos( $block_content, 'drslon_channel' ) ) {
		return $block_content;
	}

	if ( false !== strpos( $block_content, 'aria-label=' ) ) {
		return $block_content;
	}

	return preg_replace(
		'/<a\s+/',
		'<a aria-label="Telegram-канал" title="Telegram-канал" ',
		$block_content,
		1
	);
}

/* =============================================
   Настройка количества постов на страницах рубрик
   ============================================= */
function drslon_sanitize_posts_per_category( $value ): int {
	return max( 1, min( 48, (int) $value ) );
}

add_action( 'customize_register', 'drslon_customize_category_posts' );
function drslon_customize_category_posts( $wp_customize ) {

	$wp_customize->add_section(
		'drslon_category_section',
		array(
			'title'    => 'Страницы рубрик',
			'priority' => 130,
		)
	);

	$wp_customize->add_setting(
		'drslon_posts_per_category',
		array(
			'default'           => 12,
			'sanitize_callback' => 'drslon_sanitize_posts_per_category',
		)
	);

	$wp_customize->add_control(
		'drslon_posts_per_category',
		array(
			'label'       => 'Количество постов на странице рубрики',
			'section'     => 'drslon_category_section',
			'type'        => 'number',
			'input_attrs' => array(
				'min'  => 1,
				'max'  => 48,
				'step' => 1,
			),
		)
	);
}

/* =============================================
   Количество постов на страницах рубрик
   ============================================= */
add_action( 'pre_get_posts', 'drslon_set_posts_per_category' );
function drslon_set_posts_per_category( $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->is_category() ) {
		$posts_per_page = drslon_sanitize_posts_per_category( get_theme_mod( 'drslon_posts_per_category', 12 ) );
		$query->set( 'posts_per_page', $posts_per_page );
	}
}

/* =============================================
   Выбор количества колонок на страницах рубрик
   ============================================= */
function drslon_sanitize_category_columns( $value ): string {
	$value = (string) $value;

	return in_array( $value, array( '1', '2' ), true ) ? $value : '2';
}

add_action( 'customize_register', 'drslon_customize_category_layout' );
function drslon_customize_category_layout( $wp_customize ) {

	$wp_customize->add_setting(
		'drslon_category_columns',
		array(
			'default'           => '2',
			'sanitize_callback' => 'drslon_sanitize_category_columns',
		)
	);

	$wp_customize->add_control(
		'drslon_category_columns',
		array(
			'label'   => 'Количество колонок в рубрике',
			'section' => 'drslon_category_section',
			'type'    => 'select',
			'choices' => array(
				'1' => '1 колонка',
				'2' => '2 колонки',
			),
		)
	);
}

/* =============================================
   Добавляем класс колонок для страниц рубрик
   ============================================= */
add_filter( 'body_class', 'drslon_category_columns_body_class' );
function drslon_category_columns_body_class( $classes ) {
	if ( is_category() ) {
		$columns   = drslon_sanitize_category_columns( get_theme_mod( 'drslon_category_columns', '2' ) );
		$classes[] = 'category-columns-' . $columns;
	}
	return $classes;
}
