<?php
namespace HomeViet;

/**
 * Lớp cha của các NHÓM module kiểu thẻ sinh bằng vòng lặp từ 1 danh sách slug (vd MÁY 01..18, HẠNG MỤC).
 *
 * Mỗi phần tử của nhóm là 1 module kiểu thẻ cấu hình giống hệt "Bộ sưu tập" (collection): post type <slug>,
 * taxonomy <slug>_cat, quyền read_<slug>s / edit_<slug>s, option admin <slug>_*, template trang "<slug>.php".
 *
 * Thay vì chép mỗi module 10 chỗ như collection (custom-types, option Unyson, 2 lớp admin, CSS admin,
 * blacklist Duplicate Post, menu header, module.php...), lớp con chỉ khai báo:
 *  - build_slugs()   danh sách slug => tên hiển thị
 *  - MENU_TITLE, MENU_ICON, MENU_POSITION   menu admin cấp 1 gom cả nhóm
 *  - NONCE           nonce của ô "Tiêu đề ảnh thumbnail"
 * rồi gọi LopCon::instance() ở cuối file.
 *
 * Admin: không tạo 2 menu cấp 1 cho mỗi module mà gom vào 1 menu của nhóm,
 * mỗi module 2 menu con: "<Tên>" (danh sách) và "Nhóm <Tên>" (taxonomy).
 *
 * Lớp con hiện có: Machines (inc/class-machines.php), Building_Items (inc/class-building-items.php).
 */
abstract class Card_Group {

	/** Tiêu đề menu admin cấp 1 của nhóm. */
	const MENU_TITLE = '';

	/** Icon menu admin (dashicons-*). */
	const MENU_ICON = 'dashicons-screenoptions';

	/** Vị trí menu admin. */
	const MENU_POSITION = null;

	/** Nonce của ô "Tiêu đề ảnh thumbnail" trong trang sửa bài. */
	const NONCE = '';

	/** @var Card_Group[] lớp con => đối tượng */
	private static $instances = [];

	/** @var array<string,array<string,string>> lớp con => slugs() đã tính */
	private static $slugs = [];

	/** Slug làm menu cha (theo quyền người dùng hiện tại), tính 1 lần mỗi request. */
	private $menu_slug = null;

	/**
	 * Danh sách module của nhóm: slug => tên hiển thị.
	 *
	 * @return array<string,string>
	 */
	abstract protected static function build_slugs();

	public static function instance() {
		if ( ! isset( self::$instances[ static::class ] ) ) {
			self::$instances[ static::class ] = new static();
		}
		return self::$instances[ static::class ];
	}

	/**
	 * Danh sách module của nhóm: slug => tên hiển thị.
	 *
	 * @return array<string,string>
	 */
	public static function slugs() {
		if ( ! isset( self::$slugs[ static::class ] ) ) {
			self::$slugs[ static::class ] = static::build_slugs();
		}
		return self::$slugs[ static::class ];
	}

	public static function is_member( $slug ) {
		return is_string( $slug ) && isset( static::slugs()[ $slug ] );
	}

	/** Slug module của 1 taxonomy "<slug>_cat" trong nhóm, hoặc '' nếu không phải. */
	public static function slug_of_taxonomy( $taxonomy ) {
		if ( is_string( $taxonomy ) && substr( $taxonomy, -4 ) === '_cat' ) {
			$slug = substr( $taxonomy, 0, -4 );
			if ( static::is_member( $slug ) ) {
				return $slug;
			}
		}
		return '';
	}

	/**
	 * Các Card_Module của nhóm, cấu hình giống modules/collection/module.php.
	 * Gọi từ modules/<nhóm>/module.php (lúc đó Card_Module đã được nạp).
	 *
	 * @return \HomeViet\Modules\Card_Module[]
	 */
	public static function modules() {
		$modules = [];
		foreach ( static::slugs() as $slug => $title ) {
			$modules[] = new \HomeViet\Modules\Card_Module( $slug, [
				'title'        => $title,
				'urls'         => [ 'url' ],
				'url_labels'   => [ 'url' => 'Link dữ liệu' ],
				'info_view'    => 'info-brief',
				'modal_dialog' => 'modal-dialog modal-xl modal-dialog-scrollable',
			] );
		}
		return $modules;
	}

