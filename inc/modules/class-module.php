<?php
namespace HomeViet\Modules;

/**
 * Lớp cơ sở cho MỌI module nghiệp vụ (Công việc, Hợp đồng, Cường...).
 *
 * Design pattern: TEMPLATE METHOD.
 * Lớp này giữ "khung" chung mà trước đây bị chép lại trong từng shortcode Unyson:
 *  - đăng ký REST route dưới theme-api/v1/<slug>/...  (register_routes)
 *  - kiểm tra quyền read_<x>s / edit_<x>s              (can_read, can_edit, check_permission)
 *  - dựng cả trang: header, phân quyền, ghi chú, nội dung (render_page)
 *  - nạp CSS/JS chỉ ở trang cần dùng                    (maybe_enqueue_assets)
 * Lớp con (theo "kiểu" module, vd Card_Module) chỉ cần cài đặt các bước khác nhau:
 * render() vẽ nội dung module, register_routes() khai báo API, enqueue_assets() nạp asset.
 *
 * Mỗi module có 1 "slug" trùng với: post type, tên shortcode cũ, tên page template (<slug>.php).
 */
abstract class Module {

	/** @var string slug, vd 'cuong' */
	protected $slug;

	/** @var array cấu hình module (xem defaults()) */
	protected $args;

	/** @var bool module đã được vẽ trong request này chưa (để in modal ở footer đúng 1 lần) */
	protected $rendered = false;

	public function __construct( $slug, array $args = [] ) {
		$this->slug = sanitize_key( $slug );
		$this->args = array_merge( $this->defaults(), $args );
	}

	/**
	 * Cấu hình mặc định. Lớp con có thể bổ sung khóa riêng.
	 */
	protected function defaults() {
		$plural = $this->slug . 's'; // quy ước capability_type đang dùng: ['cuong','cuongs']
		return [
			'title'         => $this->slug,               // tên hiển thị của page template
			'post_type'     => $this->slug,
			'taxonomy'      => $this->slug . '_cat',
			'cap_read'      => 'read_' . $plural,
			'cap_edit'      => 'edit_' . $plural,
			// Tên page template "ảo" (Registry khai báo, không có file thật). Giữ tên file cũ để các trang hiện có vẫn khớp.
			'template_file' => $this->slug . '.php',
			// Tên biến toàn cục chứa mục con đang xem (vd 'current_client' = chủ đầu tư), hiện trên tiêu đề trang.
			'sub_term_global' => '',
			// Thứ tự ô phân quyền ở đầu trang: false = Chỉnh sửa trước, true = Chỉ xem trước (giữ như template cũ).
			'caps_read_first' => false,
			// Tham số truyền cho render() khi dựng trang (thay cho tùy chọn shortcode page builder trước đây, vd 'per').
			'page_atts'     => [],
		];
	}

	/* ------------------------------------------------------------------ *
	 * Getter
	 * ------------------------------------------------------------------ */

	public function slug()          { return $this->slug; }
	public function arg( $key, $default = null ) { return array_key_exists( $key, $this->args ) ? $this->args[ $key ] : $default; }
	public function title()         { return $this->args['title']; }
	public function post_type()     { return $this->args['post_type']; }
	public function taxonomy()      { return $this->args['taxonomy']; }
	public function cap_read()      { return $this->args['cap_read']; }
	public function cap_edit()      { return $this->args['cap_edit']; }
	public function template_file() { return $this->args['template_file']; }

	public function can_read() {
		return current_user_can( $this->cap_read() ) || current_user_can( $this->cap_edit() );
	}

	public function can_edit() {
		return current_user_can( $this->cap_edit() );
	}

	/* ------------------------------------------------------------------ *
	 * Vòng đời
	 * ------------------------------------------------------------------ */

	/**
	 * Gắn hook. Được Registry gọi 1 lần cho mỗi module khi theme khởi tạo.
	 */
	public function boot() {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
		// Priority 10: xếp trước CSS của theme (class-assets, priority 50) giống thứ tự Unyson nạp static.php trước đây,
		// để main.css/bootstrap vẫn đè được CSS module như cũ. Phụ thuộc đăng ký sau (jquery-ui-theme) vẫn được WP giải quyết khi in.
		add_action( 'wp_enqueue_scripts', [ $this, 'maybe_enqueue_assets' ], 10 );
		add_action( 'wp_footer', [ $this, 'maybe_print_footer' ] );
	}

