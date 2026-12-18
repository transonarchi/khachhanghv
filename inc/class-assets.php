<?php
namespace HomeViet;

class Assets {

	private static $instance = null;

	private function __construct() {
		//add_filter( 'tiny_mce_before_init', [$this, 'tiny_mce_before_init'] );
		//add_filter( 'after_setup_theme', [$this, 'editor_style'] );

		//add_action('wp_enqueue_scripts', [$this, 'enqueue_editor'], 10);
		add_action('wp_enqueue_scripts', [$this, 'enqueue_styles'], 50);
		add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts'], 50);

	}

	public function enqueue_editor() {
		wp_enqueue_editor();
		//wp_enqueue_media();
	}

	/**
	 * Trang hiện tại có cần wp.media + wp.editor không?
	 * Chỉ khi là trang module (page template của module) VÀ người dùng được sửa module đó (cap_edit) hoặc là quản trị.
	 * Các chỗ dùng: form sửa nhanh (REST edit-form trả HTML, JS dựng TinyMCE), hv-applied.js, card.js, modal ghi chú quyền.
	 * Trang không phải module (front-page, single, tìm kiếm...) không có chỗ nào dùng wp.media/wp.editor.
	 */
	public static function needs_editor_media() {
		// Chỉ gọi từ wp_enqueue_scripts trở về sau (cần main query); kết quả được nhớ suốt request.
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}
		$cache = false;
		if ( is_user_logged_in() && is_page() ) {
			foreach ( Modules\Registry::instance()->all() as $module ) {
				if ( $module->is_needed_on_current_page() && ( current_user_can( 'manage_options' ) || $module->can_edit() ) ) {
					$cache = true;
					break;
				}
			}
		}
		return $cache;
	}

	public function editor_style() {
    	$font_url = str_replace( ',', '%2C', '//fonts.googleapis.com/css2?family=Arizonia&family=Fahkwang:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Great+Vibes&family=Inter:wght@400;500;600;700&family=Marmelad&family=Mea+Culpa&family=Water+Brush&display=swap' );
    	add_editor_style( $font_url );
	}

	public function tiny_mce_before_init( $initArray ) {
		if(!isset($initArray['font_formats'])) $initArray['font_formats'] = '';
		$initArray['font_formats'] .= 'Arizonia=Arizonia;Fahkwang=Fahkwang;Great Vibes=Great Vibes;Marmelad=Marmelad;Mea Culpa=Mea Culpa;Water Brush=Water Brush;Inter=Inter;Arial=arial,helvetica,sans-serif;Georgia=georgia,palatino;Helvetica=helvetica;Times New Roman=times new roman,times;';
		return $initArray;
	}

	public static function enqueue_styles() {

		wp_dequeue_style( 'font-awesome' );

		wp_register_style( 'bootstrap', THEME_URI.'/libs/bootstrap/css/bootstrap.min.css', [], '5.1.3' );
		wp_register_style( 'jquery-ui-theme', 'https://code.jquery.com/ui/1.14.1/themes/base/jquery-ui.css', [], '1.14.1' );
		wp_register_style( 'owlcarousel', THEME_URI.'/libs/owlcarousel/assets/owl.carousel.min.css', [], '2.3.4' );
		wp_register_style( 'select2', THEME_URI.'/libs/select2/dist/css/select2.min.css', [], '4.0.13' );
		wp_register_style( 'photoswipe', THEME_URI.'/libs/PhotoSwipe/photoswipe.css', [], '5.4.3' );

		// wp-mediaelement luôn nạp: audio/video có thể đến sau qua REST fetchmore, main.js gọi mediaelementplayer()
		$deps = ['bootstrap','dashicons','select2','photoswipe','wp-mediaelement'];
		if(is_single()) {
			$deps[] = 'owlcarousel';
		}


		wp_enqueue_style( 'khhv', THEME_URI.'/assets/css/main.css', $deps, date('YmdHis', filemtime(THEME_DIR . '/assets/css/main.css')) );
	}

	public static function enqueue_scripts() {
		// wp_scripts()->add_data( 'jquery', 'group', 1 );
		// wp_scripts()->add_data( 'jquery-core', 'group', 1 );
		// wp_scripts()->add_data( 'jquery-migrate', 'group', 1 );

		// Media + trình soạn thảo (TinyMCE) rất nặng: chỉ nạp ở trang module mà người dùng được sửa
		// (form sửa nhanh, chọn tệp/ảnh, ghi chú quyền). Các trang khác không dùng wp.media / wp.editor.
		if ( self::needs_editor_media() ) {
			wp_enqueue_media();
			wp_enqueue_editor();
		}

		// Helper fetch/xử lý lỗi dùng chung cho JS của mọi module (HV.parseResponse, HV.showError).
		// Nạp ở <head> để luôn sẵn sàng trước script của module (in ở footer).
		wp_enqueue_script( 'hv-api', THEME_URI.'/assets/js/hv-api.js', [], filemtime(THEME_DIR . '/assets/js/hv-api.js'), false );
		// Thêm/xóa dòng ở mục "Link" tùy ý trong form sửa nhanh của mọi module (inc/modules/class-custom-links.php)
		wp_enqueue_script( 'hv-links', THEME_URI.'/assets/js/hv-links.js', [], filemtime(THEME_DIR . '/assets/js/hv-links.js'), true );
		// Dựng/gỡ TinyMCE cho mục "Nội dung áp dụng 1 – 5" trong form sửa nhanh (inc/modules/class-applied-contents.php)
		wp_enqueue_script( 'hv-applied', THEME_URI.'/assets/js/hv-applied.js', ['jquery'], filemtime(THEME_DIR . '/assets/js/hv-applied.js'), true );

		wp_dequeue_style( 'wp-block-library' );
	    wp_dequeue_style( 'wp-block-library-theme' );
	    wp_dequeue_style( 'wc-block-style' ); // Remove WooCommerce block CSS

	    //wp_enqueue_script('lodash');

		wp_register_script( 'bootstrap', THEME_URI.'/libs/bootstrap/js/bootstrap.bundle.min.js', ['jquery'], '5.1.3', true);

		wp_register_script( 'owlcarousel', THEME_URI.'/libs/owlcarousel/owl.carousel.min.js', ['jquery'], '2.3.4', true);
		wp_register_script( 'select2', THEME_URI.'/libs/select2/dist/js/select2.full.min.js', ['jquery'], '4.0.13', true);
		wp_register_script( 'isotope', THEME_URI.'/libs/isotope/isotope.pkgd.min.js', ['jquery'], '3.0.6', true);
		wp_register_script( 'jquery-input-number', THEME_URI.'/libs/jquery-input-number/jquery-input-number.js', ['jquery'], '', true);
		wp_register_script( 'jin-format', THEME_URI.'/libs/jquery-input-number/jin-format.js', ['jquery'], '', true);
		wp_register_script( 'photoswipe', THEME_URI.'/libs/PhotoSwipe/photoswipe.umd.min.js', ['jquery'], '5.4.3', true);
		wp_register_script( 'photoswipe-lightbox', THEME_URI.'/libs/PhotoSwipe/photoswipe-lightbox.umd.min.js', ['photoswipe'], '5.4.3', true);


		wp_register_script( 'khhv-markjs', THEME_URI.'/libs/markjs/dist/jquery.mark.min.js', ['jquery'], date('YmdHis', filemtime(THEME_DIR . '/libs/markjs/dist/jquery.mark.min.js')), true);
		wp_register_script( 'khhv-browser-search', THEME_URI.'/assets/js/browser-search.js', ['khhv-markjs'], date('YmdHis', filemtime(THEME_DIR . '/assets/js/browser-search.js')), true);

		wp_enqueue_script('jquery-ui-sortable'); // script sortable mặc định

		$deps = [
			'jquery',
			'bootstrap',
			'imagesloaded',
			'isotope',
			'select2',
			'photoswipe-lightbox',
			'khhv-browser-search',
			'jquery-input-number',
			//'lodash',
			'wp-mediaelement',
		];
		if(is_single()) {
			$deps[] = 'owlcarousel';
		}

		wp_enqueue_script( 'khhv', THEME_URI.'/assets/js/main.js', $deps, date('YmdHis', filemtime(THEME_DIR . '/assets/js/main.js')), true);

		// Danh sách thành viên chỉ phục vụ giao diện phân quyền (Template_Tags::edit_users_can): chỉ truy vấn và in
		// cho người có quyền edit_users, người khác nhận mảng rỗng (main.js kiểm tra theme.users.length).
		$select2_users = [];
		$can_edit_users = current_user_can('edit_users');
		$users = $can_edit_users ? get_users(['role'=>'manager']) : [];
		if($can_edit_users) {
			$select2_users = [
				[
					'id' => '-1',
					'text' => '--Hủy hết--'
				],
				[
					'id' => '0',
					'text' => '--Tất cả--'
				]
			];
		}
		if($users) {
			foreach ($users as $key => $value) {
				$select2_users[] = [
					'id' => $value->ID,
					'text' => $value->display_name
				];
			}
		}
		//debug_log($select2_users);
		$data = [
			'home_url'=>esc_url(home_url()), 
			'ajax_url'=>esc_url(admin_url('admin-ajax.php')),
			'is_user_logged_in' => (is_user_logged_in())?1:0,
			'preview' => (isset($_GET['preview']))?1:0,
			'nonce' => wp_create_nonce( 'global' ),
			'users' => $select2_users,
			'is_mobile' => wp_is_mobile()
		];

		$API = [
			'root'  => esc_url_raw(rest_url()).'theme-api',
			'nonce' => wp_create_nonce('wp_rest'),
		];

		wp_localize_script( 'jquery', 'API', $API );
		wp_localize_script( 'jquery', 'theme', $data );
		wp_add_inline_script( 'jquery-core', self::get_inline_scripts(), 'before' );

	}

	public static function get_inline_scripts() {
		ob_start();
		?>
		<script type="text/javascript">
			const isValidUrl = urlString=> {
				let httpRegex = /^https?:\/\/(?:www\.)?[-a-zA-Z0-9@:%._\+~#=]{1,256}\.[a-zA-Z0-9()]{1,6}\b(?:[-a-zA-Z0-9()@:%_\+.~#?&\/=]*)$/;
				return httpRegex.test(urlString);
			}

			function is_mobile() {
				if( /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) ) {
					return true;
				}
				return false;
			}

			function setCookie(cname, cvalue, exdays) {
				const d = new Date();
				d.setTime(d.getTime() + (exdays*24*60*60*1000));
				let expires = "expires="+ d.toUTCString();
				document.cookie = cname + "=" + cvalue + ";" + expires + ";path=/";
			}

			function getCookie(cname) {
				let name = cname + "=";
				let decodedCookie = decodeURIComponent(document.cookie);
				let ca = decodedCookie.split(';');
				for(let i = 0; i <ca.length; i++) {
					let c = ca[i];
					while (c.charAt(0) == ' ') {
						c = c.substring(1);
					}
					if (c.indexOf(name) == 0) {
						return c.substring(name.length, c.length);
					}
				}
				return "";
			}

			function deleteCookie(name) {
				document.cookie = name +'=; Path=/; Expires=Thu, 01 Jan 1970 00:00:01 GMT;';
			}

			function add_query_url(key,value,url) {
				let new_url = new URL(url);
				let search_params = new_url.searchParams;
				search_params.append(key, value);
				new_url.search = search_params.toString();
				return new_url.toString();
			}

			function remove_query_url(key,url) {
				let new_url = new URL(url);
				let search_params = new_url.searchParams;
				search_params.delete(key);
				new_url.search = search_params.toString();
				return new_url.toString();
			}

			function debounce(func, wait = 250) { // Default wait time of 250ms
				let timeout;
				return function executedFunction(...args) {
					clearTimeout(timeout); // Clear any previous timeout
					timeout = setTimeout(() => func.apply(this, args), wait);
				};
			}

			function throttle(func, wait = 250) {
				let isWaiting = false;
				return function executedFunction(...args) {
					if (!isWaiting) {
						func.apply(this, args);
						isWaiting = true;
						setTimeout(() => {
							isWaiting = false;
						}, wait);
					}
				};
			}

			async function CopyToClipboard(text) {
				try {
					await navigator.clipboard.writeText(text);
					//console.log('Content copied to clipboard');
					return true
				} catch (err) {
					//console.error('Failed to copy: ', err);
					return false;
				}
			}

			let ref = getCookie('_ref');
			if(ref=='') {
				ref = window.btoa((document.referrer=='')?window.location.href:document.referrer);
				setCookie('_ref', ref, 1);
			} else {
				let aref = window.atob(ref).split(',');
				if(document.referrer!=aref[aref.length-1]) {
					ref = window.btoa(window.atob(ref)+','+document.referrer);
				}
				setCookie('_ref', ref, 1);
			}

			function buildGetUrl(baseUrl, params = {}) {
				// 1. Khởi tạo đối tượng URL hệ thống
				const url = new URL(baseUrl);

				// 2. Duyệt và gắn tham số vào searchParams
				Object.keys(params).forEach(key => {
					const value = params[key];

					// Lọc bỏ các giá trị không hợp lệ hoặc chuỗi rỗng để URL gọn sạch
					if (value !== undefined && value !== null && value !== '') {

						// Xử lý trường hợp tham số là Mảng (Ví dụ: [1, 2, 3] -> ?include=1,2,3 chuẩn WP REST)
						if (Array.isArray(value)) {
							url.searchParams.append(key, value.join(','));
						} else {
							url.searchParams.append(key, value);
						}
					}
				});

				return url.toString();
			}

			/* ========= DRIVE FOLDERS ========= */
			function checkEmptyFolder(folders = []) {
				if (folders.length === 0) return;

				fetch(API.root + "/v1/drive/folders/check_empty", {
					method: "POST",
					headers: {
						"Content-Type": "application/json",
						"X-WP-Nonce": API.nonce
					},
					body: JSON.stringify({ folders })
				})
				.then(response => {
					if (!response.ok) {
						// console.warn("Network response was not ok");
					}
					return response.json();
				})
				.then(response => {
					if (response.data && response.data.length > 0) {
						response.data.forEach(item => {
							if (!item.isEmpty) {
								document
									.querySelectorAll(`a.drive_url[data-folder="${item.folder}"]`)
									.forEach(a => {
										a.classList.remove('btn-secondary');
										a.classList.add('btn-primary');
									});
							}
						});
					}
				});
			}

			/* ========= MEDIA ========= */
			function checkEmptyMedia(slugs = [], hosts = []) {
				if (slugs.length === 0) return;

				fetch(API.root + "/v1/media/count", {
					method: "POST",
					headers: {
						"Content-Type": "application/json",
						"X-WP-Nonce": API.nonce
					},
					body: JSON.stringify({ slugs:slugs, hosts:hosts })
				})
				.then(response => {
					if (!response.ok) {
						// console.warn("Network response was not ok");
					}
					return response.json();
				})
				.then(response => {

					if (Object.keys(response.data).length != 0) {
						Object.entries(response.data).forEach(([key, value]) => {
							if(value!==null) {
								value.forEach(item => {
									if (item.count > 0) {
										document
										.querySelectorAll('a.media_url[data-slug="'+item.slug+'"]')
										.forEach(a => {
											a.classList.remove('btn-secondary');
											if (a.classList.contains('media_url_specific')) {
												a.classList.add('btn-danger');
											} else {
												a.classList.add('btn-primary');
											}
										});
									}
								});
							}
						});
					}
					
				});
			}
		</script>
		<?php
		return trim( preg_replace( '#<script[^>]*>(.*)</script>#is', '$1', ob_get_clean() ) );
	}
	
	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}

}
Assets::instance();