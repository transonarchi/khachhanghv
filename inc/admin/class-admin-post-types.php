<?php
namespace HomeViet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ô "Tiêu đề ảnh thumbnail" (post meta `_thumbnail_title`) chung của các post type khai báo trong Type_Catalog::POST_TYPES.
 * Phần còn lại của màn hình admin từng post type nằm ở inc/admin/class-admin-<slug>.php.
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

	private static $instance = null;

	private function __construct() {

		if(is_admin()) {

			add_action( 'edit_form_before_permalink', [$this, 'thumbnail_title_field'] );

			if(unyson_exists()) {
				add_action( 'fw_save_post_options', [$this, 'save_thumbnail_title'], 15, 2 );
			} else {
				add_action( 'save_post', [$this, 'save_thumbnail_title'], 15, 2 );
			}

		}

	}

	public function thumbnail_title_field($post) {
		if(!in_array($post->post_type, Type_Catalog::POST_TYPES, true)) {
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
		if(!in_array($post->post_type, Type_Catalog::POST_TYPES, true)) return;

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
