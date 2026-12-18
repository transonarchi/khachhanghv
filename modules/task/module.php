<?php
/**
 * Module "Công việc" - thuộc nhóm modules/_shared/families/cpricing/ (dùng chung với cpricing).
 * Trang: chọn page template "Công việc" (task.php, template ảo do Registry khai báo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/cpricing/class-cpricing-family.php';

return new HV_Cpricing_Family_Module( 'task', [
	'title'         => 'Công việc',
	'applied_placement' => 'bottom', // hướng popover nút 1..5 khi "ÁP DỤNG" trống (giống "ÁP DỤNG"), xem class-applied-contents.php
	'template_file' => 'task.php',
	'assets'        => [ // CSS/JS, xem View_Module::enqueue_assets()
		'version'      => '1.6',
		'js_version'   => '2.0',
		'css_template' => 'cpricing-family.css',
		'js_template'  => 'cpricing-family.js',
	],
	'sub_term_global' => 'current_client', // mục con hiện trên tiêu đề trang
	'page_atts'       => [ 'per' => 64 ], // trước là tùy chọn "Số hiển thị" của shortcode page builder
	// Khác biệt trong nhóm: có trường "Thư mục" riêng cho từng phần tử; không đọc option HSNL/Nhà mẫu/Hợp đồng/Tư vấn
	'family'          => [ 'item_pcpath' => true, 'default_docs' => false, 'note_label' => 'Ghi chú' ],
] );
