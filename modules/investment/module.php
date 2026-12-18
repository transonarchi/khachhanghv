<?php
/**
 * Module "Đầu tư" - thuộc nhóm modules/_shared/families/advert/ (dùng chung với advert, event, investment, billboard, work).
 * Trang: chọn page template "Đầu tư" (investment.php, template ảo do Registry khai báo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/advert/class-advert-family.php';

return new HV_Advert_Family_Module( 'investment', [
	'title'         => 'Đầu tư',
	'template_file' => 'investment.php',
	'assets'        => [ // CSS/JS, xem View_Module::enqueue_assets()
		'version'      => '0.1',
		'css_template' => 'advert-family.css',
		'js_template'  => 'advert-family.js',
	],
	'sub_term_global' => 'current_investor', // mục con hiện trên tiêu đề trang
	// Khác biệt trong nhóm, xem HV_Advert_Family_Module::FAMILY_DEFAULTS. Khác nhóm: ghi chú hai dòng, nút xóa file theo file_id, form sửa nhanh bố cục lồng.
	'family'          => [
		'context'         => [ 'global' => 'current_investor', 'param' => 'investor', 'taxonomy' => 'investor' ], // bắt buộc khai báo
		'info_note_both'  => true, // get_info (làm mới thẻ sau khi lưu) hiện ghi chú hai dòng: mặc định rồi riêng; thẻ dựng ban đầu một dòng
		'file_state'      => 'id', // nút "Xóa file" bật theo file_id
		'form_nested'     => true, // form sửa nhanh bố cục lồng .sticky-top > .mb-3
	],
] );
