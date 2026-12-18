<?php
/**
 * Module "Kinh doanh" - thuộc nhóm modules/_shared/families/advert/ (dùng chung với advert, event, investment, billboard, work).
 * Trang: chọn page template "Kinh doanh" (advert.php, template ảo do Registry khai báo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/advert/class-advert-family.php';

return new HV_Advert_Family_Module( 'advert', [
	'title'         => 'Kinh doanh',
	'template_file' => 'advert.php',
	'assets'        => [ // CSS/JS, xem View_Module::enqueue_assets()
		'version'      => '0.1',
		'css_template' => 'advert-family.css',
		'js_template'  => 'advert-family.js',
	],
	'caps_read_first' => true, // ô "Chỉ xem" đứng trước (như template cũ)
	'sub_term_global' => 'current_version', // mục con hiện trên tiêu đề trang
	// Khác biệt trong nhóm, xem HV_Advert_Family_Module::FAMILY_DEFAULTS. Khác nhóm: popup rộng, editor cao 650, nút "Sửa chi tiết" có kiểm tra quyền sửa bài.
	'family'          => [
		'context'         => [ 'global' => 'current_version', 'param' => 'version', 'taxonomy' => 'version' ], // bắt buộc khai báo
		'modal_dialog'    => 'modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable',
		'editor_height'   => '650',
		'edit_link_guard' => true, // nút "Sửa chi tiết" chỉ hiện khi sửa được bài
		'raw_params'      => [ 'chunk_upload' ], // đọc tham số bằng get_param() nguyên giá trị
		'file_in_row'     => true, // khối "File công việc" nằm trong .row của form sửa nhanh
	],
] );
