<?php
namespace HomeViet;

use Google\Client;
use Google\Service\Drive;

class API {

	private static $instance = null;

	private function __construct() {
		add_action( 'rest_api_init', [__CLASS__, 'rest_api_init'] );
	}

	public static function rest_api_init() {
		register_rest_route('theme-api', '/timer_event', [
			'methods' => \WP_REST_Server::CREATABLE,
			'callback' => [__CLASS__, 'send_timer_event'],
			'permission_callback' => '__return_true',
		]);

		register_rest_route('theme-api/v1', '/media/count', [
			'methods' => \WP_REST_Server::CREATABLE,
			'callback' => [__CLASS__, 'media_count'],
			'permission_callback' => 'is_user_logged_in',
		]);

		register_rest_route('theme-api/v1', '/drive/folders/check_empty', [
			'methods' => \WP_REST_Server::CREATABLE,
			'callback' => [__CLASS__, 'drive_folders_check_empty'],
			'permission_callback' => 'is_user_logged_in',
		]);

		register_rest_route('theme-api/v1', '/drive/folder/(?P<folder>[a-zA-Z0-9-_]+)/check_empty', [
			'methods' => 'GET',
			'callback' => [__CLASS__, 'drive_folder_check_empty'],
			'permission_callback' => 'is_user_logged_in',
		]);

		register_rest_route('theme-api/v1', '/users_can/get', [
			'methods' => \WP_REST_Server::CREATABLE,
			'callback' => [__CLASS__, 'users_can_get'],
			'permission_callback' => [__CLASS__, 'can_manage_user_caps'],
		]);

		register_rest_route('theme-api/v1', '/users_can/add', [
			'methods' => \WP_REST_Server::CREATABLE,
			'callback' => [__CLASS__, 'users_can_add'],
			'permission_callback' => [__CLASS__, 'can_manage_user_caps'],
		]);

		register_rest_route('theme-api/v1', '/users_can/remove', [
			'methods' => \WP_REST_Server::CREATABLE,
			'callback' => [__CLASS__, 'users_can_remove'],
			'permission_callback' => [__CLASS__, 'can_manage_user_caps'],
		]);

		register_rest_route('theme-api/v1', '/term/sort', [
			'methods' => \WP_REST_Server::CREATABLE,
			'callback' => [__CLASS__, 'sort_term'],
			'permission_callback' => [__CLASS__, 'is_administrator'],
			'args' => [ // làm sạch tham số
				'tax' => [
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
				],
				'ids' => [
					'required'          => true,
					'validate_callback' => function($param) {
						return is_array($param);
					},
					'sanitize_callback' => 'sanitize_ids',
				]
			]
		]);
	}


	/**
	 * Quyền cho các route users_can/*: chỉ người được sửa thành viên (mặc định: Administrator).
	 * Khớp với điều kiện hiển thị giao diện phân quyền ở Template_Tags::edit_users_can().
	 *
	 * Bản cũ chỉ yêu cầu is_user_logged_in, nên bất kỳ tài khoản "manager" nào cũng có thể
	 * tự gọi API để cấp cho mình capability bất kỳ (kể cả manage_options) => leo thang thành admin.
	 */
	public static function can_manage_user_caps(\WP_REST_Request $request) {
		if (!is_user_logged_in()) {
			return new \WP_Error('rest_forbidden', 'Bạn phải đăng nhập trước.', array('status' => 401));
		}

		if (current_user_can('edit_users')) {
			return true;
		}

		return new \WP_Error('rest_cannot_edit', 'Không có quyền!', array('status' => 403));
	}

	/**
	 * Chỉ cho phép cấp/thu hồi các capability dạng read_xxx / edit_xxx của các content type trong app.
	 * Chặn các capability lõi của WordPress để tránh cấp nhầm (edit_users, edit_plugins...).
	 */
	public static function is_allowed_cap($cap) {
		if (!is_string($cap) || !preg_match('/^(read|edit)_[a-z0-9_]+$/', $cap)) {
			return false;
		}

		$core_caps = [
			'edit_users', 'edit_plugins', 'edit_themes', 'edit_files', 'edit_theme_options',
			'edit_dashboard', 'edit_posts', 'edit_others_posts', 'edit_published_posts', 'edit_private_posts',
			'edit_pages', 'edit_others_pages', 'edit_published_pages', 'edit_private_pages',
			'read_private_posts', 'read_private_pages',
		];

		return !in_array($cap, $core_caps, true);
	}

