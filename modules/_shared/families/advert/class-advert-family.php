<?php
/**
 * Lớp dùng chung cho nhóm module: advert (Kinh doanh), event (Sự kiện), investment (Đầu tư), billboard (Biển bảng), work (Nhân sự).
 * Trước đây mỗi module 1 bản chép (class + view + JS), chỉ khác slug và vài chi tiết; nay slug lấy từ $this->slug.
 * Mỗi module chỉ còn modules/<slug>/module.php: return new HV_Advert_Family_Module( '<slug>', [...] ).
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 *
 * Tên theo slug: REST theme-api/v1/<slug>/..., tham số <slug>, term meta <slug>/<slug>_show/<slug>_removed của mục ngữ cảnh,
 * option Unyson <slug>_*, form <slug>_*, class/id HTML <slug>-*, modal #edit-<slug>, #<slug>-data, quyền edit_<slug>s.
 * JS/CSS: mẫu modules/_shared/js/advert-family.js (__SLUG__, __CTXP__, __TOGGLE__); CSS mỗi module tự chọn mẫu ở khóa 'assets'.
 *
 * Khác biệt giữa các module khai báo ở khóa 'family' trong module.php (family_arg()), mặc định ở FAMILY_DEFAULTS:
 *   context        BẮT BUỘC, không có mặc định (thiếu thì ctx() báo _doing_it_wrong). Mục ngữ cảnh mà dữ liệu sửa nhanh được lưu vào term meta của nó:
 *                  global   tên biến toàn cục chứa term đang xem (current_version, current_customer, current_investor, current_construct, current_employee)
 *                  param    tên tham số REST / data-* / input ẩn (version, customer, investor, construct, employee)
 *                  taxonomy taxonomy của mục ngữ cảnh (trùng với param ở cả 5 module)
 *   toggle_route   tên route ẩn/hiện: 'toggle-show' (mặc định) | 'toggle-hide' (work). Cả hai đều ghi term meta <slug>_show; hook callback chung item_toggle_show.
 *   modal_dialog   class khung modal sửa nhanh ('' = mặc định của modal; advert, work = 'modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable').
 *   editor_height  chiều cao ô soạn thảo ('560' | '650' advert | '730' billboard).
 *   note_label     nhãn ô "Ghi chú" trong form sửa nhanh (billboard = 'Liên hệ').
 *   note_mode      cách hiện ghi chú trên thẻ: 'override' = một dòng, ghi chú riêng (đỏ) thay mặc định (vàng) (advert, event, investment, work);
 *                  'contact' = nút số điện thoại + Zalo, đọc thêm option KHÔNG tiền tố phone_number_label, phone_number (billboard; dữ liệu thật, giữ nguyên).
 *   info_note_both true = khối info trả về của get_info (làm mới thẻ sau khi lưu) hiện ghi chú hai dòng, mặc định rồi riêng (investment);
 *                  thẻ dựng ban đầu trong view vẫn theo note_mode (một dòng). Chênh lệch có sẵn của investment, giữ nguyên. false = như note_mode.
 *   extra_urls     true = thêm url0 ("Hợp đồng") và url6..url9 (form, bảng data, khối link, lưu term meta) và khối link đổi class <slug>-urls (work);
 *                  false = chỉ url1..url5, khối link class <slug>-url1.
 *   file_state     'url' = nút "Xóa file" bật theo URL tệp (advert, event, work); 'id' = bật theo file_id>0 và in '-' khi tệp mất (investment, billboard).
 *   edit_link_guard true = nút "Sửa chi tiết" chỉ hiện khi current_user_can('edit_post') (advert); false = luôn hiện (4 module còn lại).
 *   form_nested    true = cột trái form sửa nhanh dùng bố cục lồng .sticky-top > .mb-3 (event, investment); false = .mb-3.sticky-top (advert, billboard, work).
 *   file_in_row    true = khối "File công việc" nằm trong .row của form (advert, billboard); false = nằm ngoài .row, sau cột phải (event, investment, work).
 *   proc2_dup_class true = cột proc2 trên thẻ in class "<slug>-proc2 <slug>-proc2" (rác chép, giữ HTML y nguyên; work in một lần).
 *   raw_params     danh sách route đọc tham số ngữ cảnh/phần tử bằng get_param() nguyên giá trị, KHÔNG absint:
 *                  'chunk_upload' (advert, billboard, work), 'update', 'get_info' (work). Lỗi L5 giữ nguyên hành vi, chưa chuẩn hóa (để PR riêng).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Advert_Family_Module extends \HomeViet\Modules\View_Module
{
	/** Giá trị mặc định của khóa 'family' trong module.php (không có 'context': module phải tự khai báo). */
	const FAMILY_DEFAULTS = [
		'toggle_route'    => 'toggle-show',
		'modal_dialog'    => '',
		'editor_height'   => '560',
		'note_label'      => 'Ghi chú',
		'note_mode'       => 'override',
		'info_note_both'  => false,
		'extra_urls'      => false,
		'file_state'      => 'url',
		'edit_link_guard' => false,
		'form_nested'     => false,
		'file_in_row'     => false,
		'proc2_dup_class' => true,
		'raw_params'      => [],
	];

	public $default = [
		'content'=>'',
		'proc1_label'=>'',
		'proc1'=>'',
		'proc2_label'=>'',
		'proc2'=>'',
		'proc3_label'=>'',
		'proc3'=>'',
		'proc4_label'=>'',
		'proc4'=>'',
		'note'=>'',
		'zalo'=>'',
	];

	public function __construct( $slug, array $args = [] ) {
		parent::__construct( $slug, $args );

		// $default quyết định các khóa được ghi vào term meta (update), nên chỉ thêm url0/url6..url9 cho module có 'extra_urls'.
		$this->default = array_merge( $this->default, array_fill_keys( $this->url_keys(), '' ), [ 'file_id' => '' ] );
	}

	/** Giá trị cấu hình riêng của module (khóa 'family' trong module.php), có mặc định FAMILY_DEFAULTS. */
	protected function family_arg( $key ) {
		$family = array_merge( self::FAMILY_DEFAULTS, (array) $this->arg( 'family', [] ) );
		return $family[ $key ];
	}

	/** Cấu hình mục ngữ cảnh: 'global' | 'param' | 'taxonomy' (khóa 'context' trong 'family', bắt buộc khai báo). */
	public function ctx( $key ) {
		$family = (array) $this->arg( 'family', [] );
		if ( empty( $family['context'][ $key ] ) ) {
			_doing_it_wrong( __METHOD__, esc_html( sprintf( 'Module "%s" phải khai báo family.context.%s trong module.php.', $this->slug, $key ) ), '4.20.0' );
			return '';
		}
		return $family['context'][ $key ];
	}

	/** View chung của nhóm (View_Module::render). */
	protected function view_file() {
		return __DIR__ . '/view.php';
	}

	/** Token thay trong mẫu JS ngoài __SLUG__: tên tham số ngữ cảnh và tên route ẩn/hiện (View_Module::shared_template). */
	protected function template_tokens() {
		return [
			'__CTXP__'   => $this->ctx( 'param' ),
			'__TOGGLE__' => $this->family_arg( 'toggle_route' ),
		];
	}

	/** Khóa link của phần tử, đúng thứ tự lưu: url1..url5, hoặc url0..url9 khi 'extra_urls'. */
	public function url_keys() {
		return $this->family_arg( 'extra_urls' ) ? [ 'url0', 'url1', 'url2', 'url3', 'url4', 'url5', 'url6', 'url7', 'url8', 'url9' ] : [ 'url1', 'url2', 'url3', 'url4', 'url5' ];
	}

	/** Đọc tham số ngữ cảnh + phần tử từ request: absint, hoặc nguyên giá trị nếu route nằm trong 'raw_params'. Trả [ id ngữ cảnh, id phần tử ]. */
	private function request_ids( \WP_REST_Request $request, $route ) {
		$ctx_param = $this->ctx( 'param' );
		if ( in_array( $route, $this->family_arg( 'raw_params' ), true ) ) {
			return [ $request->get_param( $ctx_param ), $request->get_param( $this->slug ) ];
		}
		return [
			$request->has_param( $ctx_param ) ? absint( $request->get_param( $ctx_param ) ) : 0,
			$request->has_param( $this->slug ) ? absint( $request->get_param( $this->slug ) ) : 0,
		];
	}

	/** Lỗi 404 nếu mục ngữ cảnh hoặc phần tử không tồn tại (cùng mã lỗi/thông báo như trước), ngược lại null. */
	private function missing_error( $ctx_id, $item ) {
		$ctx_term  = get_term_by( 'term_id', $ctx_id, $this->ctx( 'taxonomy' ) );
		$item_post = get_post( $item );

		if ($ctx_term === false) {
			return $this->error( 'rest_'.$this->ctx('param').'_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		return null;
	}

	public function rest_api_init() {
		$this->route( 'data', WP_REST_Server::READABLE, [ $this, 'fetch_item_data' ], [ 'id' => $this->arg_id() ] );

		$this->route( 'attachment-delete', WP_REST_Server::DELETABLE, [ $this, 'attachment_delete' ], [ 'attachment' => $this->arg_id() ] );

		$this->route( 'edit-form', WP_REST_Server::READABLE, [ $this, 'get_edit_form' ], [
			$this->ctx('param') => $this->arg_id(),
			$this->slug => $this->arg_id(),
		] );

		$this->route( 'get-info', WP_REST_Server::READABLE, [ $this, 'get_info' ], [
			$this->ctx('param') => $this->arg_id(),
			$this->slug => $this->arg_id(),
		] );

		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_item' ] );

		$this->route( 'check_uploaded_chunks', WP_REST_Server::CREATABLE, [ $this, 'check_uploaded_chunks' ] );

		$this->route( 'chunk_upload', WP_REST_Server::CREATABLE, [ $this, 'chunk_upload' ] );

		$this->route( $this->family_arg( 'toggle_route' ), WP_REST_Server::CREATABLE, [ $this, 'item_toggle_show' ], [
			$this->ctx('param') => $this->arg_id(),
			$this->slug => $this->arg_id(),
		] );

		$this->route( 'toggle', WP_REST_Server::CREATABLE, [ $this, 'item_toggle' ], [
			$this->ctx('param') => $this->arg_id(),
			$this->slug => $this->arg_id(),
		] );

		$this->route( 'sort', WP_REST_Server::CREATABLE, [ $this, 'sort' ], [ 'ids' => $this->arg_ids() ] );

		$this->route( 'arrange-item', 'POST', [ $this, 'arrange_item' ], [
			'id' => $this->arg_id(),
			'ids' => $this->arg_ids(),
			'direction' => $this->arg_direction(),
		] );
	}

	public function item_toggle( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, $this->slug.'_removed', [ 'param' => $this->ctx('param'), 'taxonomy' => $this->ctx('taxonomy'), 'error' => 'rest_'.$this->ctx('param').'_not_found' ] );
	}

	/** Ẩn/hiện: route 'toggle-show' hoặc 'toggle-hide' (khóa 'toggle_route'), cùng ghi term meta <slug>_show. */
	public function item_toggle_show( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, $this->slug.'_show', [ 'param' => $this->ctx('param'), 'taxonomy' => $this->ctx('taxonomy'), 'error' => 'rest_'.$this->ctx('param').'_not_found' ] );
	}

	public function chunk_upload(\WP_REST_Request $request) {
		$response = [
			'completed' => false,
			'file_id' => '',
			'url' => '',
			'filename' => '',
			'msg' => ''
		];

		// Tham số ngữ cảnh/phần tử: event, investment ép absint (bản sửa L1 của event ở 4.17.1); advert, billboard, work giữ nguyên giá trị ('raw_params')
		list( $ctx_id, $item ) = $this->request_ids( $request, 'chunk_upload' );

		$missing = $this->missing_error( $ctx_id, $item );
		if ($missing) {
			return $missing;
		}

		$chunk = $this->receive_chunk($request);
		if (is_wp_error($chunk)) {
			return $chunk;
		}

		// Mảnh cuối: receive_chunk đã ghép và đưa tệp vào Media Library
		if ($chunk !== null) {
			$fileName = $chunk['file_name'];
			$attach_id = $chunk['attach_id'];

			if(!($attach_id instanceof \WP_Error)) {
				$data = $this->get_data($ctx_id);
				$item_data = $this->item_data_from_data($item, $data);

				if($item_data['file_id']) $this->maybe_delete_attachment($item_data['file_id']);

				$item_data['file_id'] = $attach_id;

				$data[$item] = $item_data;

				$this->set_data($ctx_id, $data);

				// Trả về ID hoặc URL nếu bạn cần xử lý tiếp
				$file_url = wp_get_attachment_url($attach_id);
				$response['completed'] = true;
				$response['file_id'] = $attach_id;
				$response['url'] = $file_url;
				$response['filename'] = $fileName;
			} else {
				$response['msg'] = $attach_id->get_error_message();
			}
		}

		return $this->ok( $response );
	}

	public function update_item(\WP_REST_Request $request) {
		list( $ctx_id, $item ) = $this->request_ids( $request, 'update' ); // work: raw (L5)

		$missing = $this->missing_error( $ctx_id, $item );
		if ($missing) {
			return $missing;
		}

		$slug = $this->slug;
		$text = function ( $key ) use ( $request, $slug ) {
			return $request->has_param($slug.'_'.$key)?sanitize_text_field($request->get_param($slug.'_'.$key)):'';
		};

		$item_content = $request->has_param($this->slug.'_content')?wp_kses_post($request->get_param($this->slug.'_content')):'';
		$item_file_id = $request->has_param($this->slug.'_file_id')?absint($request->get_param($this->slug.'_file_id')):'';

		$data = $this->get_data($ctx_id);
		$item_data = $this->item_data_from_data($item, $data);

		// Thứ tự khóa như trước khi gom nhóm: content, proc1..4, note, zalo, link, file_id
		$new_item_data = [
			'content' => $item_content,
			'proc1_label' => $text('proc1_label'),
			'proc1' => $text('proc1'),
			'proc2_label' => $text('proc2_label'),
			'proc2' => $text('proc2'),
			'proc3_label' => $text('proc3_label'),
			'proc3' => $text('proc3'),
			'proc4_label' => $text('proc4_label'),
			'proc4' => $text('proc4'),
			'note' => $text('note'),
			'zalo' => $text('zalo'),
		];

		foreach ($this->url_keys() as $key) {
			$new_item_data[$key] = $request->has_param($this->slug.'_'.$key)?sanitize_url($request->get_param($this->slug.'_'.$key)):'';
		}

		$new_item_data['file_id'] = ($item_file_id!=0)?$item_file_id:'';

		// B1: tệp chỉ nhận ID đang lưu / ID hợp lệ của chính người dùng, không nhận ID tùy ý từ request
		$new_item_data = $this->guard_item_attachments($new_item_data, $item_data, ['file_id'], []);

		if($new_item_data['file_id']=='' || $new_item_data['file_id']==0) {
			if(isset($item_data['file_id']) && $item_data['file_id']) $this->maybe_delete_attachment($item_data['file_id']);
		}

		$data[$item] = $new_item_data;

		$this->set_data($ctx_id, $data);

		return $this->ok( [
					'msg' => '<p class="text-success">Đã lưu</p>'
				] );
	}

	/**
	 * In ô ghi chú trên thẻ theo 'note_mode' (thẻ trong view.php và khối info của get_info).
	 * $in_info = true khi gọi từ get_info: module có 'info_note_both' hiện hai dòng ở đây.
	 */
	public function note_html( $item_data, $default_data, $in_info = false ) {
		$mode = $this->family_arg( 'note_mode' );
		if ( $in_info && $this->family_arg( 'info_note_both' ) ) {
			$mode = 'both';
		}

		if ( 'contact' === $mode ) {
			if($default_data['phone_number']!='') { ?>
		<div class="d-flex flex-wrap justify-content-center mb-1">
			<div class="btn-group btn-group-sm m-1">
				<span class="btn btn-primary user-select"><?=esc_html($default_data['phone_number_label'].' '.$default_data['phone_number'])?></span>
				<a class="btn btn-warning d-flex align-items-center" href="<?=esc_url(zalo_chat_url($default_data['phone_number']))?>" target="_blank">Zalo</a>
			</div>
		</div>
		<?php }

			if($item_data['note']!='') {
				$phone_number_2 = sanitize_phone_number($item_data['note']);
				?>
			<div class="<?=$this->slug?>-note mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<?php
				if($phone_number_2!='') {
					?>
					<div class="btn-group btn-group-sm m-1">
						<span class="btn btn-danger user-select"><?=esc_html($item_data['note'])?></span>
						<a class="btn btn-warning d-flex align-items-center" href="<?=esc_url(zalo_chat_url($phone_number_2))?>" target="_blank">Zalo</a>
					</div>
					<?php
				}
				?>
			</div>
		<?php }
		} elseif ( 'both' === $mode ) {
			if($default_data['note']) {
			?>
		<div class="<?=$this->slug?>-note mb-1">
			<div class="text-yellow fw-bold"><?php echo esc_html($default_data['note']); ?></div>
		</div>
		<?php
			}

			if($item_data['note']) {
			?>
		<div class="<?=$this->slug?>-note mb-1">
			<div class="text-red fw-bold"><?php echo esc_html($item_data['note']); ?></div>
		</div>
		<?php
			}
		} else {
			$item_note = ($item_data['note'])?$item_data['note']:$default_data['note'];
			if($item_note) {
			?>
		<div class="<?=$this->slug?>-note mb-1">
			<div class="text-<?php echo ($item_data['note'])?'red':'yellow'; ?> fw-bold"><?php echo esc_html($item_note); ?></div>
		</div>
		<?php
			}
		}
	}

	/** In khối nút link trên thẻ: url1..url5 ("Link n"), thêm url0 ("Hợp đồng") và url6..url9 khi 'extra_urls'. */
	public function links_html( $item_data ) {
		$extra = $this->family_arg( 'extra_urls' );
		?>
		<div class="d-flex flex-wrap justify-content-center <?=$this->slug?>-<?php echo $extra ? 'urls' : 'url1'; ?> mb-3">
			<?php
			foreach ($this->url_keys() as $key) {
				if($item_data[$key]) {
					?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($item_data[$key])?>" target="_blank"><?php echo ('url0' === $key) ? 'Hợp đồng' : 'Link '.substr($key, 3); ?></a>
				<?php
				}
			}
			?>
		</div>
		<?php
	}

	public function get_info(\WP_REST_Request $request) {
		list( $ctx_id, $item ) = $this->request_ids( $request, 'get_info' ); // work: raw (L5)

		$missing = $this->missing_error( $ctx_id, $item );
		if ($missing) {
			return $missing;
		}

		$response = [
			'content' => '',
			'info' => '',
			'zalo' => '',
			'proc1' => '',
			'proc2' => '',
			'proc3' => '',
			'proc4' => '',
			'file_id' => '',
		];

		$default_data = $this->get_default_data($item);

		$item_data = $this->get_item_data($item, $ctx_id);

		$response['zalo'] = ($item_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($item_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response['zalo'] .= ($default_data['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default_data['zalo']).'" target="_blank">Zalo</a>':'';

		$response['file'] = ($item_data['file_id'])?'<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1" href="'.esc_url(wp_get_attachment_url($item_data['file_id'])).'" target="_blank">TẢI FILE</a>':'';

		foreach ([1, 2, 3, 4] as $n) {
			$response['proc'.$n] = (isset($item_data['proc'.$n]) && $item_data['proc'.$n]!='')?'<div class="bg-danger" title="'.esc_attr($item_data['proc'.$n.'_label']).'">'.esc_html(date('d/m', strtotime($item_data['proc'.$n]))).'</div>':'';
		}

		ob_start();

		if($item_data['content']!='') {
			$content = '<div class="copy-text">'.wp_format_content($item_data['content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response['content'] = ob_get_clean();

		ob_start();
		?>
		<div class="<?=$this->slug?>-title pt-3 mb-1 fs-5 text-green text-uppercase">
			<?php echo esc_html(get_the_title( $item )); ?>
		</div>
		<?php
		$this->note_html($item_data, $default_data, true);
		$this->links_html($item_data);
		$response['info'] = ob_get_clean();

		return $this->ok( $response );
	}

	public function get_edit_form(\WP_REST_Request $request) {
		$ctx_id = $request->has_param($this->ctx('param'))?absint($request->get_param($this->ctx('param'))):0;
		$item = $request->has_param($this->slug)?absint($request->get_param($this->slug)):0;

		$missing = $this->missing_error( $ctx_id, $item );
		if ($missing) {
			return $missing;
		}

		$item_data = $this->get_item_data($item, $ctx_id);

		$file_url = (isset($item_data['file_id']) && $item_data['file_id']!='')?wp_get_attachment_url($item_data['file_id']):'';

		$nested = $this->family_arg( 'form_nested' ); // bố cục cột trái, xem đầu file
		$file_in_row = $this->family_arg( 'file_in_row' ); // khối tệp trong hay ngoài .row
		$file_by_id = ( 'id' === $this->family_arg( 'file_state' ) ); // nút "Xóa file" bật theo file_id (investment, billboard)

		ob_start();
		?>
		<form id="frm-edit-<?=$this->slug?>" method="POST" action="" enctype="multipart/form-data">
			<input type="hidden" id="<?=esc_attr($this->ctx('param'))?>" name="<?=esc_attr($this->ctx('param'))?>" value="<?=$ctx_id?>">
			<input type="hidden" id="<?=$this->slug?>" name="<?=$this->slug?>" value="<?=$item?>">
			<div class="row">
				<div class="col-lg-7">
					<div class="h-100">
						<?php if($nested) { ?><div class="sticky-top"><div class="mb-3"><?php } else { ?><div class="mb-3 sticky-top"><?php } ?>
							Nội dung áp dụng
							<?php
							$settings = [
								'media_buttons' => false,
								'teeny'         => false,
								'quicktags'     => false,
								'editor_height' => $this->family_arg('editor_height'),
								'tinymce'       => [
									'toolbar1' => 'bold,italic,underline,alignleft,aligncenter,alignright,alignjustify,link,unlink,bullist,numlist,undo,redo,fullscreen',
									'toolbar2' => 'fontsizeselect,forecolor,pastetext,removeformat,charmap',
									'content_style' => 'body { font-family: Arial, Helvetica, sans-serif; font-size: 16px; }',
									'fontsize_formats' => "8px 10px 12px 14px 16px 18px 20px 22px 24px 26px 28px 30px 32px 34px 36px 38px 40px 48px"
								]
							];
							wp_editor( $item_data['content'], $this->slug.'_content', $settings);
							?>
							<input type="hidden" id="<?=$this->slug?>_content_settings" value="<?=esc_attr(json_encode($settings))?>">
						<?php if($nested) { ?></div><?php } ?>
						</div>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="h-100">
						<div class="sticky-top">
							<?php foreach ([1, 2, 3, 4] as $n) { ?>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($item_data['proc'.$n.'_label']!='')?esc_html($item_data['proc'.$n.'_label']):''; ?>" name="<?=$this->slug?>_proc<?=$n?>_label" id="<?=$this->slug?>_proc<?=$n?>_label" placeholder="Ghi chú ngày <?=$n?>">
								<input class="form-control" type="date" value="<?php echo ($item_data['proc'.$n]!='')?esc_html(date('Y-m-d', strtotime($item_data['proc'.$n]))):''; ?>" name="<?=$this->slug?>_proc<?=$n?>" id="<?=$this->slug?>_proc<?=$n?>">
							</div>
							<?php } ?>
							<div class="mb-3">
								<?=esc_html($this->family_arg('note_label'))?>
								<input type="text" id="<?=$this->slug?>_note" name="<?=$this->slug?>_note" class="form-control" value="<?php echo esc_attr($item_data['note']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo
								<input type="text" id="<?=$this->slug?>_zalo" name="<?=$this->slug?>_zalo" class="form-control" value="<?php echo esc_attr($item_data['zalo']); ?>">
							</div>
							<?php foreach ($this->url_keys() as $key) { ?>
							<div class="mb-3">
								<?php echo ('url0' === $key) ? 'Link Hợp đồng' : 'Link công việc '.substr($key, 3); ?>
								<input type="text" id="<?=$this->slug?>_<?=$key?>" name="<?=$this->slug?>_<?=$key?>" class="form-control" value="<?php echo ($item_data[$key])?esc_url($item_data[$key]):''; ?>">
							</div>
							<?php } ?>
						</div>
					</div>
				</div>
				<?php if(!$file_in_row) { ?></div><?php } ?>
				<div class="mb-3">
					<div class="form-label mb-1">File công việc</div>
					<div class="row row-cols-2 g-0 p-2 border rounded-2">
						<div class="col">
							<div id="attachment-uploaded">
								<input type="hidden" id="<?=$this->slug?>_file_id" name="<?=$this->slug?>_file_id" value="<?=esc_attr($item_data['file_id'])?>">
								<div class="input-group input-group-sm">
									<div class="form-control text-truncate">
										<?php
										if($file_url) {
											echo esc_html(basename($file_url));
										} elseif($file_by_id && $item_data['file_id']>0) {
											echo '-';
										}
										?>
									</div>
									<button class="btn btn-sm btn-warning" id="<?=$this->slug?>_remove_file" type="button" <?php if($file_by_id) { disabled( false, $item_data['file_id']>0, true ); } else { disabled( '', $file_url, true ); } ?>>Xóa file</button>
								</div>

							</div>
							<div id="attachment-uploaded-error" class="d-none"></div>
							<div id="attachment-upload-bar" class="d-none">
								<div class="progress flex-grow-1 position-relative" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="height: 31px;">
									<div class="progress-bar"></div>
									<div class="percent position-absolute start-50 top-50 translate-middle text-danger"></div>
								</div>
								<button type="button" class="abort btn btn-sm btn-danger ms-2">Hủy</button>
							</div>
						</div>
						<label class="col d-block ps-5" for="<?=$this->slug?>_file">
							<div class="input-group input-group-sm">
								<div class="form-control text-nowrap text-truncate">Chọn file cần tải lên</div>
								<span class="btn btn-primary">Bấm tải lên</span>
							</div>
							<div style="width: 0;height: 0;overflow: hidden;">
								<input type="file" id="<?=$this->slug?>_file" name="<?=$this->slug?>_file" class="form-control">
							</div>
						</label>
					</div>
				</div>
			<?php if($file_in_row) { ?></div><?php } ?>
			<div id="edit-<?=$this->slug?>-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-<?=$this->slug?>-submit">Lưu lại</button>
			</div>
		</form>
		<?php
		$form = ob_get_clean();

		return $this->ok( [
					'form' => $form
				] );
	}

	public function attachment_delete(\WP_REST_Request $request) {
		$option = $request->has_param('option')?sanitize_key($request->get_param('option')):'';
		list( $ctx_id, $item ) = $this->request_ids( $request, 'attachment_delete' );
		$attachment_id = $request->has_param('attachment')?absint($request->get_param('attachment')):0;

		if (!in_array($option, ['file_id'])) {
			return $this->error( 'rest_option_incorrect', 'Tùy chọn không hợp lệ.', 404 );
		}

		$missing = $this->missing_error( $ctx_id, $item );
		if ($missing) {
			return $missing;
		}

		if (!$attachment_id) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$data = $this->get_data($ctx_id);
		$item_data = $this->item_data_from_data($item, $data);

		// Chỉ xóa tệp đang thuộc đúng phần tử này, tránh xóa nhầm tệp bất kỳ trong Media
		if (!$this->attachment_in_item($attachment_id, $item_data, $option)) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không thuộc phần tử này hoặc đã bị xóa trước đó.', 404 );
		}

		$deleted = $this->maybe_delete_attachment($attachment_id);
		$item_data[$option] = '';
		$data[$item] = $item_data;
		$this->set_data($ctx_id, $data);

		return $this->ok( $deleted );
	}

	public function fetch_item_data(\WP_REST_Request $request) {
		$id = ($request->has_param('id'))?absint($request->get_param('id')):0;

		if (!$id) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$item = get_post($id);

		if (!$item || $item->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$ctx_terms = get_terms([
			'taxonomy' => $this->ctx('taxonomy'),
			'hide_empty' => false,
		]);

		$has_data = false;

		ob_start();
		echo '<table class="'.$this->slug.'-data table table-striped table-hover table-bordered">';
		foreach ($ctx_terms as $ctx_item) {
			$item_data = $this->get_item_data($id, $ctx_item->term_id);

			// Bỏ qua mục ngữ cảnh chưa có zalo, link nào, tệp nào
			$empty = empty($item_data['zalo']) && !($item_data['file_id']>0);
			foreach ($this->url_keys() as $key) {
				$empty = $empty && empty($item_data[$key]);
			}
			if($empty) {
				continue;
			}

			$has_data = true;
			?>
			<tr class="table-dark">
				<td colspan="2"><h6 class="text-uppercase fw-bold p-0 m-0"><?=esc_html($ctx_item->name)?></h6></td>
			</tr>
			<tr>
				<td width="150">Link nhóm zalo:</td>
				<td><a href="<?=esc_url($item_data['zalo'])?>" target="_blank"><?=esc_url($item_data['zalo'])?></a></td>
			</tr>
			<?php foreach ($this->url_keys() as $key) { ?>
			<tr>
				<td><?php echo ('url0' === $key) ? 'Link hợp đồng:' : 'Link công việc '.substr($key, 3).':'; ?></td>
				<td><a href="<?=esc_url($item_data[$key])?>" target="_blank"><?=esc_url($item_data[$key])?></a></td>
			</tr>
			<?php } ?>
			<tr>
				<td>File dữ liệu:</td>
				<td>
				<?php
				if($item_data['file_id']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file_id']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file_id']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-<?=esc_attr($this->ctx('param'))?>="<?=$ctx_item->term_id?>" data-option="file_id" data-<?=$this->slug?>="<?=$id?>" data-attachment="<?=$item_data['file_id']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->slug?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr><td colspan="2" class="border-0 bg-white" style="box-shadow: unset;"></td></tr>
			<?php
		}

		if(!$has_data) {
			echo '<tr><td class="text-secondary">Không có dữ liệu</td></tr>';
		}

		echo '</table>';

		$html = ob_get_clean();

		return $this->ok( [
					'html' => $html
				] );
	}

	public function get_default_data($item) {
		$data = [
			'content' => fw_get_db_post_option($item, $this->slug.'_content'),
			'content_voice' => fw_get_db_post_option($item, $this->slug.'_content_voice'),
			'note' => fw_get_db_post_option($item, $this->slug.'_note'),
			'zalo' => fw_get_db_post_option($item, $this->slug.'_zalo'),
			'url' => fw_get_db_post_option($item, $this->slug.'_url'),
			'pcpath' => fw_get_db_post_option($item, $this->slug.'_pcpath'),
		];

		// billboard: option không tiền tố (dữ liệu thật, giữ nguyên tên)
		if ( 'contact' === $this->family_arg( 'note_mode' ) ) {
			$data['phone_number_label'] = fw_get_db_post_option($item, 'phone_number_label');
			$data['phone_number'] = fw_get_db_post_option($item, 'phone_number');
		}

		return $data;
	}

	public function get_data($ctx_id) {
		$data = get_term_meta($ctx_id, $this->slug, true);
		if(!is_array($data)) $data = [];
		return $data;
	}

	public function set_data($ctx_id, $data) {
		return update_term_meta( $ctx_id, $this->slug, $data );
	}

	public function get_item_data($item, $ctx_id) {
		$data = $this->get_data($ctx_id);
		return $this->item_data_from_data($item, $data);
	}

	public function edit_modal() {
		$dialog = $this->family_arg( 'modal_dialog' );
		$this->modal( 'edit-'.$this->slug, $dialog ? [ 'static' => true, 'dialog' => $dialog ] : [ 'static' => true ] );
		$this->modal( $this->slug.'-data', [ 'body' => 'Đang tải...' ] );
	}

}
