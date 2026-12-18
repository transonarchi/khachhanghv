<?php
namespace HomeViet\Modules;

/**
 * Kiểu module "lưới thẻ" (card grid):
 *  - Phần tử là 1 post type, nhóm theo taxonomy <slug>_cat (accordion mỗi nhóm).
 *  - Mỗi thẻ có: dữ liệu mặc định do admin nhập (Unyson post options) màu xanh,
 *    dữ liệu "áp dụng" nhập nhanh ngoài trang (post meta _data) màu đỏ.
 *  - Thao tác: sửa nhanh (modal), ẩn/hiện, loại bỏ/sử dụng, kéo-thả sắp xếp, đẩy lên đầu/xuống cuối.
 *
 * Trước đây mỗi module kiểu này là 1 shortcode ~880 dòng PHP + 370 dòng view + 490 dòng JS,
 * chép y nguyên rồi đổi tên (cuong, exterior, filming, furniture, ngoc, regulation, và nhóm
 * facebook, google, tiktok, website, zalo, idea, notion, supervision, ts24k).
 * Nay toàn bộ logic nằm ở đây + modules/_card/, mỗi module chỉ còn 1 file cấu hình modules/<slug>/module.php.
 *
 * Khác biệt giữa các module được mô tả bằng cấu hình (không phải chép code):
 *  - 'option_prefix' : tiền tố khóa Unyson post option của dữ liệu mặc định (mặc định = slug)
 *  - 'procs'         : số mốc ngày (proc1..procN)
 *  - 'urls'          : danh sách khóa link (url1..url5)
 *  - 'files'         : số file (file1..fileN)
 *  - 'contents'      : số nội dung áp dụng phụ (content1..contentN), mỗi cái 1 nút "1".."N" cạnh nút "ÁP DỤNG".
 *                      Mặc định 5 cho mọi module thẻ (giống module View/nhóm, xem class-applied-contents.php); posting: 2
 *  - 'content_labels': tên nút/tab của nội dung áp dụng thay cho "ÁP DỤNG", "1".."N" (vd posting: Tiktok, Facebook, Youtube)
 *  - 'form_fields'   : các ô chữ trong form sửa nhanh (mặc định phone, note, zalo)
 *  - 'url_labels', 'info_view', 'content_filter', 'editor_height', 'modal_dialog': khác biệt giao diện nhỏ
 *    (xem defaults()). Nhóm facebook/zalo/idea... dùng urls ['url'] + info_view 'info-brief'.
 */
class Card_Module extends Module {

	protected function defaults() {
		return array_merge( parent::defaults(), [
			'option_prefix' => $this->slug,
			'procs'         => 4,
			'urls'          => [ 'url1', 'url2', 'url3', 'url4', 'url5' ],
			'files'         => 5,
			// Số nội dung áp dụng phụ content1..contentN (nút "1".."N" hoạt động giống "ÁP DỤNG"). 0 = không có.
			'contents'      => 5,
			// Tên nút/tab nội dung áp dụng: [0 => tên nút nội dung chính, 1..N => tên nút content1..contentN].
			// Thiếu khóa nào thì dùng tên mặc định: "ÁP DỤNG" cho nội dung chính, số thứ tự cho nội dung phụ.
			'content_labels' => [],
			// Ô chữ trong form sửa nhanh (khóa trong _data => nhãn). Khóa bỏ khỏi đây thì không hiện trong form
			// và được lưu rỗng khi bấm Lưu.
			'form_fields'    => [
				'phone' => 'Số điện thoại',
				'note'  => 'Ghi chú',
				'zalo'  => 'Link nhóm zalo',
			],
			'editor_height' => '560',
			// Nhãn ô link trong form sửa nhanh, vd ['url' => 'Link dữ liệu']. Không khai báo => "Link 1".."Link 5".
			'url_labels'     => [],
			// View phần thông tin dưới ảnh: 'info' (nút bấm, có Link 1..5) | 'info-brief' (chữ, chỉ "Link dữ liệu")
			'info_view'      => 'info',
			// Hàm định dạng "Nội dung áp dụng": wp_format_content | wp_get_the_content (chạy filter the_content)
			'content_filter' => 'wp_format_content',
			'modal_dialog'   => 'modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable',
		] );
	}

	/* ------------------------------------------------------------------ *
	 * Dữ liệu (Repository)
	 * ------------------------------------------------------------------ */

