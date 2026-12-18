<?php
namespace HomeViet;

class Admin {

	private static $instance = null;

	private function __construct() {

		require_once THEME_DIR.'/inc/admin/class-admin-passwords.php';
		require_once THEME_DIR.'/inc/admin/class-admin-province.php';

		require_once THEME_DIR.'/inc/admin/class-admin-document.php';
		require_once THEME_DIR.'/inc/admin/class-admin-document_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-collaboration.php';
		require_once THEME_DIR.'/inc/admin/class-admin-collaboration_cat.php';
		
		require_once THEME_DIR.'/inc/admin/class-admin-gzalo.php';
		require_once THEME_DIR.'/inc/admin/class-admin-gzalo_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-contract.php';
		require_once THEME_DIR.'/inc/admin/class-admin-contract_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-econstruction.php';
		require_once THEME_DIR.'/inc/admin/class-admin-econstruction_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-dientuong.php';
		require_once THEME_DIR.'/inc/admin/class-admin-dientuong_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-efurniture.php';
		require_once THEME_DIR.'/inc/admin/class-admin-efurniture_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-cprovince.php';
		require_once THEME_DIR.'/inc/admin/class-admin-cpricing.php';
		require_once THEME_DIR.'/inc/admin/class-admin-cpricing_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-media.php';
		require_once THEME_DIR.'/inc/admin/class-admin-media_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-plan.php';
		require_once THEME_DIR.'/inc/admin/class-admin-plan_cat.php';
		require_once THEME_DIR.'/inc/admin/class-admin-plan_staff.php';

		require_once THEME_DIR.'/inc/admin/class-admin-design.php';
		require_once THEME_DIR.'/inc/admin/class-admin-design_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-expert.php';
		require_once THEME_DIR.'/inc/admin/class-admin-expert_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-work.php';
		require_once THEME_DIR.'/inc/admin/class-admin-work_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-advert.php';
		require_once THEME_DIR.'/inc/admin/class-admin-advert_cat.php';
		require_once THEME_DIR.'/inc/admin/class-admin-version.php';

		require_once THEME_DIR.'/inc/admin/class-admin-billboard.php';
		require_once THEME_DIR.'/inc/admin/class-admin-billboard_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-event.php';
		require_once THEME_DIR.'/inc/admin/class-admin-event_cat.php';
		require_once THEME_DIR.'/inc/admin/class-admin-customer.php';

		require_once THEME_DIR.'/inc/admin/class-admin-investment.php';
		require_once THEME_DIR.'/inc/admin/class-admin-investment_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-contact.php';
		require_once THEME_DIR.'/inc/admin/class-admin-contact_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-ispec.php';
		require_once THEME_DIR.'/inc/admin/class-admin-ispec_cat.php';
		require_once THEME_DIR.'/inc/admin/class-admin-istyle.php';

		require_once THEME_DIR.'/inc/admin/class-admin-espec.php';
		require_once THEME_DIR.'/inc/admin/class-admin-espec_cat.php';
		require_once THEME_DIR.'/inc/admin/class-admin-estyle.php';

		require_once THEME_DIR.'/inc/admin/class-admin-cservice.php';
		require_once THEME_DIR.'/inc/admin/class-admin-cservice_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-video.php';
		require_once THEME_DIR.'/inc/admin/class-admin-video_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-concept.php';
		require_once THEME_DIR.'/inc/admin/class-admin-concept_cat.php';
		require_once THEME_DIR.'/inc/admin/class-admin-cstyle.php';

		require_once THEME_DIR.'/inc/admin/class-admin-pprogress.php';
		require_once THEME_DIR.'/inc/admin/class-admin-pprogress_cat.php';
		require_once THEME_DIR.'/inc/admin/class-admin-ppcustomer.php';
		require_once THEME_DIR.'/inc/admin/class-admin-xuonggo.php';
		require_once THEME_DIR.'/inc/admin/class-admin-xuonggo_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-branding.php';
		require_once THEME_DIR.'/inc/admin/class-admin-branding_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-connection.php';
		require_once THEME_DIR.'/inc/admin/class-admin-connection_cat.php';
		require_once THEME_DIR.'/inc/admin/class-admin-ocontractor.php';

		require_once THEME_DIR.'/inc/admin/class-admin-advisory.php';
		require_once THEME_DIR.'/inc/admin/class-admin-advisory_cat.php';
		require_once THEME_DIR.'/inc/admin/class-admin-avproject.php';

		require_once THEME_DIR.'/inc/admin/class-admin-hotel.php';
		require_once THEME_DIR.'/inc/admin/class-admin-hotel_cat.php';
		require_once THEME_DIR.'/inc/admin/class-admin-hotel_project.php';

		require_once THEME_DIR.'/inc/admin/class-admin-branch.php';
		require_once THEME_DIR.'/inc/admin/class-admin-branch_cat.php';
		require_once THEME_DIR.'/inc/admin/class-admin-company.php';

		require_once THEME_DIR.'/inc/admin/class-admin-bidopening.php';
		require_once THEME_DIR.'/inc/admin/class-admin-bidopening_cat.php';
		require_once THEME_DIR.'/inc/admin/class-admin-construct.php';

		require_once THEME_DIR.'/inc/admin/class-admin-abi.php';
		require_once THEME_DIR.'/inc/admin/class-admin-abi_cat.php';
		require_once THEME_DIR.'/inc/admin/class-admin-abi_type.php';

		require_once THEME_DIR.'/inc/admin/class-admin-architecture.php';
		require_once THEME_DIR.'/inc/admin/class-admin-architecture_cat.php';
		require_once THEME_DIR.'/inc/admin/class-admin-architecture_project.php';

		require_once THEME_DIR.'/inc/admin/class-admin-interior.php';
		require_once THEME_DIR.'/inc/admin/class-admin-interior_cat.php';
		require_once THEME_DIR.'/inc/admin/class-admin-interior_project.php';

		require_once THEME_DIR.'/inc/admin/class-admin-bidfurniture.php';
		require_once THEME_DIR.'/inc/admin/class-admin-bidfurniture_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-bidconstruction.php';
		require_once THEME_DIR.'/inc/admin/class-admin-bidconstruction_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-group.php';
		require_once THEME_DIR.'/inc/admin/class-admin-group_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-taxation.php';
		require_once THEME_DIR.'/inc/admin/class-admin-taxation_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-knowledge.php';
		require_once THEME_DIR.'/inc/admin/class-admin-knowledge_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-recruitment.php';
		require_once THEME_DIR.'/inc/admin/class-admin-recruitment_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-business.php';
		require_once THEME_DIR.'/inc/admin/class-admin-business_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-zalo.php';
		require_once THEME_DIR.'/inc/admin/class-admin-zalo_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-facebook.php';
		require_once THEME_DIR.'/inc/admin/class-admin-facebook_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-tiktok.php';
		require_once THEME_DIR.'/inc/admin/class-admin-tiktok_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-posting.php';
		require_once THEME_DIR.'/inc/admin/class-admin-posting_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-google.php';
		require_once THEME_DIR.'/inc/admin/class-admin-google_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-website.php';
		require_once THEME_DIR.'/inc/admin/class-admin-website_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-notion.php';
		require_once THEME_DIR.'/inc/admin/class-admin-notion_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-ts24k.php';
		require_once THEME_DIR.'/inc/admin/class-admin-ts24k_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-supervision.php';
		require_once THEME_DIR.'/inc/admin/class-admin-supervision_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-data.php';
		require_once THEME_DIR.'/inc/admin/class-admin-data_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-task.php';
		require_once THEME_DIR.'/inc/admin/class-admin-task_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-idea.php';
		require_once THEME_DIR.'/inc/admin/class-admin-idea_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-collection.php';
		require_once THEME_DIR.'/inc/admin/class-admin-collection_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-cprogress.php';
		require_once THEME_DIR.'/inc/admin/class-admin-cprogress_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-dprogress.php';
		require_once THEME_DIR.'/inc/admin/class-admin-dprogress_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-investor.php';
		require_once THEME_DIR.'/inc/admin/class-admin-employee.php';

		require_once THEME_DIR.'/inc/admin/class-admin-dconstruction.php';
		require_once THEME_DIR.'/inc/admin/class-admin-dconstruction_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-structure.php';
		require_once THEME_DIR.'/inc/admin/class-admin-structure_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-isoarchitecture.php';
		require_once THEME_DIR.'/inc/admin/class-admin-isoarchitecture_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-isointerior.php';
		require_once THEME_DIR.'/inc/admin/class-admin-isointerior_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-hsxp.php';
		require_once THEME_DIR.'/inc/admin/class-admin-hsxp_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-fullarchitecture.php';
		require_once THEME_DIR.'/inc/admin/class-admin-fullarchitecture_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-mande.php';
		require_once THEME_DIR.'/inc/admin/class-admin-mande_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-transandn.php';
		require_once THEME_DIR.'/inc/admin/class-admin-transandn_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-regulation.php';
		require_once THEME_DIR.'/inc/admin/class-admin-regulation_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-cuong.php';
		require_once THEME_DIR.'/inc/admin/class-admin-cuong_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-ngoc.php';
		require_once THEME_DIR.'/inc/admin/class-admin-ngoc_cat.php';
		
		require_once THEME_DIR.'/inc/admin/class-admin-filming.php';
		require_once THEME_DIR.'/inc/admin/class-admin-filming_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-exterior.php';
		require_once THEME_DIR.'/inc/admin/class-admin-exterior_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-furniture.php';
		require_once THEME_DIR.'/inc/admin/class-admin-furniture_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-mexterior.php';
		require_once THEME_DIR.'/inc/admin/class-admin-mexterior_cat.php';

		require_once THEME_DIR.'/inc/admin/class-admin-mconstruction.php';
		require_once THEME_DIR.'/inc/admin/class-admin-mconstruction_cat.php';

		if(is_admin()) {

			add_action( 'manage_posts_custom_column', [ $this, 'custom_columns_value' ], 2, 2 );
			add_action( 'manage_pages_custom_column', [ $this, 'custom_columns_value' ], 2, 2 );
			add_filter( 'manage_posts_columns', [ $this, 'add_custom_columns_header' ] );
			add_filter( 'manage_pages_columns', [ $this, 'add_custom_columns_header' ] );

			add_action( 'admin_print_styles-edit.php', array($this,'admin_edit_styles') );
			add_action( 'admin_print_scripts', [$this,'admin_print_head_scripts'] );
		}

	}

