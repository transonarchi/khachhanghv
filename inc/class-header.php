<?php
namespace HomeViet;

class Header {

	private static $instance = null;

	private $passwords = [];
	private $employees = [];
	private $investors = [];
	private $versions = [];
	private $constructs = [];
	private $customers = [];
	private $cstyles = [];
	private $istyles = [];
	private $estyles = [];
	private $ppcustomers = [];
	private $architecture_projects = [];
	private $interior_projects = [];
	private $avprojects = [];
	private $companys = [];
	private $abi_types = [];
	private $ocontractors = [];
	private $hotel_projects = [];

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

		$this->passwords = get_terms([
			'taxonomy' => 'passwords',
			'hide_empty' => false
		]);

		$this->employees = get_terms([
			'taxonomy' => 'employee',
			'hide_empty' => false
		]);

		$this->investors = get_terms([
			'taxonomy' => 'investor',
			'hide_empty' => false
		]);

		$this->versions = get_terms([
			'taxonomy' => 'version',
			'hide_empty' => false
		]);

		$this->constructs = get_terms([
			'taxonomy' => 'construct',
			'hide_empty' => false
		]);

		$this->customers = get_terms([
			'taxonomy' => 'customer',
			'hide_empty' => false
		]);

		$this->cstyles = get_terms([
			'taxonomy' => 'cstyle',
			'hide_empty' => false
		]);

		$this->istyles = get_terms([
			'taxonomy' => 'istyle',
			'hide_empty' => false
		]);

		$this->estyles = get_terms([
			'taxonomy' => 'estyle',
			'hide_empty' => false
		]);

		$this->ppcustomers = get_terms([
			'taxonomy' => 'ppcustomer',
			'hide_empty' => false
		]);

		$this->architecture_projects = get_terms([
			'taxonomy' => 'architecture_project',
			'hide_empty' => false
		]);

		$this->interior_projects = get_terms([
			'taxonomy' => 'interior_project',
			'hide_empty' => false
		]);

		$this->avprojects = get_terms([
			'taxonomy' => 'avproject',
			'hide_empty' => false
		]);

		$this->companys = get_terms([
			'taxonomy' => 'company',
			'hide_empty' => false
		]);

		$this->abi_types = get_terms([
			'taxonomy' => 'abi_type',
			'hide_empty' => false
		]);

		$this->ocontractors = get_terms([
			'taxonomy' => 'ocontractor',
			'hide_empty' => false
		]);

		$this->hotel_projects = get_terms([
			'taxonomy' => 'hotel_project',
			'hide_empty' => false
		]);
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

