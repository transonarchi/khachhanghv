<?php
namespace HomeViet;

class Head {

	private static $instance = null;

	private function __construct() {
		add_action('wp_head', [$this, 'head_scripts'], 50);
		add_action('wp_head', [$this, 'noindex'], 10);
	}


	public function noindex() {
		?>
		<meta name="robots" content="noindex, nofollow" />
		<?php
	}

	public static function head_scripts() {

		?>
		<style type="text/css">
			.grecaptcha-badge {
				right: -999999px!important;
			}
		</style>
		<script type="text/javascript">
			// Khôi phục trạng thái thu gọn cột "nhảy tới mục" bên trái (xem .toggle-ancho trong main.js).
			// Chạy ngay trong <head> để gắn class trước khi trang hiển thị, tránh cột hiện ra rồi mới thu lại.
			try {
				if(localStorage.getItem('hv_ancho_collapsed') === '1') {
					document.documentElement.classList.add('ancho-collapsed');
				}
			} catch(e) {}

			// Khôi phục trạng thái thu của menu ngang (xem setHorizontalMenu trong main.js).
			try {
				if(localStorage.getItem('hv_hmenu_collapsed') === '1') {
					document.documentElement.classList.add('hmenu-collapsed');
				}
			} catch(e) {}

			window.addEventListener('DOMContentLoaded', function(){
				const root = document.documentElement;
				const site_header = document.getElementById('site-header');
				// Chiều cao header lúc menu mở (đo tạm khi menu đang thu, không gây nhấp nháy vì đồng bộ).
				const header_open_height = function(){
					const collapsed = root.classList.contains('hmenu-collapsed');
					if(collapsed) root.classList.remove('hmenu-collapsed');
					const h = site_header.clientHeight;
					if(collapsed) root.classList.add('hmenu-collapsed');
					return h;
				};
				const set_header_height = function(){
					root.style.setProperty('--site-header--height-hold', header_open_height()+'px');
					root.style.setProperty('--site-header--height', root.classList.contains('hmenu-collapsed') ? '0px' : header_open_height()+'px');
				};
				const site_footer = document.getElementById('site-footer');
				const client_heading = document.getElementById('client-heading');
				if(site_header) {
					set_header_height();
					window.addEventListener('resize', set_header_height);
				} else {
					root.style.setProperty('--site-header--height-hold', '0px');
					root.style.setProperty('--site-header--height', '0px');
				}
				if(site_footer) {
					root.style.setProperty('--site-footer--height', site_footer.clientHeight+'px');
					window.addEventListener('resize', function(){
						root.style.setProperty('--site-footer--height', site_footer.clientHeight+'px');
					});
				} else {
					root.style.setProperty('--site-footer--height', '0px');
				}
				if(client_heading) {
					root.style.setProperty('--site-client--heading', client_heading.clientHeight+'px');
					window.addEventListener('resize', function(){
						root.style.setProperty('--site-client--heading', client_heading.clientHeight+'px');
					});
				} else {
					root.style.setProperty('--site-client--heading', '0px');
				}
			});

			function btoaUtf8(str) {
				return btoa(encodeURIComponent(str).replace(/%([0-9A-F]{2})/g, (match, p1) => String.fromCharCode('0x' + p1)));
			}

			function atobUtf8(str) {
				return decodeURIComponent([...atob(str)].map(c => '%' + c.charCodeAt(0).toString(16).padStart(2, '0')).join(''));
			}

		</script>
		<?php
		$custom_script = fw_get_db_settings_option('head_code', '');
		if(''!=$custom_script) {
			echo $custom_script;
		}

	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}

}

Head::instance();