	/**
	 * Đường dẫn file JSON khóa service account Google.
	 * Khuyến nghị: đặt file NGOÀI thư mục public_html rồi khai báo trong wp-config.php:
	 *   define('HV_GOOGLE_SA_KEY_FILE', '/home/<user>/private/homeviet-sa.json');
	 * Nếu chưa khai báo, dùng đường dẫn cũ trong theme (đã có .htaccess chặn truy cập trực tiếp).
	 */
	public static function google_service_account_file() {
		if (defined('HV_GOOGLE_SA_KEY_FILE') && HV_GOOGLE_SA_KEY_FILE) {
			return HV_GOOGLE_SA_KEY_FILE;
		}
		return THEME_DIR . '/private/homeviet-393309-29bc3ea4c795.json';
	}

	public static function is_administrator(\WP_REST_Request $request) {
		// 1. Kiểm tra đăng nhập trước
		if (!is_user_logged_in()) {
			return new \WP_Error('rest_forbidden', 'Bạn phải đăng nhập trước.', array('status' => 401));
		}

		// 4. Quyền đặc cách: Nếu là Admin thì cho qua luôn
		if (current_user_can('manage_options')) {
			return true;
		}

		// 6. Trả về mã lỗi 403 chuẩn RESTful
		return new \WP_Error('rest_cannot_edit', 'Không có quyền!', array('status' => 403));
	}
	public static function sort_term( \WP_REST_Request $request ) {
		$taxonomy = ($request->has_param('tax'))?$request->get_param('tax'):'';
		$ids = ($request->has_param('ids'))?$request->get_param('ids'):[];

		if(!taxonomy_exists( $taxonomy )) {
			return new \WP_Error(
				'rest_taxonomy_is_not_exists',
				'Không có phân loại cần sắp xếp.',
				array('status' => 404)
			);
		}

		if (empty($ids)) {
			return new \WP_Error(
				'rest_items_is_empty',
				'Không có danh sách cần sắp xếp.',
				array('status' => 404)
			);
		}

		foreach ($ids as $index => $id) {
			if(defined('CUSTOMTAXORDER_VER')) {
				require_once WP_PLUGIN_DIR . '/custom-taxonomy-order-ne/admin-customtaxorder.php';
				customtaxorder_set_db_term_order($id, $index, $taxonomy);
			}
		}

		// 4. Trả về kết quả thành công chuẩn RESTful JSON
		return new \WP_REST_Response(
			[
				'success' => true,
				'message' => 'Kết quả đã sẵn sàng',
				'data'    => [
					'tax' => $taxonomy,
					'ids' => $ids
				],
			],
			200
		);
	}

	public static function users_can_remove( \WP_REST_Request $request ) {
		$response = false;

		$id = absint($request->get_param('id'));
		$cap = $request->get_param('cap');

		if (!self::is_allowed_cap($cap)) {
			return new \WP_Error('rest_invalid_cap', 'Quyền không hợp lệ.', array('status' => 400));
		}

		$user = get_user_by('id', $id);

		if($user) {
			$user->remove_cap($cap);
			if(preg_match('/^edit_/', $cap)) {
				$content_type = str_replace('edit_', '',$cap);
				$user->remove_cap( 'publish_'.$content_type );
				$user->remove_cap( 'delete_'.$content_type );
				$user->remove_cap( 'delete_published_'.$content_type );
				$user->remove_cap( 'edit_published_'.$content_type );
				$user->remove_cap( 'edit_others_'.$content_type );
				$user->remove_cap( 'upload_files' );
			}
			$response = true;
		}

		return new \WP_REST_Response($response, 200);
	}