	private function cpricing_menu() {
		global $current_client;

		$menu_html = '';
		if($this->passwords) {
			$cpricing_page = Common::get_custom_page('cpricing.php'); // Chào thầu
			if( $cpricing_page && (current_user_can('read_cpricings')||current_user_can('edit_cpricings')) ) {
				$cpricing_page_url = get_permalink($cpricing_page);
				$this_template = is_page_template('cpricing.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($cpricing_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-stretch"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($cpricing_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}

		return $menu_html;
	}

	private function task_menu() {
		global $current_client;

		$menu_html = '';
		if($this->passwords) {
			$task_page = Common::get_custom_page('task.php'); // Công việc
			if( $task_page && (current_user_can('read_tasks')||current_user_can('edit_tasks')) ) {
				$task_page_url = get_permalink($task_page);
				$this_template = is_page_template('task.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($task_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($task_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}

		return $menu_html;
	}

	private function cprogress_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$cprogress_page = Common::get_custom_page('cprogress.php');
			if( $cprogress_page && (current_user_can('read_cprogresss')||current_user_can('edit_cprogresss')) ) {
				$cprogress_page_url = get_permalink($cprogress_page);
				$this_template = is_page_template('cprogress.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($cprogress_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					// $menu_html .= '<li class="menu-item';
					// $menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					// $menu_html .= '">';
					// $menu_html .= '<a href="'.esc_url($cprogress_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					// $menu_html .= '</li>';

					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($cprogress_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function econstruction_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$construction_page = Common::get_custom_page('econstruction.php');
			if( $construction_page && (current_user_can('read_econstructions') || current_user_can('edit_econstructions')) ) {
				$construction_page_url = get_permalink($construction_page);
				$this_template = is_page_template('econstruction.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($construction_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					// $menu_html .= '<li class="menu-item';
					// $menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					// $menu_html .= '">';
					// $menu_html .= '<a href="'.esc_url($construction_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					// $menu_html .= '</li>';

					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($construction_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function cprovince_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$cprovince_page = Common::get_custom_page('cprovince.php'); 
			if( $cprovince_page  && (current_user_can('read_cprovinces') || current_user_can('edit_cprovinces')) ) {
				$cprovince_page_url = get_permalink($cprovince_page);
				$this_template = is_page_template('cprovince.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($cprovince_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					// $menu_html .= '<li class="menu-item';
					// $menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					// $menu_html .= '">';
					// $menu_html .= '<a href="'.esc_url($cprovince_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					// $menu_html .= '</li>';

					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($cprovince_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function efurniture_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$efurniture_page = Common::get_custom_page('efurniture.php'); 
			if( $efurniture_page  && (current_user_can('read_efurnitures') || current_user_can('edit_efurnitures')) ) {
				$efurniture_page_url = get_permalink($efurniture_page);
				$this_template = is_page_template('efurniture.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($efurniture_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					// $menu_html .= '<li class="menu-item';
					// $menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					// $menu_html .= '">';
					// $menu_html .= '<a href="'.esc_url($efurniture_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					// $menu_html .= '</li>';

					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($efurniture_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function bidconstruction_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$bidconstruction_page = Common::get_custom_page('bidconstruction.php');
			if( $bidconstruction_page  && (current_user_can('read_bidconstructions') || current_user_can('edit_bidconstructions')) ) {
				$bidconstruction_page_url = get_permalink($bidconstruction_page);
				$this_template = is_page_template('bidconstruction.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($bidconstruction_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($bidconstruction_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function bidfurniture_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$bidfurniture_page = Common::get_custom_page('bidfurniture.php');
			if( $bidfurniture_page  && (current_user_can('read_bidfurnitures') || current_user_can('edit_bidfurnitures')) ) {
				$bidfurniture_page_url = get_permalink($bidfurniture_page);
				$this_template = is_page_template('bidfurniture.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($bidfurniture_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					// $menu_html .= '<li class="menu-item';
					// $menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					// $menu_html .= '">';
					// $menu_html .= '<a href="'.esc_url($bidfurniture_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					// $menu_html .= '</li>';

					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($bidfurniture_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function pprogress_menu() {
		global $current_ppcustomer;
		$menu_html = '';
		if($this->ppcustomers) {
			$pprogress_page = Common::get_custom_page('pprogress.php');
			if($pprogress_page && (current_user_can('read_pprogresss') || current_user_can('edit_pprogresss')) ) {
				$pprogress_page_url = get_permalink($pprogress_page);
				$this_template = is_page_template('pprogress.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($pprogress_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu">';
				foreach ($this->ppcustomers as $key => $value) {
					$menu_html .= '<li class="menu-item';
					$menu_html .= ($this_template && $current_ppcustomer && $value->term_id==$current_ppcustomer->term_id)?' current-menu-item':'';
					$menu_html .= '">';
					$menu_html .= '<a href="'.esc_url($pprogress_page_url).'?ppc='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	// XƯỞNG GỖ: dùng chung danh sách khách hàng (ppcustomer, ?ppc=) với THI CÔNG ĐỒ GỖ
	private function xuonggo_menu() {
		global $current_ppcustomer;
		$menu_html = '';
		if($this->ppcustomers) {
			$xuonggo_page = Common::get_custom_page('xuonggo.php');
			if($xuonggo_page && (current_user_can('read_xuonggos') || current_user_can('edit_xuonggos')) ) {
				$xuonggo_page_url = get_permalink($xuonggo_page);
				$this_template = is_page_template('xuonggo.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($xuonggo_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu">';
				foreach ($this->ppcustomers as $key => $value) {
					$menu_html .= '<li class="menu-item';
					$menu_html .= ($this_template && $current_ppcustomer && $value->term_id==$current_ppcustomer->term_id)?' current-menu-item':'';
					$menu_html .= '">';
					$menu_html .= '<a href="'.esc_url($xuonggo_page_url).'?ppc='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function document_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$document_page = Common::get_custom_page('document.php');
			if( $document_page && (current_user_can('read_documents') || current_user_can('edit_documents')) ) {
				$document_page_url = get_permalink($document_page);
				$this_template = is_page_template('document.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($document_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					// $menu_html .= '<li class="menu-item';
					// $menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					// $menu_html .= '">';
					// $menu_html .= '<a href="'.esc_url($document_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					// $menu_html .= '</li>';

					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($document_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function collaboration_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$collaboration_page = Common::get_custom_page('collaboration.php');
			if( $collaboration_page && (current_user_can('read_collaborations') || current_user_can('edit_collaborations')) ) {
				$collaboration_page_url = get_permalink($collaboration_page);
				$this_template = is_page_template('collaboration.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($collaboration_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					// $menu_html .= '<li class="menu-item';
					// $menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					// $menu_html .= '">';
					// $menu_html .= '<a href="'.esc_url($collaboration_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					// $menu_html .= '</li>';

					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($collaboration_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function dconstruction_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$dconstruction_page = Common::get_custom_page('dconstruction.php');
			if( $dconstruction_page && (current_user_can('read_dconstructions') || current_user_can('edit_dconstructions')) ) {
				$dconstruction_page_url = get_permalink($dconstruction_page);
				$this_template = is_page_template('dconstruction.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($dconstruction_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					// $menu_html .= '<li class="menu-item';
					// $menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					// $menu_html .= '">';
					// $menu_html .= '<a href="'.esc_url($dconstruction_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					// $menu_html .= '</li>';

					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($dconstruction_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function structure_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$structure_page = Common::get_custom_page('structure.php');
			if( $structure_page && (current_user_can('read_structures') || current_user_can('edit_structures')) ) {
				$structure_page_url = get_permalink($structure_page);
				$this_template = is_page_template('structure.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($structure_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($structure_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function isoarchitecture_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$isoarchitecture_page = Common::get_custom_page('isoarchitecture.php');
			if( $isoarchitecture_page && (current_user_can('read_isoarchitectures') || current_user_can('edit_isoarchitectures')) ) {
				$isoarchitecture_page_url = get_permalink($isoarchitecture_page);
				$this_template = is_page_template('isoarchitecture.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($isoarchitecture_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($isoarchitecture_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function isointerior_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$isointerior_page = Common::get_custom_page('isointerior.php');
			if( $isointerior_page && (current_user_can('read_isointeriors') || current_user_can('edit_isointeriors')) ) {
				$isointerior_page_url = get_permalink($isointerior_page);
				$this_template = is_page_template('isointerior.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($isointerior_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($isointerior_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function hsxp_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$hsxp_page = Common::get_custom_page('hsxp.php');
			if( $hsxp_page && (current_user_can('read_hsxps') || current_user_can('edit_hsxps')) ) {
				$hsxp_page_url = get_permalink($hsxp_page);
				$this_template = is_page_template('hsxp.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($hsxp_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($hsxp_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function fullarchitecture_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$fullarchitecture_page = Common::get_custom_page('fullarchitecture.php');
			if( $fullarchitecture_page && (current_user_can('read_fullarchitectures') || current_user_can('edit_fullarchitectures')) ) {
				$fullarchitecture_page_url = get_permalink($fullarchitecture_page);
				$this_template = is_page_template('fullarchitecture.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($fullarchitecture_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($fullarchitecture_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function mande_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$mande_page = Common::get_custom_page('mande.php');
			if( $mande_page && (current_user_can('read_mandes') || current_user_can('edit_mandes')) ) {
				$mande_page_url = get_permalink($mande_page);
				$this_template = is_page_template('mande.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($mande_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($mande_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function transandn_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$transandn_page = Common::get_custom_page('transandn.php');
			if( $transandn_page && (current_user_can('read_transandns') || current_user_can('edit_transandns')) ) {
				$transandn_page_url = get_permalink($transandn_page);
				$this_template = is_page_template('transandn.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($transandn_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($transandn_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function dientuong_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$dientuong_page = Common::get_custom_page('dientuong.php');
			if( $dientuong_page && (current_user_can('read_dientuongs') || current_user_can('edit_dientuongs')) ) {
				$dientuong_page_url = get_permalink($dientuong_page);
				$this_template = is_page_template('dientuong.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($dientuong_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($dientuong_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function dprogress_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$dprogress_page = Common::get_custom_page('dprogress.php');
			if( $dprogress_page && (current_user_can('read_dprogresss') || current_user_can('edit_dprogresss')) ) {
				$dprogress_page_url = get_permalink($dprogress_page);
				$this_template = is_page_template('dprogress.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($dprogress_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					// $menu_html .= '<li class="menu-item';
					// $menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					// $menu_html .= '">';
					// $menu_html .= '<a href="'.esc_url($dprogress_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					// $menu_html .= '</li>';

					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($dprogress_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function design_menu() {
		$menu_html = '';
		$design_page = Common::get_custom_page('design.php');
		if( $design_page && (current_user_can('read_designs') || current_user_can('edit_designs')) ) {
			$design_page_url = get_permalink($design_page);
			$this_template = is_page_template('design.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($design_page_url).'">'.esc_html($design_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function expert_menu() {
		$menu_html = '';
		$expert_page = Common::get_custom_page('expert.php');
		if( $expert_page && (current_user_can('read_experts') || current_user_can('edit_experts')) ) {
			$expert_page_url = get_permalink($expert_page);
			$this_template = is_page_template('expert.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($expert_page_url).'">'.esc_html($expert_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function contract_menu() {
		global $current_client;
		$menu_html = '';
		if($this->passwords) {
			$contract_page = Common::get_custom_page('contract.php');
			if( $contract_page && (current_user_can('read_contracts') || current_user_can('edit_contracts')) ) {
				$contract_page_url = get_permalink($contract_page);
				$this_template = is_page_template('contract.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($contract_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu sub-passwords-menu">';
				foreach ($this->passwords as $key => $value) {
					// $menu_html .= '<li class="menu-item';
					// $menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					// $menu_html .= '">';
					// $menu_html .= '<a href="'.esc_url($contract_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					// $menu_html .= '</li>';

					$menu_html .= '<li class="menu-item d-flex justify-content-between';
					$menu_html .= ($this_template && $current_client && $value->term_id==$current_client->term_id)?' current-menu-item':'';
					$menu_html .= '" data-tax="passwords" data-id="'.absint($value->term_id).'">';
					$menu_html .= '<div class="d-flex">';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-up-alt term-push-button term-push-top"></button>';
					$menu_html .= '<a href="'.esc_url($contract_page_url).'?client='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</div>';
					$menu_html .= '<button type="button" class="btn btn-sm border border-secondary-subtle m-1 dashicons-before dashicons-arrow-down-alt term-push-button term-push-bottom"></button>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function gzalo_menu() {
		$menu_html = '';
		$gzalo_page = Common::get_custom_page('gzalo.php');
		if( $gzalo_page && (current_user_can('read_gzalos') || current_user_can('edit_gzalos')) ) {
			$gzalo_page_url = get_permalink($gzalo_page);
			$this_template = is_page_template('gzalo.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($gzalo_page_url).'">'.esc_html($gzalo_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function media_menu() {
		$menu_html = '';
		$media_page = Common::get_custom_page('media.php');
		if( $media_page && (current_user_can('read_medias') || current_user_can('edit_medias')) ) {
			$media_page_url = get_permalink($media_page);
			$this_template = is_page_template('media.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($media_page_url).'">'.esc_html($media_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function mexterior_menu() {
		$menu_html = '';
		$mexterior_page = Common::get_custom_page('mexterior.php');
		if( $mexterior_page && (current_user_can('read_mexteriors') || current_user_can('edit_mexteriors')) ) {
			$mexterior_page_url = get_permalink($mexterior_page);
			$this_template = is_page_template('mexterior.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($mexterior_page_url).'">'.esc_html($mexterior_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function mconstruction_menu() {
		$menu_html = '';
		$mconstruction_page = Common::get_custom_page('mconstruction.php');
		if( $mconstruction_page && (current_user_can('read_mconstructions') || current_user_can('edit_mconstructions')) ) {
			$mconstruction_page_url = get_permalink($mconstruction_page);
			$this_template = is_page_template('mconstruction.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($mconstruction_page_url).'">'.esc_html($mconstruction_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function plan_menu() {
		$menu_html = '';
		$plan_page = Common::get_custom_page('plan.php');
		if( $plan_page && (current_user_can('read_plans') || current_user_can('edit_plans')) ) {
			$plan_page_url = get_permalink($plan_page);
			$this_template = is_page_template('plan.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($plan_page_url).'">'.esc_html($plan_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function work_menu() {
		global $current_employee;
		$menu_html = '';
		if($this->employees) {
			$work_page = Common::get_custom_page('work.php');
			if($work_page && (current_user_can('read_works') || current_user_can('edit_works')) ) {
				$work_page_url = get_permalink($work_page);
				$this_template = is_page_template('work.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($work_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu">';
				foreach ($this->employees as $key => $value) {
					$menu_html .= '<li class="menu-item';
					$menu_html .= ($this_template && $current_employee && $value->term_id==$current_employee->term_id)?' current-menu-item':'';
					$menu_html .= '">';
					$menu_html .= '<a href="'.esc_url($work_page_url).'?em='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function group_menu() {
		$menu_html = '';
		$group_page = Common::get_custom_page('group.php');
		if( $group_page && (current_user_can('read_groups') || current_user_can('edit_groups')) ) {
			$group_page_url = get_permalink($group_page);
			$this_template = is_page_template('group.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($group_page_url).'">'.esc_html($group_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function knowledge_menu() {
		$menu_html = '';
		$knowledge_page = Common::get_custom_page('knowledge.php');
		if( $knowledge_page && (current_user_can('read_knowledges') || current_user_can('edit_knowledges')) ) {
			$knowledge_page_url = get_permalink($knowledge_page);
			$this_template = is_page_template('knowledge.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($knowledge_page_url).'">'.esc_html($knowledge_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function regulation_menu() {
		$menu_html = '';
		$regulation_page = Common::get_custom_page('regulation.php');
		if( $regulation_page && (current_user_can('read_regulations') || current_user_can('edit_regulations')) ) {
			$regulation_page_url = get_permalink($regulation_page);
			$this_template = is_page_template('regulation.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($regulation_page_url).'">'.esc_html($regulation_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function cuong_menu() {
		$menu_html = '';
		$cuong_page = Common::get_custom_page('cuong.php');
		if( $cuong_page && (current_user_can('read_cuongs') || current_user_can('edit_cuongs')) ) {
			$cuong_page_url = get_permalink($cuong_page);
			$this_template = is_page_template('cuong.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($cuong_page_url).'">'.esc_html($cuong_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function ngoc_menu() {
		$menu_html = '';
		$ngoc_page = Common::get_custom_page('ngoc.php');
		if( $ngoc_page && (current_user_can('read_ngocs') || current_user_can('edit_ngocs')) ) {
			$ngoc_page_url = get_permalink($ngoc_page);
			$this_template = is_page_template('ngoc.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($ngoc_page_url).'">'.esc_html($ngoc_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function filming_menu() {
		$menu_html = '';
		$filming_page = Common::get_custom_page('filming.php');
		if( $filming_page && (current_user_can('read_filmings') || current_user_can('edit_filmings')) ) {
			$filming_page_url = get_permalink($filming_page);
			$this_template = is_page_template('filming.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($filming_page_url).'">'.esc_html($filming_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function exterior_menu() {
		$menu_html = '';
		$exterior_page = Common::get_custom_page('exterior.php');
		if( $exterior_page && (current_user_can('read_exteriors') || current_user_can('edit_exteriors')) ) {
			$exterior_page_url = get_permalink($exterior_page);
			$this_template = is_page_template('exterior.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($exterior_page_url).'">'.esc_html($exterior_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function furniture_menu() {
		$menu_html = '';
		$furniture_page = Common::get_custom_page('furniture.php');
		if( $furniture_page && (current_user_can('read_furnitures') || current_user_can('edit_furnitures')) ) {
			$furniture_page_url = get_permalink($furniture_page);
			$this_template = is_page_template('furniture.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($furniture_page_url).'">'.esc_html($furniture_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function taxation_menu() {
		$menu_html = '';
		$taxation_page = Common::get_custom_page('taxation.php');
		if( $taxation_page && (current_user_can('read_taxations') || current_user_can('edit_taxations')) ) {
			$taxation_page_url = get_permalink($taxation_page);
			$this_template = is_page_template('taxation.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($taxation_page_url).'">'.esc_html($taxation_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function recruitment_menu() {
		$menu_html = '';
		$recruitment_page = Common::get_custom_page('recruitment.php');
		if( $recruitment_page && (current_user_can('read_recruitments') || current_user_can('edit_recruitments')) ) {
			$recruitment_page_url = get_permalink($recruitment_page);
			$this_template = is_page_template('recruitment.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($recruitment_page_url).'">'.esc_html($recruitment_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function video_menu() {
		$menu_html = '';
		$video_page = Common::get_custom_page('video.php');
		if( $video_page && (current_user_can('read_videos') || current_user_can('edit_videos')) ) {
			$video_page_url = get_permalink($video_page);
			$this_template = is_page_template('video.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($video_page_url).'">'.esc_html($video_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function zalo_menu() {
		$menu_html = '';
		$zalo_page = Common::get_custom_page('zalo.php');
		if( $zalo_page && (current_user_can('read_zalos') || current_user_can('edit_zalos')) ) {
			$zalo_page_url = get_permalink($zalo_page);
			$this_template = is_page_template('zalo.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($zalo_page_url).'">'.esc_html($zalo_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function facebook_menu() {
		$menu_html = '';
		$facebook_page = Common::get_custom_page('facebook.php');
		if( $facebook_page && (current_user_can('read_facebooks') || current_user_can('edit_facebooks')) ) {
			$facebook_page_url = get_permalink($facebook_page);
			$this_template = is_page_template('facebook.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($facebook_page_url).'">'.esc_html($facebook_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function tiktok_menu() {
		$menu_html = '';
		$tiktok_page = Common::get_custom_page('tiktok.php');
		if( $tiktok_page && (current_user_can('read_tiktoks') || current_user_can('edit_tiktoks')) ) {
			$tiktok_page_url = get_permalink($tiktok_page);
			$this_template = is_page_template('tiktok.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($tiktok_page_url).'">'.esc_html($tiktok_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function posting_menu() {
		$menu_html = '';
		$posting_page = Common::get_custom_page('posting.php');
		if( $posting_page && (current_user_can('read_postings') || current_user_can('edit_postings')) ) {
			$posting_page_url = get_permalink($posting_page);
			$this_template = is_page_template('posting.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($posting_page_url).'">'.esc_html($posting_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function google_menu() {
		$menu_html = '';
		$google_page = Common::get_custom_page('google.php');
		if( $google_page && (current_user_can('read_googles') || current_user_can('edit_googles')) ) {
			$google_page_url = get_permalink($google_page);
			$this_template = is_page_template('google.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($google_page_url).'">'.esc_html($google_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function website_menu() {
		$menu_html = '';
		$website_page = Common::get_custom_page('website.php');
		if( $website_page && (current_user_can('read_websites') || current_user_can('edit_websites')) ) {
			$website_page_url = get_permalink($website_page);
			$this_template = is_page_template('website.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($website_page_url).'">'.esc_html($website_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function ts24k_menu() {
		$menu_html = '';
		$ts24k_page = Common::get_custom_page('ts24k.php');
		if( $ts24k_page && (current_user_can('read_ts24ks') || current_user_can('edit_ts24ks')) ) {
			$ts24k_page_url = get_permalink($ts24k_page);
			$this_template = is_page_template('ts24k.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($ts24k_page_url).'">'.esc_html($ts24k_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function notion_menu() {
		$menu_html = '';
		$notion_page = Common::get_custom_page('notion.php');
		if( $notion_page && (current_user_can('read_notions') || current_user_can('edit_notions')) ) {
			$notion_page_url = get_permalink($notion_page);
			$this_template = is_page_template('notion.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($notion_page_url).'">'.esc_html($notion_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function supervision_menu() {
		$menu_html = '';
		$supervision_page = Common::get_custom_page('supervision.php');
		if( $supervision_page && (current_user_can('read_supervisions') || current_user_can('edit_supervisions')) ) {
			$supervision_page_url = get_permalink($supervision_page);
			$this_template = is_page_template('supervision.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($supervision_page_url).'">'.esc_html($supervision_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function data_menu() {
		$menu_html = '';
		$data_page = Common::get_custom_page('data.php');
		if( $data_page && (current_user_can('read_datas') || current_user_can('edit_datas')) ) {
			$data_page_url = get_permalink($data_page);
			$this_template = is_page_template('data.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($data_page_url).'">'.esc_html($data_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function idea_menu() {
		$menu_html = '';
		$idea_page = Common::get_custom_page('idea.php');
		if( $idea_page && (current_user_can('read_ideas') || current_user_can('edit_ideas')) ) {
			$idea_page_url = get_permalink($idea_page);
			$this_template = is_page_template('idea.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($idea_page_url).'">'.esc_html($idea_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function collection_menu() {
		$menu_html = '';
		$collection_page = Common::get_custom_page('collection.php');
		if( $collection_page && (current_user_can('read_collections') || current_user_can('edit_collections')) ) {
			$collection_page_url = get_permalink($collection_page);
			$this_template = is_page_template('collection.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($collection_page_url).'">'.esc_html($collection_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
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
			if( !(current_user_can('read_'.$slug.'s') || current_user_can('edit_'.$slug.'s')) ) {
				continue;
			}
			$page = Common::get_custom_page($slug.'.php');
			if(!$page) {
				continue;
			}
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if(is_page_template($slug.'.php')) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url(get_permalink($page)).'">'.esc_html($page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function advert_menu() {
		global $current_version;
		$menu_html = '';
		if($this->versions) {
			$advert_page = Common::get_custom_page('advert.php');
			if($advert_page && (current_user_can('read_adverts') || current_user_can('edit_adverts')) ) {
				$advert_page_url = get_permalink($advert_page);
				$this_template = is_page_template('advert.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($advert_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu">';
				foreach ($this->versions as $key => $value) {
					$menu_html .= '<li class="menu-item';
					$menu_html .= ($this_template && $current_version && $value->term_id==$current_version->term_id)?' current-menu-item':'';
					$menu_html .= '">';
					$menu_html .= '<a href="'.esc_url($advert_page_url).'?ver='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function billboard_menu() {
		global $current_construct;
		$menu_html = '';
		if($this->constructs) {
			$billboard_page = Common::get_custom_page('billboard.php'); // biển bảng
			if($billboard_page && (current_user_can('read_billboards') || current_user_can('edit_billboards')) ) {
				$billboard_page_url = get_permalink($billboard_page);
				$this_template = is_page_template('billboard.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($billboard_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu">';
				foreach ($this->constructs as $key => $value) {
					$menu_html .= '<li class="menu-item';
					$menu_html .= ($this_template && $current_construct && $value->term_id==$current_construct->term_id)?' current-menu-item':'';
					$menu_html .= '">';
					$menu_html .= '<a href="'.esc_url($billboard_page_url).'?con='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function event_menu() {
		global $current_customer;
		$menu_html = '';
		if($this->customers) {
			$event_page = Common::get_custom_page('event.php');
			if($event_page && (current_user_can('read_events') || current_user_can('edit_events')) ) {
				$event_page_url = get_permalink($event_page);
				$this_template = is_page_template('event.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($event_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu">';
				foreach ($this->customers as $key => $value) {
					$menu_html .= '<li class="menu-item';
					$menu_html .= ($this_template && $current_customer && $value->term_id==$current_customer->term_id)?' current-menu-item':'';
					$menu_html .= '">';
					$menu_html .= '<a href="'.esc_url($event_page_url).'?cus='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function investment_menu() {
		global $current_investor;
		$menu_html = '';
		if($this->investors) {
			$investment_page = Common::get_custom_page('investment.php');
			if($investment_page && (current_user_can('read_investments') || current_user_can('edit_investments')) ) {
				$investment_page_url = get_permalink($investment_page);
				$this_template = is_page_template('investment.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($investment_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu">';
				foreach ($this->investors as $key => $value) {
					$menu_html .= '<li class="menu-item';
					$menu_html .= ($this_template && $current_investor && $value->term_id==$current_investor->term_id)?' current-menu-item':'';
					$menu_html .= '">';
					$menu_html .= '<a href="'.esc_url($investment_page_url).'?inv='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function contact_menu() {
		$menu_html = '';
		$contact_page = Common::get_custom_page('contact.php');
		if( $contact_page && ( current_user_can('read_concepts') || current_user_can('edit_concepts') )  ) {
			$contact_page_url = get_permalink($contact_page);
			$this_template = is_page_template('contact.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($contact_page_url).'">'.esc_html($contact_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function cservice_menu() {
		$menu_html = '';
		$cservice_page = Common::get_custom_page('cservice.php'); // Chăm sóc khách hàng
		if( $cservice_page && (current_user_can('read_cservices') || current_user_can('edit_cservices')) ) {
			$cservice_page_url = get_permalink($cservice_page);
			$this_template = is_page_template('cservice.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($cservice_page_url).'">'.esc_html($cservice_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function concept_menu() {
		global $current_cstyle;
		$menu_html = '';
		if($this->cstyles) {
			$concept_page = Common::get_custom_page('concept.php');
			if($concept_page && (current_user_can('read_concepts') || current_user_can('edit_concepts')) ) {
				$concept_page_url = get_permalink($concept_page);
				$this_template = is_page_template('concept.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($concept_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu">';
				foreach ($this->cstyles as $key => $value) {
					$menu_html .= '<li class="menu-item';
					$menu_html .= ($this_template && $current_cstyle && $value->term_id==$current_cstyle->term_id)?' current-menu-item':'';
					$menu_html .= '">';
					$menu_html .= '<a href="'.esc_url($concept_page_url).'?cst='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function ispec_menu() {
		global $current_istyle;
		$menu_html = '';
		if($this->istyles) {
			$ispec_page = Common::get_custom_page('ispec.php');
			if($ispec_page && (current_user_can('read_ispecs') || current_user_can('edit_ispecs')) ) {
				$ispec_page_url = get_permalink($ispec_page);
				$this_template = is_page_template('ispec.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($ispec_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu">';
				foreach ($this->istyles as $key => $value) {
					$menu_html .= '<li class="menu-item';
					$menu_html .= ($this_template && $current_istyle && $value->term_id==$current_istyle->term_id)?' current-menu-item':'';
					$menu_html .= '">';
					$menu_html .= '<a href="'.esc_url($ispec_page_url).'?ist='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function interior_menu() {
		global $current_iproject;
		$menu_html = '';
		if($this->interior_projects) {
			$interior_page = Common::get_custom_page('interior.php');
			if($interior_page && (current_user_can('read_interiors') || current_user_can('edit_interiors')) ) {
				$interior_page_url = get_permalink($interior_page);
				$this_template = is_page_template('interior.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($interior_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu">';
				foreach ($this->interior_projects as $key => $value) {
					$menu_html .= '<li class="menu-item';
					$menu_html .= ($this_template && $current_iproject && $value->term_id==$current_iproject->term_id)?' current-menu-item':'';
					$menu_html .= '">';
					$menu_html .= '<a href="'.esc_url($interior_page_url).'?ipj='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function espec_menu() {
		global $current_estyle;
		$menu_html = '';
		if($this->estyles) {
			$espec_page = Common::get_custom_page('espec.php');
			if($espec_page && (current_user_can('read_especs') || current_user_can('edit_especs')) ) {
				$espec_page_url = get_permalink($espec_page);
				$this_template = is_page_template('espec.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($espec_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu">';
				foreach ($this->estyles as $key => $value) {
					$menu_html .= '<li class="menu-item';
					$menu_html .= ($this_template && $current_estyle && $value->term_id==$current_estyle->term_id)?' current-menu-item':'';
					$menu_html .= '">';
					$menu_html .= '<a href="'.esc_url($espec_page_url).'?est='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function architecture_menu() {
		global $current_aproject;
		$menu_html = '';
		if($this->architecture_projects) {
			$architecture_page = Common::get_custom_page('architecture.php');
			if($architecture_page && (current_user_can('read_architectures') || current_user_can('edit_architectures')) ) {
				$architecture_page_url = get_permalink($architecture_page);
				$this_template = is_page_template('architecture.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($architecture_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu">';
				foreach ($this->architecture_projects as $key => $value) {
					$menu_html .= '<li class="menu-item';
					$menu_html .= ($this_template && $current_aproject && $value->term_id==$current_aproject->term_id)?' current-menu-item':'';
					$menu_html .= '">';
					$menu_html .= '<a href="'.esc_url($architecture_page_url).'?apj='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function branding_menu() {
		$menu_html = '';
		$branding_page = Common::get_custom_page('branding.php');
		if( $branding_page && (current_user_can('read_brandings') || current_user_can('edit_brandings')) ) {
			$branding_page_url = get_permalink($branding_page);
			$this_template = is_page_template('branding.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($branding_page_url).'">'.esc_html($branding_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function connection_menu() {
		global $current_ocontractor;
		$menu_html = '';
		if($this->ocontractors) {
			$connection_page = Common::get_custom_page('connection.php');
			if($connection_page && (current_user_can('read_connections') || current_user_can('edit_connections')) ) {
				$connection_page_url = get_permalink($connection_page);
				$this_template = is_page_template('connection.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($connection_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu">';
				foreach ($this->ocontractors as $key => $value) {
					$menu_html .= '<li class="menu-item';
					$menu_html .= ($this_template && $current_ocontractor && $value->term_id==$current_ocontractor->term_id)?' current-menu-item':'';
					$menu_html .= '">';
					$menu_html .= '<a href="'.esc_url($connection_page_url).'?oct='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function advisory_menu() {
		global $current_avproject;
		$menu_html = '';
		if($this->avprojects) {
			$advisory_page = Common::get_custom_page('advisory.php');
			if($advisory_page && (current_user_can('read_advisorys') || current_user_can('edit_advisorys')) ) {
				$advisory_page_url = get_permalink($advisory_page);
				$this_template = is_page_template('advisory.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($advisory_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu">';
				foreach ($this->avprojects as $key => $value) {
					$menu_html .= '<li class="menu-item';
					$menu_html .= ($this_template && $current_avproject && $value->term_id==$current_avproject->term_id)?' current-menu-item':'';
					$menu_html .= '">';
					$menu_html .= '<a href="'.esc_url($advisory_page_url).'?avpj='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function hotel_menu() {
		global $current_hotel_project;
		$menu_html = '';
		if($this->hotel_projects) {
			$hotel_page = Common::get_custom_page('hotel.php');
			if($hotel_page && (current_user_can('read_hotels') || current_user_can('edit_hotels')) ) {
				$hotel_page_url = get_permalink($hotel_page);
				$this_template = is_page_template('hotel.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($hotel_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu">';
				foreach ($this->hotel_projects as $key => $value) {
					$menu_html .= '<li class="menu-item';
					$menu_html .= ($this_template && $current_hotel_project && $value->term_id==$current_hotel_project->term_id)?' current-menu-item':'';
					$menu_html .= '">';
					$menu_html .= '<a href="'.esc_url($hotel_page_url).'?hotel_project='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function branch_menu() {
		global $current_company;
		$menu_html = '';
		if($this->companys) {
			$branch_page = Common::get_custom_page('branch.php');
			if($branch_page && (current_user_can('read_branchs') || current_user_can('edit_branchs')) ) {
				$branch_page_url = get_permalink($branch_page);
				$this_template = is_page_template('branch.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($branch_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu">';
				foreach ($this->companys as $key => $value) {
					$menu_html .= '<li class="menu-item';
					$menu_html .= ($this_template && $current_company && $value->term_id==$current_company->term_id)?' current-menu-item':'';
					$menu_html .= '">';
					$menu_html .= '<a href="'.esc_url($branch_page_url).'?com='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	private function business_menu() {
		$menu_html = '';
		$business_page = Common::get_custom_page('business.php');
		if( $business_page && (current_user_can('read_businesss') || current_user_can('edit_businesss')) ) {
			$business_page_url = get_permalink($business_page);
			$this_template = is_page_template('business.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($business_page_url).'">'.esc_html($business_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function bidopening_menu() {
		$menu_html = '';
		$bidopening_page = Common::get_custom_page('bidopening.php');
		if( $bidopening_page && (current_user_can('read_bidopenings') || current_user_can('edit_bidopenings')) ) {
			$bidopening_page_url = get_permalink($bidopening_page);
			$this_template = is_page_template('bidopening.php') ? true : false;
			$menu_html .= '<li class="menu-item d-flex position-relative align-items-center';
			if($this_template) {
				$menu_html .= ' current-menu-item';
			}
			$menu_html .= '">';
			$menu_html .= '<a href="'.esc_url($bidopening_page_url).'">'.esc_html($bidopening_page->post_title).'</a>';
			$menu_html .= '</li>';
		}
		return $menu_html;
	}

	private function abi_menu() {
		global $current_abi_type;
		$menu_html = '';
		if($this->abi_types) {
			$abi_page = Common::get_custom_page('abi.php');
			if($abi_page && (current_user_can('read_abis') || current_user_can('edit_abis')) ) {
				$abi_page_url = get_permalink($abi_page);
				$this_template = is_page_template('abi.php') ? true : false;
				$menu_html .= '<li class="menu-item menu-item-has-children d-flex position-relative align-items-center';
				if($this_template) {
					$menu_html .= ' current-menu-ancestor current-menu-parent';
				}
				$menu_html .= '">';
				$menu_html .= '<a href="#">'.esc_html($abi_page->post_title).'</a>';
				$menu_html .= '<a href="javascript:void(0)" class="toggle-sub-menu d-flex align-items-center"></a>';
				$menu_html .= '<ul class="sub-menu">';
				foreach ($this->abi_types as $key => $value) {
					$menu_html .= '<li class="menu-item';
					$menu_html .= ($this_template && $current_abi_type && $value->term_id==$current_abi_type->term_id)?' current-menu-item':'';
					$menu_html .= '">';
					$menu_html .= '<a href="'.esc_url($abi_page_url).'?abit='.absint($value->term_id).'">'.esc_html($value->name).'</a>';
					$menu_html .= '</li>';
				}
				$menu_html .= '</ul>';
				$menu_html .= '</li>';
			}
		}
		return $menu_html;
	}

	/**
	 * HTML các mục menu theo 1 option cài đặt "Sắp xếp menu" (menu_top / menu_middle / menu_bottom).
	 * Mỗi mục <slug> được vẽ bằng hàm <slug>_menu() của lớp này. Mục không có hàm tương ứng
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
			$menu_name = sanitize_key( $value ) . '_menu';
			if ( method_exists( $this, $menu_name ) ) {
				$menu_html .= $this->$menu_name();
			} elseif ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Header: không có hàm ' . $menu_name . '() cho mục menu "' . $value . '" trong ' . $option ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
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