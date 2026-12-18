<?php
/**
 * Module "Biển bảng" - thuộc nhóm modules/_shared/families/advert/ (dùng chung với advert, event, investment, billboard, work).
 * Trang: chọn page template "Biển bảng" (billboard.php, template ảo do Registry khai báo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/advert/class-advert-family.php';

return new HV_Advert_Family_Module( 'billboard', [
	'title'         => 'Biển bảng',
	'template_file' => 'billboard.php',
	'assets'        => [ // CSS/JS, xem View_Module::enqueue_assets()
		'version'      => '0.1',
		'css_template' => 'billboard-family.css',
		'js_template'  => 'advert-family.js',
	],
	'caps_read_first' => true, // ô "Chỉ xem" đứng trước (như template cũ)
	'sub_term_global' => 'current_construct', // mục con hiện trên tiêu đề trang
	// Khác biệt trong nhóm, xem HV_Advert_Family_Module::FAMILY_DEFAULTS. Khác nhóm: ghi chú là "Liên hệ" (số điện thoại + Zalo), editor cao 730, nút xóa file theo file_id.
	'family'          => [
		'context'         => [ 'global' => 'current_construct', 'param' => 'construct', 'taxonomy' => 'construct' ], // bắt buộc khai báo
		'editor_height'   => '730',
		'note_label'      => 'Liên hệ',
		'note_mode'       => 'contact', // nút số điện thoại + Zalo; đọc option phone_number_label, phone_number (không tiền tố)
		'file_state'      => 'id', // nút "Xóa file" bật theo file_id
		'raw_params'      => [ 'chunk_upload' ], // đọc tham số bằng get_param() nguyên giá trị
		'file_in_row'     => true, // khối "File công việc" nằm trong .row của form sửa nhanh
	],
] );
