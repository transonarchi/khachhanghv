<?php
/**
 * Module "HSNT" - thuộc nhóm modules/_shared/families/architecture/ (dùng chung với architecture).
 * Trang: chọn page template "HSNT" (interior.php, template ảo do Registry khai báo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/architecture/class-architecture-family.php';

return new HV_Architecture_Family_Module( 'interior', [
	'title'         => 'HSNT',
	'template_file' => 'interior.php',
	'assets'        => [ // CSS/JS, xem View_Module::enqueue_assets()
		'version'      => '1.0',
		'js_version'   => '1.1',
		'css_template' => 'architecture-family.css',
		'js_template'  => 'architecture-family.js',
	],
	'sub_term_global' => 'current_iproject', // mục con hiện trên tiêu đề trang
	// Khác biệt trong nhóm so với architecture (xem HV_Architecture_Family_Module::FAMILY_DEFAULTS). Giữ nguyên hành vi cũ, gồm cả L4:
	// route 'update' không khai báo args và url0..url10 lọc bằng sanitize_text_field (chưa chuẩn hóa, để PR riêng).
	'family'          => [
		'context'           => [ 'global' => 'current_iproject', 'param' => 'iproject', 'taxonomy' => 'interior_project' ],
		'route_args_strict' => false,
		'url_sanitizer'     => 'text',
		'content_formatter' => 'format',
		'editor_height'     => '685',
		'button_gap'        => 'btn',
		'urls_margin'       => 'mt-2',
		'phone_class'       => 'architecture-phone', // rác chép từ architecture (L6), giữ HTML y nguyên
	],
] );
