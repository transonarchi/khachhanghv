<?php
/**
 * Bảng khai báo loại nội dung của theme: mỗi taxonomy/post type/menu một dòng.
 * Có 4 phần: TAXONOMIES (màn hình admin của taxonomy, do Admin_Taxonomies đọc), POST_TYPES (màn hình admin của post type:
 * meta box, cột, CSS, lọc theo nhóm, sắp xếp, ô "Tiêu đề ảnh thumbnail"; do Admin_Post_Types đọc), CONTEXTS và MENUS
 * (menu header + danh sách chọn ở Theme Settings > Sắp xếp menu; do Header::menu_html() và menu-settings.php đọc).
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
	 * Màn hình admin của post type (post type => cấu hình), do Admin_Post_Types đọc. Mọi post type trong bảng luôn có:
	 * gỡ meta box `slugdiv` (normal) và `pageparentdiv` (side), tắt lọc tháng ở danh sách, ô "Tiêu đề ảnh thumbnail" (nonce + lưu
	 * `_thumbnail_title`). Thứ tự các dòng = thứ tự đăng ký hook (giữ như thứ tự nạp lớp cũ).
	 * Khóa khai báo điểm khác (không khai báo = mặc định):
	 *   css           true: nạp `assets/css/admin-<slug>.css` (handle `<slug>`) ở post.php, edit.php. Mặc định không nạp.
	 *   css_post_new  true: nạp CSS ở cả post-new.php (chỉ xuonggo).
	 *   no_parent_box true: KHÔNG gỡ meta box `pageparentdiv` (thuộc tính trang cha còn hiện).
	 *   boxes         meta box gỡ thêm: id => ngữ cảnh (`side`/`normal`), vd [ 'passwordsdiv' => 'side' ].
	 *   columns       cột thêm vào danh sách (không khai báo = không đụng cột):
	 *                   thumbnail_title  cột "Tiêu đề thumbnail" (meta `_thumbnail_title`);
	 *                   note             cột "Số điện thoại" = option Unyson `<slug>_note`;
	 *                   zalo             cột "Link nhóm zalo" = option `<slug>_zalo` (chỉ gzalo);
	 *                   dates            cột "Ngày save cũ nhất"/"Ngày save mới nhất" = option `last_date`/`end_date` (3 module Ảnh).
	 *   unset_date    true: kèm bỏ cột ngày (chỉ có nghĩa với columns = thumbnail_title).
	 *   cat_filter    [ tham số URL, nhãn "tất cả" ]: ô lọc theo nhóm trên danh sách, taxonomy là `<slug>_cat`.
	 *   admin_order   true: danh sách admin sắp theo `menu_order ASC, date DESC, ID DESC`.
	 *   extra         code riêng của module, nạp từ file riêng (xem Admin_Post_Types::EXTRAS): duplicate_web_fb (chống trùng URL
	 *                 web/Facebook), recruitment (chống trùng số điện thoại + AJAX + JS), xuonggo (gỡ menu con khách hàng).
	 * Thêm module mới (post type mới): thêm một dòng vào đây, không phải viết lớp admin riêng.
	 * Bảng này do hvtools/dot4/gen-pt-table.py sinh từ code cũ (73 lớp class-admin-<slug>.php), không gõ tay.
	 */
	const POST_TYPES = [
		'document'         => [ 'boxes' => [ 'passwordsdiv' => 'side' ] ],
		'collaboration'    => [ 'boxes' => [ 'passwordsdiv' => 'side' ] ],
		'gzalo'            => [ 'columns' => 'zalo' ],
		'contract'         => [ 'boxes' => [ 'passwordsdiv' => 'side' ] ],
		'econstruction'    => [ 'boxes' => [ 'authordiv' => 'normal' ] ],
		'dientuong'        => [ 'css' => true ],
		'efurniture'       => [ 'boxes' => [ 'passwordsdiv' => 'side' ] ],
		'cprovince'        => [ 'css' => true, 'no_parent_box' => true, 'admin_order' => true ],
		'cpricing'         => [ 'css' => true, 'no_parent_box' => true, 'cat_filter' => [ 'cc', '- Nhóm Nhà thầu -' ], 'admin_order' => true ],
		'media'            => [ 'columns' => 'dates', 'extra' => 'duplicate_web_fb' ],
		'plan'             => [],
		'design'           => [],
		'expert'           => [],
		'work'             => [ 'css' => true, 'boxes' => [ 'tagsdiv-employee' => 'side' ], 'columns' => 'thumbnail_title', 'unset_date' => true ],
		'advert'           => [ 'css' => true, 'boxes' => [ 'tagsdiv-version' => 'side' ], 'columns' => 'thumbnail_title', 'unset_date' => true ],
		'billboard'        => [ 'css' => true, 'boxes' => [ 'tagsdiv-construct' => 'side' ], 'columns' => 'thumbnail_title', 'unset_date' => true ],
		'event'            => [ 'css' => true, 'boxes' => [ 'tagsdiv-customer' => 'side' ], 'columns' => 'thumbnail_title', 'unset_date' => true ],
		'investment'       => [ 'css' => true, 'boxes' => [ 'tagsdiv-investor' => 'side' ], 'columns' => 'thumbnail_title', 'unset_date' => true ],
		'contact'          => [ 'css' => true, 'boxes' => [ 'tagsdiv-version' => 'side' ], 'columns' => 'thumbnail_title', 'unset_date' => true ],
		'ispec'            => [ 'css' => true, 'boxes' => [ 'istylediv' => 'side' ], 'columns' => 'thumbnail_title', 'unset_date' => true ],
		'espec'            => [ 'css' => true, 'boxes' => [ 'estylediv' => 'side' ], 'columns' => 'thumbnail_title', 'unset_date' => true ],
		'cservice'         => [],
		'video'            => [],
		'concept'          => [ 'css' => true, 'boxes' => [ 'cstylediv' => 'side' ], 'columns' => 'thumbnail_title', 'unset_date' => true ],
		'pprogress'        => [ 'css' => true, 'boxes' => [ 'tagsdiv-ppcustomer' => 'side' ] ],
		'xuonggo'          => [ 'css' => true, 'css_post_new' => true, 'boxes' => [ 'tagsdiv-ppcustomer' => 'side' ], 'extra' => 'xuonggo' ],
		'branding'         => [],
		'connection'       => [ 'css' => true, 'boxes' => [ 'ocontractordiv' => 'side' ], 'columns' => 'thumbnail_title', 'unset_date' => true ],
		'advisory'         => [ 'css' => true, 'boxes' => [ 'avprojectdiv' => 'side' ], 'columns' => 'thumbnail_title' ],
		'hotel'            => [ 'css' => true, 'boxes' => [ 'authordiv' => 'normal', 'hotel_projectdiv' => 'side' ], 'columns' => 'thumbnail_title' ],
		'branch'           => [ 'css' => true, 'boxes' => [ 'companydiv' => 'side' ], 'columns' => 'thumbnail_title', 'unset_date' => true ],
		'bidopening'       => [ 'css' => true, 'boxes' => [ 'partnerdiv' => 'side' ], 'columns' => 'thumbnail_title', 'unset_date' => true ],
		'abi'              => [ 'css' => true, 'boxes' => [ 'abi_typediv' => 'side' ], 'columns' => 'thumbnail_title', 'unset_date' => true ],
		'architecture'     => [ 'css' => true, 'boxes' => [ 'tagsdiv-architecture_project' => 'side' ], 'columns' => 'thumbnail_title', 'unset_date' => true ],
		'interior'         => [ 'css' => true, 'boxes' => [ 'tagsdiv-interior_project' => 'side' ], 'columns' => 'thumbnail_title', 'unset_date' => true ],
		'bidfurniture'     => [ 'boxes' => [ 'passwordsdiv' => 'side' ] ],
		'bidconstruction'  => [ 'boxes' => [ 'passwordsdiv' => 'side', 'authordiv' => 'normal' ] ],
		'group'            => [ 'css' => true, 'no_parent_box' => true, 'columns' => 'note' ],
		'taxation'         => [ 'css' => true, 'no_parent_box' => true, 'columns' => 'note' ],
		'knowledge'        => [ 'css' => true, 'no_parent_box' => true, 'boxes' => [ 'authordiv' => 'normal' ], 'columns' => 'note' ],
		'recruitment'      => [ 'css' => true, 'columns' => 'note', 'extra' => 'recruitment' ],
		'business'         => [],
		'zalo'             => [],
		'facebook'         => [],
		'tiktok'           => [],
		'posting'          => [],
		'google'           => [],
		'website'          => [],
		'notion'           => [],
		'ts24k'            => [],
		'supervision'      => [],
		'data'             => [],
		'task'             => [ 'css' => true, 'no_parent_box' => true, 'cat_filter' => [ 'tc', '- Nhóm Công việc -' ], 'admin_order' => true ],
		'idea'             => [ 'css' => true ],
		'collection'       => [ 'css' => true ],
		'cprogress'        => [],
		'dprogress'        => [ 'css' => true, 'no_parent_box' => true, 'admin_order' => true ],
		'dconstruction'    => [ 'css' => true ],
		'structure'        => [ 'css' => true ],
		'isoarchitecture'  => [ 'css' => true ],
		'isointerior'      => [ 'css' => true ],
		'hsxp'             => [ 'css' => true ],
		'fullarchitecture' => [ 'css' => true ],
		'mande'            => [ 'css' => true ],
		'transandn'        => [ 'css' => true ],
		'regulation'       => [ 'css' => true, 'no_parent_box' => true, 'columns' => 'note' ],
		'cuong'            => [ 'css' => true, 'no_parent_box' => true, 'columns' => 'note' ],
		'ngoc'             => [ 'css' => true, 'no_parent_box' => true, 'columns' => 'note' ],
		'filming'          => [ 'css' => true, 'no_parent_box' => true, 'columns' => 'note' ],
		'exterior'         => [ 'css' => true, 'no_parent_box' => true, 'columns' => 'note' ],
		'furniture'        => [ 'css' => true, 'no_parent_box' => true, 'columns' => 'note' ],
		'mexterior'        => [ 'columns' => 'dates', 'extra' => 'duplicate_web_fb' ],
		'mconstruction'    => [ 'columns' => 'dates', 'extra' => 'duplicate_web_fb' ],
	];

	/**
	 * Ngữ cảnh của menu header (taxonomy => cấu hình), ĐÚNG thứ tự Header::init_manage_terms() nạp danh sách term.
	 *   global    biến toàn cục giữ term đang chọn (Setup::wp_loaded() gán từ tham số URL).
	 *   param     tham số URL của trang (`?<param>=<term_id>`), khớp Setup::wp_loaded().
	 *   sortable  true: menu con có nút đẩy term lên/xuống đầu (REST theme-api/v1/term/sort, chỉ Chủ đầu tư `passwords`).
	 * Setup::wp_loaded() vẫn khai báo riêng 17 biến toàn cục này (chưa dùng chung bảng): sửa ở đâu thì sửa cả 2 chỗ.
	 */
	const CONTEXTS = [
		'passwords'             => [ 'global' => 'current_client',         'param' => 'client', 'sortable' => true ],
		'employee'              => [ 'global' => 'current_employee',       'param' => 'em' ],
		'investor'              => [ 'global' => 'current_investor',       'param' => 'inv' ],
		'version'               => [ 'global' => 'current_version',        'param' => 'ver' ],
		'construct'             => [ 'global' => 'current_construct',      'param' => 'con' ],
		'customer'              => [ 'global' => 'current_customer',       'param' => 'cus' ],
		'cstyle'                => [ 'global' => 'current_cstyle',         'param' => 'cst' ],
		'istyle'                => [ 'global' => 'current_istyle',         'param' => 'ist' ],
		'estyle'                => [ 'global' => 'current_estyle',         'param' => 'est' ],
		'ppcustomer'            => [ 'global' => 'current_ppcustomer',     'param' => 'ppc' ],
		'architecture_project'  => [ 'global' => 'current_aproject',       'param' => 'apj' ],
		'interior_project'      => [ 'global' => 'current_iproject',       'param' => 'ipj' ],
		'avproject'             => [ 'global' => 'current_avproject',      'param' => 'avpj' ],
		'company'               => [ 'global' => 'current_company',        'param' => 'com' ],
		'abi_type'              => [ 'global' => 'current_abi_type',       'param' => 'abit' ],
		'ocontractor'           => [ 'global' => 'current_ocontractor',    'param' => 'oct' ],
		'hotel_project'         => [ 'global' => 'current_hotel_project',  'param' => 'hotel_project' ],
	];

	/**
	 * Menu header (slug module => cấu hình), ĐÚNG thứ tự các lựa chọn trong Theme Settings > Sắp xếp menu (menu-settings.php lấy nhãn từ đây).
	 * Slug = post type = page template `<slug>.php`; quyền xem menu: `read_<slug>s` hoặc `edit_<slug>s`.
	 *   label         nhãn in hoa trong danh sách chọn "Sắp xếp menu"; chữ hiện trên menu là tiêu đề của trang gắn template.
	 *   ctx           taxonomy ngữ cảnh (khóa của CONTEXTS): có thì menu có menu con theo term (ẩn khi chưa có term nào);
	 *                 ngữ cảnh `sortable` (passwords) thì menu con kèm nút đẩy lên/xuống; không có `ctx` thì chỉ 1 link tới trang.
	 *   cap_base      quyền kiểm theo module khác (mặc định = slug). Hiện tại: `contact` kiểm quyền `concept` (khác thường, giữ nguyên).
	 *   toggle_align  `center` (mặc định) hoặc `stretch`: class căn nút mở menu con (`align-items-<...>`). Hiện tại: `cpricing` dùng `stretch`.
	 * Thêm module mới: thêm 1 dòng ở đây (cạnh module cùng nhóm); không cần viết hàm menu trong Header hay sửa menu-settings.php.
	 * Bảng này do hvtools/dot4/gen-menu-table.py sinh từ 73 hàm <slug>_menu() cũ (đã so token từng hàm), không gõ tay.
	 */
	const MENUS = [
		'knowledge'        => [ 'label' => 'KIẾN THỨC NGHỀ' ],
		'hotel'            => [ 'label' => 'KHÁCH SẠN', 'ctx' => 'hotel_project' ],
		'econstruction'    => [ 'label' => 'BOQ XÂY DỰNG', 'ctx' => 'passwords' ],
		'bidconstruction'  => [ 'label' => 'MỞ THẦU XD', 'ctx' => 'passwords' ],
		'advisory'         => [ 'label' => 'QLDA', 'ctx' => 'avproject' ],
		'supervision'      => [ 'label' => 'GIÁM SÁT' ],
		'cprogress'        => [ 'label' => 'TIẾN ĐỘ THI CÔNG', 'ctx' => 'passwords' ],
		'cprovince'        => [ 'label' => 'BOQ THẦU', 'ctx' => 'passwords' ],
		'cpricing'         => [ 'label' => 'NHÀ THẦU', 'ctx' => 'passwords', 'toggle_align' => 'stretch' ],
		'bidopening'       => [ 'label' => 'ĐÃ KẾT NỐI' ],
		'transandn'        => [ 'label' => 'HỒ SƠ NỘI THẤT', 'ctx' => 'passwords' ],
		'dientuong'        => [ 'label' => 'DIỆN TƯỜNG + ĐỒ', 'ctx' => 'passwords' ],
		'efurniture'       => [ 'label' => 'BOQ ĐỒ GỖ', 'ctx' => 'passwords' ],
		'bidfurniture'     => [ 'label' => 'MỞ THẦU ĐỒ GỖ', 'ctx' => 'passwords' ],
		'pprogress'        => [ 'label' => 'THI CÔNG ĐỒ GỖ', 'ctx' => 'ppcustomer' ],
		'xuonggo'          => [ 'label' => 'XƯỞNG GỖ', 'ctx' => 'ppcustomer' ],
		'document'         => [ 'label' => 'THIẾT KẾ', 'ctx' => 'passwords' ],
		'collaboration'    => [ 'label' => 'CỘNG TÁC', 'ctx' => 'passwords' ],
		'dprogress'        => [ 'label' => 'TIẾN ĐỘ THIẾT KẾ', 'ctx' => 'passwords' ],
		'design'           => [ 'label' => 'QUY CÁCH HỒ SƠ' ],
		'expert'           => [ 'label' => 'CHUYÊN GIA' ],
		'dconstruction'    => [ 'label' => 'KỸ THUẬT', 'ctx' => 'passwords' ],
		'structure'        => [ 'label' => 'KẾT CẤU', 'ctx' => 'passwords' ],
		'isoarchitecture'  => [ 'label' => 'ISO KIẾN TRÚC', 'ctx' => 'passwords' ],
		'isointerior'      => [ 'label' => 'ISO NỘI THẤT', 'ctx' => 'passwords' ],
		'hsxp'             => [ 'label' => 'HSXP', 'ctx' => 'passwords' ],
		'fullarchitecture' => [ 'label' => 'KIẾN TRÚC FULL', 'ctx' => 'passwords' ],
		'mande'            => [ 'label' => 'ME', 'ctx' => 'passwords' ],
		'contract'         => [ 'label' => 'HỢP ĐỒNG', 'ctx' => 'passwords' ],
		'gzalo'            => [ 'label' => 'VĂN PHÒNG' ],
		'work'             => [ 'label' => 'NHÂN SỰ', 'ctx' => 'employee' ],
		'group'            => [ 'label' => 'NHÓM' ],
		'recruitment'      => [ 'label' => 'TUYỂN DỤNG' ],
		'video'            => [ 'label' => 'DỰNG VIDEO' ],
		'zalo'             => [ 'label' => 'ZALO' ],
		'facebook'         => [ 'label' => 'FACEBOOK' ],
		'tiktok'           => [ 'label' => 'TIKTOK' ],
		'posting'          => [ 'label' => 'ĐĂNG BÀI' ],
		'google'           => [ 'label' => 'GOOGLE' ],
		'website'          => [ 'label' => 'WEBSITE' ],
		'notion'           => [ 'label' => 'DỰ ÁN' ],
		'ts24k'            => [ 'label' => 'ĐỒ RỜI' ],
		'data'             => [ 'label' => 'DỮ LIỆU' ],
		'task'             => [ 'label' => 'CÔNG VIỆC', 'ctx' => 'passwords' ],
		'media'            => [ 'label' => 'ẢNH NỘI THẤT' ],
		'mexterior'        => [ 'label' => 'ẢNH KIẾN TRÚC' ],
		'mconstruction'    => [ 'label' => 'ẢNH THI CÔNG' ],
		'idea'             => [ 'label' => 'CONCEPT' ],
		'collection'       => [ 'label' => 'BỘ SƯU TẬP' ],
		'advert'           => [ 'label' => 'KINH DOANH', 'ctx' => 'version' ],
		'billboard'        => [ 'label' => 'BIỂN BẢNG', 'ctx' => 'construct' ],
		'event'            => [ 'label' => 'SỰ KIỆN', 'ctx' => 'customer' ],
		'investment'       => [ 'label' => 'ĐẦU TƯ', 'ctx' => 'investor' ],
		'contact'          => [ 'label' => 'DANH BẠ', 'cap_base' => 'concept' ],
		'cservice'         => [ 'label' => 'CSKH' ],
		'concept'          => [ 'label' => 'Ý TƯỞNG', 'ctx' => 'cstyle' ],
		'ispec'            => [ 'label' => 'SPEC NỘI THẤT', 'ctx' => 'istyle' ],
		'espec'            => [ 'label' => 'SPEC NGOẠI THẤT', 'ctx' => 'estyle' ],
		'branding'         => [ 'label' => 'BỘ THƯƠNG HIỆU' ],
		'connection'       => [ 'label' => 'KHÁCH KẾT NỐI', 'ctx' => 'ocontractor' ],
		'branch'           => [ 'label' => 'CỘNG SỰ', 'ctx' => 'company' ],
		'business'         => [ 'label' => 'HỢP TÁC KINH DOANH' ],
		'abi'              => [ 'label' => 'QUY CÁCH', 'ctx' => 'abi_type' ],
		'regulation'       => [ 'label' => 'NỘI QUY' ],
		'cuong'            => [ 'label' => 'CƯỜNG' ],
		'ngoc'             => [ 'label' => 'NGỌC' ],
		'filming'          => [ 'label' => 'TÀI LIỆU' ],
		'exterior'         => [ 'label' => 'KIẾN TRÚC' ],
		'furniture'        => [ 'label' => 'NỘI THẤT' ],
		'taxation'         => [ 'label' => 'THUẾ' ],
		'architecture'     => [ 'label' => 'HSKT', 'ctx' => 'architecture_project' ],
		'interior'         => [ 'label' => 'HSNT', 'ctx' => 'interior_project' ],
		'plan'             => [ 'label' => 'KẾ HOẠCH' ],
	];
}