	protected function __construct() {
		// Cùng thời điểm với Custom_Types (after_setup_theme, priority 8).
		add_action( 'after_setup_theme', [ $this, 'register_types' ], 8 );

		// Option admin Unyson (thay cho file framework-customizations/theme/options/posts/<slug>.php).
		add_filter( 'fw_post_options', [ $this, 'post_options' ], 10, 2 );

		// Không chép trạng thái ẩn/loại bỏ khi nhân bản bài (plugin Duplicate Post).
		add_filter( 'duplicate_post_excludelist_filter', [ $this, 'duplicate_excludelist' ] );

		if ( is_admin() ) {
			add_action( 'admin_menu', [ $this, 'admin_menu' ] );
			add_filter( 'parent_file', [ $this, 'admin_parent_file' ] );
			add_filter( 'submenu_file', [ $this, 'admin_submenu_file' ] );
			add_action( 'admin_enqueue_scripts', [ $this, 'admin_enqueue' ] );
			add_action( 'add_meta_boxes', [ $this, 'remove_boxes' ] );
			add_filter( 'disable_months_dropdown', [ $this, 'disable_months_dropdown' ], 10, 2 );
			add_action( 'edit_form_before_permalink', [ $this, 'thumbnail_title_field' ] );

			if ( unyson_exists() ) {
				add_action( 'fw_save_post_options', [ $this, 'save_post' ], 15, 2 );
			} else {
				add_action( 'save_post', [ $this, 'save_post' ], 15, 2 );
			}

			foreach ( array_keys( static::slugs() ) as $slug ) {
				// Danh sách bài: cột "Phân nhóm" + cột "Ảnh" hiện tiêu đề ảnh khi không có ảnh
				add_filter( 'manage_' . $slug . '_posts_columns', [ $this, 'post_columns' ] );
				add_action( 'manage_' . $slug . '_posts_custom_column', [ $this, 'post_column_value' ], 10, 2 );
				add_filter( 'manage_edit-' . $slug . '_cat_columns', [ $this, 'term_columns' ] );
				add_action( 'created_' . $slug . '_cat', [ $this, 'term_auto_slug' ] );
			}
		}
	}

	/* ------------------------------------------------------------------ *
	 * Post type + taxonomy (giống collection trong inc/class-custom-types.php)
	 * ------------------------------------------------------------------ */

	public function register_types() {
		foreach ( static::slugs() as $slug => $name ) {
			register_post_type( $slug, [
				'labels'              => [
					'name'               => $name,
					'singular_name'      => $name,
					'add_new'            => 'Thêm mới ' . $name,
					'add_new_item'       => 'Thêm mới ' . $name,
					'edit_item'          => 'Sửa ' . $name,
					'new_item'           => $name . ' mới',
					'view_item'          => 'Xem ' . $name,
					'search_items'       => 'Tìm ' . $name,
					'not_found'          => 'Không có ' . $name . ' nào',
					'not_found_in_trash' => 'Không có ' . $name . ' nào trong Thùng rác',
					'parent_item_colon'  => $name . ' cấp trên:',
					'menu_name'          => $name,
					'all_items'          => $name,
				],
				'hierarchical'        => false,
				'public'              => true,
				'show_ui'             => true,
				'show_in_menu'        => false, // gom vào menu của nhóm (admin_menu)
				'show_in_admin_bar'   => false,
				'show_in_nav_menus'   => false,
				'publicly_queryable'  => false, // ẩn bài viết ở front-end
				'exclude_from_search' => true,  // loại khỏi kết quả tìm kiếm
				'has_archive'         => false,
				'query_var'           => true,
				'can_export'          => true,
				'rewrite'             => false,
				'capability_type'     => [ $slug, $slug . 's' ],
				'map_meta_cap'        => true,
				'supports'            => [ 'title', 'thumbnail' ],
			] );

			$cap = 'edit_' . $slug . 's';
			register_taxonomy( $slug . '_cat', $slug, [
				'hierarchical'      => true,
				'labels'            => [
					'name'          => 'Nhóm ' . $name,
					'singular_name' => 'Nhóm ' . $name,
					'search_items'  => 'Tìm Nhóm ' . $name,
					'all_items'     => 'Tất cả Nhóm ' . $name,
					'edit_item'     => 'Sửa Nhóm ' . $name,
					'update_item'   => 'Cập nhật Nhóm ' . $name,
					'add_new_item'  => 'Thêm Nhóm ' . $name . ' mới',
					'new_item_name' => 'Nhóm ' . $name . ' mới',
					'menu_name'     => 'Nhóm ' . $name,
				],
				'show_ui'           => true,
				'show_admin_column' => true, // cột "Phân nhóm" trong danh sách bài (post_columns), link lọc theo nhóm
				'query_var'         => false,
				'rewrite'           => false,
				'capabilities'      => [
					'manage_terms' => $cap,
					'edit_terms'   => $cap,
					'delete_terms' => $cap,
					'assign_terms' => $cap,
				],
				'public'            => false,
				'show_in_menu'      => false,
				'show_in_nav_menus' => false,
				'show_tagcloud'     => false,
			] );
		}
	}