	/**
	 * Vẽ nội dung chính của module (thay cho views/view.php của shortcode Unyson cũ).
	 *
	 * @param array $atts tham số (vd 'per' số phần tử mỗi lần tải)
	 * @return string HTML
	 */
	abstract public function render( array $atts = [] );

	/**
	 * Khai báo REST route của module. Hook: rest_api_init.
	 */
	abstract public function register_routes();

	/**
	 * Nạp CSS/JS riêng của module. Chỉ được gọi khi trang hiện tại cần module.
	 */
	abstract protected function enqueue_assets();

	/**
	 * In HTML cần đặt ở cuối trang (modal sửa nhanh...). Mặc định không in gì.
	 */
	protected function footer_html() {
		return '';
	}

	/**
	 * Hook wp_enqueue_scripts: chỉ nạp asset ở trang dùng module.
	 * Trang dùng module = trang gán page template của module, HOẶC nội dung chứa shortcode [slug].
	 */
	public function maybe_enqueue_assets() {
		if ( $this->is_needed_on_current_page() ) {
			$this->enqueue_assets();
		}
	}

	/**
	 * Hook wp_footer: in modal... chỉ khi module thực sự được vẽ trên trang.
	 * (Bản cũ: MỖI shortcode in modal của mình ở MỌI trang => hàng chục modal thừa trên mỗi trang.)
	 */
	public function maybe_print_footer() {
		if ( $this->rendered ) {
			echo $this->footer_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML do module tự dựng và đã escape
		}
	}

	public function is_needed_on_current_page() {
		if ( ! is_page() ) {
			return false;
		}
		return is_page_template( $this->template_file() );
	}

	/* ------------------------------------------------------------------ *
	 * Trang (page template ảo <slug>.php, xem Registry::template_include)
	 * ------------------------------------------------------------------ */

	/**
	 * Dựng toàn bộ trang của module (giữ trình tự của các file template cũ ở thư mục gốc theme):
	 * header -> phân quyền người dùng -> ghi chú quyền -> (có quyền ? tiêu đề + module : thông báo) -> footer.
	 * Nội dung soạn trong trang (post_content, page builder) không còn dùng: trang chỉ cần chọn template.
	 */
	public function render_page() {
		get_header();

		$caps = [
			$this->cap_edit() => 'Chỉnh sửa',
			$this->cap_read() => 'Chỉ xem',
		];
		if ( $this->arg( 'caps_read_first' ) ) {
			$caps = array_reverse( $caps, true );
		}
		\HomeViet\Template_Tags::edit_users_can( $caps );

		\HomeViet\Template_Tags::permission_note();

		if ( $this->can_read() ) {
			$global   = $this->arg( 'sub_term_global' );
			$sub_term = ( $global && isset( $GLOBALS[ $global ] ) ) ? $GLOBALS[ $global ] : null;

			while ( have_posts() ) {
				the_post();
				\HomeViet\Template_Tags::manage_page_content( $sub_term, function () {
					// Filter hv_module_render: bổ sung chung cho mọi module (vd nút link tùy ý, xem class-custom-links.php)
					echo apply_filters( 'hv_module_render', $this->render( $this->page_atts() ), $this ); // phpcs:ignore WordPress.Security.EscapeOutput
				} );
			}
		} else {
			\HomeViet\Template_Tags::require_capability_message();
		}

		get_footer();
	}

	/**
	 * Tham số truyền cho render() khi dựng trang: cấu hình 'page_atts', có thể chỉnh qua filter.
	 */
	protected function page_atts() {
		return apply_filters( 'hv_module_page_atts', (array) $this->arg( 'page_atts', [] ), $this );
	}

	/* ------------------------------------------------------------------ *
	 * REST helper dùng chung
	 * ------------------------------------------------------------------ */