	public static function users_can_add( \WP_REST_Request $request ) {
		$select_users = $request->get_param('select_users');
		$select_cap = $request->get_param('select_cap');
		$response = ['items'=>[]];

		if (!self::is_allowed_cap($select_cap)) {
			return new \WP_Error('rest_invalid_cap', 'Quyền không hợp lệ.', array('status' => 400));
		}

		$select_users = array_map('strval', (array) $select_users);
		
		if($select_users && $select_cap) {
			if(in_array('-1', $select_users)) {
				$users = get_users(['role'=>'manager']);
				if($users) {
					foreach ($users as $key => $user) {
						if($user->has_cap($select_cap)) {
							$user->remove_cap($select_cap);
							if(preg_match('/^edit_/', $select_cap)) {
								$content_type = str_replace('edit_', '',$select_cap);
								$user->remove_cap( 'publish_'.$content_type );
								$user->remove_cap( 'delete_'.$content_type );
								$user->remove_cap( 'delete_published_'.$content_type );
								$user->remove_cap( 'edit_published_'.$content_type );
								$user->remove_cap( 'edit_others_'.$content_type );
								$user->remove_cap( 'upload_files' );
							}
						}
					}
				}
			} else if(in_array('0', $select_users)) {
				$users = get_users(['role'=>'manager']);
				if($users) {
					foreach ($users as $key => $user) {
						if(!$user->has_cap($select_cap)) {
							$user->add_cap($select_cap);
							if(preg_match('/^edit_/', $select_cap)) {
								$content_type = str_replace('edit_', '',$select_cap);
								$user->add_cap( 'publish_'.$content_type );
								$user->add_cap( 'delete_'.$content_type );
								$user->add_cap( 'delete_published_'.$content_type );
								$user->add_cap( 'edit_published_'.$content_type );
								$user->add_cap( 'edit_others_'.$content_type );
								$user->add_cap( 'upload_files' );
							}
							$response['items'][] = [
								'id' => $user->id,
								'name' => $user->display_name,
								'display_name' => $user->display_name.((preg_match('/^read_/', $select_cap))?' (Chỉ xem)':((preg_match('/^edit_/', $select_cap))?' (Chỉnh sửa)':'')),
								'cap' => $select_cap
							];
						}
					}
				}
			} else {
				foreach ($select_users as $user_id) {
					$user = get_user_by( 'id', absint($user_id) );
					if (!$user) continue;
					$user->add_cap($select_cap);
					if(preg_match('/^edit_/', $select_cap)) {
						$content_type = str_replace('edit_', '',$select_cap);
						$user->add_cap( 'publish_'.$content_type );
						$user->add_cap( 'delete_'.$content_type );
						$user->add_cap( 'delete_published_'.$content_type );
						$user->add_cap( 'edit_published_'.$content_type );
						$user->add_cap( 'edit_others_'.$content_type );
						$user->add_cap( 'upload_files' );
					}
					$response['items'][] = [
						'id' => $user->id,
						'name' => $user->display_name,
						'display_name' => $user->display_name.((preg_match('/^read_/', $select_cap))?' (Chỉ xem)':((preg_match('/^edit_/', $select_cap))?' (Chỉnh sửa)':'')),
						'cap' => $select_cap
					];
				}
			}
		}

		return new \WP_REST_Response($response, 200);
	}

	public static function users_can_get( \WP_REST_Request $request ) {
		$users = $request->get_param('users');

		$users = !empty($users) ? array_map('absint', (array) $users) : [];
		
		$response = [
			'users' => $users,
			'items'=>[]
		];

		$manager = get_users(['role'=>'contributor']);
		if($manager) {
			foreach ($manager as $key => $value) {
				if(!in_array($value->id, $users)) {
					$item = [
						'id' => $value->id,
						'text' => $value->display_name
					];
					$response['items'][] = $item;
				}
			}
		}

		return new \WP_REST_Response($response, 200);
	}

	public static function drive_folder_check_empty( \WP_REST_Request $request ) {
		$folder = $request->get_param('folder');

		$response = ['isEmpty'=>null];

		if($folder!='') {
			$response['isEmpty'] = self::drive_folder_is_empty($folder);
		}

		return new \WP_REST_Response($response, 200);
	}

	public static function drive_folders_check_empty( \WP_REST_Request $request ) {
		$folders = $request->get_param('folders');

		$response = ['data'=>[]];

		if(!empty($folders)) {
			$response['data'] = self::drive_check_multiple_folders($folders);
		}

		return new \WP_REST_Response($response, 200);
	}

	public static function drive_folder_is_empty($folder_id) {
		if (empty($folder_id)) {
			throw new \InvalidArgumentException('Folder ID is empty');
		}

		static $service = null;

		// Tạo service 1 lần (rất quan trọng)
		if ($service === null) {

			$client = new Client();
			$client->setAuthConfig(self::google_service_account_file());
			$client->addScope(Drive::DRIVE_READONLY);

			$service = new Drive($client);
		}

		try {
			$response = $service->files->listFiles([
				'q' => sprintf(
					"'%s' in parents and trashed = false",
					$folder_id
				),
				'pageSize' => 1,
				'fields'   => 'files(id)',
			]);

			// Có file → không trống
			if (count($response->getFiles()) > 0) {
				return false;
			}

			return true;

		} catch (\Throwable $e) {

			error_log('[Drive API] ' . $e->getMessage());

			throw $e;
		}
	}

	public static function drive_folder_is_empty_cached($folder_id) {
		$key = md5($folder_id);
		$cache_key = 'drive_folder_empty_' . $key;
		$error_key = 'drive_error_' . $key;

		if (get_transient($error_key)) {
			return null;
		}

		// 1. Lấy cache
		// Lưu 1/0 thay vì true/false: get_transient trả false khi không có cache nên không phân biệt được "không rỗng"
		$cached = get_transient($cache_key);
		if ($cached !== false) {
			return (bool) $cached;
		}

		try {
			// 2. Gọi Google API (hàm gốc)
			$is_empty = self::drive_folder_is_empty($folder_id);
		} catch (\Throwable $e) {
			set_transient($error_key, true, 30); // lỗi: chặn gọi lại 30 giây
			return null;
		}

		// 3. Lưu cache: không rỗng 10 phút; rỗng chỉ 2 phút để thư mục vừa thêm file sớm hiện đúng
		set_transient($cache_key, $is_empty ? 1 : 0, $is_empty ? 2 * MINUTE_IN_SECONDS : 10 * MINUTE_IN_SECONDS);

		return $is_empty;
	}

