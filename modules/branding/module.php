<?php
/**
 * Module "Bộ thương hiệu" - thuộc nhóm modules/_shared/families/branding/ (dùng chung với cservice).
 * Trang: chọn page template "Bộ thương hiệu" (branding.php, template ảo do Registry khai báo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/branding/class-branding-family.php';

return new HV_Branding_Family_Module( 'branding', [
	'title'         => 'Bộ thương hiệu',
	'template_file' => 'branding.php',
	'assets'        => [ // CSS/JS, xem View_Module::enqueue_assets()
		'version'      => '1.0',
		'style_deps'   => [ 'photoswipe', 'jquery-ui-theme' ],
		'script_deps'  => [ 'jquery', 'photoswipe-lightbox', 'jquery-ui-sortable' ],
		'css_template' => 'branding-family.css',
		'js_template'  => 'branding-family.js',
	],
	// Khác biệt trong nhóm, xem HV_Branding_Family_Module::FAMILY_DEFAULTS.
	'family'        => [
		'control_layout' => 'rows', // nút Gốc/Slides/Thư mục 2 hàng
		'editor_height'  => '560',
	],
] );
