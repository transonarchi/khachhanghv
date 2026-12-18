<?php
namespace HomeViet\Modules;

/**
 * Lớp cơ sở cho module vẽ bằng views/view.php (các chức năng trước đây là shortcode Unyson, giữ nguyên logic nghiệp vụ).
 * Trang của module là page template ảo (Registry), không còn shortcode hay file template ở thư mục gốc theme.
 *
 * Mỗi module nằm trong modules/<slug>/:
 *   module.php               cấu hình (tên, template, CSS/JS...) + return new HV_<Slug>_Module('<slug>', [...])
 *   class-<slug>-module.php   lớp nghiệp vụ
 *   views/view.php            giao diện chính
 *   (Nhóm module giống hệt nhau chỉ khác slug dùng chung 1 lớp + view trong modules/_shared/families/<nhóm>/,
 *    khi đó thư mục module chỉ còn module.php.)
 *   static/                   CSS/JS riêng (module giống hệt nhau dùng file mẫu trong modules/_shared/)
 *
 * Lớp này lo: vẽ view, nạp CSS/JS, in modal, đăng ký REST.
 * Các phương thức trùng lặp giữa các module (sort, arrange_item, sanitize_ids...) được kéo lên đây
 * (refactoring "Pull Up Method") để mỗi module chỉ còn phần riêng của nó.
 */
abstract class View_Module extends Module {

	/** Giá trị mặc định của dữ liệu "áp dụng" (mỗi module tự khai báo, giữ tên thuộc tính cũ). */
	public $default = [];

	public function dir( $rel = '' ) {
		return THEME_DIR . '/modules/' . $this->slug . ( $rel ? '/' . ltrim( $rel, '/' ) : '' );
	}

	public function uri( $rel = '' ) {
		return THEME_URI . '/modules/' . $this->slug . ( $rel ? '/' . ltrim( $rel, '/' ) : '' );
	}

	/* ------------------------------------------------------------------ *
	 * Vòng đời
	 * ------------------------------------------------------------------ */

	public function render( array $atts = [] ) {
		$this->rendered = true;

		$view = $this->view_file();
		if ( ! file_exists( $view ) ) {
			return '';
		}

		// Biến dùng trong view cũ: $atts, $content, $tag, $shortcode
		$content   = null;
		$tag       = $this->slug;
		$shortcode = $this;

		ob_start();
		include $view;
		return ob_get_clean();
	}

	/**
	 * File view chính. Module dùng chung code của cả nhóm (modules/_shared/families/) ghi đè để trỏ về view chung.
	 */
	protected function view_file() {
		return $this->dir( 'views/view.php' );
	}

	/**
	 * Hook rest_api_init. Các module cũ khai báo route trong phương thức rest_api_init() của mình.
	 */
	public function register_routes() {
		if ( method_exists( $this, 'rest_api_init' ) ) {
			$this->rest_api_init();
		}
	}

