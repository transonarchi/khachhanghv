<?php
namespace HomeViet;

class Admin_Mconstruction {

	private static $instance = null;

	private function __construct() {

		if(is_admin()) {

			add_action( 'admin_notices', [$this, 'check_duplicate_notice'] );
			
			add_action( 'add_meta_boxes', [$this, 'switch_boxes'] );
			
			add_filter( 'disable_months_dropdown', [$this, 'disable_months_dropdown'], 10, 2 );

			add_action( 'manage_mconstruction_posts_custom_column', [ $this, 'custom_columns_value' ], 2, 2 );
			add_filter( 'manage_mconstruction_posts_columns', [ $this, 'add_custom_columns_header' ] );

			if(unyson_exists()) {
				add_action( 'fw_save_post_options', [$this, 'save_mconstruction_15'], 15, 2 );
			} else {
				add_action( 'save_post_mconstruction', [$this, 'save_mconstruction_15'], 15, 2 );
			}
		}

	}

	public function check_duplicate_notice() {
		if (!isset($_GET['duplicate'])) {
			return;
		}

		echo '<div class="notice notice-error is-dismissible">
				<p>Trùng lặp URL web hoặc URL facebook.</p>
			</div>';
	}

	public function save_mconstruction_15($post_id, $post) {
		if ($post->post_type!='mconstruction') return;

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_mconstruction', $post_id ) ) {
			return;
		}


		if(isset($_POST['fw_options']['web']) && isset($_POST['fw_options']['fb'])) {
			global $wpdb;
			//$domain_web = get_domain($_POST['fw_options']['web']);
			$domain_web = untrailingslashit($_POST['fw_options']['web']);
			$fb_page_url = normalize_facebook_page_url($_POST['fw_options']['fb']);
			
			$web_exists = ($domain_web!='' && self::web_exists($domain_web, $post_id));
			$fb_exists = ($fb_page_url!='' && self::fb_exists($fb_page_url, $post_id));

			if($web_exists || $fb_exists) {
				$wpdb->update( $wpdb->posts, ['post_status'=>'draft'], ['ID'=>$post_id] );
				wp_cache_delete( $post_id, 'posts' );
				// Thêm query ?duplicate=1 khi redirect sau khi lưu
				add_filter('redirect_post_location', function($location) {
					return add_query_arg('duplicate', 1, $location);
				});
			}

			update_post_meta($post_id, '_domain_web', $domain_web);
			update_post_meta($post_id, '_fb_page_url', $fb_page_url);
		}

	}

	public static function fb_exists($fb_page_url, $exclude=0) {
		$args = [
			'post_type'=>'mconstruction',
			'posts_per_page'=>1,
			'fields'=>'ids',
			'meta_key'=>'_fb_page_url',
			'meta_value'=>$fb_page_url,
			'post_status'=>['publish']
		];
		if($exclude) {
			$args['post__not_in'] = [$exclude];
		}

		$check = new \WP_Query( $args );

		if($check->have_posts()) {
			return true;
		}

		return false;
	}

	public static function web_exists($domain_web, $exclude=0) {
		$args = [
			'post_type'=>'mconstruction',
			'posts_per_page'=>1,
			'fields'=>'ids',
			'meta_key'=>'_domain_web',
			'meta_value'=>$domain_web,
			'post_status'=>['publish']
		];
		if($exclude) {
			$args['post__not_in'] = [$exclude];
		}

		$check = new \WP_Query( $args );

		if($check->have_posts()) {
			return true;
		}

		return false;
	}


	public function custom_columns_value($column, $post_id) {
		switch ($column) {
			case 'gurl':
				echo esc_html(fw_get_db_post_option($post_id, 'mconstruction_zalo'));
				break;
			case 'last_date':
				echo esc_html(fw_get_db_post_option($post_id, 'last_date'));
				break;
			case 'end_date':
				echo esc_html(fw_get_db_post_option($post_id, 'end_date'));
				break;
		}
	}

	public function add_custom_columns_header($columns) {
		
		//$columns['gurl'] = 'Link nhóm zalo';
		$columns['last_date'] = 'Ngày save cũ nhất';
		$columns['end_date'] = 'Ngày save mới nhất';
		
		return $columns;
	}

	public function disable_months_dropdown($disabled, $post_type) {
		if($post_type=='mconstruction') {
			$disabled = true;
		}
		return $disabled;
	}


	public function switch_boxes() {

		remove_meta_box(
			'slugdiv',
			'mconstruction',
			'normal'
		);

		remove_meta_box(
			'pageparentdiv',
			'mconstruction',
			'side'
		);

	}



	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Admin_Mconstruction::instance();