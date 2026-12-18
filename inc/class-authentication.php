<?php
namespace HomeViet;

class Authentication {

	private static $instance = null;

	private function __construct() {
		/**
		 * HỆ THỐNG BẢO MẬT NỘI BỘ (INTERNAL TOOL SECURITY)
		 * 1. Bắt buộc đăng nhập để xem nội dung.
		 * 2. Mở cổng cho REST API (Application Passwords).
		 * 3. Cho phép WP-Cron và AJAX hoạt động ngầm.
		 * 4. Chống Index từ Bot tìm kiếm.
		 * 5. Chuyển hướng trang Login về Home nếu đã đăng nhập.
		 */

		add_action( 'wp_loaded', [$this, 'secure_internal_system'], 10 );

		add_action( 'do_feed', [$this, 'disable_feed'], 1 );
		add_action( 'do_feed_rdf', [$this, 'disable_feed'], 1 );
		add_action( 'do_feed_rss', [$this, 'disable_feed'], 1 );
		add_action( 'do_feed_rss2', [$this, 'disable_feed'], 1 );
		add_action( 'do_feed_atom', [$this, 'disable_feed'], 1 );

		//add_filter( 'the_password_form', [$this, 'the_password_form'], 10, 2 );

		//add_filter( 'nonce_life', [$this, 'nonce_life'] );
	}

	
	public function disable_feed() {
		wp_die(__('No feed available, please visit the <a href="'. esc_url( home_url( '/' ) ) .'">homepage</a>!'));
	}

	public function secure_internal_system() {
		global $pagenow;

		// --- LOẠI TRỪ CÁC TRƯỜNG HỢP HỆ THỐNG ---

		// Bỏ qua nếu là WP-Cron hoặc AJAX
		if ((defined('DOING_CRON') && DOING_CRON) || (defined('DOING_AJAX') && DOING_AJAX)) {
			return;
		}

		// NGOẠI LỆ CHO LOOPBACK REQUEST (Wordfence, Site Health, trình sửa file của WP)
		// Request do chính server tự gọi tới mình có REMOTE_ADDR === SERVER_ADDR. Bản cũ cho qua MỌI request như vậy,
		// nên khi server chạy sau proxy/trùng IP thì cả site bị mở không cần đăng nhập. Nay chỉ cho qua đúng 2 trường hợp:
		//  - wp-cron.php (spawn cron bằng loopback; DOING_CRON thường đã được loại trừ ở trên);
		//  - loopback "scrape" của trình sửa file plugin/theme: WP gửi kèm wp_scrape_key + wp_scrape_nonce để kiểm tra lỗi.
		// Admin-ajax (DOING_AJAX) và REST (is_rest_request bên dưới) đã được cho qua riêng, Site Health loopback dùng các đường này.
		// Hệ quả: khi dev local, trình duyệt (127.0.0.1 -> 127.0.0.1) cũng phải đăng nhập như thường.
		if (isset($_SERVER['REMOTE_ADDR']) && isset($_SERVER['SERVER_ADDR']) && $_SERVER['REMOTE_ADDR'] === $_SERVER['SERVER_ADDR']) {
			$is_scrape = isset($_GET['wp_scrape_key']) && isset($_GET['wp_scrape_nonce']);
			if ($pagenow === 'wp-cron.php' || $is_scrape) {
				return;
			}
		}

		// NHẬN DIỆN REST API SỚM (Trước khi REST_REQUEST được định nghĩa)
		if ( $this->is_rest_request() ) {
			return; // Cho phép đi tiếp để WP tự xử lý Auth qua Application Passwords
		}

		// --- CHỐNG BOT VÀ BẢO MẬT DỮ LIỆU ---

		// Gắn tag chặn Bot ngay khi chưa đăng nhập và Cache
		if (!is_admin()) {
			header('X-Robots-Tag: noindex, nofollow, noarchive');
			header('Cache-Control: no-cache, must-revalidate, max-age=0');
		}

		// --- XỬ LÝ CHUYỂN HƯỚNG ---

		// Trường hợp 1: Đã đăng nhập nhưng cố truy cập wp-login.php
		if (is_user_logged_in() && $pagenow === 'wp-login.php') {
			$action = isset($_GET['action']) ? $_GET['action'] : '';
			$allowed_actions = array('logout', 'lostpassword', 'rp', 'resetpass');

			if (!in_array($action, $allowed_actions)) {
				wp_redirect(home_url());
				exit;
			}
			return; // Cho phép thực hiện các action như logout
		}

		// Trường hợp 2: Chưa đăng nhập
		if (!is_user_logged_in()) {
			
			// Cho phép truy cập trang login/register
			if (in_array($pagenow, array('wp-login.php', 'wp-register.php'))) {
				return;
			}

			// Cho phép các trang trong Admin (WordPress sẽ tự xử lý đẩy về login)
			if (is_admin()) {
				return;
			}

			// Các trường hợp còn lại (Frontend): Đẩy về login
			auth_redirect();
			exit;
		}
	}

	/**
	 * Nhận diện request REST API một cách an toàn.
	 *
	 * Bản cũ dùng strpos($_SERVER['REQUEST_URI'], '/wp-json/') nên chỉ cần thêm
	 * "?x=/wp-json/" vào cuối BẤT KỲ URL frontend nào là bỏ qua được bắt buộc đăng nhập
	 * (REQUEST_URI chứa cả query string). Ở đây chỉ so khớp PHẦN PATH, và path phải
	 * BẮT ĐẦU bằng "<thư mục cài WP>/wp-json/".
	 *
	 * Trường hợp ?rest_route=... (permalink kiểu plain) cũng được cho qua: WordPress
	 * sẽ chuyển thẳng sang REST server ở hook parse_request rồi exit, không render template,
	 * nên quyền truy cập do permission_callback của từng route quyết định.
	 */
	private function is_rest_request() {
		if ( isset( $_GET['rest_route'] ) ) {
			return true;
		}

		$request_path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH );
		$home_path    = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ); // "/" hoặc "/subdir/"
		$rest_base    = trailingslashit( $home_path ) . trim( rest_get_url_prefix(), '/' ) . '/';

		return strpos( $request_path, $rest_base ) === 0;
	}

	public function nonce_life() {
		return 2 * DAY_IN_SECONDS;
	}

	public function the_password_form($output, $post) {
		
		ob_start();
		?>
		<form action="<?=home_url( 'wp-login.php?action=postpass' )?>" class="post-password-form text-center py-4 px-3" method="post">
			<div class="d-inline-block">
				<div class="my-3">Nội dung này được bảo mật. Hãy nhập mật khẩu để xem tiếp:</div>
				<div class="input-group mb-3">
				  <input name="post_password" type="password" class="form-control" spellcheck="false">
				  <button class="btn btn-primary" type="submit">Nhập</button>
				</div>
				<?php if(!is_user_logged_in()) { ?>
				<p>Hoặc - <a href="<?php echo esc_url(wp_login_url( fw_current_url() )); ?>">Đăng nhập quản lý</a></p>
				<?php } ?>
			</div>
		</form>
		<?php
		$output = ob_get_clean();
		return $output;
	}


	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}

}
Authentication::instance();