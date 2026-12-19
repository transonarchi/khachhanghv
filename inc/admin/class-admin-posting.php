<?php
namespace HomeViet;

class Admin_Postings {

	private static $instance = null;

	private function __construct() {

		if(is_admin()) {
			
			add_action( 'add_meta_boxes', [$this, 'switch_boxes'] );
			
			add_filter( 'disable_months_dropdown', [$this, 'disable_months_dropdown'], 10, 2 );

		}

	}



	public function disable_months_dropdown($disabled, $post_type) {
		if($post_type=='posting') {
			$disabled = true;
		}
		return $disabled;
	}


	public function switch_boxes() {

		remove_meta_box(
			'slugdiv',
			'posting',
			'normal'
		);

		remove_meta_box(
			'pageparentdiv',
			'posting',
			'side'
		);

	}



	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Admin_Postings::instance();