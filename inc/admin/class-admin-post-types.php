<?php
namespace HomeViet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Màn hình admin chung của mọi post type khai báo trong Type_Catalog::POST_TYPES: gỡ meta box, tắt lọc tháng, CSS, cột danh sách,
 * lọc theo nhóm, sắp xếp danh sách, ô "Tiêu đề ảnh thumbnail" (post meta `_thumbnail_title`).
 * Hook chung gắn 1 lần, rẽ nhánh theo post type hiện tại; điểm khác của từng post type khai báo trong bảng (xem chú thích bảng).
 * Code riêng của vài module (khóa `extra`) nằm ở file riêng, nạp từ đây ngay sau hook chung (giữ thứ tự đăng ký như cũ).
 *
 * Nonce: ô in kèm `<slug>_thumbnail_title_nonce` (action `<slug>_thumbnail_title`). Lưu khi có nonce riêng hợp lệ, hoặc khi
 * request KHÔNG có ô nonce riêng (tab sửa bài mở từ trước khi cập nhật theme) nhưng có nonce lõi `_wpnonce` = `update-post_<ID>`.
 * Không hợp lệ thì chỉ bỏ qua ô thumbnail, phần còn lại của bài vẫn lưu bình thường.
 */
class Admin_Post_Types {

	/**
	 * [khachhanghv] xuonggo giữ nguyên cách cũ: in bằng esc_textarea và unslash 2 lần khi lưu (lỗi vụn A3/A5, sửa ở PR riêng).
	 */
	const LEGACY_SLUG = 'xuonggo';

	/**
	 * Khóa `extra` của bảng => [ file trong inc/admin/, lớp ]. duplicate_web_fb tạo 1 đối tượng cho MỖI post type khai báo nó
	 * (3 module Ảnh => `admin_notices` gắn 3 lần, `?duplicate=1` in 3 thông báo như cũ: lỗi vụn A3 chờ PR riêng).
	 */
	const EXTRAS = [
		'duplicate_web_fb' => [ 'class-admin-duplicate-web-fb.php', 'Admin_Duplicate_Web_Fb' ],
		'recruitment'      => [ 'class-admin-recruitment.php', 'Admin_Recruitments' ],
		'xuonggo'          => [ 'class-admin-xuonggo.php', 'Admin_Xuonggo' ],
	];

	private static $instance = null;

	private function __construct() {

		add_action( 'pre_get_posts', [$this, 'order_post'] );

		if(is_admin()) {

			add_action( 'admin_enqueue_scripts', [$this, 'enqueue_scripts'] );

			add_action( 'add_meta_boxes', [$this, 'switch_boxes'] );

			add_filter( 'disable_months_dropdown', [$this, 'disable_months_dropdown'], 10, 2 );

			foreach(Type_Catalog::POST_TYPES as $slug => $def) {
				if(!empty($def['columns'])) {
					add_action( 'manage_'.$slug.'_posts_custom_column', function($column, $post_id) use ($slug, $def) {
						self::custom_columns_value($column, $post_id, $slug, $def);
					}, 2, 2 );
					add_filter( 'manage_'.$slug.'_posts_columns', function($columns) use ($def) {
						return self::add_custom_columns_header($columns, $def);
					} );
				}
			}

			add_action( 'restrict_manage_posts', [$this, 'filter_post_type_by_taxonomy'] );
			add_filter( 'parse_query', [$this, 'taxonomy_parse_filter'] );

			add_action( 'edit_form_before_permalink', [$this, 'thumbnail_title_field'] );

			if(unyson_exists()) {
				add_action( 'fw_save_post_options', [$this, 'save_thumbnail_title'], 15, 2 );
			} else {
				add_action( 'save_post', [$this, 'save_thumbnail_title'], 15, 2 );
			}

			// code riêng của module: nạp sau hook chung để thứ tự đăng ký (vd fw_save_post_options ưu tiên 15) như cũ
			foreach(Type_Catalog::POST_TYPES as $slug => $def) {
				if(!empty($def['extra'])) {
					self::load_extra($slug, $def['extra']);
				}
			}

		}

	}

