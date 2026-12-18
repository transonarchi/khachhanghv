<?php
/**
 * Module "Sự kiện" - thuộc nhóm modules/_shared/families/advert/ (dùng chung với advert, event, investment, billboard, work).
 * Trang: chọn page template "Sự kiện" (event.php, template ảo do Registry khai báo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/advert/class-advert-family.php';

return new HV_Advert_Family_Module( 'event', [
	'title'         => 'Sự kiện',
	'template_file' => 'event.php',
	'assets'        => [ // CSS/JS, xem View_Module::enqueue_assets()
		'version'      => '0.1',
		'css_template' => 'billboard-family.css',
		'js_template'  => 'advert-family.js',
	],
	'sub_term_global' => 'current_customer', // mục con hiện trên tiêu đề trang
	// Khác biệt trong nhóm, xem HV_Advert_Family_Module::FAMILY_DEFAULTS. Khác nhóm: form sửa nhanh dùng bố cục lồng.
	'family'          => [
		'context'         => [ 'global' => 'current_customer', 'param' => 'customer', 'taxonomy' => 'customer' ], // bắt buộc khai báo
		'form_nested'     => true, // form sửa nhanh bố cục lồng .sticky-top > .mb-3
	],
] );
