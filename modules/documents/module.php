<?php
/**
 * Module "Hồ sơ thiết kế" (documents) - thuộc nhóm modules/_shared/families/documents/ (dùng chung với collaboration).
 * Slug "documents" nhưng post type "document": REST /document/..., tham số "document", option document_*, quyền *_documents.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once THEME_DIR . '/modules/_shared/families/documents/class-documents-family.php';

return new HV_Documents_Family_Module( 'documents', [
	'title'           => 'Hồ sơ thiết kế',
	'template_file'   => 'document.php',
	'post_type'       => 'document',
	'cap_read'        => 'read_documents',
	'cap_edit'        => 'edit_documents',
	'sub_term_global' => 'current_client',
	'assets'          => [ 'version' => '2.0', 'css_template' => 'documents-family.css', 'js_template' => 'documents-family.js' ],
] );