	/**
	 * Khóa của dữ liệu "áp dụng" (_data) và giá trị rỗng mặc định.
	 * Thứ tự khóa giữ đúng như $default của shortcode cũ.
	 */
	public function data_schema() {
		$schema = [ 'content' => '' ];
		for ( $i = 1; $i <= $this->args['procs']; $i++ ) {
			$schema[ 'proc' . $i . '_label' ] = '';
			$schema[ 'proc' . $i ]            = '';
		}
		$schema['phone'] = '';
		$schema['note']  = '';
		$schema['zalo']  = '';
		foreach ( $this->args['urls'] as $key ) {
			$schema[ $key ] = '';
		}
		foreach ( $this->file_keys() as $key ) {
			$schema[ $key ] = '';
		}
		// Thêm ở cuối để thứ tự các khóa cũ không đổi
		foreach ( $this->content_keys() as $key ) {
			$schema[ $key ] = '';
		}
		return $schema;
	}

	/**
	 * Khóa các nội dung áp dụng phụ: [số nút => khóa], vd [1 => 'content1', ..., 5 => 'content5'].
	 */
	public function content_keys() {
		$keys = [];
		for ( $i = 1; $i <= (int) $this->args['contents']; $i++ ) {
			$keys[ $i ] = 'content' . $i;
		}
		return $keys;
	}

	/**
	 * Tên nút (và tab trong form) của 1 nội dung áp dụng: $n = 0 là nội dung chính, 1..N là content1..contentN.
	 */
	public function content_label( $n ) {
		$labels = (array) $this->args['content_labels'];
		if ( isset( $labels[ $n ] ) && '' !== $labels[ $n ] ) {
			return (string) $labels[ $n ];
		}
		return 0 === $n ? 'ÁP DỤNG' : (string) $n;
	}

	/**
	 * Tiêu đề popover của 1 nội dung áp dụng. Giữ nguyên tiêu đề cũ khi module không đặt tên nút.
	 */
	public function content_title( $n ) {
		$labels = (array) $this->args['content_labels'];
		if ( isset( $labels[ $n ] ) && '' !== $labels[ $n ] ) {
			return 'Nội dung ' . $labels[ $n ];
		}
		return 0 === $n ? 'Nội dung áp dụng' : 'Nội dung áp dụng ' . $n;
	}

	public function file_keys() {
		$keys = [];
		for ( $i = 1; $i <= $this->args['files']; $i++ ) {
			$keys[] = 'file' . $i;
		}
		return $keys;
	}

	public function proc_numbers() {
		return $this->args['procs'] > 0 ? range( 1, $this->args['procs'] ) : [];
	}

	/**
	 * Dữ liệu mặc định do admin nhập trong trang sửa bài (Unyson post options "<prefix>_<khóa>").
	 */
	public function get_default_data( $id ) {
		$prefix = $this->args['option_prefix'] . '_';
		$keys   = array_merge(
			[ 'content', 'content_voice', 'url', 'zalo', 'phone', 'note', 'pcpath' ],
			$this->args['urls'],
			$this->file_keys()
		);

		$default = [];
		foreach ( $keys as $key ) {
			$default[ $key ] = fw_get_db_post_option( $id, $prefix . $key );
		}
		return $default;
	}

	/** Dữ liệu "áp dụng" nhập nhanh ngoài trang (post meta _data), luôn đủ khóa. */
	public function get_data( $id ) {
		$data = get_post_meta( $id, '_data', true );
		if ( empty( $data ) || ! is_array( $data ) ) {
			$data = [];
		}
		return $data + $this->data_schema();
	}

	public function set_data( $id, array $data ) {
		return update_post_meta( $id, '_data', $data );
	}

	public function is_removed( $id ) {
		return get_post_meta( $id, '_' . $this->slug . '_removed', true ) === 'yes';
	}

	/** "active" (đang hiện) khi meta _<slug>_hide = 'no'. Chưa có meta => đang ẩn (giữ logic cũ). */
	public function is_active( $id ) {
		return get_post_meta( $id, '_' . $this->slug . '_hide', true ) === 'no';
	}

	/**
	 * File mặc định (Unyson upload: mảng ['attachment_id'=>..,'url'=>..]) => [số thứ tự => attachment_id]
	 */
	public function default_files( array $default ) {
		$files = [];
		foreach ( $this->file_keys() as $key ) {
			if ( ! empty( $default[ $key ]['attachment_id'] ) ) {
				$files[ substr( $key, 4 ) ] = absint( $default[ $key ]['attachment_id'] );
			}
		}
		return $files;
	}

	/**
	 * File "áp dụng" (_data lưu thẳng attachment ID) => [số thứ tự => attachment_id]
	 *
	 * SỬA LỖI: view cũ đọc $file['attachment_id'] trên giá trị là số nguyên => link "File N" màu đỏ
	 * luôn có href rỗng (bấm vào chỉ tải lại trang).
	 */
	public function data_files( array $data ) {
		$files = [];
		foreach ( $this->file_keys() as $key ) {
			if ( ! empty( $data[ $key ] ) ) {
				$files[ substr( $key, 4 ) ] = absint( $data[ $key ] );
			}
		}
		return $files;
	}

	/* ------------------------------------------------------------------ *
	 * Hiển thị
	 * ------------------------------------------------------------------ */

