<?php
/**
 * Module "SPEC Nội thất" - thuộc nhóm modules/_shared/families/abi/ (dùng chung với abi, branch, espec, ispec).
 * Trang: chọn page template "SPEC Nội thất" (ispec.php, template ảo do Registry khai báo).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/abi/class-abi-family.php';

return new HV_Abi_Family_Module( 'ispec', [
	'title'         => 'SPEC Nội thất',
	'template_file' => 'ispec.php',
	'assets'        => [ // CSS/JS, xem View_Module::enqueue_assets()
		'version'      => '0.10',
		'js_version'   => '0.11',
		'css_template' => 'abi-family.css',
		'js_template'  => 'abi-family.js',
	],
	'sub_term_global' => 'current_istyle', // mục con hiện trên tiêu đề trang
	// Khác biệt trong nhóm, xem HV_Abi_Family_Module::FAMILY_DEFAULTS.
	'family'          => [
		'context'           => [ 'global' => 'current_istyle', 'param' => 'istyle', 'taxonomy' => 'istyle' ], // bắt buộc khai báo
		'attachment_ctx_not_found' => 'Phong cách không tồn tại hoặc đã bị xóa trước đó.',
		'content_formatter' => 'the_content',
		'info_media_host'   => true,
		'chunk_args'        => false, // route chunk_upload không khai báo args
	],
] );