	public function admin_print_head_scripts() {
		global $post_type;
		?>
			
		<script type="text/javascript">
			function sanitize_phone_number(phone_number) {
				phone_number = phone_number.replace(/\D/g,'');
				phone_number = phone_number.replace(/^84/,'0');

				if(phone_number.match(/^0\d{9}$/)) {
					return phone_number;
				}

				return '';
			}
		</script>
		<?php
		
	}

	public function admin_edit_styles() {
		global $post_type;
		?>
		<style type="text/css">
			<?php //if(post_type_supports( $post_type, 'thumbnail' )) { ?>
			.column-thumbnail {
				width: 320px;
			}
			<?php //} ?>
		</style>
		<?php
	}

	/**
	 * giá trị các cộng thông tin mởi rộng cho đối tượng(post)
	 */
	public function custom_columns_value( $column, $post_id ) {
		$page_templates = get_page_templates();
		switch ($column) {
			case 'thumbnail':
				if ( has_post_thumbnail( $post_id ) ) {
					the_post_thumbnail( 'medium',['style'=>'width:100%;max-width:320px;height:auto;'] );
				}
				break;

			case 'template_page':
				$template = get_page_template_slug( $post_id );
				if(in_array($template, $page_templates)) {
					echo esc_html(array_search($template, $page_templates)).' | '.$template;
				}
				//echo $template;
				break;
		}
		
	}