	/* ------------------------------------------------------------------ *
	 * Option admin Unyson (giống framework-customizations/theme/options/posts/collection.php)
	 * ------------------------------------------------------------------ */

	/**
	 * Hook fw_post_options: trả về bộ option "<slug>_*" cho post type của nhóm.
	 * Unyson không thấy file options/posts/<slug>.php nên $options rỗng, filter này bổ sung.
	 */
	public function post_options( $options, $post_type ) {
		if ( ! static::is_member( $post_type ) ) {
			return $options;
		}

		$p = $post_type . '_';

		$files = [];
		for ( $i = 1; $i <= 5; $i++ ) {
			$files[ $p . 'file' . $i ] = [
				'label'       => 'File ' . $i,
				'type'        => 'upload',
				'images_only' => false,
			];
		}

		return [
			$post_type             => [
				'context' => 'advanced',
				'title'   => 'Thông mặc định',
				'type'    => 'box',
				'options' => [
					$p . 'phone'  => [ 'label' => 'Số điện thoại', 'type' => 'text' ],
					$p . 'note'   => [ 'label' => 'Ghi chú', 'type' => 'text' ],
					$p . 'zalo'   => [ 'label' => 'Link nhóm zalo', 'type' => 'text' ],
					$p . 'url'    => [ 'label' => 'Link gốc', 'type' => 'text' ],
					$p . 'pcpath' => [ 'label' => 'Thư mục', 'type' => 'text' ],
				],
			],
			$p . 'files'           => [
				'context' => 'advanced',
				'title'   => 'Các file',
				'type'    => 'box',
				'options' => $files,
			],
			$p . 'content'         => [
				'context' => 'advanced',
				'title'   => 'Đề bài',
				'type'    => 'box',
				'options' => [
					$p . 'content'       => [
						'label'         => '',
						'desc'          => '',
						'type'          => 'wp-editor',
						'value'         => '',
						'size'          => 'large',
						'editor_height' => '400',
						'media_buttons' => false,
					],
					$p . 'content_voice' => [
						'label'       => 'File voice',
						'type'        => 'upload',
						'images_only' => false,
						'files_ext'   => [ 'mp3', 'wav' ],
					],
				],
			],
		];
	}

	public function duplicate_excludelist( $meta_blacklist ) {
		foreach ( array_keys( static::slugs() ) as $slug ) {
			$meta_blacklist[] = '_' . $slug . '_removed';
			$meta_blacklist[] = '_' . $slug . '_hide';
		}
		return $meta_blacklist;
	}

	/* ------------------------------------------------------------------ *
	 * Menu admin: 1 menu cấp 1 cho cả nhóm, mỗi module 2 menu con
	 * ------------------------------------------------------------------ */

