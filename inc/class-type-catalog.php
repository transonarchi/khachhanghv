<?php
/**
 * Bảng khai báo loại nội dung của theme: mỗi taxonomy/post type/menu một dòng.
 * Hiện có phần TAXONOMIES (màn hình admin của taxonomy, do Admin_Taxonomies đọc) và POST_TYPES (danh sách post type có ô
 * "Tiêu đề ảnh thumbnail", do Admin_Post_Types đọc).
 * Các phần MENUS, CONTEXTS sẽ thêm ở các PR sau (Đợt 4).
 * Không phụ thuộc Unyson, nạp trước inc/admin/class-admin.php.
 */
namespace HomeViet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Type_Catalog {

	/**
	 * Màn hình admin của taxonomy (taxonomy => cấu hình). Luôn bỏ cột slug và tự đặt slug = thời điểm tạo term.
	 * Mỗi taxonomy tự nạp CSS `assets/css/manage-<taxonomy>.css` (đổi tên file bằng khóa `css`).
	 * kind:
	 *   count  bỏ cột mô tả; cột số bài đổi nhãn "Đếm".
	 *   named  đổi nhãn cột tên theo khóa `name`; bỏ cột mô tả và số bài; nạp thêm JS `manage-<taxonomy>.js`.
	 *   plain  chỉ bỏ cột số bài.
	 *   phone  cột tên "Tên gọi", cột mô tả "Số điện thoại"; bỏ cột số bài; nạp thêm JS `manage-<taxonomy>.js`.
	 * Taxonomy có màn hình riêng (passwords, province, hotel_project) không nằm trong bảng, xem inc/admin/class-admin-<taxonomy>.php.
	 */
	const TAXONOMIES = [
		'document_cat'         => [ 'kind' => 'count' ],
		'collaboration_cat'    => [ 'kind' => 'count' ],
		'gzalo_cat'            => [ 'kind' => 'count' ],
		'contract_cat'         => [ 'kind' => 'count' ],
		'econstruction_cat'    => [ 'kind' => 'count' ],
		'dientuong_cat'        => [ 'kind' => 'count' ],
		'efurniture_cat'       => [ 'kind' => 'count' ],
		'cpricing_cat'         => [ 'kind' => 'count' ],
		'media_cat'            => [ 'kind' => 'count' ],
		'plan_cat'             => [ 'kind' => 'count' ],
		'plan_staff'           => [ 'kind' => 'count' ],
		'design_cat'           => [ 'kind' => 'count' ],
		'expert_cat'           => [ 'kind' => 'count', 'css' => 'manage-design_cat.css' ],
		'work_cat'             => [ 'kind' => 'named', 'name' => 'Tên nhóm' ],
		'advert_cat'           => [ 'kind' => 'named', 'name' => 'Tên nhóm' ],
		'version'              => [ 'kind' => 'plain' ],
		'billboard_cat'        => [ 'kind' => 'named', 'name' => 'Tên nhóm' ],
		'event_cat'            => [ 'kind' => 'named', 'name' => 'Tên nhóm' ],
		'customer'             => [ 'kind' => 'plain' ],
		'investment_cat'       => [ 'kind' => 'named', 'name' => 'Tên nhóm' ],
		'contact_cat'          => [ 'kind' => 'named', 'name' => 'Tên nhóm' ],
		'ispec_cat'            => [ 'kind' => 'named', 'name' => 'Tên nhóm' ],
		'istyle'               => [ 'kind' => 'named', 'name' => 'Tên gọi' ],
		'espec_cat'            => [ 'kind' => 'named', 'name' => 'Tên nhóm' ],
		'estyle'               => [ 'kind' => 'named', 'name' => 'Tên gọi' ],
		'cservice_cat'         => [ 'kind' => 'count' ],
		'video_cat'            => [ 'kind' => 'count' ],
		'concept_cat'          => [ 'kind' => 'named', 'name' => 'Tên nhóm' ],
		'cstyle'               => [ 'kind' => 'named', 'name' => 'Tên gọi' ],
		'pprogress_cat'        => [ 'kind' => 'count' ],
		'ppcustomer'           => [ 'kind' => 'named', 'name' => 'Tên gọi' ],
		'xuonggo_cat'          => [ 'kind' => 'count' ],
		'branding_cat'         => [ 'kind' => 'count' ],
		'connection_cat'       => [ 'kind' => 'named', 'name' => 'Tên nhóm' ],
		'ocontractor'          => [ 'kind' => 'named', 'name' => 'Tên gọi' ],
		'advisory_cat'         => [ 'kind' => 'named', 'name' => 'Tên nhóm' ],
		'avproject'            => [ 'kind' => 'named', 'name' => 'Tên gọi' ],
		'hotel_cat'            => [ 'kind' => 'named', 'name' => 'Tên nhóm' ],
		'branch_cat'           => [ 'kind' => 'named', 'name' => 'Tên nhóm' ],
		'company'              => [ 'kind' => 'named', 'name' => 'Tên gọi' ],
		'bidopening_cat'       => [ 'kind' => 'named', 'name' => 'Tên nhóm' ],
		'construct'            => [ 'kind' => 'plain' ],
		'abi_cat'              => [ 'kind' => 'named', 'name' => 'Tên nhóm' ],
		'abi_type'             => [ 'kind' => 'named', 'name' => 'Tên gọi' ],
		'architecture_cat'     => [ 'kind' => 'count' ],
		'architecture_project' => [ 'kind' => 'named', 'name' => 'Tên gọi' ],
		'interior_cat'         => [ 'kind' => 'count' ],
		'interior_project'     => [ 'kind' => 'named', 'name' => 'Tên gọi' ],
		'bidfurniture_cat'     => [ 'kind' => 'count' ],
		'bidconstruction_cat'  => [ 'kind' => 'count' ],
		'group_cat'            => [ 'kind' => 'count' ],
		'taxation_cat'         => [ 'kind' => 'count' ],
		'knowledge_cat'        => [ 'kind' => 'count' ],
		'recruitment_cat'      => [ 'kind' => 'count' ],
		'business_cat'         => [ 'kind' => 'count' ],
		'zalo_cat'             => [ 'kind' => 'count' ],
		'facebook_cat'         => [ 'kind' => 'count' ],
		'tiktok_cat'           => [ 'kind' => 'count' ],
		'posting_cat'          => [ 'kind' => 'count' ],
		'google_cat'           => [ 'kind' => 'count' ],
		'website_cat'          => [ 'kind' => 'count' ],
		'notion_cat'           => [ 'kind' => 'count' ],
		'ts24k_cat'            => [ 'kind' => 'count' ],
		'supervision_cat'      => [ 'kind' => 'count' ],
		'data_cat'             => [ 'kind' => 'count' ],
		'task_cat'             => [ 'kind' => 'count' ],
		'idea_cat'             => [ 'kind' => 'count' ],
		'collection_cat'       => [ 'kind' => 'count' ],
		'cprogress_cat'        => [ 'kind' => 'count' ],
		'dprogress_cat'        => [ 'kind' => 'count' ],
		'investor'             => [ 'kind' => 'phone' ],
		'employee'             => [ 'kind' => 'phone' ],
		'dconstruction_cat'    => [ 'kind' => 'count' ],
		'structure_cat'        => [ 'kind' => 'count' ],
		'isoarchitecture_cat'  => [ 'kind' => 'count' ],
		'isointerior_cat'      => [ 'kind' => 'count' ],
		'hsxp_cat'             => [ 'kind' => 'count' ],
		'fullarchitecture_cat' => [ 'kind' => 'count' ],
		'mande_cat'            => [ 'kind' => 'count' ],
		'transandn_cat'        => [ 'kind' => 'count' ],
		'regulation_cat'       => [ 'kind' => 'count' ],
		'cuong_cat'            => [ 'kind' => 'count' ],
		'ngoc_cat'             => [ 'kind' => 'count' ],
		'filming_cat'          => [ 'kind' => 'count' ],
		'exterior_cat'         => [ 'kind' => 'count' ],
		'furniture_cat'        => [ 'kind' => 'count' ],
		'mexterior_cat'        => [ 'kind' => 'count' ],
		'mconstruction_cat'    => [ 'kind' => 'count' ],
	];