	/**
	 * Đăng ký 1 route dưới theme-api/v1/<slug>/<path>, quyền mặc định = check_permission.
	 */
	protected function route( $path, $methods, $callback, array $args = [], $permission = null ) {
		register_rest_route( 'theme-api/v1', '/' . $this->slug . '/' . ltrim( $path, '/' ), [
			'methods'             => $methods,
			'callback'            => $callback,
			'permission_callback' => $permission ? $permission : [ $this, 'check_permission' ],
			'args'                => $args,
		] );
	}

	/**
	 * Quyền gọi API sửa của module: admin (manage_options) hoặc có cap edit_<x>s.
	 */
	public function check_permission( \WP_REST_Request $request ) {
		if ( ! is_user_logged_in() ) {
			return new \WP_Error( 'rest_forbidden', 'Bạn phải đăng nhập trước.', [ 'status' => 401 ] );
		}

		if ( current_user_can( 'manage_options' ) || $this->can_edit() ) {
			return true;
		}

		return new \WP_Error( 'rest_cannot_edit', 'Không có quyền!', [ 'status' => 403 ] );
	}

	/** Tham số REST dạng số nguyên dương bắt buộc. */
	protected function arg_id() {
		return [
			'required'          => true,
			'validate_callback' => function ( $param ) { return is_numeric( $param ); },
			'sanitize_callback' => 'absint',
		];
	}

	/** Tham số REST dạng mảng ID. */
	protected function arg_ids() {
		return [
			'required'          => true,
			'validate_callback' => function ( $param ) { return is_array( $param ); },
			'sanitize_callback' => function ( $ids ) { return array_map( 'absint', (array) $ids ); },
		];
	}

	/** Tham số REST 'direction' của route arrange-item: start (lên đầu) | end (xuống cuối). */
	protected function arg_direction() {
		return [
			'required'          => true,
			'validate_callback' => function ( $param ) { return in_array( $param, [ 'start', 'end' ] ); }, // phpcs:ignore WordPress.PHP.StrictInArray -- giữ như bản cũ
			'sanitize_callback' => 'sanitize_key',
		];
	}

	/**
	 * Lưu menu_order theo thứ tự ids (kéo-thả, đẩy lên đầu/xuống cuối).
	 * Chỉ cập nhật bài thuộc đúng post type của module, người dùng được sửa, và chỉ khi menu_order thực sự đổi.
	 * Ghi thẳng cột menu_order thay vì wp_update_post() để không chạy cả chuỗi hook save_post / revision cho từng phần tử
	 * (hook lưu của theme đều cần $_POST nên không ảnh hưởng khi sắp xếp qua REST).
	 */
	protected function save_order( array $ids ) {
		global $wpdb;
		foreach ( array_values( $ids ) as $order => $post_id ) {
			$post_id = absint( $post_id );
			if ( ! $post_id || get_post_type( $post_id ) !== $this->post_type() || ! current_user_can( 'edit_post', $post_id ) ) {
				continue;
			}
			if ( (int) get_post_field( 'menu_order', $post_id ) === $order ) {
				continue;
			}
			$wpdb->update( $wpdb->posts, [ 'menu_order' => $order ], [ 'ID' => $post_id ], [ '%d' ], [ '%d' ] );
			clean_post_cache( $post_id );
		}
	}

	/** Bài viết hợp lệ của module hoặc WP_Error 404 (thông báo giữ như bản cũ). */
	protected function get_item_or_error( $id ) {
		$post = get_post( absint( $id ) );
		if ( ! $post || $post->post_type !== $this->post_type() ) {
			return new \WP_Error(
				'rest_' . $this->slug . '_not_found',
				'Phần tử không tồn tại hoặc đã bị xóa trước đó.',
				[ 'status' => 404 ]
			);
		}
		return $post;
	}

	/** Lỗi REST (WP_Error) với mã HTTP, vd $this->error( 'rest_x_not_found', 'Không tìm thấy', 404 ). */
	protected function error( $code, $message, $status = 400 ) {
		return new \WP_Error( $code, $message, [ 'status' => (int) $status ] );
	}

	/** Phản hồi thành công theo đúng định dạng JS đang dùng. */
	protected function ok( $data = [], $message = 'Kết quả đã sẵn sàng' ) {
		return new \WP_REST_Response( [
			'success' => true,
			'message' => $message,
			'data'    => $data,
		], 200 );
	}
}
