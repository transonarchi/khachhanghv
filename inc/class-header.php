<?php
namespace HomeViet;

class Header {

	private static $instance = null;

	/** Danh sách term của từng ngữ cảnh menu: taxonomy => term[] (nạp ở init_manage_terms(), xem Type_Catalog::CONTEXTS). */
	private $terms = [];

	private $terms_loaded = false;

	private function __construct() {
		// TỐI ƯU: bản cũ nạp 17 danh sách taxonomy ở hook wp_loaded, tức là chạy cho MỌI request
		// (kể cả REST API, admin-ajax, wp-admin, WP-Cron) dù chỉ header frontend mới dùng.
		// Nay chỉ nạp khi thật sự dựng header (xem site_header()).
		add_action('template_redirect', [$this, 'display_header_html']);
	}

	public function init_manage_terms() {
		if ($this->terms_loaded) {
			return;
		}
		$this->terms_loaded = true;

		// 17 danh sách, cùng thứ tự và cùng truy vấn như trước (thứ tự = thứ tự trong Type_Catalog::CONTEXTS)
		foreach ( array_keys( Type_Catalog::CONTEXTS ) as $taxonomy ) {
			$this->terms[ $taxonomy ] = get_terms([
				'taxonomy' => $taxonomy,
				'hide_empty' => false
			]);
		}
	}

	public function site_header() {
		if( has_role('administrator') || has_role('manager')) { // nhà quản lý

			$this->init_manage_terms();

			$manage_menu_top = $this->manage_menu_top();
			$manage_menu_middle = $this->manage_menu_middle();
			$manage_menu_bottom = $this->manage_menu_bottom();
			$machines_menu = $this->card_group_menu($this->ordered_group_slugs('menu_machines', Machines::slugs())); // dòng MÁY 01..18 (Menu máy tính)
			$items_menu = $this->card_group_menu($this->ordered_group_slugs('menu_items', Building_Items::slugs())); // dòng HẠNG MỤC (Menu AI), luôn ở dưới cùng

			$manage_menu = $manage_menu_top.$manage_menu_middle.$manage_menu_bottom.$machines_menu.$items_menu;
			?>
			<header id="site-header" class="position-sticky">
				<nav id="main-nav-2" class="d-none d-lg-block position-relative">
					<div class="main-nav-inner-2" id="nav-container-2">
						<ul class="menu list-unstyled m-0 p-0 d-flex flex-wrap justify-content-center" id="main-menu-1">
							<?php echo $manage_menu_top; ?>
						</ul>
						<ul class="menu list-unstyled m-0 p-0 d-flex flex-wrap justify-content-center" id="main-menu-2">
							<?php echo $manage_menu_middle; ?>
						</ul>
						<ul class="menu list-unstyled m-0 p-0 d-flex flex-wrap justify-content-center" id="main-menu-3">
							<?php echo $manage_menu_bottom; ?>
						</ul>
						<?php if($machines_menu) { ?>
						<ul class="menu list-unstyled m-0 p-0 d-flex flex-wrap justify-content-center" id="main-menu-4">
							<?php echo $machines_menu; ?>
						</ul>
						<?php } ?>
						<?php if($items_menu) { ?>
						<ul class="menu list-unstyled m-0 p-0 d-flex flex-wrap justify-content-center" id="main-menu-5">
							<?php echo $items_menu; ?>
						</ul>
						<?php } ?>
					</div>
					<button class="toggle-menu position-absolute end-0" type="button">
						<span class="dashicons dashicons-arrow-up-alt2"></span>
						<span class="dashicons dashicons-arrow-down-alt2"></span>
					</button>
				</nav>
				<nav id="offcanvas-bar" class="d-lg-none py-2 bg-black">
					<button class="btn text-white" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasMenu" aria-controls="offcanvasMenu"><span class="dashicons dashicons-menu"></span></button>
				</nav>
			</header>
			<div id="gototop-sentinel"></div>
			<div class="offcanvas offcanvas-end text-bg-dark" tabindex="-1" id="offcanvasMenu" aria-labelledby="offcanvasMenuLabel">
				<div class="offcanvas-header">
					<h5 class="offcanvas-title" id="offcanvasMenuLabel">MENU</h5>
					<button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
				</div>
				<div class="offcanvas-body">
					<ul class="menu list-unstyled m-0 p-0"><?php echo $manage_menu; ?></ul>
				</div>
			</div>
			<?php
			\HomeViet\Template_Tags::ancho_fixed();
		}
	}