	/**
	 * Module dùng làm menu cha: module đầu tiên người dùng hiện tại có quyền sửa (mặc định module đầu danh sách).
	 *
	 * Menu cha phải mang quyền của chính module đó. Nếu cố định menu cha = module đầu (vd quyền edit_may01s), người chỉ có
	 * quyền module khác (vd edit_may11s) bị WordPress đổi menu cha sang menu con của họ nhưng vẫn giữ quyền edit_may01s;
	 * user_can_access_admin_page() không khớp được edit.php?post_type=may11 với menu con (nó so với "edit.php") nên
	 * kiểm tra quyền menu cha => "không có quyền" ở trang danh sách / nhóm, dù sửa từng bài vẫn được.
	 */
	protected function menu_slug() {
		if ( null === $this->menu_slug ) {
			$slugs           = array_keys( static::slugs() );
			$this->menu_slug = $slugs[0];
			foreach ( $slugs as $slug ) {
				if ( current_user_can( 'edit_' . $slug . 's' ) ) {
					$this->menu_slug = $slug;
					break;
				}
			}
		}
		return $this->menu_slug;
	}

	/** Slug menu cha = trang danh sách của module menu_slug(). */
	protected function parent_slug() {
		return 'edit.php?post_type=' . $this->menu_slug();
	}

	protected static function term_page( $slug ) {
		return 'edit-tags.php?taxonomy=' . $slug . '_cat&post_type=' . $slug;
	}

	public function admin_menu() {
		$parent = $this->parent_slug();
		add_menu_page( static::MENU_TITLE, static::MENU_TITLE, 'edit_' . $this->menu_slug() . 's', $parent, '', static::MENU_ICON, static::MENU_POSITION );

		foreach ( static::slugs() as $slug => $name ) {
			$cap = 'edit_' . $slug . 's';
			add_submenu_page( $parent, $name, $name, $cap, 'edit.php?post_type=' . $slug );
			add_submenu_page( $parent, 'Nhóm ' . $name, '— Nhóm ' . $name, $cap, static::term_page( $slug ) );
		}
	}

