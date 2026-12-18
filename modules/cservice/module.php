<?php
/**
 * Module "CSKH" - thuộc nhóm modules/_shared/families/branding/ (dùng chung với branding).
 * Trang: chọn page template "CSKH" (cservice.php, template ảo do Registry khai báo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/branding/class-branding-family.php';

return new HV_Branding_Family_Module( 'cservice', [
	'title'         => 'CSKH',
	'template_file' => 'cservice.php',
	'assets'        => [ // CSS/JS, xem View_Module::enqueue_assets()
		'version'      => '1.1',
		'style_deps'   => [ 'photoswipe', 'jquery-ui-theme' ],
		'script_deps'  => [ 'jquery', 'photoswipe-lightbox', 'jquery-ui-sortable' ],
		'css_template' => 'branding-family.css',
		'js_template'  => 'branding-family.js',
	],
	// Khác biệt trong nhóm, xem HV_Branding_Family_Module::FAMILY_DEFAULTS.
	'family'        => [
		'content_formatter' => 'the_content', // popover "ÁP DỤNG" dùng wp_get_the_content()
	],
] );