	/**
	 * Danh sách slug của 1 nhóm Card_Group theo option "Sắp xếp menu" (menu_machines = Menu máy tính, menu_items = Menu AI).
	 * Option rỗng/chưa cấu hình => giữ nguyên toàn bộ danh sách mặc định của nhóm (lên bản mới không mất menu).
	 * Có cấu hình => chỉ các mục đã chọn, đúng thứ tự đã chọn; bỏ slug không còn thuộc nhóm.
	 *
	 * @param string               $option    khóa option
	 * @param array<string,string> $all_slugs slug => tên, từ <Nhóm>::slugs()
	 * @return array<string,string>
	 */
	private function ordered_group_slugs( $option, $all_slugs ) {
		$selected = fw_get_db_settings_option( $option, [] );
		if ( ! $selected || ! is_array( $selected ) ) {
			return $all_slugs;
		}

		$ordered = [];
		foreach ( $selected as $slug ) {
			if ( is_string( $slug ) && isset( $all_slugs[ $slug ] ) ) {
				$ordered[ $slug ] = $all_slugs[ $slug ];
			}
		}
		return $ordered;
	}

	/**
	 * Dòng menu của 1 nhóm Card_Group (MÁY 01..18 - inc/class-machines.php, HẠNG MỤC - inc/class-building-items.php):
	 * mỗi module có trang (template <slug>.php) và người dùng có quyền xem => 1 link.
	 * Thứ tự và mục hiện do cài đặt "Sắp xếp menu" (menu_machines / menu_items) quyết định, xem ordered_group_slugs().
	 *
	 * @param array<string,string> $slugs slug => tên, từ ordered_group_slugs() (hoặc <Nhóm>::slugs())
	 */
	private function card_group_menu($slugs) {
		$menu_html = '';
		foreach ($slugs as $slug => $name) {
			$menu_html .= $this->page_menu_html($slug);
		}
		return $menu_html;
	}

	/**
	 * Mục menu kiểu "link đơn" tới trang gắn template <slug>.php: trống nếu người dùng không có quyền `read_<cap_base>s`/`edit_<cap_base>s`
	 * hoặc chưa có trang nào dùng template. Dùng chung cho MÁY/HẠNG MỤC (card_group_menu) và các menu kiểu page trong Type_Catalog::MENUS.
	 */
	private function page_menu_html($slug, $cap_base = null) {
		if ( $cap_base === null ) {
			$cap_base = $slug;
		}
		if( !(current_user_can('read_'.$cap_base.'s') || current_user_can('edit_'.$cap_base.'s')) ) {
			return '';
		}
		$page = Common::get_custom_page($slug.'.php');
		if(!$page) {
			return '';
		}
		$menu_html = '<li class="menu-item d-flex position-relative align-items-center';
		if(is_page_template($slug.'.php')) {
			$menu_html .= ' current-menu-item';
		}
		$menu_html .= '">';
		$menu_html .= '<a href="'.esc_url(get_permalink($page)).'">'.esc_html($page->post_title).'</a>';
		$menu_html .= '</li>';
		return $menu_html;
	}