	public static function drive_check_multiple_folders($folder_ids) {
		$result = [];

		foreach ((array) $folder_ids as $id) {
			// Folder ID của Google Drive chỉ gồm chữ, số, "-" và "_".
			// Chặn ký tự lạ để không chèn được vào câu truy vấn 'q' của Drive API.
			if (!is_string($id) || !preg_match('/^[a-zA-Z0-9_-]+$/', $id)) {
				continue;
			}
			$result[] = [
				'folder' => $id,
				'isEmpty' => (self::drive_folder_is_empty_cached($id))?true:false
			];	
		}

		return $result;
	}

	public static function get_site_app() {
		$site_app = [
			'album68.com' => [
				'url' => untrailingslashit(fw_get_db_settings_option('album68_appurl')),
				'name' => fw_get_db_settings_option('album68_appname'),
				'pass' => fw_get_db_settings_option('album68_apppass'),
			],
			'album86.com' => [
				'url' => untrailingslashit(fw_get_db_settings_option('album86_appurl')),
				'name' => fw_get_db_settings_option('album86_appname'),
				'pass' => fw_get_db_settings_option('album86_apppass'),
			],
			'album686.com' => [
				'url' => untrailingslashit(fw_get_db_settings_option('album686_appurl')),
				'name' => fw_get_db_settings_option('album686_appname'),
				'pass' => fw_get_db_settings_option('album686_apppass'),
			],
			'album.dev' => [
				'url' => untrailingslashit(fw_get_db_settings_option('album_appurl')),
				'name' => fw_get_db_settings_option('album_appname'),
				'pass' => fw_get_db_settings_option('album_apppass'),
			],
		];

		return $site_app;
	}


	public static function media_count( \WP_REST_Request $request ) {
		$slugs = $request->get_param('slugs');
		$hosts = $request->get_param('hosts');

		$site_app = self::get_site_app();

		$response = ['data'=>[]];

		// debug_log($slugs);
		// debug_log($hosts);

		$items = [];

		if(!empty($slugs) && is_array($slugs) && is_array($hosts)) {
			foreach ($slugs as $key => $value) {
				// Bỏ qua phần tử không có host tương ứng hoặc host không nằm trong cấu hình site album
				if( !isset($hosts[$key]) || !is_string($hosts[$key]) || !isset($site_app[$hosts[$key]]) ) {
					continue;
				}
				$items[$hosts[$key]][] = $value;
			}
			$datas = [];

			foreach ($items as $host => $slugs) {

				if( $site_app[$host]['name'] && $site_app[$host]['pass'] ) {

					// Cache 5 phút theo host + danh sách slug; lỗi thì không cache
					$cache_key = 'media_count_' . md5( $host . '|' . wp_json_encode( $slugs ) );
					$cached = get_transient($cache_key);
					if ( false !== $cached ) {
						$datas[$host] = $cached;
						continue;
					}

					$auth = base64_encode($site_app[$host]['name'].":".$site_app[$host]['pass']);

					$res = wp_remote_post(
						$site_app[$host]['url'].'/folders/count',
						[
							'headers' => [
								'Authorization' => 'Basic ' . $auth,
								'Content-Type'  => 'application/json',
							],
							'body' => wp_json_encode([
								'slugs' => $slugs
							]),
							'timeout' => 8,
						]
					);

					$data = json_decode(wp_remote_retrieve_body($res), true);
					if ( !is_wp_error($res) && 200 === (int) wp_remote_retrieve_response_code($res) && isset($data['data']) ) {
						$datas[$host] = $data['data'];
						set_transient($cache_key, $data['data'], 5 * MINUTE_IN_SECONDS);
					} else {
						$datas[$host] = [];
					}
				}
			}

			$response['data'] = $datas;

		}

		return new \WP_REST_Response($response, 200);
	}

	public static function send_timer_event($request) {
		$data = json_decode($request->get_body(), true);

		$event = (is_array($data) && isset($data['event'])) ? sanitize_text_field($data['event']) : '';
		$response = apply_filters( 'track_timer', ['event' => $event, 'fb_pxl_code'=>''] );

		return new \WP_REST_Response($response, 200);
	}
	
	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}
API::instance();