	private static function load_extra($slug, $extra) {
		if(!isset(self::EXTRAS[$extra])) {
			trigger_error('Admin_Post_Types: khóa extra lạ "'.$extra.'" ở post type '.$slug, E_USER_WARNING);
			return;
		}
		list($file, $class) = self::EXTRAS[$extra];
		require_once THEME_DIR.'/inc/admin/'.$file;
		$class = __NAMESPACE__.'\\'.$class;

		if($extra=='duplicate_web_fb') {
			new $class($slug);
		} else {
			$class::instance();
		}
	}

	/**
	 * CSS admin `assets/css/admin-<slug>.css`: post.php, edit.php (xuonggo thêm post-new.php).
	 */
	public function enqueue_scripts($hook) {
		global $post_type;
		$def = self::def($post_type);

		if(empty($def['css'])) {
			return;
		}

		if($hook=='post.php' || $hook=='edit.php' || ($hook=='post-new.php' && !empty($def['css_post_new']))) {
			wp_enqueue_style( $post_type, THEME_URI.'/assets/css/admin-'.$post_type.'.css', [], '' );
		}
	}

	/**
	 * Gỡ meta box slugdiv (normal), pageparentdiv (side, trừ khi no_parent_box) và các box khai báo ở `boxes` của post type đang sửa.
	 */
	public function switch_boxes($post_type) {
		$def = self::def($post_type);

		if($def===null) {
			return;
		}

		remove_meta_box( 'slugdiv', $post_type, 'normal' );

		if(empty($def['no_parent_box'])) {
			remove_meta_box( 'pageparentdiv', $post_type, 'side' );
		}

		foreach(($def['boxes'] ?? []) as $id => $context) {
			remove_meta_box( $id, $post_type, $context );
		}
	}

	public function disable_months_dropdown($disabled, $post_type) {
		if(self::def($post_type)!==null) {
			$disabled = true;
		}
		return $disabled;
	}

	private static function add_custom_columns_header($columns, $def) {
		switch($def['columns']) {
			case 'thumbnail_title':
				if(!empty($def['unset_date']) && isset($columns['date'])) unset($columns['date']);
				$columns['thumbnail_title'] = 'Tiêu đề thumbnail';
				break;

			case 'note':
				$columns['phone_number'] = 'Số điện thoại';
				break;

			case 'zalo':
				$columns['gurl'] = 'Link nhóm zalo';
				break;

			case 'dates':
				$columns['last_date'] = 'Ngày save cũ nhất';
				$columns['end_date'] = 'Ngày save mới nhất';
				break;
		}

		return $columns;
	}

	private static function custom_columns_value($column, $post_id, $slug, $def) {
		switch($def['columns'].':'.$column) {
			case 'thumbnail_title:thumbnail_title':
				echo esc_html(get_post_meta($post_id, '_thumbnail_title', true));
				break;

			case 'note:phone_number':
				echo esc_html(fw_get_db_post_option($post_id, $slug.'_note'));
				break;

			case 'zalo:gurl':
				echo esc_html(fw_get_db_post_option($post_id, $slug.'_zalo'));
				break;

			case 'dates:last_date':
			case 'dates:end_date':
				echo esc_html(fw_get_db_post_option($post_id, $column));
				break;
		}
	}

	/**
	 * Ô lọc theo nhóm trên danh sách (cat_filter): taxonomy `<slug>_cat`, tham số URL khai báo trong bảng.
	 */
	public function filter_post_type_by_taxonomy($post_type) {
		$def = self::def($post_type);

		if(!empty($def['cat_filter'])) {
			list($param, $label) = $def['cat_filter'];

			wp_dropdown_categories(array(
				'show_option_all' => $label,
				'show_option_none' => '- Chưa có -',
				'taxonomy'        => $post_type.'_cat',
				'name'            => $param,
				'orderby'         => 'name',
				'selected'        => isset($_GET[$param]) ? intval($_GET[$param]) : 0,
				'show_count'      => true,
				'hide_empty'      => true,
				'value_field'	  => 'term_id'
			));

		};
	}

