<?php
/**
 * Module "QLDA" - thuộc nhóm modules/_shared/families/advisory/ (dùng chung với hotel, advisory).
 * Trang: chọn page template "QLDA" (advisory.php, template ảo do Registry khai báo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/advisory/class-advisory-family.php';

return new HV_Advisory_Family_Module( 'advisory', [
	'title'         => 'QLDA',
	'template_file' => 'advisory.php',
	'assets'        => [ // CSS/JS, xem View_Module::enqueue_assets()
		'version'      => '0.1',
		'css_template' => 'advisory-family.css',
		'js_template'  => 'advisory-family.js',
	],
	'caps_read_first' => true, // ô "Chỉ xem" đứng trước (như template cũ)
	'sub_term_global' => 'current_avproject', // mục con hiện trên tiêu đề trang
	// Khác biệt trong nhóm, xem HV_Advisory_Family_Module::FAMILY_DEFAULTS.
	'family'          => [
		'context'        => [ 'global' => 'current_avproject', 'param' => 'avproject', 'taxonomy' => 'avproject' ], // bắt buộc khai báo
		'zalo_groups'    => true, // thêm "Link nhóm zalo 1..5"
		'item_class_dup' => true, // thẻ có class <slug>-item-<id> lặp 2 lần (chép từ trước, giữ nguyên HTML)
	],
] );
