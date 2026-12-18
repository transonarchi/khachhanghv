<?php
/**
 * Module "Nhân sự" - thuộc nhóm modules/_shared/families/advert/ (dùng chung với advert, event, investment, billboard, work).
 * Trang: chọn page template "Nhân sự" (work.php, template ảo do Registry khai báo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/advert/class-advert-family.php';

return new HV_Advert_Family_Module( 'work', [
	'title'         => 'Nhân sự',
	'template_file' => 'work.php',
	'assets'        => [ // CSS/JS, xem View_Module::enqueue_assets()
		'version'      => '0.2',
		'css_template' => 'billboard-family.css',
		'js_template'  => 'advert-family.js',
	],
	'sub_term_global' => 'current_employee', // mục con hiện trên tiêu đề trang
	// Khác biệt trong nhóm, xem HV_Advert_Family_Module::FAMILY_DEFAULTS. Khác nhóm: route toggle-hide, popup rộng, thêm link Hợp đồng và url6..url9.
	'family'          => [
		'context'         => [ 'global' => 'current_employee', 'param' => 'employee', 'taxonomy' => 'employee' ], // bắt buộc khai báo
		'toggle_route'    => 'toggle-hide', // route ẩn/hiện tên khác (vẫn ghi term meta work_show)
		'modal_dialog'    => 'modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable',
		'extra_urls'      => true, // thêm Link Hợp đồng (url0) và url6..url9
		'proc2_dup_class' => false,
		'raw_params'      => [ 'chunk_upload', 'update', 'get_info' ], // L5: không absint, giữ nguyên hành vi, chưa chuẩn hóa
	],
] );