	/**
	 * Nạp 1 view trong modules/_card/views với các biến truyền vào.
	 */
	public function view( $name, array $vars = [] ) {
		$m = $this; // biến $m dùng trong view
		extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract
		ob_start();
		include THEME_DIR . '/modules/_card/views/' . $name . '.php';
		return ob_get_clean();
	}

	public function render( array $atts = [] ) {
		$this->rendered = true;

		$groups = [];
		$cats   = get_terms( [ 'taxonomy' => $this->taxonomy(), 'parent' => 0 ] );

		if ( $cats && ! is_wp_error( $cats ) ) {
			foreach ( $cats as $key => $cat ) {
				$ids = get_posts( [
					'post_type'      => $this->post_type(),
					'posts_per_page' => -1,
					'post_status'    => 'publish',
					'fields'         => 'ids',
					'tax_query'      => [
						'cat' => [
							'taxonomy' => $this->taxonomy(),
							'field'    => 'id',
							'terms'    => [ $cat->term_id ],
						],
					],
					'orderby'        => [
						'menu_order' => 'ASC',
						'date'       => 'DESC',
						'ID'         => 'DESC',
					],
				] );

				if ( $ids ) {
					// Nạp sẵn meta của cả nhóm trong 1 truy vấn (bản cũ: mỗi thẻ vài truy vấn get_post_meta)
					update_meta_cache( 'post', $ids );
					$groups[] = [ 'key' => $key, 'cat' => $cat, 'ids' => $ids ];
				}
			}
		}

		if ( ! $cats || is_wp_error( $cats ) ) {
			return '';
		}

		return $this->view( 'grid', [ 'groups' => $groups ] );
	}

	protected function footer_html() {
		return $this->view( 'modal' );
	}