	/**
	 * Nạp CSS/JS của module (thay cho static.php của shortcode Unyson).
	 *
	 * Cấu hình trong module.php, khóa 'assets' (mọi khóa đều có mặc định):
	 *   version      phiên bản (?ver=) của file CSS/JS
	 *   js_version   phiên bản riêng cho JS nếu khác CSS
	 *   style_deps   phụ thuộc CSS          (mặc định ['jquery-ui-theme'])
	 *   script_deps  phụ thuộc JS           (mặc định ['jquery', 'jquery-ui-sortable'])
	 *   css, js      đường dẫn file trong thư mục module (mặc định static/css/styles.css, static/js/scripts.js)
	 *   css_template, js_template
	 *                tên file dùng chung trong modules/_shared/{css,js}/ cho các module giống hệt nhau
	 *                (chỉ khác slug). Chuỗi __SLUG__ trong file được thay bằng slug, __POST_TYPE__ bằng post type, rồi in inline.
	 *
	 * Handle giữ tên cũ 'fw-shortcode-<slug>'.
	 */
	protected function enqueue_assets() {
		$a = array_merge( [
			'version'      => null,
			'js_version'   => null,
			'style_deps'   => [ 'jquery-ui-theme' ],
			'script_deps'  => [ 'jquery', 'jquery-ui-sortable' ],
			'css'          => 'static/css/styles.css',
			'js'           => 'static/js/scripts.js',
			'css_template' => '',
			'js_template'  => '',
		], (array) $this->arg( 'assets', [] ) );

		$handle = 'fw-shortcode-' . $this->slug;
		$js_ver = null !== $a['js_version'] ? $a['js_version'] : $a['version'];

		if ( $a['css_template'] ) {
			wp_register_style( $handle, false, $a['style_deps'], $a['version'] );
			wp_enqueue_style( $handle );
			wp_add_inline_style( $handle, $this->shared_template( 'css/' . $a['css_template'] ) );
		} elseif ( file_exists( $this->dir( $a['css'] ) ) ) {
			wp_enqueue_style( $handle, $this->uri( $a['css'] ), $a['style_deps'], $a['version'] );
		}

		if ( $a['js_template'] ) {
			wp_register_script( $handle, false, $a['script_deps'], $js_ver, true );
			wp_enqueue_script( $handle );
			wp_add_inline_script( $handle, $this->shared_template( 'js/' . $a['js_template'] ) );
		} elseif ( file_exists( $this->dir( $a['js'] ) ) ) {
			wp_enqueue_script( $handle, $this->uri( $a['js'] ), $a['script_deps'], $js_ver, true );
		}
	}