	/**
	 * HTML 1 mục menu header từ dòng khai báo trong Type_Catalog::MENUS (thay cho 73 hàm <slug>_menu() cũ). Có 3 kiểu:
	 *   page    không có `ctx`: 1 link tới trang (page_menu_html()).
	 *   client  `ctx` là ngữ cảnh `sortable` (Chủ đầu tư): menu con theo term, mỗi term có nút đẩy lên/xuống (JS .term-push-button).
	 *   context `ctx` khác: menu con theo term của ngữ cảnh (taxonomy), không có nút đẩy.
	 * Kiểu client/context chỉ hiện khi taxonomy ngữ cảnh có ít nhất 1 term. Term đang chọn lấy từ biến toàn cục của ngữ cảnh (Setup::wp_loaded()).
	 * Chuỗi HTML giữ nguyên từng ký tự so với các hàm cũ (CSS/JS header bám vào class và data-*).
	 */
	private function menu_html( $slug, $def ) {
		$cap_base = isset( $def['cap_base'] ) ? $def['cap_base'] : $slug;
		if ( empty( $def['ctx'] ) ) {
			return $this->page_menu_html( $slug, $cap_base );
		}

		$taxonomy = $def['ctx'];
		if ( ! isset( Type_Catalog::CONTEXTS[ $taxonomy ] ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Header: ctx "' . $taxonomy . '" của menu ' . $slug . ' không có trong Type_Catalog::CONTEXTS' );
			}
			return '';
		}
		$context  = Type_Catalog::CONTEXTS[ $taxonomy ];
		$terms    = isset( $this->terms[ $taxonomy ] ) ? $this->terms[ $taxonomy ] : [];
		if ( ! $terms ) {
			return '';
		}
		$page = Common::get_custom_page( $slug . '.php' );
		if ( ! ( $page && ( current_user_can( 'read_' . $cap_base . 's' ) || current_user_can( 'edit_' . $cap_base . 's' ) ) ) ) {
			return '';
		}

		$sortable     = ! empty( $context['sortable'] );
		$current      = isset( $GLOBALS[ $context['global'] ] ) ? $GLOBALS[ $context['global'] ] : null;
		$toggle_align = isset( $def['toggle_align'] ) ? $def['toggle_align'] : 'center';
		$page_url     = get_permalink( $page );
		$this_template = is_page_template( $slug . '.php' ) ? true : false;

		$menu_html = '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
		if ( $this_template ) {
			$menu_html .= ' current-menu-ancestor current-menu-parent';
		}
		$menu_html .= '">';
		$menu_html .= '<a href="#">' . esc_html( $page->post_title ) . '</a>';
		$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-' . esc_attr( $toggle_align ) . '"></a>';
		$menu_html .= '<ul class="sub-menu' . ( $sortable ? ' sub-' . esc_attr( $taxonomy ) . '-menu' : '' ) . '">';
		foreach ( $terms as $value ) {
			$menu_html .= $sortable ? '<li class="menu-item d-flex justify-content-between' : '<li class="menu-item';
			$menu_html .= ( $this_template && $current && $value->term_id == $current->term_id ) ? ' current-menu-item' : '';
			$menu_html .= $sortable ? '" data-tax="' . esc_attr( $taxonomy ) . '" data-id="' . absint( $value->term_id ) . '">' : '">';
			if ( $sortable ) {
				$menu_html .= '<div class="d-flex">';
				$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
			}
			$menu_html .= '<a href="' . esc_url( $page_url ) . '?' . $context['param'] . '=' . absint( $value->term_id ) . '">' . esc_html( $value->name ) . '</a>';
			if ( $sortable ) {
				$menu_html .= '</div>';
				$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
			}
			$menu_html .= '</li>';
		}
		$menu_html .= '</ul>';
		$menu_html .= '</li>';

		return $menu_html;
	}

	/**
	 * HTML các mục menu theo 1 option cài đặt "Sắp xếp menu" (menu_top / menu_middle / menu_bottom).
	 * Mỗi mục <slug> được vẽ theo dòng khai báo trong Type_Catalog::MENUS (menu_html()); menu đặc biệt chưa vào bảng
	 * thì có thể đặt hàm riêng <slug>_menu() trong lớp này. Mục không có dòng bảng lẫn hàm tương ứng
	 * (vd cài đặt còn giữ mục của module đã gỡ, hoặc rollback về code cũ chưa có module) thì bỏ qua
	 * thay vì gây lỗi fatal cả trang.
	 */
	private function menu_items_html( $option ) {
		$items     = fw_get_db_settings_option( $option, [] );
		$menu_html = '';

		if ( ! $items || ! is_array( $items ) ) {
			return $menu_html;
		}

		foreach ( $items as $value ) {
			$slug      = sanitize_key( $value );
			$menu_name = $slug . '_menu';
			if ( isset( Type_Catalog::MENUS[ $slug ] ) ) {
				$menu_html .= $this->menu_html( $slug, Type_Catalog::MENUS[ $slug ] );
			} elseif ( method_exists( $this, $menu_name ) ) {
				$menu_html .= $this->$menu_name();
			} elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Header: không có dòng bảng Type_Catalog::MENUS hay hàm ' . $menu_name . '() cho mục menu "' . $value . '" trong ' . $option ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			}
		}

		return $menu_html;
	}

	public function manage_menu_top() {
		return $this->menu_items_html( 'menu_top' );
	}

	public function manage_menu_middle() {
		return $this->menu_items_html( 'menu_middle' );
	}

	public function manage_menu_bottom() {
		return $this->menu_items_html( 'menu_bottom' );
	}

	public function display_header_html() {
		global $popup;
		if( !$popup ) {
			add_action('wp_body_open', [$this, 'site_header'], 10);
		}
	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Header::instance();