	protected function enqueue_assets() {
		$base_dir = THEME_DIR . '/modules/_card/assets/';
		$base_uri = THEME_URI . '/modules/_card/assets/';

		// CSS dùng chung cho mọi module kiểu thẻ, tên class phụ thuộc slug => thay {slug} rồi in inline.
		wp_register_style( 'hv-card-module', false, [ 'jquery-ui-theme' ], null );
		wp_enqueue_style( 'hv-card-module' );
		$css = file_get_contents( $base_dir . 'card.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		wp_add_inline_style( 'hv-card-module', str_replace( '{slug}', $this->slug, $css ) );

		wp_enqueue_script(
			'hv-card-module',
			$base_uri . 'card.js',
			[ 'jquery', 'jquery-ui-sortable' ],
			filemtime( $base_dir . 'card.js' ),
			true
		);
		wp_add_inline_script( 'hv-card-module', 'HVCardModule(' . wp_json_encode( $this->slug ) . ');' );
	}

	/* ------------------------------------------------------------------ *
	 * REST API: theme-api/v1/<slug>/...
	 * (đường dẫn, tham số và định dạng trả về giữ nguyên để JS không phải đổi hành vi)
	 * ------------------------------------------------------------------ */

	public function register_routes() {
		$s = $this->slug;

		$this->route( 'edit-form', \WP_REST_Server::READABLE, [ $this, 'rest_edit_form' ], [ $s => $this->arg_id() ] );
		$this->route( 'get-info', \WP_REST_Server::READABLE, [ $this, 'rest_get_info' ], [ $s => $this->arg_id() ] );
		$this->route( 'update', \WP_REST_Server::CREATABLE, [ $this, 'rest_update' ] );
		$this->route( 'toggle-hide', \WP_REST_Server::CREATABLE, [ $this, 'rest_toggle_hide' ], [ $s => $this->arg_id() ] );
		$this->route( 'toggle', \WP_REST_Server::CREATABLE, [ $this, 'rest_toggle' ], [ $s => $this->arg_id() ] );
		$this->route( 'sort', \WP_REST_Server::CREATABLE, [ $this, 'rest_sort' ], [ 'ids' => $this->arg_ids() ] );
		$this->route( 'arrange-item', 'POST', [ $this, 'rest_arrange_item' ], [
			'id'        => $this->arg_id(),
			'ids'       => $this->arg_ids(),
			'direction' => [
				'required'          => true,
				'validate_callback' => function ( $param ) { return in_array( $param, [ 'start', 'end' ], true ); },
				'sanitize_callback' => 'sanitize_key',
			],
		] );
	}

	public function rest_edit_form( \WP_REST_Request $request ) {
		$post = $this->get_item_or_error( $request->get_param( $this->slug ) );
		if ( is_wp_error( $post ) ) {
			return $post;
		}

		return $this->ok( [
			'form' => $this->view( 'form', [ 'id' => $post->ID, 'data' => $this->get_data( $post->ID ) ] ),
		] );
	}

	public function rest_get_info( \WP_REST_Request $request ) {
		$post = $this->get_item_or_error( $request->get_param( $this->slug ) );
		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$id      = $post->ID;
		$default = $this->get_default_data( $id );
		$data    = $this->get_data( $id );

		$response = [
			'content' => $this->view( 'content-applied', [ 'data' => $data ] ),
			'info'    => $this->view( $this->args['info_view'], [ 'id' => $id, 'default' => $default, 'data' => $data ] ),
			'zalo'    => $this->view( 'zalo', [ 'default' => $default, 'data' => $data ] ),
		];
		foreach ( $this->proc_numbers() as $n ) {
			$response[ 'proc' . $n ] = $this->view( 'proc', [ 'n' => $n, 'data' => $data ] );
		}

		return $this->ok( $response );
	}

	public function rest_update( \WP_REST_Request $request ) {
		$s    = $this->slug;
		$post = $this->get_item_or_error( $request->get_param( $s ) );
		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$get = function ( $key, $sanitize ) use ( $request, $s ) {
			$name = $s . '_' . $key;
			return $request->has_param( $name ) ? call_user_func( $sanitize, $request->get_param( $name ) ) : '';
		};

		// Ô chữ (phone, note, zalo) không có trong form của module ('form_fields') thì luôn lưu rỗng,
		// kể cả khi request tự gửi lên (vd posting bỏ "Link nhóm zalo").
		$hidden_text = array_diff( [ 'phone', 'note', 'zalo' ], array_keys( (array) $this->args['form_fields'] ) );

		$new = [];
		foreach ( array_keys( $this->data_schema() ) as $key ) {
			if ( in_array( $key, $hidden_text, true ) ) {
				$new[ $key ] = '';
			} elseif ( 'content' === $key || in_array( $key, $this->content_keys(), true ) ) {
				$new[ $key ] = $get( $key, 'wp_kses_post' );
			} elseif ( in_array( $key, $this->args['urls'], true ) ) {
				$new[ $key ] = $get( $key, 'sanitize_url' );
			} elseif ( in_array( $key, $this->file_keys(), true ) ) {
				$value       = $get( $key, 'absint' );
				$new[ $key ] = $value ? $value : '';
			} else {
				$new[ $key ] = $get( $key, 'sanitize_text_field' );
			}
		}

		$this->set_data( $post->ID, $new );

		return $this->ok( [ 'msg' => '<p class="text-success">Đã lưu</p>' ] );
	}

	/** Loại bỏ / sử dụng lại. status: 1 = vừa loại bỏ, -1 = vừa sử dụng lại. */
	public function rest_toggle( \WP_REST_Request $request ) {
		$post = $this->get_item_or_error( $request->get_param( $this->slug ) );
		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$removed = $this->is_removed( $post->ID );
		update_post_meta( $post->ID, '_' . $this->slug . '_removed', $removed ? 'no' : 'yes' );

		return $this->ok( [ 'status' => $removed ? -1 : 1 ] );
	}

	/** Ẩn / hiện. status: 1 = vừa ẩn, -1 = vừa hiện. */
	public function rest_toggle_hide( \WP_REST_Request $request ) {
		$post = $this->get_item_or_error( $request->get_param( $this->slug ) );
		if ( is_wp_error( $post ) ) {
			return $post;
		}

		$active = $this->is_active( $post->ID );
		update_post_meta( $post->ID, '_' . $this->slug . '_hide', $active ? 'yes' : 'no' );

		return $this->ok( [ 'status' => $active ? 1 : -1 ] );
	}

	/** Kéo-thả: lưu menu_order theo thứ tự ids. */
	public function rest_sort( \WP_REST_Request $request ) {
		$ids = (array) $request->get_param( 'ids' );

		if ( empty( $ids ) ) {
			return new \WP_Error( 'rest_items_is_empty', 'Không có danh sách cần sắp xếp.', [ 'status' => 404 ] );
		}

		$this->save_order( $ids );

		return $this->ok( [] );
	}

	/** Đẩy 1 phần tử lên đầu / xuống cuối danh sách. */
	public function rest_arrange_item( \WP_REST_Request $request ) {
		$id        = absint( $request->get_param( 'id' ) );
		$ids       = (array) $request->get_param( 'ids' );
		$direction = $request->get_param( 'direction' );

		if ( ! ( get_post( $id ) instanceof \WP_Post ) ) {
			return new \WP_Error( 'rest_' . $this->slug . '_incorrect', 'Phần tử không hợp lệ.', [ 'status' => 404 ] );
		}

		$ids = array_values( array_diff( $ids, [ $id ] ) );
		if ( 'start' === $direction ) {
			array_unshift( $ids, $id );
		} else {
			$ids[] = $id;
		}

		$this->save_order( $ids );

		return $this->ok( [ 'ids' => $ids ], 'Đã sắp xếp' );
	}
}
