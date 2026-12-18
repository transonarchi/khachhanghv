<?php
/**
 * Module "HSKT" - thuộc nhóm modules/_shared/families/architecture/ (dùng chung với interior).
 * Trang: chọn page template "HSKT" (architecture.php, template ảo do Registry khai báo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/architecture/class-architecture-family.php';

return new HV_Architecture_Family_Module( 'architecture', [
	'title'         => 'HSKT',
	'template_file' => 'architecture.php',
	'assets'        => [ // CSS/JS, xem View_Module::enqueue_assets()
		'version'      => '1.0',
		'js_version'   => '1.3',
		'css_template' => 'architecture-family.css',
		'js_template'  => 'architecture-family.js',
	],
	'caps_read_first' => true, // ô "Chỉ xem" đứng trước (như template cũ)
	'sub_term_global' => 'current_aproject', // mục con hiện trên tiêu đề trang
	// Khác biệt trong nhóm, xem HV_Architecture_Family_Module::FAMILY_DEFAULTS (ghi rõ cả giá trị mặc định để dễ đối chiếu với interior)
	'family'          => [
		'context'           => [ 'global' => 'current_aproject', 'param' => 'aproject', 'taxonomy' => 'architecture_project' ],
		'route_args_strict' => true,
		'url_sanitizer'     => 'url',
		'content_formatter' => 'the_content',
		'editor_height'     => '560',
		'button_gap'        => 'wrap',
		'urls_margin'       => 'mb-2',
		'phone_class'       => '',
	],
] );