	/**
	 * Tiêu đề các cột thông tin mở rộng cho đối tượng(post)
	 */
	public function add_custom_columns_header( $columns ) {
		global $post_type;
		

		$cb = $columns['cb'];
		unset($columns['cb']);

		//debug_log($columns);

		if(isset($columns['tags'])) {
			unset($columns['tags']);
		}

		$new_columns = ['cb' => $cb];
		//if(post_type_supports( $post_type, 'thumbnail' )) {
			$new_columns['thumbnail'] = 'Ảnh';
		//}

		$columns = array_merge($new_columns, $columns);
		
		if($post_type=='page') {
			$columns['template_page'] = 'Giao diện';
		}
		
		return $columns;

	}


	public static function post_exists($post_title, $type = '', $status = '', $exclude=0) {
		global $wpdb;

		$post_title   = wp_unslash( sanitize_post_field( 'post_title', $post_title, 0, 'db' ) );
		$post_type    = wp_unslash( sanitize_post_field( 'post_type', $type, 0, 'db' ) );
		$post_status  = wp_unslash( sanitize_post_field( 'post_status', $status, 0, 'db' ) );
		$exclude  = absint( $exclude );

		$query = "SELECT ID FROM $wpdb->posts WHERE";
		$args  = array();
		
		$query .= ' post_title = %s';
		$args[] = $post_title;

		if ( ! empty( $type ) ) {
			$query .= ' AND post_type = %s';
			$args[] = $post_type;
		}

		if ( ! empty( $status ) ) {
			$query .= ' AND post_status = %s';
			$args[] = $post_status;
		}

		if ( $exclude > 0 ) {
			$query .= ' AND ID != %d';
			$args[] = $exclude;
		}

		if ( ! empty( $args ) ) {
			return (int) $wpdb->get_var( $wpdb->prepare( $query, $args ) );
		}

		return 0;
	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}
Admin::instance();