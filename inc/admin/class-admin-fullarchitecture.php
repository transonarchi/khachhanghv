<?php
namespace HomeViet;

class Admin_Fullarchitecture {

	private static $instance = null;

	private function __construct() {

		if(is_admin()) {
			add_action( 'admin_enqueue_scripts', [$this, 'enqueue_scripts'] );

			add_action( 'add_meta_boxes', [$this, 'switch_boxes'] );
			
			add_filter( 'disable_months_dropdown', [$this, 'disable_months_dropdown'], 10, 2 );

			// add_action( 'manage_fullarchitecture_posts_custom_column', [ $this, 'custom_columns_value' ], 2, 2 );
			// add_filter( 'manage_fullarchitecture_posts_columns', [ $this, 'add_custom_columns_header' ] );

		}

	}



	public function custom_columns_value($column, $post_id) {
		switch ($column) {
			case 'phone_number':
				$post = get_post($post_id);
				echo esc_html($post->post_excerpt);
				break;
		}
	}

	public function add_custom_columns_header($columns) {
		
		$columns['phone_number'] = 'Số điện thoại';
		
		return $columns;
	}

	public function disable_months_dropdown($disabled, $post_type) {
		if($post_type=='fullarchitecture') {
			$disabled = true;
		}
		return $disabled;
	}


	public function post_content_editor($post) {
		wp_editor( self::unescape($post->post_content), 'content', [
			'tinymce' => true,
			'textarea_rows' => 15,
		] );
	}

	public function switch_boxes() {

		remove_meta_box(
			'slugdiv',
			'fullarchitecture',
			'normal'
		);

		remove_meta_box(
			'pageparentdiv',
			'fullarchitecture',
			'side'
		);

		/*
		remove_meta_box(
            'postexcerpt' // ID
        ,   'fullarchitecture'            // Screen, empty to support all post types
        ,   'normal'      // Context
        );

        add_meta_box(
            'postexcerpt2'     // Reusing just 'postexcerpt' doesn't work.
        ,   'Số điện thoại'    // Title
        ,   array ( $this, 'postexcerpt2' ) // Display function
        ,   'fullarchitecture'              // Screen, we use all screens with meta boxes.
        ,   'normal'          // Context
        ,   'core'            // Priority
        );
        */
	}

	public function postexcerpt2( $post ) {
    ?>
        <label class="screen-reader-text" for="excerpt">Số điện thoại</label>
        <input type="text" name="excerpt" value="<?php echo esc_attr( $post->post_excerpt ); ?>">
        <?php
    }

    public function enqueue_scripts($hook) {
		global $post_type;
		if(($hook=='post.php' || $hook=='edit.php') && $post_type=='fullarchitecture') {
			wp_enqueue_style( 'fullarchitecture', THEME_URI.'/assets/css/admin-fullarchitecture.css', [], '' );
			//wp_enqueue_script( 'fullarchitecture', THEME_URI.'/assets/js/admin-fullarchitecture.js', array('jquery'), '', false );
		}
	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Admin_Fullarchitecture::instance();