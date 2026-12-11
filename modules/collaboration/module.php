<?php
/**
 * Module "Cộng tác" - giống "Hồ sơ thiết kế" (documents), logic dùng chung trong modules/_shared/families/documents/.
 * Trang: chọn page template "Cộng tác" (collaboration.php, template ảo do Registry khai báo).
 * Dữ liệu: post type collaboration, taxonomy collaboration_cat; quyền read_collaborations / edit_collaborations.
 * Dữ liệu sửa nhanh lưu riêng theo từng chủ đầu tư (?client=<term passwords>), như documents.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/documents/class-documents-family.php';

return new HV_Documents_Family_Module( 'collaboration', [
	'title'           => 'Cộng tác',
	'template_file'   => 'collaboration.php',
	'sub_term_global' => 'current_client',
	'assets'          => [ // CSS/JS, xem View_Module::enqueue_assets()
		'version'      => '1.0',
		'css_template' => 'documents-family.css',
		'js_template'  => 'documents-family.js',
	],
] );
