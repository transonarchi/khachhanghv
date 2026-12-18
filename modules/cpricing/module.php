<?php
/**
 * Module "Nhà thầu" - thuộc nhóm modules/_shared/families/cpricing/ (dùng chung với task).
 * Trang: chọn page template "Nhà thầu" (cpricing.php, template ảo do Registry khai báo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/cpricing/class-cpricing-family.php';

return new HV_Cpricing_Family_Module( 'cpricing', [
	'title'         => 'Nhà thầu',
	'applied_placement' => 'bottom', // hướng popover nút 1..5 khi "ÁP DỤNG" trống (giống "ÁP DỤNG"), xem class-applied-contents.php
	'template_file' => 'cpricing.php',
	'assets'        => [ // CSS/JS, xem View_Module::enqueue_assets()
		'version'      => '1.6',
		'js_version'   => '2.0',
		'css_template' => 'cpricing-family.css',
		'js_template'  => 'cpricing-family.js',
	],
	'sub_term_global' => 'current_client', // mục con hiện trên tiêu đề trang
	'page_atts'       => [ 'per' => 12 ], // trước là tùy chọn "Số hiển thị" của shortcode page builder
	// Khác biệt trong nhóm, xem HV_Cpricing_Family_Module::FAMILY_DEFAULTS (ghi rõ cả giá trị mặc định để dễ đối chiếu với task)
	'family'          => [ 'item_pcpath' => false, 'default_docs' => true, 'note_label' => 'Người giới thiệu' ],
] );