	public function taxonomy_parse_filter( $query ) {
		//modify the query only if it admin and main query.
		if( !(is_admin() AND $query->is_main_query()) ){ 
			return $query;
		}

		$post_type = isset($_GET['post_type']) ? $_GET['post_type'] : '';
		$def = self::def($post_type);

		if(!empty($def['cat_filter'])) {
			$param = $def['cat_filter'][0];
			$tax_query = [];

			$value = isset($_GET[$param]) ? intval($_GET[$param]) : 0;
			if($value!=0) {
				$tax_query[$param] = ['taxonomy' => $post_type.'_cat'];
				if($value>0) {
					$tax_query[$param]['field'] = 'term_id';
					$tax_query[$param]['terms'] = $value;
				} else {
					$tax_query[$param]['operator'] = 'NOT EXISTS';
				}

			}

			if(!empty($tax_query)) {
				$query->set('tax_query', $tax_query);
			}
		}

		return $query;
	}

	/**
	 * Danh sách admin sắp theo thứ tự kéo thả (admin_order).
	 */
	public function order_post($query) {
		if(is_admin() && $query->is_main_query()) {
			$def = self::def($query->get('post_type'));

			if(!empty($def['admin_order'])) {
				$query->set('orderby',[
					'menu_order' => 'ASC',
					'date' => 'DESC',
					'ID' => 'DESC'
				]);
			}
		}
	}

	/**
	 * Cấu hình của post type trong bảng, null nếu không có (hoặc không phải chuỗi, vd ?post_type[]=...).
	 */
	private static function def($post_type) {
		return (is_string($post_type) && isset(Type_Catalog::POST_TYPES[$post_type])) ? Type_Catalog::POST_TYPES[$post_type] : null;
	}

	public function thumbnail_title_field($post) {
		if(self::def($post->post_type)===null) {
			return;
		}

		$slug = $post->post_type;
		wp_nonce_field( $slug.'_thumbnail_title', $slug.'_thumbnail_title_nonce', false );
		$thumbnail_title = get_post_meta( $post->ID, '_thumbnail_title', true );
		$thumbnail_title = ($slug==self::LEGACY_SLUG) ? esc_textarea($thumbnail_title) : esc_attr($thumbnail_title);
		?>
		<p><strong>TIÊU ĐỀ ẢNH THUMBNAIL</strong><textarea name="thumbnail_title" rows="3" class="large-text code" style="width: 100%;"><?=$thumbnail_title?></textarea><br><i>Sẽ hiển thị thay thế khi không có ảnh thumbnail</i></p>
		<?php
	}

	public function save_thumbnail_title($post_id, $post) {
		if(self::def($post->post_type)===null) return;

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		$slug = $post->post_type;

		if ( ! current_user_can( 'edit_'.$slug, $post_id ) ) {
			return;
		}

		if(!isset($_POST['thumbnail_title'])) {
			return;
		}

		if(!self::verify_nonce($slug, $post_id)) {
			return;
		}

		$thumbnail_title = sanitize_textarea_field( wp_unslash( $_POST['thumbnail_title'] ) );
		if($slug!=self::LEGACY_SLUG) {
			// update_post_meta tự unslash: slash lại để lưu đúng chuỗi người dùng nhập (kể cả dấu \)
			$thumbnail_title = wp_slash( $thumbnail_title );
		}
		update_post_meta( $post_id, '_thumbnail_title', $thumbnail_title );
	}

	/**
	 * Có ô nonce riêng thì phải đúng; không có thì chấp nhận nonce lõi của form sửa bài (tab mở từ trước khi có ô nonce riêng).
	 */
	private static function verify_nonce($slug, $post_id) {
		$field = $slug.'_thumbnail_title_nonce';
		if(isset($_POST[$field])) {
			return (bool) wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[$field] ) ), $slug.'_thumbnail_title' );
		}

		return isset($_POST['_wpnonce'])
			&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'update-post_'.$post_id );
	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Admin_Post_Types::instance();
