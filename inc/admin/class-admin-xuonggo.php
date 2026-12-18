<?php
namespace HomeViet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Màn hình admin post type "xuonggo" (Xưởng gỗ), chép từ Admin_Pprogresss.
 * Khác bản cũ: ô "Tiêu đề ảnh thumbnail" có nonce; khách hàng dùng chung taxonomy ppcustomer nên ẩn box chọn khách.
 */
class Admin_Xuonggo {

	private static $instance = null;

	private function __construct() {

		if(is_admin()) {
			add_action( 'admin_enqueue_scripts', [$this, 'enqueue_scripts'] );

			add_action( 'add_meta_boxes', [$this, 'switch_boxes'] );

			add_action( 'admin_menu', [$this, 'remove_customer_submenu'], 999 );

			add_filter( 'disable_months_dropdown', [$this, 'disable_months_dropdown'], 10, 2 );

			add_action( 'edit_form_before_permalink', [$this, 'thumbnail_title_field'] );

			if(unyson_exists()) {
				add_action( 'fw_save_post_options', [$this, 'save_xuonggo_15'], 15, 2 );
			} else {
				add_action( 'save_post_xuonggo', [$this, 'save_xuonggo_15'], 15, 2 );
			}
		}

	}

	public function save_xuonggo_15($post_id, $post) {
		if ($post->post_type!='xuonggo') return;

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		// nonce của ô "Tiêu đề ảnh thumbnail" (thumbnail_title_field)
		if ( ! isset( $_POST['xuonggo_thumbnail_title_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['xuonggo_thumbnail_title_nonce'] ) ), 'xuonggo_thumbnail_title' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_xuonggo', $post_id ) ) {
			return;
		}

		if(isset($_POST['thumbnail_title'])) {
			$thumbnail_title = sanitize_textarea_field( wp_unslash( $_POST['thumbnail_title'] ) );
			update_post_meta( $post_id, '_thumbnail_title', $thumbnail_title );
		}

	}


	public function thumbnail_title_field($post) {
		if($post->post_type=='xuonggo') {
			wp_nonce_field( 'xuonggo_thumbnail_title', 'xuonggo_thumbnail_title_nonce' );
			$thumbnail_title = get_post_meta( $post->ID, '_thumbnail_title', true );
			?>
			<p><strong>TIÊU ĐỀ ẢNH THUMBNAIL</strong><textarea name="thumbnail_title" rows="3" class="large-text code" style="width: 100%;"><?=esc_textarea($thumbnail_title)?></textarea><br><i>Sẽ hiển thị thay thế khi không có ảnh thumbnail</i></p>
			<?php
		}
	}

	public function disable_months_dropdown($disabled, $post_type) {
		if($post_type=='xuonggo') {
			$disabled = true;
		}
		return $disabled;
	}


	public function switch_boxes() {

		remove_meta_box(
			'slugdiv',
			'xuonggo',
			'normal'
		);

		remove_meta_box(
			'pageparentdiv',
			'xuonggo',
			'side'
		);

		// khách hàng (ppcustomer) chỉ dùng làm ngữ cảnh trên trang, không gắn term vào bài
		remove_meta_box(
			'tagsdiv-ppcustomer',
			'xuonggo',
			'side'
		);

	}

	/**
	 * ppcustomer gắn vào cả xuonggo nên WordPress tự thêm mục "Khách hàng đồ gỗ" dưới menu Xưởng gỗ
	 * (cần edit_pprogresss); bỏ đi để người chỉ có quyền Thi công đồ gỗ không thấy menu Xưởng gỗ.
	 */
	public function remove_customer_submenu() {
		remove_submenu_page( 'edit.php?post_type=xuonggo', 'edit-tags.php?taxonomy=ppcustomer&amp;post_type=xuonggo' );
	}

	public function enqueue_scripts($hook) {
		global $post_type;
		if(($hook=='post.php' || $hook=='post-new.php' || $hook=='edit.php') && $post_type=='xuonggo') {
			wp_enqueue_style( 'xuonggo', THEME_URI.'/assets/css/admin-xuonggo.css', [], '' );
		}
	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Admin_Xuonggo::instance();
