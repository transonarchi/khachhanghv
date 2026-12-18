<?php
/**
 * Module "Cộng sự" - thuộc nhóm modules/_shared/families/abi/ (dùng chung với abi, branch, espec, ispec).
 * Trang: chọn page template "Cộng sự" (branch.php, template ảo do Registry khai báo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/abi/class-abi-family.php';

return new HV_Abi_Family_Module( 'branch', [
	'title'         => 'Cộng sự',
	'template_file' => 'branch.php',
	'assets'        => [ // CSS/JS, xem View_Module::enqueue_assets()
		'version'      => '0.1',
		'css_template' => 'abi-family.css',
		'js_template'  => 'abi-family.js',
	],
	'caps_read_first' => true, // ô "Chỉ xem" đứng trước (như template cũ)
	'sub_term_global' => 'current_company', // mục con hiện trên tiêu đề trang
	// Khác biệt trong nhóm, xem HV_Abi_Family_Module::FAMILY_DEFAULTS.
	'family'          => [
		'context'           => [ 'global' => 'current_company', 'param' => 'company', 'taxonomy' => 'company' ], // bắt buộc khai báo
		'extra_fields'        => [ 'address', 'phone' ],
		'card_extra_fields'   => [ 'phone' ], // thẻ không in địa chỉ
		'note_mode'           => 'both',
		'images_skip_missing' => true,
	],
] );
