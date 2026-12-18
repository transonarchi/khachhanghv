<?php
namespace HomeViet;

class Custom_Types {

	private static $instance = null;

	private function __construct() {
		add_filter('custom_menu_order', '__return_true');
		add_filter('menu_order', [$this, 'order_menu_page']);

		add_action( 'admin_menu', [$this, '_admin_action_rename_menu'], 9999 );

		add_action( 'admin_head', [$this, 'admin_menu_highlight'] );
		
		add_action( 'after_setup_theme', [$this, '_theme_action_register_taxonomy'], 8 );

		// đặt thứ tự hook là 10 để các plugin có thể nhận được các type tùy biến
		add_action( 'after_setup_theme', [$this, '_theme_action_register_custom_type_10'], 8 );

		// đặt thứ tự hook là 9999 để có thể đảm bảo lần chỉnh cuối nhất
		// add_action( 'init', [$this, '_theme_action_change_object_content_labels'], 9999 );
		
		add_action( 'admin_bar_menu', [$this, 'change_admin_bar'], 999 );
	}

	public function change_admin_bar($wp_admin_bar) {
		$wp_admin_bar->remove_node( 'new-content' );
		
		// $wp_admin_bar->remove_node( 'new-post' );
		// $wp_admin_bar->remove_node( 'new-media' );
	}

	public function order_menu_page($menu_ord) {
		if (!$menu_ord) return true;

		//debug_log($menu_ord);

		// Tên file của menu Trang là 'edit.php?post_type=page'
		$target_menu = 'edit.php?post_type=page';

		// Tìm và xóa menu Trang khỏi vị trí cũ
		$key = array_search($target_menu, $menu_ord);
		if ($key !== false) {
			unset($menu_ord[$key]);
		}

		// Chèn menu Trang vào vị trí mới (Ví dụ: vị trí số 1 là ngay dưới Bảng điều khiển)
		array_splice($menu_ord, 0, 0, array($target_menu));

		//debug_log($menu_ord);

		return $menu_ord;
	}

	/**
	 * Changes the labels value od the posts type: post from Post to Blog Post
	 * @internal
	 */
	public function _theme_action_change_object_content_labels() {
		global $wp_post_types, $wp_taxonomies;
		
		if( isset($wp_post_types['post']) && is_object( $wp_post_types['post']) && !empty($wp_post_types['post']->labels)) {
			$wp_post_types['post']->labels->name               = 'Sản phẩm';
			$wp_post_types['post']->labels->singular_name      = 'Sản phẩm';
			$wp_post_types['post']->labels->add_new            = 'Thêm Sản phẩm';
			$wp_post_types['post']->labels->add_new_item       = 'Thêm Sản phẩm mới';
			$wp_post_types['post']->labels->all_items          = 'Tất cả các Sản phẩm';
			$wp_post_types['post']->labels->edit_item          = 'Sửa Sản phẩm';
			$wp_post_types['post']->labels->name_admin_bar     = 'Sản phẩm';
			$wp_post_types['post']->labels->menu_name          = 'Sản phẩm';
			$wp_post_types['post']->labels->new_item           = 'Sản phẩm mới';
			$wp_post_types['post']->labels->not_found          = 'Không có Sản phẩm nào';
			$wp_post_types['post']->labels->not_found_in_trash = 'Không có Sản phẩm nào trong thùng rác';
			$wp_post_types['post']->labels->search_items       = 'Tìm Sản phẩm';
			$wp_post_types['post']->labels->view_item          = 'Xem Sản phẩm';
		}

		if( isset($wp_taxonomies['category']) && is_object( $wp_taxonomies['category']) && !empty($wp_taxonomies['category']->labels) ) {
			$wp_taxonomies['category']->label = 'Phân loại';
			$wp_taxonomies['category']->labels->name = 'Phân loại';
			$wp_taxonomies['category']->labels->singular_name = 'Phân loại';
			$wp_taxonomies['category']->labels->add_new = 'Thêm phân loại';
			$wp_taxonomies['category']->labels->add_new_item = 'Thêm phân loại';
			$wp_taxonomies['category']->labels->edit_item = 'Sửa phân loại';
			$wp_taxonomies['category']->labels->new_item = 'Phân loại';
			$wp_taxonomies['category']->labels->view_item = 'Xem phân loại';
			$wp_taxonomies['category']->labels->search_items = 'Tìm phân loại';
			$wp_taxonomies['category']->labels->not_found = 'Không có phân loại nào được tìm thấy';
			$wp_taxonomies['category']->labels->not_found_in_trash = 'Không có phân loại nào trong thùng rác';
			$wp_taxonomies['category']->labels->all_items = 'Tất cả phân loại';
			$wp_taxonomies['category']->labels->menu_name = 'Phân loại';
			$wp_taxonomies['category']->labels->name_admin_bar = 'Phân loại';
		}

		if( isset($wp_taxonomies['post_tag']) && is_object( $wp_taxonomies['post_tag']) && !empty($wp_taxonomies['post_tag']->labels) ) {
			$wp_taxonomies['post_tag']->label = 'Đặc điểm';
			$wp_taxonomies['post_tag']->labels->name = 'Đặc điểm';
			$wp_taxonomies['post_tag']->labels->singular_name = 'Đặc điểm';
			$wp_taxonomies['post_tag']->labels->add_new = 'Thêm đặc điểm';
			$wp_taxonomies['post_tag']->labels->add_new_item = 'Thêm đặc điểm';
			$wp_taxonomies['post_tag']->labels->edit_item = 'Sửa đặc điểm';
			$wp_taxonomies['post_tag']->labels->new_item = 'Loại nhà';
			$wp_taxonomies['post_tag']->labels->view_item = 'Xem đặc điểm';
			$wp_taxonomies['post_tag']->labels->search_items = 'Tìm đặc điểm';
			$wp_taxonomies['post_tag']->labels->not_found = 'Không có đặc điểm nào được tìm thấy';
			$wp_taxonomies['post_tag']->labels->not_found_in_trash = 'Không có đặc điểm nào trong thùng rác';
			$wp_taxonomies['post_tag']->labels->all_items = 'Tất cả đặc điểm';
			$wp_taxonomies['post_tag']->labels->menu_name = 'Đặc điểm';
			$wp_taxonomies['post_tag']->labels->name_admin_bar = 'Đặc điểm';
		}
	}

	public function _theme_action_register_custom_type_10() {

		// BOQ XÂY DỰNG 2
		register_post_type('knowledge', [
			'labels'              => [
				'name'               => 'Kiến thức nghề',
				'singular_name'      => 'Kiến thức nghề',
				'add_new'            => 'Thêm mới Kiến thức nghề',
				'add_new_item'       => 'Thêm mới Kiến thức nghề',
				'edit_item'          => 'Sửa Kiến thức nghề',
				'new_item'           => 'Kiến thức nghề mới',
				'view_item'          => 'Xem Kiến thức nghề',
				'search_items'       => 'Tìm Kiến thức nghề',
				'not_found'          => 'Không có Kiến thức nghề nào',
				'not_found_in_trash' => 'Không có Kiến thức nghề nào trong Thùng rác',
				'parent_item_colon'  => 'Kiến thức nghề cấp trên:',
				'menu_name'          => 'Kiến thức nghề',
			],
			'hierarchical'        => true,
			//'description'         => 'description',
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => false,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-welcome-learn-more',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => false,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['knowledge','knowledges'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
				//'author',
			),
		]);

