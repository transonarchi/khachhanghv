<?php
/**
 * Module "Quy cách" - thuộc nhóm modules/_shared/families/abi/ (dùng chung với abi, branch, espec, ispec).
 * Trang: chọn page template "Quy cách" (abi.php, template ảo do Registry khai báo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/abi/class-abi-family.php';

return new HV_Abi_Family_Module( 'abi', [
	'title'         => 'Quy cách',
	'template_file' => 'abi.php',
	'assets'        => [ // CSS/JS, xem View_Module::enqueue_assets()
		'version'      => '0.1',
		'css_template' => 'abi-family.css',
		'js_template'  => 'abi-family.js',
	],
	'caps_read_first' => true, // ô "Chỉ xem" đứng trước (như template cũ)
	'sub_term_global' => 'current_abi_type', // mục con hiện trên tiêu đề trang
	// Khác biệt trong nhóm, xem HV_Abi_Family_Module::FAMILY_DEFAULTS.
	'family'          => [
		'context'           => [ 'global' => 'current_abi_type', 'param' => 'abi_type', 'taxonomy' => 'abi_type' ], // bắt buộc khai báo
		'extra_fields'      => [ 'address', 'phone' ],
		'card_extra_fields' => [ 'address', 'phone' ],
		'note_mode'         => 'both',
		'card_media_class'  => 'me-2',
		'form_right_class'  => 'sticky-top',
		'delete_info_save'  => true, // L3: sau xóa tệp gọi get_abi_info không truyền false (đóng modal sửa nhanh), giữ nguyên chưa chuẩn hóa
	],
] );
