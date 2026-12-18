<?php
/**
 * Module "Khách Sạn" - thuộc nhóm modules/_shared/families/advisory/ (dùng chung với hotel, advisory).
 * Trang: chọn page template "Khách Sạn" (hotel.php, template ảo do Registry khai báo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/advisory/class-advisory-family.php';

return new HV_Advisory_Family_Module( 'hotel', [
	'title'         => 'Khách Sạn',
	'template_file' => 'hotel.php',
	'assets'        => [ // CSS/JS, xem View_Module::enqueue_assets()
		'version'      => '0.1',
		'css_template' => 'advisory-family.css',
		'js_template'  => 'advisory-family.js',
	],
	'sub_term_global' => 'current_hotel_project', // mục con hiện trên tiêu đề trang
	// Khác biệt trong nhóm, xem HV_Advisory_Family_Module::FAMILY_DEFAULTS.
	'family'          => [
		'context'    => [ 'global' => 'current_hotel_project', 'param' => 'hotel_project', 'taxonomy' => 'hotel_project' ], // bắt buộc khai báo
		'load_error' => 'inline', // lỗi mở modal sửa nhanh xử lý tại chỗ, không qua HV.showError
	],
] );