		register_post_type('hotel', [
			'labels'              => [
				'name'               => 'Khách sạn',
				'singular_name'      => 'Khách sạn',
				'add_new'            => 'Thêm mới Khách sạn',
				'add_new_item'       => 'Thêm mới Khách sạn',
				'edit_item'          => 'Sửa Khách sạn',
				'new_item'           => 'Khách sạn mới',
				'view_item'          => 'Xem Khách sạn',
				'search_items'       => 'Tìm Khách sạn',
				'not_found'          => 'Không có Khách sạn nào',
				'not_found_in_trash' => 'Không có Khách sạn nào trong Thùng rác',
				'parent_item_colon'  => 'Khách sạn cấp trên:',
				'menu_name'          => 'Khách sạn',
			],
			'hierarchical'        => true,
			//'description'         => 'description',
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-store',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['hotel','hotels'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
				//'author',
			),
		]);

		// BOQ XÂY DỰNG 2
		register_post_type('econstruction', [
			'labels'              => [
				'name'               => 'BOQ Xây dựng',
				'singular_name'      => 'BOQ Xây dựng',
				'add_new'            => 'Thêm mới BOQ Xây dựng',
				'add_new_item'       => 'Thêm mới BOQ Xây dựng',
				'edit_item'          => 'Sửa BOQ Xây dựng',
				'new_item'           => 'BOQ Xây dựng mới',
				'view_item'          => 'Xem BOQ Xây dựng',
				'search_items'       => 'Tìm BOQ Xây dựng',
				'not_found'          => 'Không có BOQ Xây dựng nào',
				'not_found_in_trash' => 'Không có BOQ Xây dựng nào trong Thùng rác',
				'parent_item_colon'  => 'BOQ Xây dựng cấp trên:',
				'menu_name'          => 'BOQ Xây dựng',
			],
			'hierarchical'        => false,
			//'description'         => 'description',
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-calculator',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['econstruction','econstructions'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
				//'author',
			),
		]);

		// MỞ THẦU XD 2
		register_post_type('bidconstruction', [
			'labels'              => [
				'name'               => 'Mở thầu XD',
				'singular_name'      => 'Mở thầu XD',
				'add_new'            => 'Thêm mới Mở thầu XD',
				'add_new_item'       => 'Thêm mới Mở thầu XD',
				'edit_item'          => 'Sửa Mở thầu XD',
				'new_item'           => 'Mở thầu XD mới',
				'view_item'          => 'Xem Mở thầu XD',
				'search_items'       => 'Tìm Mở thầu XD',
				'not_found'          => 'Không có Mở thầu XD nào',
				'not_found_in_trash' => 'Không có Mở thầu XD nào trong Thùng rác',
				'parent_item_colon'  => 'Mở thầu XD cấp trên:',
				'menu_name'          => 'Mở thầu XD',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-calculator',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['bidconstruction', 'bidconstructions'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// QLDA 2
		register_post_type('advisory', [
			'labels'              => [
				'name'               => 'QLDA',
				'singular_name'      => 'QLDA',
				'add_new'            => 'Thêm mới QLDA',
				'add_new_item'       => 'Thêm mới QLDA',
				'edit_item'          => 'Sửa QLDA',
				'new_item'           => 'QLDA mới',
				'view_item'          => 'Xem QLDA',
				'search_items'       => 'Tìm QLDA',
				'not_found'          => 'Không có QLDA nào',
				'not_found_in_trash' => 'Không có QLDA nào trong Thùng rác',
				'parent_item_colon'  => 'QLDA cấp trên:',
				'menu_name'          => 'QLDA',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-buddicons-activity',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['advisory', 'advisorys'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		register_post_type('supervision', [
			'labels' => [
				'name'               => 'Giám sát',
				'singular_name'      => 'Giám sát',
				'add_new'            => 'Thêm mới Giám sát',
				'add_new_item'       => 'Thêm mới Giám sát',
				'edit_item'          => 'Sửa Giám sát',
				'new_item'           => 'Giám sát mới',
				'view_item'          => 'Xem Giám sát',
				'search_items'       => 'Tìm Giám sát',
				'not_found'          => 'Không có Giám sát nào',
				'not_found_in_trash' => 'Không có Giám sát nào trong Thùng rác',
				'parent_item_colon'  => 'Giám sát cấp trên:',
				'menu_name'          => 'Giám sát',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-universal-access-alt',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['supervision','supervisions'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// BOQ THẦU 2
		register_post_type('cprovince', [
			'labels'              => [
				'name'               => 'BOQ Thầu',
				'singular_name'      => 'BOQ Thầu',
				'add_new'            => 'Thêm mới BOQ Thầu',
				'add_new_item'       => 'Thêm mới BOQ Thầu',
				'edit_item'          => 'Sửa BOQ Thầu',
				'new_item'           => 'BOQ Thầu mới',
				'view_item'          => 'Xem BOQ Thầu',
				'search_items'       => 'Tìm BOQ Thầu',
				'not_found'          => 'Không có BOQ Thầu nào',
				'not_found_in_trash' => 'Không có BOQ Thầu nào trong Thùng rác',
				'parent_item_colon'  => 'BOQ Thầu cấp trên:',
				'menu_name'          => 'BOQ Thầu',
			],
			'hierarchical'        => true,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-media-document',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['cprovince','cprovinces'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
				'page-attributes',
			),
		]);

		// CHÀO THẦU 2
		register_post_type('cpricing', [
			'labels'              => [
				'name'               => 'Nhà thầu',
				'singular_name'      => 'Nhà thầu',
				'add_new'            => 'Thêm mới Nhà thầu',
				'add_new_item'       => 'Thêm mới Nhà thầu',
				'edit_item'          => 'Sửa Nhà thầu',
				'new_item'           => 'Nhà thầu mới',
				'view_item'          => 'Xem Nhà thầu',
				'search_items'       => 'Tìm Nhà thầu',
				'not_found'          => 'Không có Nhà thầu nào',
				'not_found_in_trash' => 'Không có Nhà thầu nào trong Thùng rác',
				'parent_item_colon'  => 'Nhà thầu cấp trên:',
				'menu_name'          => 'Nhà thầu',
			],
			'hierarchical'        => true,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-money-alt',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['cpricing', 'cpricings'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
				'page-attributes',
			),
		]);

		// TIẾN ĐỘ THI CÔNG 2
		register_post_type('cprogress', [
			'labels'              => [
				'name'               => 'Tiến độ thi công',
				'singular_name'      => 'Tiến độ thi công',
				'add_new'            => 'Thêm mới Tiến độ thi công',
				'add_new_item'       => 'Thêm mới Tiến độ thi công',
				'edit_item'          => 'Sửa Tiến độ thi công',
				'new_item'           => 'Tiến độ thi công mới',
				'view_item'          => 'Xem Tiến độ thi công',
				'search_items'       => 'Tìm Tiến độ thi công',
				'not_found'          => 'Không có Tiến độ thi công nào',
				'not_found_in_trash' => 'Không có Tiến độ thi công nào trong Thùng rác',
				'parent_item_colon'  => 'Tiến độ thi công cấp trên:',
				'menu_name'          => 'Tiến độ thi công',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-tide',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['cprogress','cprogresss'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// ĐÃ KẾT NỐI 2
		register_post_type('bidopening', [
			'labels'              => [
				'name'               => 'Đã kết nối',
				'singular_name'      => 'Đã kết nối',
				'add_new'            => 'Thêm mới Đã kết nối',
				'add_new_item'       => 'Thêm mới Đã kết nối',
				'edit_item'          => 'Sửa Đã kết nối',
				'new_item'           => 'Đã kết nối mới',
				'view_item'          => 'Xem Đã kết nối',
				'search_items'       => 'Tìm Đã kết nối',
				'not_found'          => 'Không có Đã kết nối nào',
				'not_found_in_trash' => 'Không có Đã kết nối nào trong Thùng rác',
				'parent_item_colon'  => 'Đã kết nối cấp trên:',
				'menu_name'          => 'Đã kết nối',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-hammer',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['bidopening', 'bidopenings'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		register_post_type('transandn', [
			'labels'              => [
				'name'               => 'Hồ sơ nội thất',
				'singular_name'      => 'Hồ sơ nội thất',
				'add_new'            => 'Thêm mới Hồ sơ nội thất',
				'add_new_item'       => 'Thêm mới Hồ sơ nội thất',
				'edit_item'          => 'Sửa Hồ sơ nội thất',
				'new_item'           => 'Hồ sơ nội thất mới',
				'view_item'          => 'Xem Hồ sơ nội thất',
				'search_items'       => 'Tìm Hồ sơ nội thất',
				'not_found'          => 'Không có Hồ sơ nội thất nào',
				'not_found_in_trash' => 'Không có Hồ sơ nội thất nào trong Thùng rác',
				'parent_item_colon'  => 'Hồ sơ nội thất cấp trên:',
				'menu_name'          => 'Hồ sơ nội thất',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-editor-table',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['transandn','transandns'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		register_post_type('dientuong', [
			'labels'              => [
				'name'               => 'Diện tường + Đồ',
				'singular_name'      => 'Diện tường + Đồ',
				'add_new'            => 'Thêm mới Diện tường + Đồ',
				'add_new_item'       => 'Thêm mới Diện tường + Đồ',
				'edit_item'          => 'Sửa Diện tường + Đồ',
				'new_item'           => 'Diện tường + Đồ mới',
				'view_item'          => 'Xem Diện tường + Đồ',
				'search_items'       => 'Tìm Diện tường + Đồ',
				'not_found'          => 'Không có Diện tường + Đồ nào',
				'not_found_in_trash' => 'Không có Diện tường + Đồ nào trong Thùng rác',
				'parent_item_colon'  => 'Diện tường + Đồ cấp trên:',
				'menu_name'          => 'Diện tường + Đồ',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-text',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['dientuong','dientuongs'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// BOQ ĐỒ GỖ 2
		register_post_type('efurniture', [
			'labels'              => [
				'name'               => 'BOQ đồ gỗ',
				'singular_name'      => 'BOQ đồ gỗ',
				'add_new'            => 'Thêm mới BOQ đồ gỗ',
				'add_new_item'       => 'Thêm mới BOQ đồ gỗ',
				'edit_item'          => 'Sửa BOQ đồ gỗ',
				'new_item'           => 'BOQ đồ gỗ mới',
				'view_item'          => 'Xem BOQ đồ gỗ',
				'search_items'       => 'Tìm BOQ đồ gỗ',
				'not_found'          => 'Không có BOQ đồ gỗ nào',
				'not_found_in_trash' => 'Không có BOQ đồ gỗ nào trong Thùng rác',
				'parent_item_colon'  => 'BOQ đồ gỗ cấp trên:',
				'menu_name'          => 'BOQ đồ gỗ',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-calculator',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['efurniture', 'efurnitures'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// MỞ THẦU ĐỒ GỖ 2
		register_post_type('bidfurniture', [
			'labels'              => [
				'name'               => 'Mở thầu đồ gỗ',
				'singular_name'      => 'Mở thầu đồ gỗ',
				'add_new'            => 'Thêm mới Mở thầu đồ gỗ',
				'add_new_item'       => 'Thêm mới Mở thầu đồ gỗ',
				'edit_item'          => 'Sửa Mở thầu đồ gỗ',
				'new_item'           => 'Mở thầu đồ gỗ mới',
				'view_item'          => 'Xem Mở thầu đồ gỗ',
				'search_items'       => 'Tìm Mở thầu đồ gỗ',
				'not_found'          => 'Không có Mở thầu đồ gỗ nào',
				'not_found_in_trash' => 'Không có Mở thầu đồ gỗ nào trong Thùng rác',
				'parent_item_colon'  => 'Mở thầu đồ gỗ cấp trên:',
				'menu_name'          => 'Mở thầu đồ gỗ',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-calculator',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['bidfurniture','bidfurnitures'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// THI CÔNG ĐỒ GỖ 2
		register_post_type('pprogress', [
			'labels'              => [
				'name'               => 'Thi công đồ gỗ',
				'singular_name'      => 'Thi công đồ gỗ',
				'add_new'            => 'Thêm mới Thi công đồ gỗ',
				'add_new_item'       => 'Thêm mới Thi công đồ gỗ',
				'edit_item'          => 'Sửa Thi công đồ gỗ',
				'new_item'           => 'Thi công đồ gỗ mới',
				'view_item'          => 'Xem Thi công đồ gỗ',
				'search_items'       => 'Tìm Thi công đồ gỗ',
				'not_found'          => 'Không có Thi công đồ gỗ nào',
				'not_found_in_trash' => 'Không có Thi công đồ gỗ nào trong Thùng rác',
				'parent_item_colon'  => 'Thi công đồ gỗ cấp trên:',
				'menu_name'          => 'Thi công đồ gỗ',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-art',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['pprogress', 'pprogresss'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// XƯỞNG GỖ (module xuonggo, dùng chung lớp với THI CÔNG ĐỒ GỖ)
		register_post_type('xuonggo', [
			'labels'              => [
				'name'               => 'Xưởng gỗ',
				'singular_name'      => 'Xưởng gỗ',
				'add_new'            => 'Thêm mới Xưởng gỗ',
				'add_new_item'       => 'Thêm mới Xưởng gỗ',
				'edit_item'          => 'Sửa Xưởng gỗ',
				'new_item'           => 'Xưởng gỗ mới',
				'view_item'          => 'Xem Xưởng gỗ',
				'search_items'       => 'Tìm Xưởng gỗ',
				'not_found'          => 'Không có Xưởng gỗ nào',
				'not_found_in_trash' => 'Không có Xưởng gỗ nào trong Thùng rác',
				'parent_item_colon'  => 'Xưởng gỗ cấp trên:',
				'menu_name'          => 'Xưởng gỗ',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-hammer',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['xuonggo', 'xuonggos'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// Thiết kế 2
		register_post_type('document', [
			'labels'              => [
				'name'               => 'Thiết kế',
				'singular_name'      => 'Thiết kế',
				'add_new'            => 'Thêm mới Thiết kế',
				'add_new_item'       => 'Thêm mới Thiết kế',
				'edit_item'          => 'Sửa Thiết kế',
				'new_item'           => 'Thiết kế mới',
				'view_item'          => 'Xem Thiết kế',
				'search_items'       => 'Tìm Thiết kế',
				'not_found'          => 'Không có Thiết kế nào',
				'not_found_in_trash' => 'Không có Thiết kế nào trong Thùng rác',
				'parent_item_colon'  => 'Thiết kế cấp trên:',
				'menu_name'          => 'Thiết kế',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-book',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['document','documents'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// Cộng tác (giống Thiết kế 2 / document, module modules/collaboration)
		register_post_type('collaboration', [
			'labels'              => [
				'name'               => 'Cộng tác',
				'singular_name'      => 'Cộng tác',
				'add_new'            => 'Thêm mới Cộng tác',
				'add_new_item'       => 'Thêm mới Cộng tác',
				'edit_item'          => 'Sửa Cộng tác',
				'new_item'           => 'Cộng tác mới',
				'view_item'          => 'Xem Cộng tác',
				'search_items'       => 'Tìm Cộng tác',
				'not_found'          => 'Không có Cộng tác nào',
				'not_found_in_trash' => 'Không có Cộng tác nào trong Thùng rác',
				'parent_item_colon'  => 'Cộng tác cấp trên:',
				'menu_name'          => 'Cộng tác',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-groups',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['collaboration','collaborations'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// TIẾN ĐỘ THIẾT KẾ 2
		register_post_type('dprogress', [
			'labels'              => [
				'name'               => 'Tiến độ thiết kế',
				'singular_name'      => 'Tiến độ thiết kế',
				'add_new'            => 'Thêm mới Tiến độ thiết kế',
				'add_new_item'       => 'Thêm mới Tiến độ thiết kế',
				'edit_item'          => 'Sửa Tiến độ thiết kế',
				'new_item'           => 'Tiến độ thiết kế mới',
				'view_item'          => 'Xem Tiến độ thiết kế',
				'search_items'       => 'Tìm Tiến độ thiết kế',
				'not_found'          => 'Không có Tiến độ thiết kế nào',
				'not_found_in_trash' => 'Không có Tiến độ thiết kế nào trong Thùng rác',
				'parent_item_colon'  => 'Tiến độ thiết kế cấp trên:',
				'menu_name'          => 'Tiến độ thiết kế',
			],
			'hierarchical'        => true,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-tide',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['dprogress','dprogresss'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
				'page-attributes',
			),
		]);

		// QUY CÁCH HỒ SƠ 2
		register_post_type('design', [
			'labels'              => [
				'name'               => 'Quy cách hồ sơ',
				'singular_name'      => 'Quy cách hồ sơ',
				'add_new'            => 'Thêm mới Quy cách hồ sơ',
				'add_new_item'       => 'Thêm mới Quy cách hồ sơ',
				'edit_item'          => 'Sửa Quy cách hồ sơ',
				'new_item'           => 'Quy cách hồ sơ mới',
				'view_item'          => 'Xem Quy cách hồ sơ',
				'search_items'       => 'Tìm Quy cách hồ sơ',
				'not_found'          => 'Không có Quy cách hồ sơ nào',
				'not_found_in_trash' => 'Không có Quy cách hồ sơ nào trong Thùng rác',
				'parent_item_colon'  => 'Quy cách hồ sơ cấp trên:',
				'menu_name'          => 'Quy cách hồ sơ',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-open-folder',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['design', 'designs'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// CHUYÊN GIA (cùng nhóm module với design)
		register_post_type('expert', [
			'labels'              => [
				'name'               => 'Chuyên gia',
				'singular_name'      => 'Chuyên gia',
				'add_new'            => 'Thêm mới Chuyên gia',
				'add_new_item'       => 'Thêm mới Chuyên gia',
				'edit_item'          => 'Sửa Chuyên gia',
				'new_item'           => 'Chuyên gia mới',
				'view_item'          => 'Xem Chuyên gia',
				'search_items'       => 'Tìm Chuyên gia',
				'not_found'          => 'Không có Chuyên gia nào',
				'not_found_in_trash' => 'Không có Chuyên gia nào trong Thùng rác',
				'parent_item_colon'  => 'Chuyên gia cấp trên:',
				'menu_name'          => 'Chuyên gia',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-businessperson',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['expert', 'experts'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		register_post_type('dconstruction', [
			'labels'              => [
				'name'               => 'Kỹ thuật',
				'singular_name'      => 'Kỹ thuật',
				'add_new'            => 'Thêm mới Kỹ thuật',
				'add_new_item'       => 'Thêm mới Kỹ thuật',
				'edit_item'          => 'Sửa Kỹ thuật',
				'new_item'           => 'Kỹ thuật mới',
				'view_item'          => 'Xem Kỹ thuật',
				'search_items'       => 'Tìm Kỹ thuật',
				'not_found'          => 'Không có Kỹ thuật nào',
				'not_found_in_trash' => 'Không có Kỹ thuật nào trong Thùng rác',
				'parent_item_colon'  => 'Kỹ thuật cấp trên:',
				'menu_name'          => 'Kỹ thuật',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-book-alt',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['dconstruction','dconstructions'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		register_post_type('structure', [
			'labels'              => [
				'name'               => 'Kết cấu',
				'singular_name'      => 'Kết cấu',
				'add_new'            => 'Thêm mới Kết cấu',
				'add_new_item'       => 'Thêm mới Kết cấu',
				'edit_item'          => 'Sửa Kết cấu',
				'new_item'           => 'Kết cấu mới',
				'view_item'          => 'Xem Kết cấu',
				'search_items'       => 'Tìm Kết cấu',
				'not_found'          => 'Không có Kết cấu nào',
				'not_found_in_trash' => 'Không có Kết cấu nào trong Thùng rác',
				'parent_item_colon'  => 'Kết cấu cấp trên:',
				'menu_name'          => 'Kết cấu',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-layout',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['structure','structures'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		register_post_type('isoarchitecture', [
			'labels'              => [
				'name'               => 'ISO Kiến trúc',
				'singular_name'      => 'ISO Kiến trúc',
				'add_new'            => 'Thêm mới ISO Kiến trúc',
				'add_new_item'       => 'Thêm mới ISO Kiến trúc',
				'edit_item'          => 'Sửa ISO Kiến trúc',
				'new_item'           => 'ISO Kiến trúc mới',
				'view_item'          => 'Xem ISO Kiến trúc',
				'search_items'       => 'Tìm ISO Kiến trúc',
				'not_found'          => 'Không có ISO Kiến trúc nào',
				'not_found_in_trash' => 'Không có ISO Kiến trúc nào trong Thùng rác',
				'parent_item_colon'  => 'ISO Kiến trúc cấp trên:',
				'menu_name'          => 'ISO Kiến trúc',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-layout',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['isoarchitecture','isoarchitectures'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		register_post_type('isointerior', [
			'labels'              => [
				'name'               => 'ISO Nội thất',
				'singular_name'      => 'ISO Nội thất',
				'add_new'            => 'Thêm mới ISO Nội thất',
				'add_new_item'       => 'Thêm mới ISO Nội thất',
				'edit_item'          => 'Sửa ISO Nội thất',
				'new_item'           => 'ISO Nội thất mới',
				'view_item'          => 'Xem ISO Nội thất',
				'search_items'       => 'Tìm ISO Nội thất',
				'not_found'          => 'Không có ISO Nội thất nào',
				'not_found_in_trash' => 'Không có ISO Nội thất nào trong Thùng rác',
				'parent_item_colon'  => 'ISO Nội thất cấp trên:',
				'menu_name'          => 'ISO Nội thất',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-layout',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['isointerior','isointeriors'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		register_post_type('hsxp', [
			'labels'              => [
				'name'               => 'Hồ sơ xin phép',
				'singular_name'      => 'Hồ sơ xin phép',
				'add_new'            => 'Thêm mới Hồ sơ xin phép',
				'add_new_item'       => 'Thêm mới Hồ sơ xin phép',
				'edit_item'          => 'Sửa Hồ sơ xin phép',
				'new_item'           => 'Hồ sơ xin phép mới',
				'view_item'          => 'Xem Hồ sơ xin phép',
				'search_items'       => 'Tìm Hồ sơ xin phép',
				'not_found'          => 'Không có Hồ sơ xin phép nào',
				'not_found_in_trash' => 'Không có Hồ sơ xin phép nào trong Thùng rác',
				'parent_item_colon'  => 'Hồ sơ xin phép cấp trên:',
				'menu_name'          => 'Hồ sơ xin phép',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-layout',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['hsxp','hsxps'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		register_post_type('fullarchitecture', [
			'labels'              => [
				'name'               => 'Kiến trúc full',
				'singular_name'      => 'Kiến trúc full',
				'add_new'            => 'Thêm mới Kiến trúc full',
				'add_new_item'       => 'Thêm mới Kiến trúc full',
				'edit_item'          => 'Sửa Kiến trúc full',
				'new_item'           => 'Kiến trúc full mới',
				'view_item'          => 'Xem Kiến trúc full',
				'search_items'       => 'Tìm Kiến trúc full',
				'not_found'          => 'Không có Kiến trúc full nào',
				'not_found_in_trash' => 'Không có Kiến trúc full nào trong Thùng rác',
				'parent_item_colon'  => 'Kiến trúc full cấp trên:',
				'menu_name'          => 'Kiến trúc full',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-layout',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['fullarchitecture','fullarchitectures'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		register_post_type('mande', [
			'labels'              => [
				'name'               => 'ME',
				'singular_name'      => 'ME',
				'add_new'            => 'Thêm mới ME',
				'add_new_item'       => 'Thêm mới ME',
				'edit_item'          => 'Sửa ME',
				'new_item'           => 'ME mới',
				'view_item'          => 'Xem ME',
				'search_items'       => 'Tìm ME',
				'not_found'          => 'Không có ME nào',
				'not_found_in_trash' => 'Không có ME nào trong Thùng rác',
				'parent_item_colon'  => 'ME cấp trên:',
				'menu_name'          => 'ME',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-welcome-widgets-menus',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['mande','mandes'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// HỢP ĐỒNG 2
		register_post_type('contract', [
			'labels'              => [
				'name'               => 'Hợp đồng',
				'singular_name'      => 'Hợp đồng',
				'add_new'            => 'Thêm mới Hợp đồng',
				'add_new_item'       => 'Thêm mới Hợp đồng',
				'edit_item'          => 'Sửa Hợp đồng',
				'new_item'           => 'Hợp đồng mới',
				'view_item'          => 'Xem Hợp đồng',
				'search_items'       => 'Tìm Hợp đồng',
				'not_found'          => 'Không có Hợp đồng nào',
				'not_found_in_trash' => 'Không có Hợp đồng nào trong Thùng rác',
				'parent_item_colon'  => 'Hợp đồng cấp trên:',
				'menu_name'          => 'Hợp đồng',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-media-text',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['contract','contracts'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// VĂN PHÒNG 2
		register_post_type('gzalo', [
			'labels'              => [
				'name'               => 'Văn phòng',
				'singular_name'      => 'Văn phòng',
				'add_new'            => 'Thêm mới Văn phòng',
				'add_new_item'       => 'Thêm mới Văn phòng',
				'edit_item'          => 'Sửa Văn phòng',
				'new_item'           => 'Văn phòng mới',
				'view_item'          => 'Xem Văn phòng',
				'search_items'       => 'Tìm Văn phòng',
				'not_found'          => 'Không có Văn phòng nào',
				'not_found_in_trash' => 'Không có Văn phòng nào trong Thùng rác',
				'parent_item_colon'  => 'Văn phòng cấp trên:',
				'menu_name'          => 'Văn phòng',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-format-chat',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['gzalo','gzalos'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// SAVE ẢNH 2
		register_post_type('media', [
			'labels'              => [
				'name'               => 'Ảnh nội thất',
				'singular_name'      => 'Ảnh nội thất',
				'add_new'            => 'Thêm mới Ảnh nội thất',
				'add_new_item'       => 'Thêm mới Ảnh nội thất',
				'edit_item'          => 'Sửa Ảnh nội thất',
				'new_item'           => 'Ảnh nội thất mới',
				'view_item'          => 'Xem Ảnh nội thất',
				'search_items'       => 'Tìm Ảnh nội thất',
				'not_found'          => 'Không có Ảnh nội thất nào',
				'not_found_in_trash' => 'Không có Ảnh nội thất nào trong Thùng rác',
				'parent_item_colon'  => 'Ảnh nội thất cấp trên:',
				'menu_name'          => 'Ảnh nội thất',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-format-gallery',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['media','medias'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		register_post_type('mexterior', [
			'labels'              => [
				'name'               => 'Ảnh kiến trúc',
				'singular_name'      => 'Ảnh kiến trúc',
				'add_new'            => 'Thêm mới Ảnh kiến trúc',
				'add_new_item'       => 'Thêm mới Ảnh kiến trúc',
				'edit_item'          => 'Sửa Ảnh kiến trúc',
				'new_item'           => 'Ảnh kiến trúc mới',
				'view_item'          => 'Xem Ảnh kiến trúc',
				'search_items'       => 'Tìm Ảnh kiến trúc',
				'not_found'          => 'Không có Ảnh kiến trúc nào',
				'not_found_in_trash' => 'Không có Ảnh kiến trúc nào trong Thùng rác',
				'parent_item_colon'  => 'Ảnh kiến trúc cấp trên:',
				'menu_name'          => 'Ảnh kiến trúc',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-format-gallery',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['mexterior','mexteriors'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		register_post_type('mconstruction', [
			'labels'              => [
				'name'               => 'Ảnh thi công',
				'singular_name'      => 'Ảnh thi công',
				'add_new'            => 'Thêm mới Ảnh thi công',
				'add_new_item'       => 'Thêm mới Ảnh thi công',
				'edit_item'          => 'Sửa Ảnh thi công',
				'new_item'           => 'Ảnh thi công mới',
				'view_item'          => 'Xem Ảnh thi công',
				'search_items'       => 'Tìm Ảnh thi công',
				'not_found'          => 'Không có Ảnh thi công nào',
				'not_found_in_trash' => 'Không có Ảnh thi công nào trong Thùng rác',
				'parent_item_colon'  => 'Ảnh thi công cấp trên:',
				'menu_name'          => 'Ảnh thi công',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-format-gallery',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['mconstruction','mconstructions'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// NHÂN SỰ 2
		register_post_type('work', [
			'labels'              => [
				'name'               => 'Nhân sự',
				'singular_name'      => 'Nhân sự',
				'add_new'            => 'Thêm mới Nhân sự',
				'add_new_item'       => 'Thêm mới Nhân sự',
				'edit_item'          => 'Sửa Nhân sự',
				'new_item'           => 'Nhân sự mới',
				'view_item'          => 'Xem Nhân sự',
				'search_items'       => 'Tìm Nhân sự',
				'not_found'          => 'Không có Nhân sự nào',
				'not_found_in_trash' => 'Không có Nhân sự nào trong Thùng rác',
				'parent_item_colon'  => 'Nhân sự cấp trên:',
				'menu_name'          => 'Nhân sự',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-universal-access-alt',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['work','works'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// NHÓM 2
		register_post_type('group', [
			'labels'              => [
				'name'               => 'Nhóm',
				'singular_name'      => 'Nhóm',
				'add_new'            => 'Thêm mới Nhóm',
				'add_new_item'       => 'Thêm mới Nhóm',
				'edit_item'          => 'Sửa Nhóm',
				'new_item'           => 'Nhóm mới',
				'view_item'          => 'Xem Nhóm',
				'search_items'       => 'Tìm Nhóm',
				'not_found'          => 'Không có Nhóm nào',
				'not_found_in_trash' => 'Không có Nhóm nào trong Thùng rác',
				'parent_item_colon'  => 'Nhóm cấp trên:',
				'menu_name'          => 'Nhóm',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 2,
			'menu_icon'           => 'dashicons-groups',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['group','groups'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// TUYỂN DỤNG 3
		register_post_type('recruitment', [
			'labels'              => [
				'name'               => 'Tuyển dụng',
				'singular_name'      => 'Tuyển dụng',
				'add_new'            => 'Thêm mới Tuyển dụng',
				'add_new_item'       => 'Thêm mới Tuyển dụng',
				'edit_item'          => 'Sửa Tuyển dụng',
				'new_item'           => 'Tuyển dụng mới',
				'view_item'          => 'Xem Tuyển dụng',
				'search_items'       => 'Tìm Tuyển dụng',
				'not_found'          => 'Không có Tuyển dụng nào',
				'not_found_in_trash' => 'Không có Tuyển dụng nào trong Thùng rác',
				'parent_item_colon'  => 'Tuyển dụng cấp trên:',
				'menu_name'          => 'Tuyển dụng',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-megaphone',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['recruitment','recruitments'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// VIDEO 3
		register_post_type('video', [
			'labels' => [
				'name'               => 'Dựng video',
				'singular_name'      => 'Dựng video',
				'add_new'            => 'Thêm mới Dựng video',
				'add_new_item'       => 'Thêm mới Dựng video',
				'edit_item'          => 'Sửa Dựng video',
				'new_item'           => 'Dựng video mới',
				'view_item'          => 'Xem Dựng video',
				'search_items'       => 'Tìm Dựng video',
				'not_found'          => 'Không có Dựng video nào',
				'not_found_in_trash' => 'Không có Dựng video nào trong Thùng rác',
				'parent_item_colon'  => 'Dựng video cấp trên:',
				'menu_name'          => 'Dựng video',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-video-alt3',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['video','videos'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// ZALO 3
		register_post_type('zalo', [
			'labels' => [
				'name'               => 'Zalo',
				'singular_name'      => 'Zalo',
				'add_new'            => 'Thêm mới Zalo',
				'add_new_item'       => 'Thêm mới Zalo',
				'edit_item'          => 'Sửa Zalo',
				'new_item'           => 'Zalo mới',
				'view_item'          => 'Xem Zalo',
				'search_items'       => 'Tìm Zalo',
				'not_found'          => 'Không có Zalo nào',
				'not_found_in_trash' => 'Không có Zalo nào trong Thùng rác',
				'parent_item_colon'  => 'Zalo cấp trên:',
				'menu_name'          => 'Zalo',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-format-chat',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['zalo','zalos'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// FACEBOOK 3
		register_post_type('facebook', [
			'labels' => [
				'name'               => 'Facebook',
				'singular_name'      => 'Facebook',
				'add_new'            => 'Thêm mới Facebook',
				'add_new_item'       => 'Thêm mới Facebook',
				'edit_item'          => 'Sửa Facebook',
				'new_item'           => 'Facebook mới',
				'view_item'          => 'Xem Facebook',
				'search_items'       => 'Tìm Facebook',
				'not_found'          => 'Không có Facebook nào',
				'not_found_in_trash' => 'Không có Facebook nào trong Thùng rác',
				'parent_item_colon'  => 'Facebook cấp trên:',
				'menu_name'          => 'Facebook',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-facebook',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['facebook','facebooks'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// GOOGLE 3
		register_post_type('google', [
			'labels' => [
				'name'               => 'Google',
				'singular_name'      => 'Google',
				'add_new'            => 'Thêm mới Google',
				'add_new_item'       => 'Thêm mới Google',
				'edit_item'          => 'Sửa Google',
				'new_item'           => 'Google mới',
				'view_item'          => 'Xem Google',
				'search_items'       => 'Tìm Google',
				'not_found'          => 'Không có Google nào',
				'not_found_in_trash' => 'Không có Google nào trong Thùng rác',
				'parent_item_colon'  => 'Google cấp trên:',
				'menu_name'          => 'Google',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-google',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['google','googles'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// WEBSITE 3
		register_post_type('website', [
			'labels' => [
				'name'               => 'Website',
				'singular_name'      => 'Website',
				'add_new'            => 'Thêm mới Website',
				'add_new_item'       => 'Thêm mới Website',
				'edit_item'          => 'Sửa Website',
				'new_item'           => 'Website mới',
				'view_item'          => 'Xem Website',
				'search_items'       => 'Tìm Website',
				'not_found'          => 'Không có Website nào',
				'not_found_in_trash' => 'Không có Website nào trong Thùng rác',
				'parent_item_colon'  => 'Website cấp trên:',
				'menu_name'          => 'Website',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-admin-site',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['website','websites'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		register_post_type('tiktok', [
			'labels' => [
				'name'               => 'Tiktok',
				'singular_name'      => 'Tiktok',
				'add_new'            => 'Thêm mới Tiktok',
				'add_new_item'       => 'Thêm mới Tiktok',
				'edit_item'          => 'Sửa Tiktok',
				'new_item'           => 'Tiktok mới',
				'view_item'          => 'Xem Tiktok',
				'search_items'       => 'Tìm Tiktok',
				'not_found'          => 'Không có Tiktok nào',
				'not_found_in_trash' => 'Không có Tiktok nào trong Thùng rác',
				'parent_item_colon'  => 'Tiktok cấp trên:',
				'menu_name'          => 'Tiktok',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-twitter-alt',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['tiktok','tiktoks'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// ĐĂNG BÀI (giống Tiktok, mỗi thẻ là 1 video cần đăng)
		register_post_type('posting', [
			'labels' => [
				'name'               => 'Đăng bài',
				'singular_name'      => 'Đăng bài',
				'add_new'            => 'Thêm mới Đăng bài',
				'add_new_item'       => 'Thêm mới Đăng bài',
				'edit_item'          => 'Sửa Đăng bài',
				'new_item'           => 'Đăng bài mới',
				'view_item'          => 'Xem Đăng bài',
				'search_items'       => 'Tìm Đăng bài',
				'not_found'          => 'Không có Đăng bài nào',
				'not_found_in_trash' => 'Không có Đăng bài nào trong Thùng rác',
				'parent_item_colon'  => 'Đăng bài cấp trên:',
				'menu_name'          => 'Đăng bài',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-format-video',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['posting','postings'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// NOTION 3
		register_post_type('notion', [
			'labels' => [
				'name'               => 'Dự án',
				'singular_name'      => 'Dự án',
				'add_new'            => 'Thêm mới Dự án',
				'add_new_item'       => 'Thêm mới Dự án',
				'edit_item'          => 'Sửa Dự án',
				'new_item'           => 'Dự án mới',
				'view_item'          => 'Xem Dự án',
				'search_items'       => 'Tìm Dự án',
				'not_found'          => 'Không có Dự án nào',
				'not_found_in_trash' => 'Không có Dự án nào trong Thùng rác',
				'parent_item_colon'  => 'Dự án cấp trên:',
				'menu_name'          => 'Dự án',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-archive',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['notion','notions'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		register_post_type('ts24k', [
			'labels' => [
				'name'               => 'Đồ rời',
				'singular_name'      => 'Đồ rời',
				'add_new'            => 'Thêm mới Đồ rời',
				'add_new_item'       => 'Thêm mới Đồ rời',
				'edit_item'          => 'Sửa Đồ rời',
				'new_item'           => 'Đồ rời mới',
				'view_item'          => 'Xem Đồ rời',
				'search_items'       => 'Tìm Đồ rời',
				'not_found'          => 'Không có Đồ rời nào',
				'not_found_in_trash' => 'Không có Đồ rời nào trong Thùng rác',
				'parent_item_colon'  => 'Đồ rời cấp trên:',
				'menu_name'          => 'Đồ rời',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-archive',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['ts24k','ts24ks'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// DỮ LIỆU 3
		register_post_type('data', [
			'labels' => [
				'name'               => 'Dữ liệu',
				'singular_name'      => 'Dữ liệu',
				'add_new'            => 'Thêm mới Dữ liệu',
				'add_new_item'       => 'Thêm mới Dữ liệu',
				'edit_item'          => 'Sửa Dữ liệu',
				'new_item'           => 'Dữ liệu mới',
				'view_item'          => 'Xem Dữ liệu',
				'search_items'       => 'Tìm Dữ liệu',
				'not_found'          => 'Không có Dữ liệu nào',
				'not_found_in_trash' => 'Không có Dữ liệu nào trong Thùng rác',
				'parent_item_colon'  => 'Dữ liệu cấp trên:',
				'menu_name'          => 'Dữ liệu',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-database',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['data','datas'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		register_post_type('task', [
			'labels'              => [
				'name'               => 'Công việc',
				'singular_name'      => 'Công việc',
				'add_new'            => 'Thêm mới Công việc',
				'add_new_item'       => 'Thêm mới Công việc',
				'edit_item'          => 'Sửa Công việc',
				'new_item'           => 'Công việc mới',
				'view_item'          => 'Xem Công việc',
				'search_items'       => 'Tìm Công việc',
				'not_found'          => 'Không có Công việc nào',
				'not_found_in_trash' => 'Không có Công việc nào trong Thùng rác',
				'parent_item_colon'  => 'Công việc cấp trên:',
				'menu_name'          => 'Công việc',
			],
			'hierarchical'        => true,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-admin-post',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['task', 'tasks'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
				'page-attributes',
			),
		]);

		// DỮ LIỆU 3
		register_post_type('idea', [
			'labels' => [
				'name'               => 'Concept',
				'singular_name'      => 'Concept',
				'add_new'            => 'Thêm mới Concept',
				'add_new_item'       => 'Thêm mới Concept',
				'edit_item'          => 'Sửa Concept',
				'new_item'           => 'Concept mới',
				'view_item'          => 'Xem Concept',
				'search_items'       => 'Tìm Concept',
				'not_found'          => 'Không có Concept nào',
				'not_found_in_trash' => 'Không có Concept nào trong Thùng rác',
				'parent_item_colon'  => 'Concept cấp trên:',
				'menu_name'          => 'Concept',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-lightbulb',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['idea','ideas'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// BỘ SƯU TẬP (giống Concept - idea)
		register_post_type('collection', [
			'labels' => [
				'name'               => 'Bộ sưu tập',
				'singular_name'      => 'Bộ sưu tập',
				'add_new'            => 'Thêm mới Bộ sưu tập',
				'add_new_item'       => 'Thêm mới Bộ sưu tập',
				'edit_item'          => 'Sửa Bộ sưu tập',
				'new_item'           => 'Bộ sưu tập mới',
				'view_item'          => 'Xem Bộ sưu tập',
				'search_items'       => 'Tìm Bộ sưu tập',
				'not_found'          => 'Không có Bộ sưu tập nào',
				'not_found_in_trash' => 'Không có Bộ sưu tập nào trong Thùng rác',
				'parent_item_colon'  => 'Bộ sưu tập cấp trên:',
				'menu_name'          => 'Bộ sưu tập',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-images-alt2',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['collection','collections'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// KINH DOANH 3
		register_post_type('advert', [
			'labels' => [
				'name'               => 'Kinh doanh',
				'singular_name'      => 'Kinh doanh',
				'add_new'            => 'Thêm mới Kinh doanh',
				'add_new_item'       => 'Thêm mới Kinh doanh',
				'edit_item'          => 'Sửa Kinh doanh',
				'new_item'           => 'Kinh doanh mới',
				'view_item'          => 'Xem Kinh doanh',
				'search_items'       => 'Tìm Kinh doanh',
				'not_found'          => 'Không có Kinh doanh nào',
				'not_found_in_trash' => 'Không có Kinh doanh nào trong Thùng rác',
				'parent_item_colon'  => 'Kinh doanh cấp trên:',
				'menu_name'          => 'Kinh doanh',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-buddicons-replies',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['advert','adverts'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// BIỂN BẢNG 3
		register_post_type('billboard', [
			'labels' => [
				'name'               => 'Biển bảng',
				'singular_name'      => 'Biển bảng',
				'add_new'            => 'Thêm mới Biển bảng',
				'add_new_item'       => 'Thêm mới Biển bảng',
				'edit_item'          => 'Sửa Biển bảng',
				'new_item'           => 'Biển bảng mới',
				'view_item'          => 'Xem Biển bảng',
				'search_items'       => 'Tìm Biển bảng',
				'not_found'          => 'Không có Biển bảng nào',
				'not_found_in_trash' => 'Không có Biển bảng nào trong Thùng rác',
				'parent_item_colon'  => 'Biển bảng cấp trên:',
				'menu_name'          => 'Biển bảng',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-welcome-widgets-menus',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['billboard','billboards'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// SỰ KIỆN 3
		register_post_type('event', [
			'labels' => [
				'name'               => 'Sự kiện',
				'singular_name'      => 'Sự kiện',
				'add_new'            => 'Thêm mới Sự kiện',
				'add_new_item'       => 'Thêm mới Sự kiện',
				'edit_item'          => 'Sửa Sự kiện',
				'new_item'           => 'Sự kiện mới',
				'view_item'          => 'Xem Sự kiện',
				'search_items'       => 'Tìm Sự kiện',
				'not_found'          => 'Không có Sự kiện nào',
				'not_found_in_trash' => 'Không có Sự kiện nào trong Thùng rác',
				'parent_item_colon'  => 'Sự kiện cấp trên:',
				'menu_name'          => 'Sự kiện',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-calendar-alt',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['event','events'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// ĐẦU TƯ 3
		register_post_type('investment', [
			'labels'              => [
				'name'               => 'Đầu tư',
				'singular_name'      => 'Đầu tư',
				'add_new'            => 'Thêm mới Đầu tư',
				'add_new_item'       => 'Thêm mới Đầu tư',
				'edit_item'          => 'Sửa Đầu tư',
				'new_item'           => 'Đầu tư mới',
				'view_item'          => 'Xem Đầu tư',
				'search_items'       => 'Tìm Đầu tư',
				'not_found'          => 'Không có Đầu tư nào',
				'not_found_in_trash' => 'Không có Đầu tư nào trong Thùng rác',
				'parent_item_colon'  => 'Đầu tư cấp trên:',
				'menu_name'          => 'Đầu tư',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-share-alt',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['investment','investments'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// DANH BẠ 3
		register_post_type('contact', [
			'labels'              => [
				'name'               => 'Danh bạ',
				'singular_name'      => 'Danh bạ',
				'add_new'            => 'Thêm mới Danh bạ',
				'add_new_item'       => 'Thêm mới Danh bạ',
				'edit_item'          => 'Sửa Danh bạ',
				'new_item'           => 'Danh bạ mới',
				'view_item'          => 'Xem Danh bạ',
				'search_items'       => 'Tìm Danh bạ',
				'not_found'          => 'Không có Danh bạ nào',
				'not_found_in_trash' => 'Không có Danh bạ nào trong Thùng rác',
				'parent_item_colon'  => 'Danh bạ cấp trên:',
				'menu_name'          => 'Danh bạ',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 3,
			'menu_icon'           => 'dashicons-id',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['contact','contacts'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// CSKH 4
		register_post_type('cservice', [
			'labels'              => [
				'name'               => 'CSKH',
				'singular_name'      => 'CSKH',
				'add_new'            => 'Thêm mới CSKH',
				'add_new_item'       => 'Thêm mới CSKH',
				'edit_item'          => 'Sửa CSKH',
				'new_item'           => 'CSKH mới',
				'view_item'          => 'Xem CSKH',
				'search_items'       => 'Tìm CSKH',
				'not_found'          => 'Không có CSKH nào',
				'not_found_in_trash' => 'Không có CSKH nào trong Thùng rác',
				'parent_item_colon'  => 'CSKH cấp trên:',
				'menu_name'          => 'CSKH',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 4,
			'menu_icon'           => 'dashicons-car',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['cservice','cservices'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// Ý TƯỞNG 4
		register_post_type('concept', [
			'labels'              => [
				'name'               => 'Ý tưởng',
				'singular_name'      => 'Ý tưởng',
				'add_new'            => 'Thêm mới Ý tưởng',
				'add_new_item'       => 'Thêm mới Ý tưởng',
				'edit_item'          => 'Sửa Ý tưởng',
				'new_item'           => 'Ý tưởng mới',
				'view_item'          => 'Xem Ý tưởng',
				'search_items'       => 'Tìm Ý tưởng',
				'not_found'          => 'Không có Ý tưởng nào',
				'not_found_in_trash' => 'Không có Ý tưởng nào trong Thùng rác',
				'parent_item_colon'  => 'Ý tưởng cấp trên:',
				'menu_name'          => 'Ý tưởng',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 4,
			'menu_icon'           => 'dashicons-lightbulb',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['concept','concepts'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// SPEC NỘI THẤT 4
		register_post_type('ispec', [
			'labels'              => [
				'name'               => 'SPEC Nội thất',
				'singular_name'      => 'SPEC Nội thất',
				'add_new'            => 'Thêm mới SPEC Nội thất',
				'add_new_item'       => 'Thêm mới SPEC Nội thất',
				'edit_item'          => 'Sửa SPEC Nội thất',
				'new_item'           => 'SPEC Nội thất mới',
				'view_item'          => 'Xem SPEC Nội thất',
				'search_items'       => 'Tìm SPEC Nội thất',
				'not_found'          => 'Không có SPEC Nội thất nào',
				'not_found_in_trash' => 'Không có SPEC Nội thất nào trong Thùng rác',
				'parent_item_colon'  => 'SPEC Nội thất cấp trên:',
				'menu_name'          => 'SPEC Nội thất',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 4,
			'menu_icon'           => 'dashicons-cover-image',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['ispec','ispecs'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// SPEC NGOẠI THẤT 4
		register_post_type('espec', [
			'labels'              => [
				'name'               => 'SPEC Ngoại thất',
				'singular_name'      => 'SPEC Ngoại thất',
				'add_new'            => 'Thêm mới SPEC Ngoại thất',
				'add_new_item'       => 'Thêm mới SPEC Ngoại thất',
				'edit_item'          => 'Sửa SPEC Ngoại thất',
				'new_item'           => 'SPEC Ngoại thất mới',
				'view_item'          => 'Xem SPEC Ngoại thất',
				'search_items'       => 'Tìm SPEC Ngoại thất',
				'not_found'          => 'Không có SPEC Ngoại thất nào',
				'not_found_in_trash' => 'Không có SPEC Ngoại thất nào trong Thùng rác',
				'parent_item_colon'  => 'SPEC Ngoại thất cấp trên:',
				'menu_name'          => 'SPEC Ngoại thất',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 4,
			'menu_icon'           => 'dashicons-cover-image',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['espec','especs'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// BỘ THƯƠNG HIỆU 4
		register_post_type('branding', [
			'labels'              => [
				'name'               => 'Bộ thương hiệu',
				'singular_name'      => 'Bộ thương hiệu',
				'add_new'            => 'Thêm mới Bộ thương hiệu',
				'add_new_item'       => 'Thêm mới Bộ thương hiệu',
				'edit_item'          => 'Sửa Bộ thương hiệu',
				'new_item'           => 'Bộ thương hiệu mới',
				'view_item'          => 'Xem Bộ thương hiệu',
				'search_items'       => 'Tìm Bộ thương hiệu',
				'not_found'          => 'Không có Bộ thương hiệu nào',
				'not_found_in_trash' => 'Không có Bộ thương hiệu nào trong Thùng rác',
				'parent_item_colon'  => 'Bộ thương hiệu cấp trên:',
				'menu_name'          => 'Bộ thương hiệu',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 4,
			'menu_icon'           => 'dashicons-awards',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['branding','brandings'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// KHÁCH KẾT NỐI 4
		register_post_type('connection', [
			'labels'              => [
				'name'               => 'Khách kết nối',
				'singular_name'      => 'Khách kết nối',
				'add_new'            => 'Thêm mới Khách kết nối',
				'add_new_item'       => 'Thêm mới Khách kết nối',
				'edit_item'          => 'Sửa Khách kết nối',
				'new_item'           => 'Khách kết nối mới',
				'view_item'          => 'Xem Khách kết nối',
				'search_items'       => 'Tìm Khách kết nối',
				'not_found'          => 'Không có Khách kết nối nào',
				'not_found_in_trash' => 'Không có Khách kết nối nào trong Thùng rác',
				'parent_item_colon'  => 'Khách kết nối cấp trên:',
				'menu_name'          => 'Khách kết nối',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 4,
			'menu_icon'           => 'dashicons-share',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['connection','connections'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// CỘNG SỰ 4
		register_post_type('branch', [
			'labels'              => [
				'name'               => 'Cộng sự',
				'singular_name'      => 'Cộng sự',
				'add_new'            => 'Thêm mới Cộng sự',
				'add_new_item'       => 'Thêm mới Cộng sự',
				'edit_item'          => 'Sửa Cộng sự',
				'new_item'           => 'Cộng sự mới',
				'view_item'          => 'Xem Cộng sự',
				'search_items'       => 'Tìm Cộng sự',
				'not_found'          => 'Không có Cộng sự nào',
				'not_found_in_trash' => 'Không có Cộng sự nào trong Thùng rác',
				'parent_item_colon'  => 'Cộng sự cấp trên:',
				'menu_name'          => 'Cộng sự',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 4,
			'menu_icon'           => 'dashicons-buddicons-buddypress-logo',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['branch','branchs'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// HỢP TÁC KINH DOANH 4
		register_post_type('business', [
			'labels'              => [
				'name'               => 'Hợp tác kinh doanh',
				'singular_name'      => 'Hợp tác kinh doanh',
				'add_new'            => 'Thêm mới Hợp tác kinh doanh',
				'add_new_item'       => 'Thêm mới Hợp tác kinh doanh',
				'edit_item'          => 'Sửa Hợp tác kinh doanh',
				'new_item'           => 'Hợp tác kinh doanh mới',
				'view_item'          => 'Xem Hợp tác kinh doanh',
				'search_items'       => 'Tìm Hợp tác kinh doanh',
				'not_found'          => 'Không có Hợp tác kinh doanh nào',
				'not_found_in_trash' => 'Không có Hợp tác kinh doanh nào trong Thùng rác',
				'parent_item_colon'  => 'Hợp tác kinh doanh cấp trên:',
				'menu_name'          => 'Hợp tác kinh doanh',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 4,
			'menu_icon'           => 'dashicons-airplane',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['business','businesss'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// QUY CÁCH 4
		register_post_type('abi', [
			'labels'              => [
				'name'               => 'Quy cách',
				'singular_name'      => 'Quy cách',
				'add_new'            => 'Thêm mới Quy cách',
				'add_new_item'       => 'Thêm mới Quy cách',
				'edit_item'          => 'Sửa Quy cách',
				'new_item'           => 'Quy cách mới',
				'view_item'          => 'Xem Quy cách',
				'search_items'       => 'Tìm Quy cách',
				'not_found'          => 'Không có Quy cách nào',
				'not_found_in_trash' => 'Không có Quy cách nào trong Thùng rác',
				'parent_item_colon'  => 'Quy cách cấp trên:',
				'menu_name'          => 'Quy cách',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 4,
			'menu_icon'           => 'dashicons-editor-textcolor',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['abi','abis'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// NỘI QUY 4
		register_post_type('regulation', [
			'labels'              => [
				'name'               => 'Nội quy',
				'singular_name'      => 'Nội quy',
				'add_new'            => 'Thêm mới Nội quy',
				'add_new_item'       => 'Thêm mới Nội quy',
				'edit_item'          => 'Sửa Nội quy',
				'new_item'           => 'Nội quy mới',
				'view_item'          => 'Xem Nội quy',
				'search_items'       => 'Tìm Nội quy',
				'not_found'          => 'Không có Nội quy nào',
				'not_found_in_trash' => 'Không có Nội quy nào trong Thùng rác',
				'parent_item_colon'  => 'Nội quy cấp trên:',
				'menu_name'          => 'Nội quy',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 4,
			'menu_icon'           => 'dashicons-warning',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['regulation','regulations'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// CƯỜNG 4
		register_post_type('cuong', [
			'labels'              => [
				'name'               => 'Cường',
				'singular_name'      => 'Cường',
				'add_new'            => 'Thêm mới Cường',
				'add_new_item'       => 'Thêm mới Cường',
				'edit_item'          => 'Sửa Cường',
				'new_item'           => 'Cường mới',
				'view_item'          => 'Xem Cường',
				'search_items'       => 'Tìm Cường',
				'not_found'          => 'Không có Cường nào',
				'not_found_in_trash' => 'Không có Cường nào trong Thùng rác',
				'parent_item_colon'  => 'Cường cấp trên:',
				'menu_name'          => 'Cường',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 4,
			'menu_icon'           => 'dashicons-universal-access',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['cuong','cuongs'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// NGỌC 4
		register_post_type('ngoc', [
			'labels'              => [
				'name'               => 'Ngọc',
				'singular_name'      => 'Ngọc',
				'add_new'            => 'Thêm mới Ngọc',
				'add_new_item'       => 'Thêm mới Ngọc',
				'edit_item'          => 'Sửa Ngọc',
				'new_item'           => 'Ngọc mới',
				'view_item'          => 'Xem Ngọc',
				'search_items'       => 'Tìm Ngọc',
				'not_found'          => 'Không có Ngọc nào',
				'not_found_in_trash' => 'Không có Ngọc nào trong Thùng rác',
				'parent_item_colon'  => 'Ngọc cấp trên:',
				'menu_name'          => 'Ngọc',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 4,
			'menu_icon'           => 'dashicons-universal-access',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['ngoc','ngocs'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// THUẾ 4
		register_post_type('taxation', [
			'labels'              => [
				'name'               => 'Thuế',
				'singular_name'      => 'Thuế',
				'add_new'            => 'Thêm mới Thuế',
				'add_new_item'       => 'Thêm mới Thuế',
				'edit_item'          => 'Sửa Thuế',
				'new_item'           => 'Thuế mới',
				'view_item'          => 'Xem Thuế',
				'search_items'       => 'Tìm Thuế',
				'not_found'          => 'Không có Thuế nào',
				'not_found_in_trash' => 'Không có Thuế nào trong Thùng rác',
				'parent_item_colon'  => 'Thuế cấp trên:',
				'menu_name'          => 'Thuế',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 4,
			'menu_icon'           => 'dashicons-money-alt',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['taxation','taxations'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// TÀI LIỆU (trước là QUAY DỰNG, slug filming giữ nguyên)
		register_post_type('filming', [
			'labels'              => [
				'name'               => 'Tài liệu',
				'singular_name'      => 'Tài liệu',
				'add_new'            => 'Thêm mới Tài liệu',
				'add_new_item'       => 'Thêm mới Tài liệu',
				'edit_item'          => 'Sửa Tài liệu',
				'new_item'           => 'Tài liệu mới',
				'view_item'          => 'Xem Tài liệu',
				'search_items'       => 'Tìm Tài liệu',
				'not_found'          => 'Không có Tài liệu nào',
				'not_found_in_trash' => 'Không có Tài liệu nào trong Thùng rác',
				'parent_item_colon'  => 'Tài liệu cấp trên:',
				'menu_name'          => 'Tài liệu',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       => 4.1,
			'menu_icon'           => 'dashicons-video-alt',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['filming','filmings'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// KIẾN TRÚC 4
		register_post_type('exterior', [
			'labels'              => [
				'name'               => 'Kiến trúc',
				'singular_name'      => 'Kiến trúc',
				'add_new'            => 'Thêm mới Kiến trúc',
				'add_new_item'       => 'Thêm mới Kiến trúc',
				'edit_item'          => 'Sửa Kiến trúc',
				'new_item'           => 'Kiến trúc mới',
				'view_item'          => 'Xem Kiến trúc',
				'search_items'       => 'Tìm Kiến trúc',
				'not_found'          => 'Không có Kiến trúc nào',
				'not_found_in_trash' => 'Không có Kiến trúc nào trong Thùng rác',
				'parent_item_colon'  => 'Kiến trúc cấp trên:',
				'menu_name'          => 'Kiến trúc',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			'menu_position'       =>4.1,
			'menu_icon'           => 'dashicons-bank',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['exterior','exteriors'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// NỘI THẤT 5
		register_post_type('furniture', [
			'labels'              => [
				'name'               => 'Nội thất',
				'singular_name'      => 'Nội thất',
				'add_new'            => 'Thêm mới Nội thất',
				'add_new_item'       => 'Thêm mới Nội thất',
				'edit_item'          => 'Sửa Nội thất',
				'new_item'           => 'Nội thất mới',
				'view_item'          => 'Xem Nội thất',
				'search_items'       => 'Tìm Nội thất',
				'not_found'          => 'Không có Nội thất nào',
				'not_found_in_trash' => 'Không có Nội thất nào trong Thùng rác',
				'parent_item_colon'  => 'Nội thất cấp trên:',
				'menu_name'          => 'Nội thất',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			//'menu_position'       => 5,
			'menu_icon'           => 'dashicons-layout',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['furniture','furnitures'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// HSKT 5 
		register_post_type('architecture', [
			'labels'              => [
				'name'               => 'HSKT',
				'singular_name'      => 'HSKT',
				'add_new'            => 'Thêm mới HSKT',
				'add_new_item'       => 'Thêm mới HSKT',
				'edit_item'          => 'Sửa HSKT',
				'new_item'           => 'HSKT mới',
				'view_item'          => 'Xem HSKT',
				'search_items'       => 'Tìm HSKT',
				'not_found'          => 'Không có HSKT nào',
				'not_found_in_trash' => 'Không có HSKT nào trong Thùng rác',
				'parent_item_colon'  => 'HSKT cấp trên:',
				'menu_name'          => 'HSKT',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			//'menu_position'       => 5,
			'menu_icon'           => 'dashicons-book',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['architecture','architectures'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// HSNT 5 
		register_post_type('interior', [
			'labels'              => [
				'name'               => 'HSNT',
				'singular_name'      => 'HSNT',
				'add_new'            => 'Thêm mới HSNT',
				'add_new_item'       => 'Thêm mới HSNT',
				'edit_item'          => 'Sửa HSNT',
				'new_item'           => 'HSNT mới',
				'view_item'          => 'Xem HSNT',
				'search_items'       => 'Tìm HSNT',
				'not_found'          => 'Không có HSNT nào',
				'not_found_in_trash' => 'Không có HSNT nào trong Thùng rác',
				'parent_item_colon'  => 'HSNT cấp trên:',
				'menu_name'          => 'HSNT',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			//'menu_position'       => 5,
			'menu_icon'           => 'dashicons-book',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['interior','interiors'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);

		// KẾ HOẠCH 5
		register_post_type('plan', [
			'labels'              => [
				'name'               => 'Kế hoạch',
				'singular_name'      => 'Kế hoạch',
				'add_new'            => 'Thêm mới Kế hoạch',
				'add_new_item'       => 'Thêm mới Kế hoạch',
				'edit_item'          => 'Sửa Kế hoạch',
				'new_item'           => 'Kế hoạch mới',
				'view_item'          => 'Xem Kế hoạch',
				'search_items'       => 'Tìm Kế hoạch',
				'not_found'          => 'Không có Kế hoạch nào',
				'not_found_in_trash' => 'Không có Kế hoạch nào trong Thùng rác',
				'parent_item_colon'  => 'Kế hoạch cấp trên:',
				'menu_name'          => 'Kế hoạch',
			],
			'hierarchical'        => false,
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_admin_bar'   => true,
			//'menu_position'       => 5,
			'menu_icon'           => 'dashicons-coffee',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false, // ẩn bài viết ở front-end
			'exclude_from_search' => true, // loại khỏi kết quả tìm kiếm
			'has_archive'         => false,
			'query_var'           => true,
			'can_export'          => true,
			'rewrite'             => false,
			'capability_type'     => ['plan','plans'],
			'map_meta_cap'     => true,
			'supports'            => array(
				'title',
				'thumbnail',
			),
		]);
	}

	/**
	 * Changes the name in admin menu from Post to Blog Post
	 * @internal
	 */
	public function _admin_action_rename_menu() {
		global $menu, $submenu;

		remove_menu_page( 'index.php' ); // ẩn menu Comments
		remove_menu_page( 'edit-comments.php' ); // ẩn menu Comments
		remove_menu_page( 'edit.php' ); // ẩn menu Blog posts
		remove_menu_page( 'fw-extensions' ); // ẩn menu Unyson
		remove_menu_page( 'separator1' ); // ẩn menu divider
		remove_menu_page( 'separator2' ); // ẩn menu divider
		remove_menu_page( 'upload.php' );
		remove_menu_page( 'tools.php' );
		remove_menu_page( 'filebird-settings' );
		remove_menu_page( 'wp-mail-smtp' );
		remove_menu_page( 'media-cloud' );
		remove_menu_page( 'separator-last' );

		remove_submenu_page( 'tools.php', 'customtaxorder' );

		//debug_log($menu);

		if ( isset( $menu[60] ) ) {
			$menu[85] = $menu[60];
			unset( $menu[60] );
		}

		if ( isset( $menu[65] ) ) {
			$menu[90] = $menu[65];
			unset( $menu[65] );
		}

		if ( isset( $menu[70] ) ) {
			$menu[95] = $menu[70];
			unset( $menu[70] );
		}

		if ( isset( $menu[80] ) ) {
			$menu[100] = $menu[80];
			unset( $menu[80] );
		}


		
		// debug_log($submenu);

		add_menu_page( 'Tỉnh thành', 'Tỉnh thành', 'manage_provinces', 'edit-tags.php?taxonomy=province', null, 'dashicons-location', 1 );
		add_menu_page( 'Chủ đầu tư', 'Chủ đầu tư', 'manage_passwordss', 'edit-tags.php?taxonomy=passwords', null, 'dashicons-businessperson', 1 );
		
		if(function_exists('customtaxorder_menu')) {
			global $title;
			$title = 'Custom Taxonomy Order';
			$custom_cap = apply_filters( 'customtaxorder_custom_cap', 'manage_categories' );
			add_menu_page( 'Sắp thứ tự', 'Sắp thứ tự', $custom_cap, 'tools.php?page=customtaxorder', '', 'dashicons-list-view', 0 );
		}
		
		add_menu_page( 'Manager', 'Manager', 'manage_options', 'manager', [$this, 'manage_page'], 'dashicons-sos', 110 );

		add_submenu_page( 'manager', 'Media', 'Media', 'upload_files', 'upload.php' );

		if(class_exists('\FileBird\Admin\Settings')) {
			add_submenu_page( 'manager', __( 'FileBird', 'filebird' ), __( 'FileBird', 'filebird' ), 'manage_options', \FileBird\Admin\Settings::SETTING_PAGE_SLUG );
		}
		if(class_exists('\WPMailSMTP\Admin\Area')) {
			add_submenu_page( 'manager', esc_html__( 'WP Mail SMTP', 'wp-mail-smtp' ), esc_html__( 'WP Mail SMTP', 'wp-mail-smtp' ), wp_mail_smtp()->get_capability_manage_options(), \WPMailSMTP\Admin\Area::SLUG );
		}
		if(class_exists('\MediaCloud\Plugin\Tools\ToolsManager')) {
			add_submenu_page( 'manager', 'Media Cloud', 'Media Cloud', 'manage_options', 'admin.php?page=media-cloud-settings' );
		}

		$menu[999] = array(
			0 => '',                        // Tên menu (để trống cho separator)
			1 => 'read',                    // Quyền hạn (capability)
			2 => 'separator-last',   // Slug (phải là duy nhất)
			3 => '',                        // Tên trang
			4 => 'wp-menu-separator'        // CSS class mặc định của WordPress cho separator
		);
	}

	public function admin_menu_highlight() {
		global $pagenow, $taxonomy, $parent_file, $submenu_file, $current_screen, $plugin_page, $menu, $submenu;

		if(($pagenow=='edit-tags.php' || $pagenow=='term.php') && $taxonomy=='passwords') {
			$parent_file = 'edit-tags.php?taxonomy=passwords';
		}

		if(($pagenow=='edit-tags.php' || $pagenow=='term.php') && $taxonomy=='province') {
			$parent_file = 'edit-tags.php?taxonomy=province';
		}

		if(isset($submenu[''])) {
			unset($submenu['']);
		}

		//debug_log($current_screen->id);

		if($current_screen->id=='upload') {
			if(isset($submenu['upload.php'])) {
				unset($submenu['upload.php']);
			}
			$parent_file = 'manager'; // highlight menu cha
			$submenu_file = 'upload.php'; // highlight submenu
			$plugin_page  = 'upload.php';   // 🔥 giúp menu cha mở ra
		}

		if(class_exists('\WPMailSMTP\Admin\Area') && isset($_GET['page']) && $_GET['page'] === \WPMailSMTP\Admin\Area::SLUG) {
			if(isset($submenu['wp-mail-smtp'])) {
				unset($submenu['wp-mail-smtp']);
			}
			$parent_file = 'manager'; // highlight menu cha
        	$submenu_file = \WPMailSMTP\Admin\Area::SLUG; // highlight submenu
        	$plugin_page  = \WPMailSMTP\Admin\Area::SLUG;   // 🔥 giúp menu cha mở ra
		}

		if($current_screen->id=='media-cloud_page_media-cloud-settings') {
			if(isset($submenu['media-cloud'])) {
				unset($submenu['media-cloud']);
			}
			$parent_file = 'manager'; // highlight menu cha
			$submenu_file = 'admin.php?page=media-cloud-settings'; // highlight submenu
			$plugin_page  = 'media-cloud-settings';   // 🔥 giúp menu cha mở ra
		}

		if( $current_screen->id=='tools_page_customtaxorder' || preg_match('/admin_page_customtaxorder-(.+)/', $current_screen->id) ) {
			$parent_file = 'tools.php?page=customtaxorder'; // highlight menu cha
			// $submenu_file = 'tools.php?page=customtaxorder'; // highlight submenu
			$plugin_page  = 'tools.php?page=customtaxorder';   // 🔥 giúp menu cha mở ra
		}	
	}

	public function manage_page() {
		?>
		Manager page
		<?php
	}

	public function _theme_action_register_taxonomy() {
		
		// our new 'format' taxonomy
		// $default_province = [
		// 	'name' => 'Toàn quốc',
		// 	'slug' => 'toan-quoc',
		// 	'description' => 'Mặc định'
		// ];
		// $default = (int) get_option( 'default_term_province', -1 );
		// delete_option( 'default_term_province' );		
		register_taxonomy('province', 'post', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Tỉnh thành',
				'singular_name'     => 'Tỉnh thành',
				'search_items'      => 'Tìm Tỉnh thành',
				'all_items'         => 'Tất cả Tỉnh thành',
				'edit_item'         => 'Sửa Tỉnh thành',
				'update_item'       => 'Cập nhật Tỉnh thành',
				'add_new_item'      => 'Thêm Tỉnh thành mới',
				'new_item_name'     => 'Tỉnh thành mới',
				'menu_name'         => 'Tỉnh thành',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'manage_provinces',
				'edit_terms'   => 'edit_provinces',
				'delete_terms' => 'delete_provinces',
				'assign_terms' => 'edit_posts',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
			//'default_term' => ($default>0)?$default:$default_province
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		// $default_password = [
		// 	'name' => 'HV@5011',
		// 	'slug' => 'hv-5011',
		// 	'description' => 'Mặc định'
		// ];
		// $default = (int) get_option( 'default_term_passwords', -1 );
		// delete_option( 'default_term_passwords' );
		register_taxonomy('passwords', 'post', [
			'labels'            => [
				'name'              => 'Chủ đầu tư',
				'singular_name'     => 'Chủ đầu tư',
				'search_items'      => 'Tìm Chủ đầu tư',
				'all_items'         => 'Tất cả Chủ đầu tư',
				'edit_item'         => 'Sửa Chủ đầu tư',
				'update_item'       => 'Cập nhật Chủ đầu tư',
				'add_new_item'      => 'Thêm Chủ đầu tư mới',
				'new_item_name'     => 'Chủ đầu tư mới',
				'menu_name'         => 'Chủ đầu tư',
			],
			'hierarchical'      => true,
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'manage_passwordss',
				'edit_terms'   => 'edit_passwordss',
				'delete_terms' => 'delete_passwordss',
				'assign_terms' => 'edit_posts',
			],
			'public' => false,
			'show_in_menu' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
			//'default_term' => ($default>0)?$default:$default_password
		]);

		register_taxonomy('knowledge_cat', 'knowledge', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Kiến thức nghề',
				'singular_name'     => 'Nhóm Kiến thức nghề',
				'search_items'      => 'Tìm Nhóm Kiến thức nghề',
				'all_items'         => 'Tất cả Nhóm Kiến thức nghề',
				'edit_item'         => 'Sửa Nhóm Kiến thức nghề',
				'update_item'       => 'Cập nhật Nhóm Kiến thức nghề',
				'add_new_item'      => 'Thêm Nhóm Kiến thức nghề mới',
				'new_item_name'     => 'Nhóm Kiến thức nghề mới',
				'menu_name'         => 'Nhóm Kiến thức nghề',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_knowledges',
				'edit_terms'   => 'edit_knowledges',
				'delete_terms' => 'edit_knowledges',
				'assign_terms' => 'edit_knowledges',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('hotel_cat', 'hotel', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Khách sạn',
				'singular_name'     => 'Nhóm Khách sạn',
				'search_items'      => 'Tìm Nhóm Khách sạn',
				'all_items'         => 'Tất cả Nhóm Khách sạn',
				'edit_item'         => 'Sửa Nhóm Khách sạn',
				'update_item'       => 'Cập nhật Nhóm Khách sạn',
				'add_new_item'      => 'Thêm Nhóm Khách sạn mới',
				'new_item_name'     => 'Nhóm Khách sạn mới',
				'menu_name'         => 'Nhóm Khách sạn',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_hotels',
				'edit_terms'   => 'edit_hotels',
				'delete_terms' => 'edit_hotels',
				'assign_terms' => 'edit_hotels',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('hotel_project', 'hotel', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Dự án Khách sạn',
				'singular_name'     => 'Dự án Khách sạn',
				'search_items'      => 'Tìm Dự án Khách sạn',
				'all_items'         => 'Tất cả Dự án Khách sạn',
				'edit_item'         => 'Sửa Dự án Khách sạn',
				'update_item'       => 'Cập nhật Dự án Khách sạn',
				'add_new_item'      => 'Thêm Dự án Khách sạn mới',
				'new_item_name'     => 'Dự án Khách sạn mới',
				'menu_name'         => 'Dự án Khách sạn',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => true,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_hotels',
				'edit_terms'   => 'edit_hotels',
				'delete_terms' => 'edit_hotels',
				'assign_terms' => 'edit_hotels',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('econstruction_cat', 'econstruction', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm BOQ Xây dựng',
				'singular_name'     => 'Nhóm BOQ Xây dựng',
				'search_items'      => 'Tìm Nhóm BOQ Xây dựng',
				'all_items'         => 'Tất cả Nhóm BOQ Xây dựng',
				'edit_item'         => 'Sửa Nhóm BOQ Xây dựng',
				'update_item'       => 'Cập nhật Nhóm BOQ Xây dựng',
				'add_new_item'      => 'Thêm Nhóm BOQ Xây dựng mới',
				'new_item_name'     => 'Nhóm BOQ Xây dựng mới',
				'menu_name'         => 'Nhóm BOQ Xây dựng',
				'parent_item'         => 'Nhóm cấp trên',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_econstructions',
				'edit_terms'   => 'edit_econstructions',
				'delete_terms' => 'edit_econstructions',
				'assign_terms' => 'edit_econstructions',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]); // our new 'format' taxonomy

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('bidconstruction_cat', 'bidconstruction', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Mở thầu XD',
				'singular_name'     => 'Nhóm Mở thầu XD',
				'search_items'      => 'Tìm Nhóm Mở thầu XD',
				'all_items'         => 'Tất cả Nhóm Mở thầu XD',
				'edit_item'         => 'Sửa Nhóm Mở thầu XD',
				'update_item'       => 'Cập nhật Nhóm Mở thầu XD',
				'add_new_item'      => 'Thêm Nhóm Mở thầu XD mới',
				'new_item_name'     => 'Nhóm Mở thầu XD mới',
				'menu_name'         => 'Nhóm Mở thầu XD',
				'parent_item'         => 'Nhóm cấp trên',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_bidconstructions',
				'edit_terms'   => 'edit_bidconstructions',
				'delete_terms' => 'edit_bidconstructions',
				'assign_terms' => 'edit_bidconstructions',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]); // our new 'format' taxonomy

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('advisory_cat', 'advisory', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm QLDA',
				'singular_name'     => 'Nhóm QLDA',
				'search_items'      => 'Tìm Nhóm QLDA',
				'all_items'         => 'Tất cả Nhóm QLDA',
				'edit_item'         => 'Sửa Nhóm QLDA',
				'update_item'       => 'Cập nhật Nhóm QLDA',
				'add_new_item'      => 'Thêm Nhóm QLDA mới',
				'new_item_name'     => 'Nhóm QLDA mới',
				'menu_name'         => 'Nhóm QLDA',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_advisorys',
				'edit_terms'   => 'edit_advisorys',
				'delete_terms' => 'edit_advisorys',
				'assign_terms' => 'edit_advisorys',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('avproject', 'advisory', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Dự án QLDA',
				'singular_name'     => 'Dự án QLDA',
				'search_items'      => 'Tìm Dự án QLDA',
				'all_items'         => 'Tất cả Dự án QLDA',
				'edit_item'         => 'Sửa Dự án QLDA',
				'update_item'       => 'Cập nhật Dự án QLDA',
				'add_new_item'      => 'Thêm Dự án QLDA mới',
				'new_item_name'     => 'Dự án QLDA mới',
				'menu_name'         => 'Dự án QLDA',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_advisorys',
				'edit_terms'   => 'edit_advisorys',
				'delete_terms' => 'edit_advisorys',
				'assign_terms' => 'edit_advisorys',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('supervision_cat', 'supervision', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Giám sát',
				'singular_name'     => 'Nhóm Giám sát',
				'search_items'      => 'Tìm Nhóm Giám sát',
				'all_items'         => 'Tất cả Nhóm Giám sát',
				'edit_item'         => 'Sửa Nhóm Giám sát',
				'update_item'       => 'Cập nhật Nhóm Giám sát',
				'add_new_item'      => 'Thêm Nhóm Giám sát mới',
				'new_item_name'     => 'Nhóm Giám sát mới',
				'menu_name'         => 'Nhóm Giám sát',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_supervisions',
				'edit_terms'   => 'edit_supervisions',
				'delete_terms' => 'edit_supervisions',
				'assign_terms' => 'edit_supervisions',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('cpricing_cat', ['cpricing', 'cprovince'], [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Nhà thầu',
				'singular_name'     => 'Nhóm Nhà thầu',
				'search_items'      => 'Tìm Nhóm Nhà thầu',
				'all_items'         => 'Tất cả Nhóm Nhà thầu',
				'edit_item'         => 'Sửa Nhóm Nhà thầu',
				'update_item'       => 'Cập nhật Nhóm Nhà thầu',
				'add_new_item'      => 'Thêm Nhóm Nhà thầu mới',
				'new_item_name'     => 'Nhóm Nhà thầu mới',
				'menu_name'         => 'Nhóm Nhà thầu',
				'parent_item'         => 'Nhóm cấp trên',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => current_user_can( 'edit_cprovinces' )?'edit_cprovinces':'edit_cpricings',
				'edit_terms'   => current_user_can( 'edit_cprovinces' )?'edit_cprovinces':'edit_cpricings',
				'delete_terms' => current_user_can( 'edit_cprovinces' )?'edit_cprovinces':'edit_cpricings',
				'assign_terms' => current_user_can( 'edit_cprovinces' )?'edit_cprovinces':'edit_cpricings',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]); // our new 'format' taxonomy

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('cprogress_cat', 'cprogress', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Tiến độ thi công',
				'singular_name'     => 'Nhóm Tiến độ thi công',
				'search_items'      => 'Tìm Nhóm Tiến độ thi công',
				'all_items'         => 'Tất cả Nhóm Tiến độ thi công',
				'edit_item'         => 'Sửa Nhóm Tiến độ thi công',
				'update_item'       => 'Cập nhật Nhóm Tiến độ thi công',
				'add_new_item'      => 'Thêm Nhóm Tiến độ thi công mới',
				'new_item_name'     => 'Nhóm Tiến độ thi công mới',
				'menu_name'         => 'Nhóm Tiến độ thi công',
				'parent_item'         => 'Nhóm cấp trên',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_cprogresss',
				'edit_terms'   => 'edit_cprogresss',
				'delete_terms' => 'edit_cprogresss',
				'assign_terms' => 'edit_cprogresss',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]); // our new 'format' taxonomy

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('bidopening_cat', 'bidopening', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Đã kết nối',
				'singular_name'     => 'Nhóm Đã kết nối',
				'search_items'      => 'Tìm Nhóm Đã kết nối',
				'all_items'         => 'Tất cả Nhóm Đã kết nối',
				'edit_item'         => 'Sửa Nhóm Đã kết nối',
				'update_item'       => 'Cập nhật Nhóm Đã kết nối',
				'add_new_item'      => 'Thêm Nhóm Đã kết nối mới',
				'new_item_name'     => 'Nhóm Đã kết nối mới',
				'menu_name'         => 'Nhóm Đã kết nối',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_bidopenings',
				'edit_terms'   => 'edit_bidopenings',
				'delete_terms' => 'edit_bidopenings',
				'assign_terms' => 'edit_bidopenings',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('transandn_cat', 'transandn', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Hồ sơ nội thất',
				'singular_name'     => 'Nhóm Hồ sơ nội thất',
				'search_items'      => 'Tìm Nhóm Hồ sơ nội thất',
				'all_items'         => 'Tất cả Nhóm Hồ sơ nội thất',
				'edit_item'         => 'Sửa Nhóm Hồ sơ nội thất',
				'update_item'       => 'Cập nhật Nhóm Hồ sơ nội thất',
				'add_new_item'      => 'Thêm Nhóm Hồ sơ nội thất mới',
				'new_item_name'     => 'Nhóm Hồ sơ nội thất mới',
				'menu_name'         => 'Nhóm Hồ sơ nội thất',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_transandns',
				'edit_terms'   => 'edit_transandns',
				'delete_terms' => 'edit_transandns',
				'assign_terms' => 'edit_transandns',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('dientuong_cat', 'dientuong', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Diện tường + Đồ',
				'singular_name'     => 'Nhóm Diện tường + Đồ',
				'search_items'      => 'Tìm Nhóm Diện tường + Đồ',
				'all_items'         => 'Tất cả Nhóm Diện tường + Đồ',
				'edit_item'         => 'Sửa Nhóm Diện tường + Đồ',
				'update_item'       => 'Cập nhật Nhóm Diện tường + Đồ',
				'add_new_item'      => 'Thêm Nhóm Diện tường + Đồ mới',
				'new_item_name'     => 'Nhóm Diện tường + Đồ mới',
				'menu_name'         => 'Nhóm Diện tường + Đồ',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_dientuongs',
				'edit_terms'   => 'edit_dientuongs',
				'delete_terms' => 'edit_dientuongs',
				'assign_terms' => 'edit_dientuongs',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('efurniture_cat', 'efurniture', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm BOQ đồ gỗ',
				'singular_name'     => 'Nhóm BOQ đồ gỗ',
				'search_items'      => 'Tìm Nhóm BOQ đồ gỗ',
				'all_items'         => 'Tất cả Nhóm BOQ đồ gỗ',
				'edit_item'         => 'Sửa Nhóm BOQ đồ gỗ',
				'update_item'       => 'Cập nhật Nhóm BOQ đồ gỗ',
				'add_new_item'      => 'Thêm Nhóm BOQ đồ gỗ mới',
				'new_item_name'     => 'Nhóm BOQ đồ gỗ mới',
				'menu_name'         => 'Nhóm BOQ đồ gỗ',
				'parent_item'         => 'Nhóm cấp trên',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_efurnitures',
				'edit_terms'   => 'edit_efurnitures',
				'delete_terms' => 'edit_efurnitures',
				'assign_terms' => 'edit_efurnitures',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]); // our new 'format' taxonomy

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('bidfurniture_cat', 'bidfurniture', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Mở thầu đồ gỗ',
				'singular_name'     => 'Nhóm Mở thầu đồ gỗ',
				'search_items'      => 'Tìm Nhóm Mở thầu đồ gỗ',
				'all_items'         => 'Tất cả Nhóm Mở thầu đồ gỗ',
				'edit_item'         => 'Sửa Nhóm Mở thầu đồ gỗ',
				'update_item'       => 'Cập nhật Nhóm Mở thầu đồ gỗ',
				'add_new_item'      => 'Thêm Nhóm Mở thầu đồ gỗ mới',
				'new_item_name'     => 'Nhóm Mở thầu đồ gỗ mới',
				'menu_name'         => 'Nhóm Mở thầu đồ gỗ',
				'parent_item'         => 'Nhóm cấp trên',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_bidfurnitures',
				'edit_terms'   => 'edit_bidfurnitures',
				'delete_terms' => 'edit_bidfurnitures',
				'assign_terms' => 'edit_bidfurnitures',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]); // our new 'format' taxonomy

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('pprogress_cat', 'pprogress', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Thi công đồ gỗ',
				'singular_name'     => 'Nhóm Thi công đồ gỗ',
				'search_items'      => 'Tìm Nhóm Thi công đồ gỗ',
				'all_items'         => 'Tất cả Nhóm Thi công đồ gỗ',
				'edit_item'         => 'Sửa Nhóm Thi công đồ gỗ',
				'update_item'       => 'Cập nhật Nhóm Thi công đồ gỗ',
				'add_new_item'      => 'Thêm Nhóm Thi công đồ gỗ mới',
				'new_item_name'     => 'Nhóm Thi công đồ gỗ mới',
				'menu_name'         => 'Nhóm Thi công đồ gỗ',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_pprogresss',
				'edit_terms'   => 'edit_pprogresss',
				'delete_terms' => 'edit_pprogresss',
				'assign_terms' => 'edit_pprogresss',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Nhóm của XƯỞNG GỖ
		register_taxonomy('xuonggo_cat', 'xuonggo', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Xưởng gỗ',
				'singular_name'     => 'Nhóm Xưởng gỗ',
				'search_items'      => 'Tìm Nhóm Xưởng gỗ',
				'all_items'         => 'Tất cả Nhóm Xưởng gỗ',
				'edit_item'         => 'Sửa Nhóm Xưởng gỗ',
				'update_item'       => 'Cập nhật Nhóm Xưởng gỗ',
				'add_new_item'      => 'Thêm Nhóm Xưởng gỗ mới',
				'new_item_name'     => 'Nhóm Xưởng gỗ mới',
				'menu_name'         => 'Nhóm Xưởng gỗ',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_xuonggos',
				'edit_terms'   => 'edit_xuonggos',
				'delete_terms' => 'edit_xuonggos',
				'assign_terms' => 'edit_xuonggos',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		// Khách hàng dùng chung của THI CÔNG ĐỒ GỖ và XƯỞNG GỖ: quản lý term (thêm/sửa/xóa/gán) giữ quyền edit_pprogresss
		// (WordPress chỉ cho 1 quyền cho mỗi thao tác); xuonggo chỉ đọc danh sách khách, không gắn term vào bài. Xem README 4.17.0.
		register_taxonomy('ppcustomer', ['pprogress', 'xuonggo'], [
			'hierarchical'      => false,
			'labels'            => [
				'name'              => 'Khách hàng đồ gỗ',
				'singular_name'     => 'Khách hàng đồ gỗ',
				'search_items'      => 'Tìm Khách hàng đồ gỗ',
				'all_items'         => 'Tất cả Khách hàng đồ gỗ',
				'edit_item'         => 'Sửa Khách hàng đồ gỗ',
				'update_item'       => 'Cập nhật Khách hàng đồ gỗ',
				'add_new_item'      => 'Thêm Khách hàng đồ gỗ mới',
				'new_item_name'     => 'Khách hàng đồ gỗ mới',
				'menu_name'         => 'Khách hàng đồ gỗ',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_pprogresss',
				'edit_terms'   => 'edit_pprogresss',
				'delete_terms' => 'edit_pprogresss',
				'assign_terms' => 'edit_pprogresss',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('document_cat', 'document', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Thiết kế',
				'singular_name'     => 'Nhóm Thiết kế',
				'search_items'      => 'Tìm Nhóm Thiết kế',
				'all_items'         => 'Tất cả Nhóm Thiết kế',
				'edit_item'         => 'Sửa Nhóm Thiết kế',
				'update_item'       => 'Cập nhật Nhóm Thiết kế',
				'add_new_item'      => 'Thêm Nhóm Thiết kế mới',
				'new_item_name'     => 'Nhóm Thiết kế mới',
				'menu_name'         => 'Nhóm Thiết kế',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_documents',
				'edit_terms'   => 'edit_documents',
				'delete_terms' => 'edit_documents',
				'assign_terms' => 'edit_documents',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]); // our new 'format' taxonomy

		// Nhóm Cộng tác
		register_taxonomy('collaboration_cat', 'collaboration', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Cộng tác',
				'singular_name'     => 'Nhóm Cộng tác',
				'search_items'      => 'Tìm Nhóm Cộng tác',
				'all_items'         => 'Tất cả Nhóm Cộng tác',
				'edit_item'         => 'Sửa Nhóm Cộng tác',
				'update_item'       => 'Cập nhật Nhóm Cộng tác',
				'add_new_item'      => 'Thêm Nhóm Cộng tác mới',
				'new_item_name'     => 'Nhóm Cộng tác mới',
				'menu_name'         => 'Nhóm Cộng tác',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_collaborations',
				'edit_terms'   => 'edit_collaborations',
				'delete_terms' => 'edit_collaborations',
				'assign_terms' => 'edit_collaborations',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]); // our new 'format' taxonomy

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('dprogress_cat', 'dprogress', [ // giai đoạn
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Tiến độ thiết kế',
				'singular_name'     => 'Nhóm Tiến độ thiết kế',
				'search_items'      => 'Tìm Nhóm Tiến độ thiết kế',
				'all_items'         => 'Tất cả Nhóm Tiến độ thiết kế',
				'edit_item'         => 'Sửa Nhóm Tiến độ thiết kế',
				'update_item'       => 'Cập nhật Nhóm Tiến độ thiết kế',
				'add_new_item'      => 'Thêm Nhóm Tiến độ thiết kế mới',
				'new_item_name'     => 'Nhóm Tiến độ thiết kế mới',
				'menu_name'         => 'Nhóm Tiến độ thiết kế',
				'parent_item'         => 'Nhóm cấp trên',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_dprogresss',
				'edit_terms'   => 'edit_dprogresss',
				'delete_terms' => 'edit_dprogresss',
				'assign_terms' => 'edit_dprogresss',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]); // our new 'format' taxonomy

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('design_cat', 'design', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Quy cách hồ sơ',
				'singular_name'     => 'Nhóm Quy cách hồ sơ',
				'search_items'      => 'Tìm Nhóm Quy cách hồ sơ',
				'all_items'         => 'Tất cả Nhóm Quy cách hồ sơ',
				'edit_item'         => 'Sửa Nhóm Quy cách hồ sơ',
				'update_item'       => 'Cập nhật Nhóm Quy cách hồ sơ',
				'add_new_item'      => 'Thêm Nhóm Quy cách hồ sơ mới',
				'new_item_name'     => 'Nhóm Quy cách hồ sơ mới',
				'menu_name'         => 'Nhóm Quy cách hồ sơ',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_designs',
				'edit_terms'   => 'edit_designs',
				'delete_terms' => 'edit_designs',
				'assign_terms' => 'edit_designs',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]); // our new 'format' taxonomy

		register_taxonomy('expert_cat', 'expert', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Chuyên gia',
				'singular_name'     => 'Nhóm Chuyên gia',
				'search_items'      => 'Tìm Nhóm Chuyên gia',
				'all_items'         => 'Tất cả Nhóm Chuyên gia',
				'edit_item'         => 'Sửa Nhóm Chuyên gia',
				'update_item'       => 'Cập nhật Nhóm Chuyên gia',
				'add_new_item'      => 'Thêm Nhóm Chuyên gia mới',
				'new_item_name'     => 'Nhóm Chuyên gia mới',
				'menu_name'         => 'Nhóm Chuyên gia',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_experts',
				'edit_terms'   => 'edit_experts',
				'delete_terms' => 'edit_experts',
				'assign_terms' => 'edit_experts',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]); // our new 'format' taxonomy

		register_taxonomy('dconstruction_cat', 'dconstruction', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Hồ sơ thi công',
				'singular_name'     => 'Nhóm Hồ sơ thi công',
				'search_items'      => 'Tìm Nhóm Hồ sơ thi công',
				'all_items'         => 'Tất cả Nhóm Hồ sơ thi công',
				'edit_item'         => 'Sửa Nhóm Hồ sơ thi công',
				'update_item'       => 'Cập nhật Nhóm Hồ sơ thi công',
				'add_new_item'      => 'Thêm Nhóm Hồ sơ thi công mới',
				'new_item_name'     => 'Nhóm Hồ sơ thi công mới',
				'menu_name'         => 'Nhóm Hồ sơ thi công',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_dconstructions',
				'edit_terms'   => 'edit_dconstructions',
				'delete_terms' => 'edit_dconstructions',
				'assign_terms' => 'edit_dconstructions',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('structure_cat', 'structure', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Kết cấu',
				'singular_name'     => 'Nhóm Kết cấu',
				'search_items'      => 'Tìm Nhóm Kết cấu',
				'all_items'         => 'Tất cả Nhóm Kết cấu',
				'edit_item'         => 'Sửa Nhóm Kết cấu',
				'update_item'       => 'Cập nhật Nhóm Kết cấu',
				'add_new_item'      => 'Thêm Nhóm Kết cấu mới',
				'new_item_name'     => 'Nhóm Kết cấu mới',
				'menu_name'         => 'Nhóm Kết cấu',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_structures',
				'edit_terms'   => 'edit_structures',
				'delete_terms' => 'edit_structures',
				'assign_terms' => 'edit_structures',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('isoarchitecture_cat', 'isoarchitecture', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm ISO Kiến trúc',
				'singular_name'     => 'Nhóm ISO Kiến trúc',
				'search_items'      => 'Tìm Nhóm ISO Kiến trúc',
				'all_items'         => 'Tất cả Nhóm ISO Kiến trúc',
				'edit_item'         => 'Sửa Nhóm ISO Kiến trúc',
				'update_item'       => 'Cập nhật Nhóm ISO Kiến trúc',
				'add_new_item'      => 'Thêm Nhóm ISO Kiến trúc mới',
				'new_item_name'     => 'Nhóm ISO Kiến trúc mới',
				'menu_name'         => 'Nhóm ISO Kiến trúc',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_isoarchitectures',
				'edit_terms'   => 'edit_isoarchitectures',
				'delete_terms' => 'edit_isoarchitectures',
				'assign_terms' => 'edit_isoarchitectures',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('isointerior_cat', 'isointerior', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm ISO Nội thất',
				'singular_name'     => 'Nhóm ISO Nội thất',
				'search_items'      => 'Tìm Nhóm ISO Nội thất',
				'all_items'         => 'Tất cả Nhóm ISO Nội thất',
				'edit_item'         => 'Sửa Nhóm ISO Nội thất',
				'update_item'       => 'Cập nhật Nhóm ISO Nội thất',
				'add_new_item'      => 'Thêm Nhóm ISO Nội thất mới',
				'new_item_name'     => 'Nhóm ISO Nội thất mới',
				'menu_name'         => 'Nhóm ISO Nội thất',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_isointeriors',
				'edit_terms'   => 'edit_isointeriors',
				'delete_terms' => 'edit_isointeriors',
				'assign_terms' => 'edit_isointeriors',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('hsxp_cat', 'hsxp', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Hồ sơ xin phép',
				'singular_name'     => 'Nhóm Hồ sơ xin phép',
				'search_items'      => 'Tìm Nhóm Hồ sơ xin phép',
				'all_items'         => 'Tất cả Nhóm Hồ sơ xin phép',
				'edit_item'         => 'Sửa Nhóm Hồ sơ xin phép',
				'update_item'       => 'Cập nhật Nhóm Hồ sơ xin phép',
				'add_new_item'      => 'Thêm Nhóm Hồ sơ xin phép mới',
				'new_item_name'     => 'Nhóm Hồ sơ xin phép mới',
				'menu_name'         => 'Nhóm Hồ sơ xin phép',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_hsxps',
				'edit_terms'   => 'edit_hsxps',
				'delete_terms' => 'edit_hsxps',
				'assign_terms' => 'edit_hsxps',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('fullarchitecture_cat', 'fullarchitecture', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Kiến trúc full',
				'singular_name'     => 'Nhóm Kiến trúc full',
				'search_items'      => 'Tìm Nhóm Kiến trúc full',
				'all_items'         => 'Tất cả Nhóm Kiến trúc full',
				'edit_item'         => 'Sửa Nhóm Kiến trúc full',
				'update_item'       => 'Cập nhật Nhóm Kiến trúc full',
				'add_new_item'      => 'Thêm Nhóm Kiến trúc full mới',
				'new_item_name'     => 'Nhóm Kiến trúc full mới',
				'menu_name'         => 'Nhóm Kiến trúc full',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_fullarchitectures',
				'edit_terms'   => 'edit_fullarchitectures',
				'delete_terms' => 'edit_fullarchitectures',
				'assign_terms' => 'edit_fullarchitectures',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('mande_cat', 'mande', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm ME',
				'singular_name'     => 'Nhóm ME',
				'search_items'      => 'Tìm Nhóm ME',
				'all_items'         => 'Tất cả Nhóm ME',
				'edit_item'         => 'Sửa Nhóm ME',
				'update_item'       => 'Cập nhật Nhóm ME',
				'add_new_item'      => 'Thêm Nhóm ME mới',
				'new_item_name'     => 'Nhóm ME mới',
				'menu_name'         => 'Nhóm ME',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_mandes',
				'edit_terms'   => 'edit_mandes',
				'delete_terms' => 'edit_mandes',
				'assign_terms' => 'edit_mandes',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('contract_cat', 'contract', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Hợp đồng',
				'singular_name'     => 'Nhóm Hợp đồng',
				'search_items'      => 'Tìm Nhóm Hợp đồng',
				'all_items'         => 'Tất cả Nhóm Hợp đồng',
				'edit_item'         => 'Sửa Nhóm Hợp đồng',
				'update_item'       => 'Cập nhật Nhóm Hợp đồng',
				'add_new_item'      => 'Thêm Nhóm Hợp đồng mới',
				'new_item_name'     => 'Nhóm Hợp đồng mới',
				'menu_name'         => 'Nhóm Hợp đồng',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_contracts',
				'edit_terms'   => 'edit_contracts',
				'delete_terms' => 'edit_contracts',
				'assign_terms' => 'edit_contracts',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]); // our new 'format' taxonomy

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('gzalo_cat', 'gzalo', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Phân Nhóm văn phòng',
				'singular_name'     => 'Phân Nhóm văn phòng',
				'search_items'      => 'Tìm Phân Nhóm văn phòng',
				'all_items'         => 'Tất cả Phân Nhóm văn phòng',
				'edit_item'         => 'Sửa Phân Nhóm văn phòng',
				'update_item'       => 'Cập nhật Phân Nhóm văn phòng',
				'add_new_item'      => 'Thêm Phân Nhóm văn phòng mới',
				'new_item_name'     => 'Phân Nhóm văn phòng mới',
				'menu_name'         => 'Phân Nhóm văn phòng',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_gzalos',
				'edit_terms'   => 'edit_gzalos',
				'delete_terms' => 'edit_gzalos',
				'assign_terms' => 'edit_gzalos',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]); // our new 'format' taxonomy

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('media_cat', 'media', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Ảnh nội thất',
				'singular_name'     => 'Nhóm Ảnh nội thất',
				'search_items'      => 'Tìm Nhóm Ảnh nội thất',
				'all_items'         => 'Tất cả Nhóm Ảnh nội thất',
				'edit_item'         => 'Sửa Nhóm Ảnh nội thất',
				'update_item'       => 'Cập nhật Nhóm Ảnh nội thất',
				'add_new_item'      => 'Thêm Nhóm Ảnh nội thất mới',
				'new_item_name'     => 'Nhóm Ảnh nội thất mới',
				'menu_name'         => 'Nhóm Ảnh nội thất',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_medias',
				'edit_terms'   => 'edit_medias',
				'delete_terms' => 'edit_medias',
				'assign_terms' => 'edit_medias',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]); // our new 'format' taxonomy

		register_taxonomy('mexterior_cat', 'mexterior', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Ảnh kiến trúc',
				'singular_name'     => 'Nhóm Ảnh kiến trúc',
				'search_items'      => 'Tìm Nhóm Ảnh kiến trúc',
				'all_items'         => 'Tất cả Nhóm Ảnh kiến trúc',
				'edit_item'         => 'Sửa Nhóm Ảnh kiến trúc',
				'update_item'       => 'Cập nhật Nhóm Ảnh kiến trúc',
				'add_new_item'      => 'Thêm Nhóm Ảnh kiến trúc mới',
				'new_item_name'     => 'Nhóm Ảnh kiến trúc mới',
				'menu_name'         => 'Nhóm Ảnh kiến trúc',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_mexteriors',
				'edit_terms'   => 'edit_mexteriors',
				'delete_terms' => 'edit_mexteriors',
				'assign_terms' => 'edit_mexteriors',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('mconstruction_cat', 'mconstruction', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Ảnh thi công',
				'singular_name'     => 'Nhóm Ảnh thi công',
				'search_items'      => 'Tìm Nhóm Ảnh thi công',
				'all_items'         => 'Tất cả Nhóm Ảnh thi công',
				'edit_item'         => 'Sửa Nhóm Ảnh thi công',
				'update_item'       => 'Cập nhật Nhóm Ảnh thi công',
				'add_new_item'      => 'Thêm Nhóm Ảnh thi công mới',
				'new_item_name'     => 'Nhóm Ảnh thi công mới',
				'menu_name'         => 'Nhóm Ảnh thi công',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_mconstructions',
				'edit_terms'   => 'edit_mconstructions',
				'delete_terms' => 'edit_mconstructions',
				'assign_terms' => 'edit_mconstructions',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('work_cat', 'work', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Nhân sự',
				'singular_name'     => 'Nhóm Nhân sự',
				'search_items'      => 'Tìm Nhóm Nhân sự',
				'all_items'         => 'Tất cả Nhóm Nhân sự',
				'edit_item'         => 'Sửa Nhóm Nhân sự',
				'update_item'       => 'Cập nhật Nhóm Nhân sự',
				'add_new_item'      => 'Thêm Nhóm Nhân sự mới',
				'new_item_name'     => 'Nhóm Nhân sự mới',
				'menu_name'         => 'Nhóm Nhân sự',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_works',
				'edit_terms'   => 'edit_works',
				'delete_terms' => 'edit_works',
				'assign_terms' => 'edit_works',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('employee', 'work', [
			'hierarchical'      => false,
			'labels'            => [
				'name'              => 'Người Lao động',
				'singular_name'     => 'Người Lao động',
				'search_items'      => 'Tìm Người Lao động',
				'all_items'         => 'Tất cả Người Lao động',
				'edit_item'         => 'Sửa Người Lao động',
				'update_item'       => 'Cập nhật Người Lao động',
				'add_new_item'      => 'Thêm Người Lao động mới',
				'new_item_name'     => 'Người Lao động mới',
				'menu_name'         => 'Người Lao động',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_works',
				'edit_terms'   => 'edit_works',
				'delete_terms' => 'edit_works',
				'assign_terms' => 'edit_works',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('group_cat', 'group', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Loại nhóm',
				'singular_name'     => 'Loại nhóm',
				'search_items'      => 'Tìm Loại nhóm',
				'all_items'         => 'Tất cả Loại nhóm',
				'edit_item'         => 'Sửa Loại nhóm',
				'update_item'       => 'Cập nhật Loại nhóm',
				'add_new_item'      => 'Thêm Loại nhóm mới',
				'new_item_name'     => 'Loại nhóm mới',
				'menu_name'         => 'Loại nhóm',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_groups',
				'edit_terms'   => 'edit_groups',
				'delete_terms' => 'edit_groups',
				'assign_terms' => 'edit_groups',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('recruitment_cat', 'recruitment', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Tuyển dụng',
				'singular_name'     => 'Nhóm Tuyển dụng',
				'search_items'      => 'Tìm Nhóm Tuyển dụng',
				'all_items'         => 'Tất cả Nhóm Tuyển dụng',
				'edit_item'         => 'Sửa Nhóm Tuyển dụng',
				'update_item'       => 'Cập nhật Nhóm Tuyển dụng',
				'add_new_item'      => 'Thêm Nhóm Tuyển dụng mới',
				'new_item_name'     => 'Nhóm Tuyển dụng mới',
				'menu_name'         => 'Nhóm Tuyển dụng',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_recruitments',
				'edit_terms'   => 'edit_recruitments',
				'delete_terms' => 'edit_recruitments',
				'assign_terms' => 'edit_recruitments',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]); // our new 'format' taxonomy

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('video_cat', 'video', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Dựng video',
				'singular_name'     => 'Nhóm Dựng video',
				'search_items'      => 'Tìm Nhóm Dựng video',
				'all_items'         => 'Tất cả Nhóm Dựng video',
				'edit_item'         => 'Sửa Nhóm Dựng video',
				'update_item'       => 'Cập nhật Nhóm Dựng video',
				'add_new_item'      => 'Thêm Nhóm Dựng video mới',
				'new_item_name'     => 'Nhóm Dựng video mới',
				'menu_name'         => 'Nhóm Dựng video',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_videos',
				'edit_terms'   => 'edit_videos',
				'delete_terms' => 'edit_videos',
				'assign_terms' => 'edit_videos',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('zalo_cat', 'zalo', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Zalo',
				'singular_name'     => 'Nhóm Zalo',
				'search_items'      => 'Tìm Nhóm Zalo',
				'all_items'         => 'Tất cả Nhóm Zalo',
				'edit_item'         => 'Sửa Nhóm Zalo',
				'update_item'       => 'Cập nhật Nhóm Zalo',
				'add_new_item'      => 'Thêm Nhóm Zalo mới',
				'new_item_name'     => 'Nhóm Zalo mới',
				'menu_name'         => 'Nhóm Zalo',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_zalos',
				'edit_terms'   => 'edit_zalos',
				'delete_terms' => 'edit_zalos',
				'assign_terms' => 'edit_zalos',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('facebook_cat', 'facebook', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Facebook',
				'singular_name'     => 'Nhóm Facebook',
				'search_items'      => 'Tìm Nhóm Facebook',
				'all_items'         => 'Tất cả Nhóm Facebook',
				'edit_item'         => 'Sửa Nhóm Facebook',
				'update_item'       => 'Cập nhật Nhóm Facebook',
				'add_new_item'      => 'Thêm Nhóm Facebook mới',
				'new_item_name'     => 'Nhóm Facebook mới',
				'menu_name'         => 'Nhóm Facebook',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_facebooks',
				'edit_terms'   => 'edit_facebooks',
				'delete_terms' => 'edit_facebooks',
				'assign_terms' => 'edit_facebooks',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('google_cat', 'google', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Google',
				'singular_name'     => 'Nhóm Google',
				'search_items'      => 'Tìm Nhóm Google',
				'all_items'         => 'Tất cả Nhóm Google',
				'edit_item'         => 'Sửa Nhóm Google',
				'update_item'       => 'Cập nhật Nhóm Google',
				'add_new_item'      => 'Thêm Nhóm Google mới',
				'new_item_name'     => 'Nhóm Google mới',
				'menu_name'         => 'Nhóm Google',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_googles',
				'edit_terms'   => 'edit_googles',
				'delete_terms' => 'edit_googles',
				'assign_terms' => 'edit_googles',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('tiktok_cat', 'tiktok', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Tiktok',
				'singular_name'     => 'Nhóm Tiktok',
				'search_items'      => 'Tìm Nhóm Tiktok',
				'all_items'         => 'Tất cả Nhóm Tiktok',
				'edit_item'         => 'Sửa Nhóm Tiktok',
				'update_item'       => 'Cập nhật Nhóm Tiktok',
				'add_new_item'      => 'Thêm Nhóm Tiktok mới',
				'new_item_name'     => 'Nhóm Tiktok mới',
				'menu_name'         => 'Nhóm Tiktok',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_tiktoks',
				'edit_terms'   => 'edit_tiktoks',
				'delete_terms' => 'edit_tiktoks',
				'assign_terms' => 'edit_tiktoks',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('posting_cat', 'posting', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Đăng bài',
				'singular_name'     => 'Nhóm Đăng bài',
				'search_items'      => 'Tìm Nhóm Đăng bài',
				'all_items'         => 'Tất cả Nhóm Đăng bài',
				'edit_item'         => 'Sửa Nhóm Đăng bài',
				'update_item'       => 'Cập nhật Nhóm Đăng bài',
				'add_new_item'      => 'Thêm Nhóm Đăng bài mới',
				'new_item_name'     => 'Nhóm Đăng bài mới',
				'menu_name'         => 'Nhóm Đăng bài',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_postings',
				'edit_terms'   => 'edit_postings',
				'delete_terms' => 'edit_postings',
				'assign_terms' => 'edit_postings',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('website_cat', 'website', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Website',
				'singular_name'     => 'Nhóm Website',
				'search_items'      => 'Tìm Nhóm Website',
				'all_items'         => 'Tất cả Nhóm Website',
				'edit_item'         => 'Sửa Nhóm Website',
				'update_item'       => 'Cập nhật Nhóm Website',
				'add_new_item'      => 'Thêm Nhóm Website mới',
				'new_item_name'     => 'Nhóm Website mới',
				'menu_name'         => 'Nhóm Website',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_websites',
				'edit_terms'   => 'edit_websites',
				'delete_terms' => 'edit_websites',
				'assign_terms' => 'edit_websites',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('notion_cat', 'notion', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Dự án',
				'singular_name'     => 'Nhóm Dự án',
				'search_items'      => 'Tìm Nhóm Dự án',
				'all_items'         => 'Tất cả Nhóm Dự án',
				'edit_item'         => 'Sửa Nhóm Dự án',
				'update_item'       => 'Cập nhật Nhóm Dự án',
				'add_new_item'      => 'Thêm Nhóm Dự án mới',
				'new_item_name'     => 'Nhóm Dự án mới',
				'menu_name'         => 'Nhóm Dự án',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_notions',
				'edit_terms'   => 'edit_notions',
				'delete_terms' => 'edit_notions',
				'assign_terms' => 'edit_notions',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('ts24k_cat', 'ts24k', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Đồ rời',
				'singular_name'     => 'Nhóm Đồ rời',
				'search_items'      => 'Tìm Nhóm Đồ rời',
				'all_items'         => 'Tất cả Nhóm Đồ rời',
				'edit_item'         => 'Sửa Nhóm Đồ rời',
				'update_item'       => 'Cập nhật Nhóm Đồ rời',
				'add_new_item'      => 'Thêm Nhóm Đồ rời mới',
				'new_item_name'     => 'Nhóm Đồ rời mới',
				'menu_name'         => 'Nhóm Đồ rời',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_ts24ks',
				'edit_terms'   => 'edit_ts24ks',
				'delete_terms' => 'edit_ts24ks',
				'assign_terms' => 'edit_ts24ks',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('data_cat', 'data', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Dữ liệu',
				'singular_name'     => 'Nhóm Dữ liệu',
				'search_items'      => 'Tìm Nhóm Dữ liệu',
				'all_items'         => 'Tất cả Nhóm Dữ liệu',
				'edit_item'         => 'Sửa Nhóm Dữ liệu',
				'update_item'       => 'Cập nhật Nhóm Dữ liệu',
				'add_new_item'      => 'Thêm Nhóm Dữ liệu mới',
				'new_item_name'     => 'Nhóm Dữ liệu mới',
				'menu_name'         => 'Nhóm Dữ liệu',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_datas',
				'edit_terms'   => 'edit_datas',
				'delete_terms' => 'edit_datas',
				'assign_terms' => 'edit_datas',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('task_cat', ['task'], [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Công việc',
				'singular_name'     => 'Nhóm Công việc',
				'search_items'      => 'Tìm Nhóm Công việc',
				'all_items'         => 'Tất cả Nhóm Công việc',
				'edit_item'         => 'Sửa Nhóm Công việc',
				'update_item'       => 'Cập nhật Nhóm Công việc',
				'add_new_item'      => 'Thêm Nhóm Công việc mới',
				'new_item_name'     => 'Nhóm Công việc mới',
				'menu_name'         => 'Nhóm Công việc',
				'parent_item'         => 'Nhóm cấp trên',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_tasks',
				'edit_terms'   => 'edit_tasks',
				'delete_terms' => 'edit_tasks',
				'assign_terms' => 'edit_tasks',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('idea_cat', 'idea', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Concept',
				'singular_name'     => 'Nhóm Concept',
				'search_items'      => 'Tìm Nhóm Concept',
				'all_items'         => 'Tất cả Nhóm Concept',
				'edit_item'         => 'Sửa Nhóm Concept',
				'update_item'       => 'Cập nhật Nhóm Concept',
				'add_new_item'      => 'Thêm Nhóm Concept mới',
				'new_item_name'     => 'Nhóm Concept mới',
				'menu_name'         => 'Nhóm Concept',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_ideas',
				'edit_terms'   => 'edit_ideas',
				'delete_terms' => 'edit_ideas',
				'assign_terms' => 'edit_ideas',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('collection_cat', 'collection', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Bộ sưu tập',
				'singular_name'     => 'Nhóm Bộ sưu tập',
				'search_items'      => 'Tìm Nhóm Bộ sưu tập',
				'all_items'         => 'Tất cả Nhóm Bộ sưu tập',
				'edit_item'         => 'Sửa Nhóm Bộ sưu tập',
				'update_item'       => 'Cập nhật Nhóm Bộ sưu tập',
				'add_new_item'      => 'Thêm Nhóm Bộ sưu tập mới',
				'new_item_name'     => 'Nhóm Bộ sưu tập mới',
				'menu_name'         => 'Nhóm Bộ sưu tập',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_collections',
				'edit_terms'   => 'edit_collections',
				'delete_terms' => 'edit_collections',
				'assign_terms' => 'edit_collections',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('advert_cat', 'advert', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Kinh doanh',
				'singular_name'     => 'Nhóm Kinh doanh',
				'search_items'      => 'Tìm Nhóm Kinh doanh',
				'all_items'         => 'Tất cả Nhóm Kinh doanh',
				'edit_item'         => 'Sửa Nhóm Kinh doanh',
				'update_item'       => 'Cập nhật Nhóm Kinh doanh',
				'add_new_item'      => 'Thêm Nhóm Kinh doanh mới',
				'new_item_name'     => 'Nhóm Kinh doanh mới',
				'menu_name'         => 'Nhóm Kinh doanh',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_adverts',
				'edit_terms'   => 'edit_adverts',
				'delete_terms' => 'edit_adverts',
				'assign_terms' => 'edit_adverts',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('version', 'advert', [
			'hierarchical'      => false,
			'labels'            => [
				'name'              => 'Phiên bản',
				'singular_name'     => 'Phiên bản',
				'search_items'      => 'Tìm Phiên bản',
				'all_items'         => 'Tất cả Phiên bản',
				'edit_item'         => 'Sửa Phiên bản',
				'update_item'       => 'Cập nhật Phiên bản',
				'add_new_item'      => 'Thêm Phiên bản mới',
				'new_item_name'     => 'Phiên bản mới',
				'menu_name'         => 'Phiên bản',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_adverts',
				'edit_terms'   => 'edit_adverts',
				'delete_terms' => 'edit_adverts',
				'assign_terms' => 'edit_adverts',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('billboard_cat', 'billboard', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Biển bảng',
				'singular_name'     => 'Nhóm Biển bảng',
				'search_items'      => 'Tìm Nhóm Biển bảng',
				'all_items'         => 'Tất cả Nhóm Biển bảng',
				'edit_item'         => 'Sửa Nhóm Biển bảng',
				'update_item'       => 'Cập nhật Nhóm Biển bảng',
				'add_new_item'      => 'Thêm Nhóm Biển bảng mới',
				'new_item_name'     => 'Nhóm Biển bảng mới',
				'menu_name'         => 'Nhóm Biển bảng',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_billboards',
				'edit_terms'   => 'edit_billboards',
				'delete_terms' => 'edit_billboards',
				'assign_terms' => 'edit_billboards',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('construct', 'billboard', [
			'hierarchical'      => false,
			'labels'            => [
				'name'              => 'Công trình',
				'singular_name'     => 'Công trình',
				'search_items'      => 'Tìm Công trình',
				'all_items'         => 'Tất cả Công trình',
				'edit_item'         => 'Sửa Công trình',
				'update_item'       => 'Cập nhật Công trình',
				'add_new_item'      => 'Thêm Công trình mới',
				'new_item_name'     => 'Công trình mới',
				'menu_name'         => 'Công trình',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_billboards',
				'edit_terms'   => 'edit_billboards',
				'delete_terms' => 'edit_billboards',
				'assign_terms' => 'edit_billboards',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('event_cat', 'event', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Sự kiện',
				'singular_name'     => 'Nhóm Sự kiện',
				'search_items'      => 'Tìm Nhóm Sự kiện',
				'all_items'         => 'Tất cả Nhóm Sự kiện',
				'edit_item'         => 'Sửa Nhóm Sự kiện',
				'update_item'       => 'Cập nhật Nhóm Sự kiện',
				'add_new_item'      => 'Thêm Nhóm Sự kiện mới',
				'new_item_name'     => 'Nhóm Sự kiện mới',
				'menu_name'         => 'Nhóm Sự kiện',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_events',
				'edit_terms'   => 'edit_events',
				'delete_terms' => 'edit_events',
				'assign_terms' => 'edit_events',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);
		
		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('customer', 'event', [
			'hierarchical'      => false,
			'labels'            => [
				'name'              => 'Khách hàng SK',
				'singular_name'     => 'Khách hàng SK',
				'search_items'      => 'Tìm Khách hàng SK',
				'all_items'         => 'Tất cả Khách hàng SK',
				'edit_item'         => 'Sửa Khách hàng SK',
				'update_item'       => 'Cập nhật Khách hàng SK',
				'add_new_item'      => 'Thêm Khách hàng SK mới',
				'new_item_name'     => 'Khách hàng SK mới',
				'menu_name'         => 'Khách hàng SK',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_events',
				'edit_terms'   => 'edit_events',
				'delete_terms' => 'edit_events',
				'assign_terms' => 'edit_events',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);
		
		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('investment_cat', 'investment', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm đầu tư',
				'singular_name'     => 'Nhóm đầu tư',
				'search_items'      => 'Tìm Nhóm đầu tư',
				'all_items'         => 'Tất cả Nhóm đầu tư',
				'edit_item'         => 'Sửa Nhóm đầu tư',
				'update_item'       => 'Cập nhật Nhóm đầu tư',
				'add_new_item'      => 'Thêm Nhóm đầu tư mới',
				'new_item_name'     => 'Nhóm đầu tư mới',
				'menu_name'         => 'Nhóm đầu tư',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_investments',
				'edit_terms'   => 'edit_investments',
				'delete_terms' => 'edit_investments',
				'assign_terms' => 'edit_investments',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('investor', 'investment', [
			'hierarchical'      => false,
			'labels'            => [
				'name'              => 'Nhà đầu tư',
				'singular_name'     => 'Nhà đầu tư',
				'search_items'      => 'Tìm Nhà đầu tư',
				'all_items'         => 'Tất cả Nhà đầu tư',
				'edit_item'         => 'Sửa Nhà đầu tư',
				'update_item'       => 'Cập nhật Nhà đầu tư',
				'add_new_item'      => 'Thêm Nhà đầu tư mới',
				'new_item_name'     => 'Nhà đầu tư mới',
				'menu_name'         => 'Nhà đầu tư',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_investments',
				'edit_terms'   => 'edit_investments',
				'delete_terms' => 'edit_investments',
				'assign_terms' => 'edit_investments',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('contact_cat', 'contact', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Danh bạ',
				'singular_name'     => 'Nhóm Danh bạ',
				'search_items'      => 'Tìm Nhóm Danh bạ',
				'all_items'         => 'Tất cả Nhóm Danh bạ',
				'edit_item'         => 'Sửa Nhóm Danh bạ',
				'update_item'       => 'Cập nhật Nhóm Danh bạ',
				'add_new_item'      => 'Thêm Nhóm Danh bạ mới',
				'new_item_name'     => 'Nhóm Danh bạ mới',
				'menu_name'         => 'Nhóm Danh bạ',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_contacts',
				'edit_terms'   => 'edit_contacts',
				'delete_terms' => 'edit_contacts',
				'assign_terms' => 'edit_contacts',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('cservice_cat', 'cservice', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm CSKH',
				'singular_name'     => 'Nhóm CSKH',
				'search_items'      => 'Tìm Nhóm CSKH',
				'all_items'         => 'Tất cả Nhóm CSKH',
				'edit_item'         => 'Sửa Nhóm CSKH',
				'update_item'       => 'Cập nhật Nhóm CSKH',
				'add_new_item'      => 'Thêm Nhóm CSKH mới',
				'new_item_name'     => 'Nhóm CSKH mới',
				'menu_name'         => 'Nhóm CSKH',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_cservices',
				'edit_terms'   => 'edit_cservices',
				'delete_terms' => 'edit_cservices',
				'assign_terms' => 'edit_cservices',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('concept_cat', 'concept', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Ý tưởng',
				'singular_name'     => 'Nhóm Ý tưởng',
				'search_items'      => 'Tìm Nhóm Ý tưởng',
				'all_items'         => 'Tất cả Nhóm Ý tưởng',
				'edit_item'         => 'Sửa Nhóm Ý tưởng',
				'update_item'       => 'Cập nhật Nhóm Ý tưởng',
				'add_new_item'      => 'Thêm Nhóm Ý tưởng mới',
				'new_item_name'     => 'Nhóm Ý tưởng mới',
				'menu_name'         => 'Nhóm Ý tưởng',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_concepts',
				'edit_terms'   => 'edit_concepts',
				'delete_terms' => 'edit_concepts',
				'assign_terms' => 'edit_concepts',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('cstyle', 'concept', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Ý tưởng phong cách',
				'singular_name'     => 'Ý tưởng phong cách',
				'search_items'      => 'Tìm Ý tưởng phong cách',
				'all_items'         => 'Tất cả Ý tưởng phong cách',
				'edit_item'         => 'Sửa Ý tưởng phong cách',
				'update_item'       => 'Cập nhật Ý tưởng phong cách',
				'add_new_item'      => 'Thêm Ý tưởng phong cách mới',
				'new_item_name'     => 'Ý tưởng phong cách mới',
				'menu_name'         => 'Ý tưởng phong cách',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_concepts',
				'edit_terms'   => 'edit_concepts',
				'delete_terms' => 'edit_concepts',
				'assign_terms' => 'edit_concepts',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('ispec_cat', 'ispec', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm SPEC Nội thất',
				'singular_name'     => 'Nhóm SPEC Nội thất',
				'search_items'      => 'Tìm Nhóm SPEC Nội thất',
				'all_items'         => 'Tất cả Nhóm SPEC Nội thất',
				'edit_item'         => 'Sửa Nhóm SPEC Nội thất',
				'update_item'       => 'Cập nhật Nhóm SPEC Nội thất',
				'add_new_item'      => 'Thêm Nhóm SPEC Nội thất mới',
				'new_item_name'     => 'Nhóm SPEC Nội thất mới',
				'menu_name'         => 'Nhóm SPEC Nội thất',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_ispecs',
				'edit_terms'   => 'edit_ispecs',
				'delete_terms' => 'edit_ispecs',
				'assign_terms' => 'edit_ispecs',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('istyle', 'ispec', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Phong cách nội thất',
				'singular_name'     => 'Phong cách nội thất',
				'search_items'      => 'Tìm Phong cách nội thất',
				'all_items'         => 'Tất cả Phong cách nội thất',
				'edit_item'         => 'Sửa Phong cách nội thất',
				'update_item'       => 'Cập nhật Phong cách nội thất',
				'add_new_item'      => 'Thêm Phong cách nội thất mới',
				'new_item_name'     => 'Phong cách nội thất mới',
				'menu_name'         => 'Phong cách nội thất',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_ispecs',
				'edit_terms'   => 'edit_ispecs',
				'delete_terms' => 'edit_ispecs',
				'assign_terms' => 'edit_ispecs',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('espec_cat', 'espec', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm SPEC Ngoại thất',
				'singular_name'     => 'Nhóm SPEC Ngoại thất',
				'search_items'      => 'Tìm Nhóm SPEC Ngoại thất',
				'all_items'         => 'Tất cả Nhóm SPEC Ngoại thất',
				'edit_item'         => 'Sửa Nhóm SPEC Ngoại thất',
				'update_item'       => 'Cập nhật Nhóm SPEC Ngoại thất',
				'add_new_item'      => 'Thêm Nhóm SPEC Ngoại thất mới',
				'new_item_name'     => 'Nhóm SPEC Ngoại thất mới',
				'menu_name'         => 'Nhóm SPEC Ngoại thất',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_especs',
				'edit_terms'   => 'edit_especs',
				'delete_terms' => 'edit_especs',
				'assign_terms' => 'edit_especs',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('estyle', 'espec', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Phong cách Ngoại thất',
				'singular_name'     => 'Phong cách Ngoại thất',
				'search_items'      => 'Tìm Phong cách Ngoại thất',
				'all_items'         => 'Tất cả Phong cách Ngoại thất',
				'edit_item'         => 'Sửa Phong cách Ngoại thất',
				'update_item'       => 'Cập nhật Phong cách Ngoại thất',
				'add_new_item'      => 'Thêm Phong cách Ngoại thất mới',
				'new_item_name'     => 'Phong cách Ngoại thất mới',
				'menu_name'         => 'Phong cách Ngoại thất',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_especs',
				'edit_terms'   => 'edit_especs',
				'delete_terms' => 'edit_especs',
				'assign_terms' => 'edit_especs',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('branding_cat', 'branding', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Thương hiệu',
				'singular_name'     => 'Nhóm Thương hiệu',
				'search_items'      => 'Tìm Nhóm Thương hiệu',
				'all_items'         => 'Tất cả Nhóm Thương hiệu',
				'edit_item'         => 'Sửa Nhóm Thương hiệu',
				'update_item'       => 'Cập nhật Nhóm Thương hiệu',
				'add_new_item'      => 'Thêm Nhóm Thương hiệu mới',
				'new_item_name'     => 'Nhóm Thương hiệu mới',
				'menu_name'         => 'Nhóm Thương hiệu',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_brandings',
				'edit_terms'   => 'edit_brandings',
				'delete_terms' => 'edit_brandings',
				'assign_terms' => 'edit_brandings',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('connection_cat', 'connection', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Khách kết nối',
				'singular_name'     => 'Nhóm Khách kết nối',
				'search_items'      => 'Tìm Nhóm Khách kết nối',
				'all_items'         => 'Tất cả Nhóm Khách kết nối',
				'edit_item'         => 'Sửa Nhóm Khách kết nối',
				'update_item'       => 'Cập nhật Nhóm Khách kết nối',
				'add_new_item'      => 'Thêm Nhóm Khách kết nối mới',
				'new_item_name'     => 'Nhóm Khách kết nối mới',
				'menu_name'         => 'Nhóm Khách kết nối',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_connections',
				'edit_terms'   => 'edit_connections',
				'delete_terms' => 'edit_connections',
				'assign_terms' => 'edit_connections',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('ocontractor', 'connection', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Đối tượng nhà thầu',
				'singular_name'     => 'Đối tượng nhà thầu',
				'search_items'      => 'Tìm Đối tượng nhà thầu',
				'all_items'         => 'Tất cả Đối tượng nhà thầu',
				'edit_item'         => 'Sửa Đối tượng nhà thầu',
				'update_item'       => 'Cập nhật Đối tượng nhà thầu',
				'add_new_item'      => 'Thêm Đối tượng nhà thầu mới',
				'new_item_name'     => 'Đối tượng nhà thầu mới',
				'menu_name'         => 'Đối tượng nhà thầu',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_connections',
				'edit_terms'   => 'edit_connections',
				'delete_terms' => 'edit_connections',
				'assign_terms' => 'edit_connections',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('branch_cat', 'branch', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Cộng sự',
				'singular_name'     => 'Nhóm Cộng sự',
				'search_items'      => 'Tìm Nhóm Cộng sự',
				'all_items'         => 'Tất cả Nhóm Cộng sự',
				'edit_item'         => 'Sửa Nhóm Cộng sự',
				'update_item'       => 'Cập nhật Nhóm Cộng sự',
				'add_new_item'      => 'Thêm Nhóm Cộng sự mới',
				'new_item_name'     => 'Nhóm Cộng sự mới',
				'menu_name'         => 'Nhóm Cộng sự',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_branchs',
				'edit_terms'   => 'edit_branchs',
				'delete_terms' => 'edit_branchs',
				'assign_terms' => 'edit_branchs',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('company', 'branch', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Công ty Cộng sự',
				'singular_name'     => 'Công ty Cộng sự',
				'search_items'      => 'Tìm Công ty Cộng sự',
				'all_items'         => 'Tất cả Công ty Cộng sự',
				'edit_item'         => 'Sửa Công ty Cộng sự',
				'update_item'       => 'Cập nhật Công ty Cộng sự',
				'add_new_item'      => 'Thêm Công ty Cộng sự mới',
				'new_item_name'     => 'Công ty Cộng sự mới',
				'menu_name'         => 'Công ty Cộng sự',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_branchs',
				'edit_terms'   => 'edit_branchs',
				'delete_terms' => 'edit_branchs',
				'assign_terms' => 'edit_branchs',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('business_cat', 'business', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Hợp tác kinh doanh',
				'singular_name'     => 'Nhóm Hợp tác kinh doanh',
				'search_items'      => 'Tìm Nhóm Hợp tác kinh doanh',
				'all_items'         => 'Tất cả Nhóm Hợp tác kinh doanh',
				'edit_item'         => 'Sửa Nhóm Hợp tác kinh doanh',
				'update_item'       => 'Cập nhật Nhóm Hợp tác kinh doanh',
				'add_new_item'      => 'Thêm Nhóm Hợp tác kinh doanh mới',
				'new_item_name'     => 'Nhóm Hợp tác kinh doanh mới',
				'menu_name'         => 'Nhóm Hợp tác kinh doanh',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_businesss',
				'edit_terms'   => 'edit_businesss',
				'delete_terms' => 'edit_businesss',
				'assign_terms' => 'edit_businesss',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]); // our new 'format' taxonomy

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('abi_cat', 'abi', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Quy cách',
				'singular_name'     => 'Nhóm Quy cách',
				'search_items'      => 'Tìm Nhóm Quy cách',
				'all_items'         => 'Tất cả Nhóm Quy cách',
				'edit_item'         => 'Sửa Nhóm Quy cách',
				'update_item'       => 'Cập nhật Nhóm Quy cách',
				'add_new_item'      => 'Thêm Nhóm Quy cách mới',
				'new_item_name'     => 'Nhóm Quy cách mới',
				'menu_name'         => 'Nhóm Quy cách',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_abis',
				'edit_terms'   => 'edit_abis',
				'delete_terms' => 'edit_abis',
				'assign_terms' => 'edit_abis',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('abi_type', 'abi', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Chủng loại',
				'singular_name'     => 'Chủng loại',
				'search_items'      => 'Tìm Chủng loại',
				'all_items'         => 'Tất cả Chủng loại',
				'edit_item'         => 'Sửa Chủng loại',
				'update_item'       => 'Cập nhật Chủng loại',
				'add_new_item'      => 'Thêm Chủng loại mới',
				'new_item_name'     => 'Chủng loại mới',
				'menu_name'         => 'Chủng loại',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_abis',
				'edit_terms'   => 'edit_abis',
				'delete_terms' => 'edit_abis',
				'assign_terms' => 'edit_abis',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('regulation_cat', 'regulation', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Nội quy',
				'singular_name'     => 'Nhóm Nội quy',
				'search_items'      => 'Tìm Nhóm Nội quy',
				'all_items'         => 'Tất cả Nhóm Nội quy',
				'edit_item'         => 'Sửa Nhóm Nội quy',
				'update_item'       => 'Cập nhật Nhóm Nội quy',
				'add_new_item'      => 'Thêm Nhóm Nội quy mới',
				'new_item_name'     => 'Nhóm Nội quy mới',
				'menu_name'         => 'Nhóm Nội quy',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_regulations',
				'edit_terms'   => 'edit_regulations',
				'delete_terms' => 'edit_regulations',
				'assign_terms' => 'edit_regulations',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('cuong_cat', 'cuong', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Cường',
				'singular_name'     => 'Nhóm Cường',
				'search_items'      => 'Tìm Nhóm Cường',
				'all_items'         => 'Tất cả Nhóm Cường',
				'edit_item'         => 'Sửa Nhóm Cường',
				'update_item'       => 'Cập nhật Nhóm Cường',
				'add_new_item'      => 'Thêm Nhóm Cường mới',
				'new_item_name'     => 'Nhóm Cường mới',
				'menu_name'         => 'Nhóm Cường',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_cuongs',
				'edit_terms'   => 'edit_cuongs',
				'delete_terms' => 'edit_cuongs',
				'assign_terms' => 'edit_cuongs',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('ngoc_cat', 'ngoc', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Ngọc',
				'singular_name'     => 'Nhóm Ngọc',
				'search_items'      => 'Tìm Nhóm Ngọc',
				'all_items'         => 'Tất cả Nhóm Ngọc',
				'edit_item'         => 'Sửa Nhóm Ngọc',
				'update_item'       => 'Cập nhật Nhóm Ngọc',
				'add_new_item'      => 'Thêm Nhóm Ngọc mới',
				'new_item_name'     => 'Nhóm Ngọc mới',
				'menu_name'         => 'Nhóm Ngọc',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_ngocs',
				'edit_terms'   => 'edit_ngocs',
				'delete_terms' => 'edit_ngocs',
				'assign_terms' => 'edit_ngocs',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('taxation_cat', 'taxation', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Thuế',
				'singular_name'     => 'Nhóm Thuế',
				'search_items'      => 'Tìm Nhóm Thuế',
				'all_items'         => 'Tất cả Nhóm Thuế',
				'edit_item'         => 'Sửa Nhóm Thuế',
				'update_item'       => 'Cập nhật Nhóm Thuế',
				'add_new_item'      => 'Thêm Nhóm Thuế mới',
				'new_item_name'     => 'Nhóm Thuế mới',
				'menu_name'         => 'Nhóm Thuế',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_taxations',
				'edit_terms'   => 'edit_taxations',
				'delete_terms' => 'edit_taxations',
				'assign_terms' => 'edit_taxations',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('filming_cat', 'filming', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Tài liệu',
				'singular_name'     => 'Nhóm Tài liệu',
				'search_items'      => 'Tìm Nhóm Tài liệu',
				'all_items'         => 'Tất cả Nhóm Tài liệu',
				'edit_item'         => 'Sửa Nhóm Tài liệu',
				'update_item'       => 'Cập nhật Nhóm Tài liệu',
				'add_new_item'      => 'Thêm Nhóm Tài liệu mới',
				'new_item_name'     => 'Nhóm Tài liệu mới',
				'menu_name'         => 'Nhóm Tài liệu',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_filmings',
				'edit_terms'   => 'edit_filmings',
				'delete_terms' => 'edit_filmings',
				'assign_terms' => 'edit_filmings',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('exterior_cat', 'exterior', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Kiến trúc',
				'singular_name'     => 'Nhóm Kiến trúc',
				'search_items'      => 'Tìm Nhóm Kiến trúc',
				'all_items'         => 'Tất cả Nhóm Kiến trúc',
				'edit_item'         => 'Sửa Nhóm Kiến trúc',
				'update_item'       => 'Cập nhật Nhóm Kiến trúc',
				'add_new_item'      => 'Thêm Nhóm Kiến trúc mới',
				'new_item_name'     => 'Nhóm Kiến trúc mới',
				'menu_name'         => 'Nhóm Kiến trúc',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_exteriors',
				'edit_terms'   => 'edit_exteriors',
				'delete_terms' => 'edit_exteriors',
				'assign_terms' => 'edit_exteriors',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		register_taxonomy('furniture_cat', 'furniture', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Nội thất',
				'singular_name'     => 'Nhóm Nội thất',
				'search_items'      => 'Tìm Nhóm Nội thất',
				'all_items'         => 'Tất cả Nhóm Nội thất',
				'edit_item'         => 'Sửa Nhóm Nội thất',
				'update_item'       => 'Cập nhật Nhóm Nội thất',
				'add_new_item'      => 'Thêm Nhóm Nội thất mới',
				'new_item_name'     => 'Nhóm Nội thất mới',
				'menu_name'         => 'Nhóm Nội thất',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_furnitures',
				'edit_terms'   => 'edit_furnitures',
				'delete_terms' => 'edit_furnitures',
				'assign_terms' => 'edit_furnitures',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('architecture_cat', 'architecture', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm HSKT',
				'singular_name'     => 'Nhóm HSKT',
				'search_items'      => 'Tìm Nhóm HSKT',
				'all_items'         => 'Tất cả Nhóm HSKT',
				'edit_item'         => 'Sửa Nhóm HSKT',
				'update_item'       => 'Cập nhật Nhóm HSKT',
				'add_new_item'      => 'Thêm Nhóm HSKT mới',
				'new_item_name'     => 'Nhóm HSKT mới',
				'menu_name'         => 'Nhóm HSKT',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_architectures',
				'edit_terms'   => 'edit_architectures',
				'delete_terms' => 'edit_architectures',
				'assign_terms' => 'edit_architectures',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('architecture_project', 'architecture', [
			'hierarchical'      => false,
			'labels'            => [
				'name'              => 'Công trình(HSKT)',
				'singular_name'     => 'Công trình(HSKT)',
				'search_items'      => 'Tìm Công trình',
				'all_items'         => 'Tất cả Công trình',
				'edit_item'         => 'Sửa Công trình',
				'update_item'       => 'Cập nhật Công trình',
				'add_new_item'      => 'Thêm Công trình mới',
				'new_item_name'     => 'Công trình mới',
				'menu_name'         => 'Công trình',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_architectures',
				'edit_terms'   => 'edit_architectures',
				'delete_terms' => 'edit_architectures',
				'assign_terms' => 'edit_architectures',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('interior_cat', 'interior', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm HSNT',
				'singular_name'     => 'Nhóm HSNT',
				'search_items'      => 'Tìm Nhóm HSNT',
				'all_items'         => 'Tất cả Nhóm HSNT',
				'edit_item'         => 'Sửa Nhóm HSNT',
				'update_item'       => 'Cập nhật Nhóm HSNT',
				'add_new_item'      => 'Thêm Nhóm HSNT mới',
				'new_item_name'     => 'Nhóm HSNT mới',
				'menu_name'         => 'Nhóm HSNT',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_interiors',
				'edit_terms'   => 'edit_interiors',
				'delete_terms' => 'edit_interiors',
				'assign_terms' => 'edit_interiors',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('interior_project', 'interior', [
			'hierarchical'      => false,
			'labels'            => [
				'name'              => 'Công trình(HSNT)',
				'singular_name'     => 'Công trình(HSNT)',
				'search_items'      => 'Tìm Công trình',
				'all_items'         => 'Tất cả Công trình',
				'edit_item'         => 'Sửa Công trình',
				'update_item'       => 'Cập nhật Công trình',
				'add_new_item'      => 'Thêm Công trình mới',
				'new_item_name'     => 'Công trình mới',
				'menu_name'         => 'Công trình',
			],
			'show_ui'           => true,
			'show_admin_column' => false,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_interiors',
				'edit_terms'   => 'edit_interiors',
				'delete_terms' => 'edit_interiors',
				'assign_terms' => 'edit_interiors',
			],
			'public' => false,
			'show_in_menu' => true,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);

		// Add new taxonomy, make it hierarchical (like categories)
		register_taxonomy('plan_cat', 'plan', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhóm Kế hoạch',
				'singular_name'     => 'Nhóm Kế hoạch',
				'search_items'      => 'Tìm Nhóm Kế hoạch',
				'all_items'         => 'Tất cả Nhóm Kế hoạch',
				'edit_item'         => 'Sửa Nhóm Kế hoạch',
				'update_item'       => 'Cập nhật Nhóm Kế hoạch',
				'add_new_item'      => 'Thêm Nhóm Kế hoạch mới',
				'new_item_name'     => 'Nhóm Kế hoạch mới',
				'menu_name'         => 'Nhóm Kế hoạch',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_plans',
				'edit_terms'   => 'edit_plans',
				'delete_terms' => 'edit_plans',
				'assign_terms' => 'edit_plans',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]); // our new 'format' taxonomy

		register_taxonomy('plan_staff', 'plan', [
			'hierarchical'      => true,
			'labels'            => [
				'name'              => 'Nhân sự kế hoạch',
				'singular_name'     => 'Nhân sự kế hoạch',
				'search_items'      => 'Tìm Nhân sự kế hoạch',
				'all_items'         => 'Tất cả Nhân sự kế hoạch',
				'edit_item'         => 'Sửa Nhân sự kế hoạch',
				'update_item'       => 'Cập nhật Nhân sự kế hoạch',
				'add_new_item'      => 'Thêm Nhân sự kế hoạch mới',
				'new_item_name'     => 'Nhân sự kế hoạch mới',
				'menu_name'         => 'Nhân sự kế hoạch',
			],
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
			'capabilities'      => [
				'manage_terms' => 'edit_plans',
				'edit_terms'   => 'edit_plans',
				'delete_terms' => 'edit_plans',
				'assign_terms' => 'edit_plans',
			],
			'public' => false,
			'show_in_nav_menus' => false,
			'show_tagcloud' => false,
		]);
	}
	
	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}

}
Custom_Types::instance();