	/** Đang ở màn hình admin của 1 module trong nhóm => slug module, ngược lại ''. */
	protected function current_admin_slug() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return '';
		}
		if ( $screen->taxonomy ) {
			return static::slug_of_taxonomy( $screen->taxonomy );
		}
		return static::is_member( $screen->post_type ) ? $screen->post_type : '';
	}

	/** Hook parent_file: mở menu của nhóm khi đang ở trang của 1 module trong nhóm. */
	public function admin_parent_file( $parent_file ) {
		return $this->current_admin_slug() ? $this->parent_slug() : $parent_file;
	}

	/** Hook submenu_file: tô đậm đúng menu con (danh sách / nhóm) của module đang xem. */
	public function admin_submenu_file( $submenu_file ) {
		$slug = $this->current_admin_slug();
		if ( ! $slug ) {
			return $submenu_file;
		}
		$screen = get_current_screen();
		return $screen->taxonomy ? static::term_page( $slug ) : 'edit.php?post_type=' . $slug;
	}

	/* ------------------------------------------------------------------ *
	 * Màn hình sửa bài / taxonomy (giống Type_Catalog::POST_TYPES và Type_Catalog::TAXONOMIES)
	 * ------------------------------------------------------------------ */

	public function admin_enqueue( $hook ) {
		$slug = $this->current_admin_slug();
		if ( ! $slug ) {
			return;
		}

		if ( 'post.php' === $hook || 'post-new.php' === $hook || 'edit.php' === $hook ) {
			wp_enqueue_style( 'hv-admin-machine', THEME_URI . '/assets/css/admin-machine.css', [], filemtime( THEME_DIR . '/assets/css/admin-machine.css' ) );
		}
		if ( 'edit-tags.php' === $hook || 'term.php' === $hook ) {
			wp_enqueue_style( 'hv-manage-machine_cat', THEME_URI . '/assets/css/manage-machine_cat.css', [], filemtime( THEME_DIR . '/assets/css/manage-machine_cat.css' ) );
		}
	}

	public function remove_boxes() {
		foreach ( array_keys( static::slugs() ) as $slug ) {
			remove_meta_box( 'slugdiv', $slug, 'normal' );
			remove_meta_box( 'pageparentdiv', $slug, 'side' );
		}
	}

	public function disable_months_dropdown( $disabled, $post_type ) {
		return static::is_member( $post_type ) ? true : $disabled;
	}

	/** Hook edit_form_before_permalink: ô "Tiêu đề ảnh thumbnail" (meta _thumbnail_title, dùng chung với các module thẻ). */
	public function thumbnail_title_field( $post ) {
		if ( ! static::is_member( $post->post_type ) ) {
			return;
		}
		$thumbnail_title = get_post_meta( $post->ID, '_thumbnail_title', true );
		wp_nonce_field( static::NONCE, static::NONCE );
		?>
		<p><strong>TIÊU ĐỀ ẢNH THUMBNAIL</strong><textarea name="thumbnail_title" rows="3" class="large-text code" style="width: 100%;"><?php echo esc_textarea( $thumbnail_title ); ?></textarea><br><i>Sẽ hiển thị thay thế khi không có ảnh thumbnail</i></p>
		<?php
	}

	/** Lưu "Tiêu đề ảnh thumbnail". Hook fw_save_post_options (có Unyson) hoặc save_post. */
	public function save_post( $post_id, $post ) {
		if ( ! $post || ! static::is_member( $post->post_type ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST[ static::NONCE ], $_POST['thumbnail_title'] )
			|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ static::NONCE ] ) ), static::NONCE ) ) {
			return;
		}

		// update_post_meta tự unslash: slash lại để lưu đúng chuỗi người dùng nhập (kể cả dấu \)
		update_post_meta( $post_id, '_thumbnail_title', wp_slash( sanitize_textarea_field( wp_unslash( $_POST['thumbnail_title'] ) ) ) );
	}

	/**
	 * Hook manage_<slug>_posts_columns: đổi nhãn cột phân loại "Nhóm <Tên>" (show_admin_column) thành "Phân nhóm".
	 * WordPress đặt cột này sau "Tiêu đề", trước "Thời gian"; cột "Ảnh" do Admin::add_custom_columns_header() thêm.
	 */
	public function post_columns( $columns ) {
		foreach ( array_keys( static::slugs() ) as $slug ) {
			if ( isset( $columns[ 'taxonomy-' . $slug . '_cat' ] ) ) {
				$columns[ 'taxonomy-' . $slug . '_cat' ] = 'Phân nhóm';
			}
		}
		return $columns;
	}

	/**
	 * Hook manage_<slug>_posts_custom_column: cột "Ảnh" không có ảnh thì hiện "Tiêu đề ảnh thumbnail"
	 * (meta _thumbnail_title, giống thẻ ngoài front-end). Có ảnh thì Admin::custom_columns_value() đã in ảnh.
	 */
	public function post_column_value( $column, $post_id ) {
		if ( 'thumbnail' !== $column || has_post_thumbnail( $post_id ) ) {
			return;
		}
		$title = trim( (string) get_post_meta( $post_id, '_thumbnail_title', true ) );
		if ( '' !== $title ) {
			echo '<div class="hv-thumbnail-title">' . nl2br( esc_html( $title ) ) . '</div>';
		}
	}

	public function term_columns( $columns ) {
		unset( $columns['description'], $columns['slug'] );
		if ( isset( $columns['posts'] ) ) {
			$columns['posts'] = 'Đếm';
		}
		return $columns;
	}

	/** Slug nhóm = thời điểm tạo (giống các taxonomy <x>_cat khác). */
	public function term_auto_slug( $term_id ) {
		global $wpdb;
		$wpdb->update( $wpdb->terms, [ 'slug' => current_time( 'U' ) ], [ 'term_id' => $term_id ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		clean_term_cache( $term_id );
	}
}
