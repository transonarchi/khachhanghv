<?php
namespace HomeViet;

final class Custome_Taxonomy_Order_Ne {
	
	private static $instance = null;

	private function __construct() {
		add_filter( 'customtaxorder_get_taxonomies', [$this, 'customtaxorder_get_taxonomies'] );
		
		add_action('admin_print_styles', [$this, 'customtaxorder_css'] );

		// if (is_admin() && isset($_GET['page']) ) {
		// 	$pos_page = sanitize_text_field( $_GET['page'] );
		// 	if ( $pos_page == 'customtaxorder-passwords' ) {
		// 		add_filter('get_terms', [$this, 'get_terms'], 10);
		// 	}
		// }
		
		add_filter('customtaxorder_custom_cap_province', function($cap){
			$cap = 'manage_provinces';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_passwords', function($cap){
			$cap = 'manage_passwordss';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_econstruction_cat', function($cap){
			$cap = 'edit_econstructions';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_bidconstruction_cat', function($cap){
			$cap = 'edit_bidconstructions';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_advisory_cat', function($cap){
			$cap = 'edit_advisorys';
			return $cap;
		});
		add_filter('customtaxorder_custom_cap_avproject', function($cap){
			$cap = 'edit_advisorys';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_cpricing_cat', function($cap){
			if(current_user_can( 'edit_cprovinces' )) {
				$cap = 'edit_cprovinces';
			} else {
				$cap = 'edit_cpricings';
			}
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_cprogress_cat', function($cap){
			$cap = 'edit_cprogresss';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_bidopening_cat', function($cap){
			$cap = 'edit_bidopenings';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_efurniture_cat', function($cap){
			$cap = 'edit_efurnitures';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_bidfurniture_cat', function($cap){
			$cap = 'edit_bidfurnitures';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_pprogress_cat', function($cap){
			$cap = 'edit_pprogresss';
			return $cap;
		});
		add_filter('customtaxorder_custom_cap_ppcustomer', function($cap){
			$cap = 'edit_pprogresss';
			return $cap;
		});
		add_filter('customtaxorder_custom_cap_xuonggo_cat', function($cap){
			$cap = 'edit_xuonggos';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_document_cat', function($cap){
			$cap = 'edit_documents';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_collaboration_cat', function($cap){
			$cap = 'edit_collaborations';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_dprogress_cat', function($cap){
			$cap = 'edit_dprogresss';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_design_cat', function($cap){
			$cap = 'edit_designs';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_expert_cat', function($cap){
			$cap = 'edit_experts';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_contract_cat', function($cap){
			$cap = 'edit_contracts';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_gzalo_cat', function($cap){
			$cap = 'edit_gzalos';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_media_cat', function($cap){
			$cap = 'edit_medias';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_work_cat', function($cap){
			$cap = 'edit_works';
			return $cap;
		});
		add_filter('customtaxorder_custom_cap_employee', function($cap){
			$cap = 'edit_works';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_taxation_cat', function($cap){
			$cap = 'edit_taxations';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_recruitment_cat', function($cap){
			$cap = 'edit_recruitments';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_video_cat', function($cap){
			$cap = 'edit_videos';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_zalo_cat', function($cap){
			$cap = 'edit_zalos';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_facebook_cat', function($cap){
			$cap = 'edit_facebooks';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_google_cat', function($cap){
			$cap = 'edit_googles';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_advert_cat', function($cap){
			$cap = 'edit_adverts';
			return $cap;
		});
		add_filter('customtaxorder_custom_cap_version', function($cap){
			$cap = 'edit_adverts';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_billboard_cat', function($cap){
			$cap = 'edit_billboards';
			return $cap;
		});
		add_filter('customtaxorder_custom_cap_construct', function($cap){
			$cap = 'edit_billboards';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_event_cat', function($cap){
			$cap = 'edit_events';
			return $cap;
		});
		add_filter('customtaxorder_custom_cap_customer', function($cap){
			$cap = 'edit_events';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_investment_cat', function($cap){
			$cap = 'edit_investments';
			return $cap;
		});
		add_filter('customtaxorder_custom_cap_investor', function($cap){
			$cap = 'edit_investments';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_contact_cat', function($cap){
			$cap = 'edit_contacts';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_cservice_cat', function($cap){
			$cap = 'edit_cservices';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_concept_cat', function($cap){
			$cap = 'edit_concepts';
			return $cap;
		});
		add_filter('customtaxorder_custom_cap_cstyle', function($cap){
			$cap = 'edit_concepts';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_ispec_cat', function($cap){
			$cap = 'edit_ispecs';
			return $cap;
		});
		add_filter('customtaxorder_custom_cap_istyle', function($cap){
			$cap = 'edit_ispecs';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_interior_cat', function($cap){
			$cap = 'edit_interiors';
			return $cap;
		});
		add_filter('customtaxorder_custom_cap_interior_project', function($cap){
			$cap = 'edit_interiors';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_espec_cat', function($cap){
			$cap = 'edit_especs';
			return $cap;
		});
		add_filter('customtaxorder_custom_cap_estyle', function($cap){
			$cap = 'edit_especs';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_architecture_cat', function($cap){
			$cap = 'edit_architectures';
			return $cap;
		});
		add_filter('customtaxorder_custom_cap_architecture_project', function($cap){
			$cap = 'edit_architectures';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_branding_cat', function($cap){
			$cap = 'edit_brandings';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_connection_cat', function($cap){
			$cap = 'edit_connections';
			return $cap;
		});
		add_filter('customtaxorder_custom_cap_ocontractor', function($cap){
			$cap = 'edit_connections';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_branch_cat', function($cap){
			$cap = 'edit_branchs';
			return $cap;
		});
		add_filter('customtaxorder_custom_cap_company', function($cap){
			$cap = 'edit_branchs';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_business_cat', function($cap){
			$cap = 'edit_businesss';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_abi_cat', function($cap){
			$cap = 'edit_abis';
			return $cap;
		});
		add_filter('customtaxorder_custom_cap_abi_type', function($cap){
			$cap = 'edit_abis';
			return $cap;
		});

		add_filter('customtaxorder_custom_cap_plan_cat', function($cap){
			$cap = 'edit_plans';
			return $cap;
		});
	}

	public function get_terms($_terms) {
		remove_filter('get_terms', [$this, 'get_terms'], 10);
		//debug_log($terms);
		$terms = [];

		if(!empty($_terms)) {
			foreach ($_terms as $key => $value) {
				$term = $value;
				$term->name = strip_tags($value->description).' ('.$value->name.')';
				$terms[] = $term;
			}
		}
		
		return $terms;
	}

	public function customtaxorder_css() {
		if ( isset($_GET['page']) ) {
			$pos_page = sanitize_text_field( $_GET['page'] );
			if ( $pos_page == 'customtaxorder' ) {
				?>
				<style>
					.customtaxorder .order-widget ul li.lineitem:first-child {
						display: none;
					}
				</style>
				<?PHP
			}
		}
	}

	public function customtaxorder_get_taxonomies($taxonomies) {
		//debug_log(array_keys($taxonomies));

		unset($taxonomies['category']);
		unset($taxonomies['post_tag']);
		unset($taxonomies['nav_menu']);
		unset($taxonomies['link_category']);
		unset($taxonomies['post_format']);
		unset($taxonomies['wp_theme']);
		unset($taxonomies['wp_template_part_area']);
		unset($taxonomies['wp_pattern_category']);
		unset($taxonomies['wp_theme']);

		return $taxonomies;
	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Custome_Taxonomy_Order_Ne::instance();