	/**
	 * Post type có ô "Tiêu đề ảnh thumbnail" trên màn hình sửa bài (lưu ở post meta `_thumbnail_title`):
	 * Admin_Post_Types in ô kèm nonce và lưu. Phần còn lại của màn hình admin post type nằm ở inc/admin/class-admin-<slug>.php.
	 * Thêm module mới (post type mới): thêm slug vào đây, không phải viết ô/lưu riêng.
	 */
	const POST_TYPES = [
		'document', 'collaboration', 'gzalo', 'contract', 'econstruction', 'dientuong', 'efurniture', 'cprovince',
		'cpricing', 'media', 'plan', 'design', 'expert', 'work', 'advert', 'billboard', 'event', 'investment',
		'contact', 'ispec', 'espec', 'cservice', 'video', 'concept', 'pprogress', 'xuonggo', 'branding', 'connection',
		'advisory', 'hotel', 'branch', 'bidopening', 'abi', 'architecture', 'interior', 'bidfurniture',
		'bidconstruction', 'group', 'taxation', 'knowledge', 'recruitment', 'business', 'zalo', 'facebook', 'tiktok',
		'posting', 'google', 'website', 'notion', 'ts24k', 'supervision', 'data', 'task', 'idea', 'collection',
		'cprogress', 'dprogress', 'dconstruction', 'structure', 'isoarchitecture', 'isointerior', 'hsxp',
		'fullarchitecture', 'mande', 'transandn', 'regulation', 'cuong', 'ngoc', 'filming', 'exterior', 'furniture',
		'mexterior', 'mconstruction',
	];
}