	/**
	 * Nội dung file mẫu dùng chung (modules/_shared/...) với __SLUG__ / __POST_TYPE__ đã thay bằng slug / post type của module,
	 * và các token riêng của nhóm (template_tokens()).
	 */
	protected function shared_template( $rel ) {
		$file = THEME_DIR . '/modules/_shared/' . $rel;
		if ( ! file_exists( $file ) ) {
			return '';
		}
		$tokens = array_merge( [ '__SLUG__' => $this->slug, '__POST_TYPE__' => $this->post_type() ], $this->template_tokens() );
		return strtr( file_get_contents( $file ), $tokens ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	/**
	 * Token thay thêm trong mẫu CSS/JS dùng chung, dạng ['__TOKEN__' => 'giá trị'] (mặc định không có).
	 * Family có ngữ cảnh ghi đè, vd HV_Architecture_Family_Module trả ['__CTXP__' => 'aproject'].
	 */
	protected function template_tokens() {
		return [];
	}

	/**
	 * HTML cuối trang: modal sửa nhanh (edit_modal) và modal khác (modals) nếu module có.
	 */
	protected function footer_html() {
		ob_start();
		foreach ( [ 'edit_modal', 'modals', 'modal_template' ] as $method ) {
			if ( method_exists( $this, $method ) ) {
				$this->$method();
			}
		}
		return ob_get_clean();
	}

	/**
	 * In 1 modal Bootstrap rỗng (nội dung được JS nạp qua REST khi mở).
	 * Dùng trong edit_modal() của các module thay cho khối HTML chép lặp lại.
	 *
	 * @param string $id   id modal; tiêu đề có id "<id>-label"
	 * @param array  $args static   : true => không đóng khi bấm ra ngoài / phím Esc (modal sửa có form)
	 *                     dialog   : class của .modal-dialog
	 *                     body     : nội dung ban đầu của .modal-body
	 */
	protected function modal( $id, array $args = [] ) {
		$args = array_merge( [
			'static' => false,
			'dialog' => 'modal-dialog modal-xl modal-dialog-scrollable',
			'body'   => '',
		], $args );
		?>
		<div class="modal fade" id="<?php echo esc_attr( $id ); ?>"<?php if ( $args['static'] ) { ?> data-bs-backdrop="static" data-bs-focus="false" data-bs-keyboard="false"<?php } ?> tabindex="-1" role="dialog" aria-labelledby="<?php echo esc_attr( $id ); ?>-label">
			<div class="<?php echo esc_attr( $args['dialog'] ); ?>">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="<?php echo esc_attr( $id ); ?>-label"></h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body"><?php echo esc_html( $args['body'] ); ?></div>
				</div>
			</div>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ *
	 * Phương thức dùng chung (Pull Up Method)
	 * ------------------------------------------------------------------ */

	public function sanitize_ids( $ids ) {
		return array_map( 'absint', (array) $ids );
	}

	/**
	 * REST <slug>/sort: kéo-thả sắp xếp, lưu menu_order theo thứ tự ids.
	 * (Trước đây chép giống hệt trong 58 module.)
	 */
	public function sort( \WP_REST_Request $request ) {
		$ids = ( $request->has_param( 'ids' ) ) ? $request->get_param( 'ids' ) : [];

		if ( empty( $ids ) ) {
			return new \WP_Error( 'rest_items_is_empty', 'Không có danh sách cần sắp xếp.', [ 'status' => 404 ] );
		}

		$this->save_order( (array) $ids );

		return $this->ok( [] );
	}

	/**
	 * REST <slug>/arrange-item: đẩy 1 phần tử lên đầu (direction=start) / xuống cuối (end) nhóm.
	 * (Trước đây chép giống hệt trong 58 module.)
	 */
	public function arrange_item( \WP_REST_Request $request ) {
		$id        = $request->get_param( 'id' );
		$ids       = $request->get_param( 'ids' );
		$direction = $request->get_param( 'direction' );

		if ( ! ( get_post( $id ) instanceof \WP_Post ) ) {
			return new \WP_Error( 'rest_' . $this->post_type() . '_incorrect', 'Phần tử không hợp lệ.', [ 'status' => 404 ] );
		}

		// Bỏ $id khỏi danh sách (array_search trả false khi không có thì unset nhầm phần tử [0])
		$ids = array_values( array_diff( array_map( 'absint', (array) $ids ), [ absint( $id ) ] ) );

		if ( 'start' === $direction ) {
			array_unshift( $ids, $id );
		} elseif ( 'end' === $direction ) {
			array_push( $ids, $id );
		}

		$this->save_order( $ids );

		return $this->ok( [ 'ids' => $ids ], 'Đã sắp xếp' );
	}

	/**
	 * REST <slug>/check-uploaded-chunks: các mảnh (chunk) của 1 lần upload đã có trên server,
	 * để trình duyệt tải tiếp phần còn thiếu khi upload bị gián đoạn.
	 */
	public function check_uploaded_chunks( \WP_REST_Request $request ) {
		$upload_id = $this->chunk_key( $request->get_param( 'uploadId' ) );
		$chunks    = [];

		if ( $upload_id === '' ) {
			return $this->ok( [ 'chunks' => $chunks ] );
		}

		foreach ( (array) glob( CHUNK_TEMP_DIR . $upload_id . '.part*' ) as $file ) {
			if ( preg_match( '/\.part(\d+)$/', $file, $m ) ) {
				$chunks[] = intval( $m[1] );
			}
		}

		return $this->ok( [ 'chunks' => $chunks ] );
	}

	/**
	 * Bật/tắt cờ 'yes'/'no' của 1 phần tử lưu ở post meta (vd _idea_removed, _idea_hide).
	 * Dùng cho các route <slug>/toggle, <slug>/toggle-hide của module có dữ liệu gắn với bài.
	 *
	 * Quy ước trạng thái trả về giữ như cũ (JS dựa vào đó để đổi giao diện):
	 *  - 'removed' : đang 'yes' => đặt 'no', trả -1 ; còn lại => đặt 'yes', trả 1
	 *  - 'hide'    : đang 'no'  => đặt 'yes', trả 1  ; còn lại => đặt 'no', trả -1
	 *  - 'show'    : đang 'no' hoặc rỗng => đặt 'yes', trả 1 ; còn lại => đặt 'no', trả -1
	 *
	 * @param string $flag     removed | hide | show
	 * @param string $meta_key mặc định "_<post_type>_<flag>"
	 */
	protected function rest_toggle_post_meta( \WP_REST_Request $request, $flag, $meta_key = '' ) {
		$param = $this->post_type();
		$id    = $request->get_param( $param );
		$post  = get_post( $id );

		if ( ! $post || $post->post_type !== $this->post_type() ) {
			return new \WP_Error( 'rest_' . $this->post_type() . '_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', [ 'status' => 404 ] );
		}

		$meta_key = $meta_key ? $meta_key : '_' . $this->post_type() . '_' . $flag;
		$value    = get_post_meta( $id, $meta_key, true );

		if ( 'removed' === $flag ) {
			$on = ( 'yes' === $value );
			list( $new, $status ) = $on ? [ 'no', -1 ] : [ 'yes', 1 ];
		} else {
			$off = ( 'hide' === $flag ) ? ( 'no' === $value ) : ( 'no' === $value || '' === $value );
			list( $new, $status ) = $off ? [ 'yes', 1 ] : [ 'no', -1 ];
		}

		update_post_meta( $id, $meta_key, $new );

		return $this->ok( [ 'status' => $status ] );
	}

	/**
	 * Thêm/bớt 1 phần tử khỏi danh sách ID lưu ở term meta của ngữ cảnh (chủ đầu tư, phiên bản...),
	 * vd term meta 'task_removed' của chủ đầu tư. Có trong danh sách => bỏ ra, trả -1; chưa có => thêm, trả 1.
	 *
	 * @param string $meta_key tên term meta, vd 'task_removed', 'task_hide', 'advert_show'
	 * @param array  $ctx      ngữ cảnh: param (tên tham số), taxonomy, error (mã lỗi), message (thông báo).
	 *                         Mặc định: chủ đầu tư (param client, taxonomy passwords).
	 */
	protected function rest_toggle_term_list( \WP_REST_Request $request, $meta_key, array $ctx = [] ) {
		$ctx = array_merge( [
			'param'    => 'client',
			'taxonomy' => 'passwords',
			'error'    => 'rest_client_not_found',
			'message'  => 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.',
		], $ctx );

		$term_id = $request->get_param( $ctx['param'] );
		$id      = $request->get_param( $this->post_type() );
		$post    = get_post( $id );

		if ( false === get_term_by( 'term_id', $term_id, $ctx['taxonomy'] ) ) {
			return new \WP_Error( $ctx['error'], $ctx['message'], [ 'status' => 404 ] );
		}

		if ( ! $post || $post->post_type !== $this->post_type() ) {
			return new \WP_Error( 'rest_' . $this->post_type() . '_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', [ 'status' => 404 ] );
		}

		$list = get_term_meta( $term_id, $meta_key, true );
		if ( empty( $list ) ) {
			$list = [];
		}

		if ( in_array( $id, $list ) ) { // phpcs:ignore WordPress.PHP.StrictInArray -- ID có thể là chuỗi hoặc số
			unset( $list[ array_search( $id, $list ) ] ); // phpcs:ignore WordPress.PHP.StrictInArray
			$status = -1;
		} else {
			$list[] = $id;
			$status = 1;
		}

		update_term_meta( $term_id, $meta_key, $list );

		return $this->ok( [ 'status' => $status ] );
	}

	/**
	 * Dữ liệu áp dụng của 1 phần tử trong mảng dữ liệu theo ngữ cảnh (chủ đầu tư, phiên bản...),
	 * luôn đủ khóa của $this->default. (Trước đây: get_<slug>_data_from_data() ở 32 module.)
	 */
	public function item_data_from_data( $id, $data ) {
		$item = isset( $data[ $id ] ) ? $data[ $id ] : $this->default;
		$item += $this->default;
		return $item;
	}

	/**
	 * Tệp $attachment_id có đang là giá trị lưu ở khóa $option của phần tử không?
	 * Giá trị đơn (file_id, file1...) so bằng; giá trị mảng (images) kiểm tra có nằm trong mảng.
	 * Các route attachment-delete gọi trước khi maybe_delete_attachment để không xóa nhầm tệp của nơi khác.
	 *
	 * @param int    $attachment_id ID tệp cần xóa
	 * @param array  $item_data     Dữ liệu phần tử (kết quả item_data_from_data)
	 * @param string $option        Khóa lưu tệp trong dữ liệu phần tử
	 */
	protected function attachment_in_item( $attachment_id, $item_data, $option ) {
		$attachment_id = absint( $attachment_id );

		if ( ! $attachment_id || ! is_array( $item_data ) || ! isset( $item_data[ $option ] ) ) {
			return false;
		}

		$value = $item_data[ $option ];

		if ( is_array( $value ) ) {
			return in_array( $attachment_id, array_map( 'absint', $value ), true );
		}

		return absint( $value ) === $attachment_id;
	}

	/**
	 * Khóa tên file tạm của 1 lần upload chia nhỏ: md5( u{ID người dùng}_{uploadId} ).
	 * Có ID người dùng để mảnh của 2 người tải cùng tệp không trộn nhau; md5 để tên file luôn
	 * ngắn (uploadId là base64 của tên tệp, tiếng Việt có thể dài quá 255 ký tự). '' nếu uploadId rỗng.
	 * receive_chunk và check_uploaded_chunks (kể cả của cprogress) phải dùng chung hàm này.
	 */
	public function chunk_key( $raw_upload_id ) {
		$clean = preg_replace( '/[^a-zA-Z0-9_]/', '', (string) $raw_upload_id );

		return $clean === '' ? '' : md5( 'u' . get_current_user_id() . '_' . $clean );
	}

	/** Xóa mọi mảnh .part của 1 lần upload (khi thiếu mảnh/ghép lỗi để lần chọn lại tệp bắt đầu sạch). */
	protected function discard_chunks( $upload_id ) {
		foreach ( (array) glob( CHUNK_TEMP_DIR . $upload_id . '.part*' ) as $part ) {
			@unlink( $part );
		}
	}

	/**
	 * Người dùng hiện tại có được xóa HẲN tệp $attachment_id khỏi Media không?
	 * Chỉ người có manage_options hoặc chính người đã tải tệp lên (post_author); tệp của người khác
	 * chỉ được gỡ khỏi phần tử (xem maybe_delete_attachment).
	 */
	protected function can_delete_attachment( $attachment_id ) {
		$attachment_id = absint( $attachment_id );
		$post          = $attachment_id ? get_post( $attachment_id ) : null;

		if ( ! $post || 'attachment' !== $post->post_type ) {
			return false;
		}

		return current_user_can( 'manage_options' ) || (int) $post->post_author === get_current_user_id();
	}

	/**
	 * Xóa hẳn tệp khi được phép (can_delete_attachment); không được phép thì không làm gì và trả 'unlinked'
	 * để route coi là thành công (ID vẫn được gỡ khỏi dữ liệu phần tử, tệp còn trong Media).
	 * Trả WP_Post khi đã xóa, false khi tệp không tồn tại/xóa lỗi (giống wp_delete_attachment).
	 * Mọi chỗ xóa tệp trong module phải gọi hàm này, không gọi wp_delete_attachment trực tiếp.
	 */
	protected function maybe_delete_attachment( $attachment_id ) {
		$attachment_id = absint( $attachment_id );

		if ( ! $attachment_id ) {
			return false;
		}

		if ( ! $this->can_delete_attachment( $attachment_id ) ) {
			return get_post_type( $attachment_id ) === 'attachment' ? 'unlinked' : false;
		}

		return wp_delete_attachment( $attachment_id, true );
	}

	/**
	 * Giá trị đơn của khóa tệp (file_id, file1...) nhận từ route update.
	 * Giữ nguyên nếu rỗng/0 (người dùng gỡ tệp) hoặc bằng giá trị đang lưu; khác đi thì
	 * $allow_new = false (tệp chỉ vào qua chunk_upload, đã ghi thẳng vào dữ liệu) => giữ giá trị cũ;
	 * $allow_new = true (tệp chọn từ wp.media) => nhận nếu là attachment hợp lệ (của ai cũng được), ngược lại giữ giá trị cũ.
	 */
	protected function sanitize_attachment_field( $new, $old, $allow_new = false ) {
		$new_id = is_scalar( $new ) ? absint( $new ) : 0;
		$old_id = is_scalar( $old ) ? absint( $old ) : 0;

		if ( ! $new_id ) {
			return is_scalar( $new ) ? $new : '';
		}

		if ( $new_id === $old_id || ( $allow_new && 'attachment' === get_post_type( $new_id ) ) ) {
			return $new_id;
		}

		return $old;
	}

	/**
	 * Danh sách ID tệp (images) chọn từ wp.media nhận từ route update: giữ ID đang lưu,
	 * ID mới chỉ nhận khi là attachment hợp lệ; giữ thứ tự của $new, bỏ trùng.
	 * $new rỗng (xóa hết) trả về như cũ; không phải mảng mà có giá trị thì giữ danh sách cũ.
	 */
	protected function sanitize_attachment_list( $new, $old ) {
		if ( empty( $new ) ) {
			return $new;
		}

		if ( ! is_array( $new ) ) {
			return $old;
		}

		$old_ids = array_map( 'absint', (array) $old );
		$result  = [];

		foreach ( $new as $id ) {
			$id = absint( $id );
			if ( $id && ! in_array( $id, $result, true ) && ( in_array( $id, $old_ids, true ) || 'attachment' === get_post_type( $id ) ) ) {
				$result[] = $id;
			}
		}

		return $result;
	}

	/**
	 * Áp các quy tắc trên cho dữ liệu phần tử mới ($new) trước khi lưu, so với dữ liệu đang lưu ($old).
	 * Gọi ngay sau khi dựng mảng $new_<slug>_data ở route update (xem B1 trong changelog 4.15.1).
	 *
	 * @param array $upload_keys Khóa chỉ vào qua chunk_upload (file_id, attachment_id): không nhận ID mới từ request
	 * @param array $pick_keys   Khóa chọn từ wp.media (file1.., contract, images): giá trị đơn hoặc mảng, ID mới phải là attachment hợp lệ
	 */
	protected function guard_item_attachments( array $new, $old, array $upload_keys = [], array $pick_keys = [] ) {
		$old = is_array( $old ) ? $old : [];

		foreach ( $upload_keys as $key ) {
			if ( array_key_exists( $key, $new ) ) {
				$new[ $key ] = $this->sanitize_attachment_field( $new[ $key ], isset( $old[ $key ] ) ? $old[ $key ] : '' );
			}
		}

		foreach ( $pick_keys as $key ) {
			if ( ! array_key_exists( $key, $new ) ) {
				continue;
			}

			$old_value = isset( $old[ $key ] ) ? $old[ $key ] : '';
			$new[ $key ] = is_array( $new[ $key ] ) || is_array( $old_value )
				? $this->sanitize_attachment_list( $new[ $key ], $old_value )
				: $this->sanitize_attachment_field( $new[ $key ], $old_value, true );
		}

		return $new;
	}

	/** Số mảnh tối đa của 1 lần upload chia nhỏ: JS chia mảnh 2MB nên 2000 mảnh ~ 4GB. */
	const CHUNK_MAX_TOTAL = 2000;

	/**
	 * Nhận 1 mảnh của upload chia nhỏ (route <slug>/chunk_upload); ở mảnh cuối thì ghép các mảnh
	 * và đưa file vào Media Library. Thay cho thân chunk_upload từng được chép ở 24 module.
	 * Module gọi phải tự kiểm tra quyền/ngữ cảnh (chủ đầu tư, phần tử) trước khi gọi.
	 *
	 * Tham số request: uploadId, chunkIndex, totalChunks, fileName, file (mảnh).
	 *
	 * @param \WP_REST_Request $request
	 * @param int $post_parent Bài cha của attachment (mặc định 0)
	 * @return \WP_Error|null|array
	 *   - WP_Error: tham số sai, đuôi file không cho phép, không lưu/ghép được mảnh...
	 *   - null: đã nhận mảnh, chưa phải mảnh cuối
	 *   - ['attach_id' => int|\WP_Error, 'file_name' => string]: đã ghép xong và sideload (attach_id là WP_Error nếu sideload lỗi)
	 */
	protected function receive_chunk( \WP_REST_Request $request, $post_parent = 0 ) {
		$upload_id    = $this->chunk_key( $request->get_param( 'uploadId' ) );
		$chunk_index  = intval( $request->get_param( 'chunkIndex' ) );
		$total_chunks = intval( $request->get_param( 'totalChunks' ) );
		$file_name    = sanitize_file_name( (string) $request->get_param( 'fileName' ) );

		if ( $upload_id === '' || $total_chunks < 1 || $total_chunks > self::CHUNK_MAX_TOTAL
			|| $chunk_index < 0 || $chunk_index >= $total_chunks ) {
			return $this->error( 'rest_invalid_chunk', 'Thông tin mảnh tải lên không hợp lệ.', 400 );
		}

		// BẢO MẬT: kiểm tra đuôi file TRƯỚC khi ghép. File ghép nằm trong uploads/combine/ (public),
		// nếu nhận cả .php thì có thể bị thực thi. wp_check_filetype dùng danh sách MIME WordPress cho phép.
		$filetype = wp_check_filetype( $file_name );
		if ( empty( $filetype['ext'] ) ) {
			return $this->error( 'rest_invalid_file_type', 'Định dạng tệp không được phép tải lên.', 415 );
		}

		$files = $request->get_file_params();
		$tmp   = isset( $files['file']['tmp_name'] ) ? $files['file']['tmp_name'] : '';
		if ( ! $tmp || ! move_uploaded_file( $tmp, CHUNK_TEMP_DIR . $upload_id . '.part' . $chunk_index ) ) {
			return $this->error( 'rest_chunk_save_failed', 'Không lưu được mảnh tải lên.', 500 );
		}

		if ( $chunk_index + 1 !== $total_chunks ) {
			return null;
		}

		// Mảnh cuối: phải đủ mọi mảnh mới ghép
		$parts = [];
		for ( $i = 0; $i < $total_chunks; $i++ ) {
			$part = CHUNK_TEMP_DIR . $upload_id . '.part' . $i;
			if ( ! is_file( $part ) ) {
				$this->discard_chunks( $upload_id );
				return $this->error( 'rest_chunk_missing', 'Thiếu mảnh tải lên, vui lòng tải lại tệp.', 400 );
			}
			$parts[] = $part;
		}

		// Tên tạm duy nhất để 2 người tải file trùng tên cùng lúc không ghi đè nhau;
		// 'name' gửi cho sideload vẫn là tên gốc để Media Library giữ tên đẹp.
		$final_path = COMBINE_DIR . $upload_id . '_' . wp_generate_password( 8, false ) . '.' . $filetype['ext'];
		$out        = fopen( $final_path, 'wb' );
		if ( ! $out ) {
			$this->discard_chunks( $upload_id );
			return $this->error( 'rest_chunk_combine_failed', 'Không ghép được tệp tải lên.', 500 );
		}

		foreach ( $parts as $part ) {
			$in = fopen( $part, 'rb' );
			if ( ! $in || stream_copy_to_stream( $in, $out ) === false ) {
				if ( $in ) {
					fclose( $in );
				}
				fclose( $out );
				@unlink( $final_path );
				$this->discard_chunks( $upload_id );
				return $this->error( 'rest_chunk_combine_failed', 'Không ghép được tệp tải lên.', 500 );
			}
			fclose( $in );
		}
		fclose( $out );

		foreach ( $parts as $part ) {
			@unlink( $part );
		}

		// ĐĂNG KÝ FILE VÀO MEDIA LIBRARY
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$attach_id = media_handle_sideload( [
			'name'     => $file_name,
			'type'     => $filetype['type'],
			'tmp_name' => $final_path,
			'error'    => 0,
			'size'     => filesize( $final_path ),
		], absint( $post_parent ) );

		if ( is_wp_error( $attach_id ) && file_exists( $final_path ) ) {
			@unlink( $final_path ); // không để file rác/nguy hiểm nằm lại trong combine/
		}

		return [ 'attach_id' => $attach_id, 'file_name' => $file_name ];
	}
}
