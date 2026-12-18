<?php
/**
 * Lớp dùng chung cho nhóm module: abi (Quy cách), branch (Cộng sự), espec (SPEC Ngoại thất), ispec (SPEC Nội thất).
 * Trước đây mỗi module 1 bản chép (class + view + JS), chỉ khác slug và vài chi tiết; nay slug lấy từ $this->slug.
 * Mỗi module chỉ còn modules/<slug>/module.php: return new HV_Abi_Family_Module( '<slug>', [...] ).
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 *
 * Tên theo slug: REST theme-api/v1/<slug>/..., tham số <slug>, term meta <slug>/<slug>_show/<slug>_removed của mục ngữ cảnh,
 * option Unyson <slug>_*, form <slug>_*, class/id HTML <slug>-*, modal #edit-<slug>, #<slug>-data, quyền edit_<slug>s.
 * Mỗi phần tử có nhiều ảnh (images) và url0 ("Link media"), url1..url10, tệp file_id; dữ liệu sửa nhanh lưu ở term meta của mục ngữ cảnh.
 * JS/CSS: mẫu modules/_shared/js/abi-family.js (__SLUG__, __CTXP__, __INFO_ARGS__); CSS mỗi module tự chọn mẫu ở khóa 'assets'.
 *
 * Khác biệt giữa các module khai báo ở khóa 'family' trong module.php (family_arg()), mặc định ở FAMILY_DEFAULTS.
 * Khóa lạ bị báo _doing_it_wrong (HV_Abi_Family_Module::check_family_keys()).
 *   context           BẮT BUỘC, không có mặc định (thiếu thì ctx() báo _doing_it_wrong). Mục ngữ cảnh mà dữ liệu sửa nhanh được lưu vào term meta của nó:
 *                     global   tên biến toàn cục chứa term đang xem (current_abi_type, current_company, current_estyle, current_istyle)
 *                     param    tên tham số REST / data-* / input ẩn (abi_type, company, estyle, istyle)
 *                     taxonomy taxonomy của mục ngữ cảnh (trùng với param ở cả 4 module)
 *   attachment_ctx_not_found thông báo 404 khi mục ngữ cảnh không tồn tại, CHỈ ở route attachment-delete (các route khác luôn 'Chủ đầu tư không tồn tại...'):
 *                     mặc định 'Chủ đầu tư ...'; espec, ispec = 'Phong cách ...' (chép từ trước, giữ nguyên).
 *   extra_fields      trường thêm vào $default, form, lưu, khối info của get_info: ['address','phone'] (abi, branch); [] = không có (espec, ispec).
 *   card_extra_fields trong số đó, trường hiện trên thẻ (view.php): abi ['address','phone'], branch ['phone'] (thẻ branch không in địa chỉ). Địa chỉ trên thẻ
 *                     giữ class "bidopening-address" (lỗi L6 chép nhầm từ bidopening, giữ nguyên HTML; khối info của get_info dùng class <slug>-address).
 *   note_mode         'both' = hai dòng: ghi chú mặc định (vàng) rồi ghi chú riêng (đỏ) (abi, branch);
 *                     'override' = một dòng, ghi chú riêng (đỏ) thay mặc định (vàng) (espec, ispec). Cả hai đều kèm nút Zalo nếu ghi chú là số điện thoại.
 *   content_formatter hàm định dạng nội dung "ÁP DỤNG" trong popover trên thẻ: 'format' = wp_format_content() | 'the_content' = wp_get_the_content() (espec, ispec).
 *                     (Nội dung "Đề bài" mặc định và khối info của get_info luôn dùng wp_format_content.)
 *   info_media_class  class thêm vào nút "Media" của get_info (' me-1 mt-2' mặc định; espec = '', có dấu cách đầu).
 *   info_media_host   true = nút "Media" của get_info có data-host (espec, ispec).
 *   card_media_class  class thêm vào khung <slug>-media trên thẻ ('me-2' của abi; '' = không thêm).
 *   form_right_class  class khung cột phải form sửa nhanh ('mb-3 sticky-top' mặc định; abi = 'sticky-top'). Cột trái luôn 'mb-3 sticky-top'.
 *   images_skip_missing true = trên thẻ bỏ qua ảnh không lấy được kích thước và đánh lại chỉ số ảnh đầu (branch); false = như abi (giữ chỉ số khóa mảng).
 *   chunk_args        true = route chunk_upload khai báo args (ngữ cảnh, phần tử, chunkIndex, totalChunks) (abi, branch, espec); false = không có args (ispec).
 *   delete_info_save  true = JS sau khi xóa tệp ở bảng dữ liệu gọi get_<slug>_info(ctx, id) KHÔNG truyền false, nên modal sửa nhanh cũng đóng (abi; lỗi L3 có sẵn,
 *                     giữ nguyên, chưa chuẩn hóa); false = truyền false như 3 module còn lại. Xem mẫu JS, token __INFO_ARGS__.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Abi_Family_Module extends \HomeViet\Modules\View_Module
{
	/** Giá trị mặc định của khóa 'family' trong module.php (không có 'context': module phải tự khai báo). */
	const FAMILY_DEFAULTS = [
		'attachment_ctx_not_found' => 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.',
		'extra_fields'        => [],
		'card_extra_fields'   => [],
		'note_mode'           => 'override',
		'content_formatter'   => 'format',
		'info_media_class'    => ' me-1 mt-2',
		'info_media_host'     => false,
		'card_media_class'    => '',
		'form_right_class'    => 'mb-3 sticky-top',
		'images_skip_missing' => false,
		'chunk_args'          => true,
		'delete_info_save'    => false,
	];

	/** Nhãn form sửa nhanh của các trường thêm (extra_fields). */
	const EXTRA_LABELS = [
		'address' => 'Địa chỉ',
		'phone'   => 'Số điện thoại',
	];

	public function __construct( $slug, array $args = [] ) {
		parent::__construct( $slug, $args );

		$this->check_family_keys();

		// $default quyết định các khóa được ghi vào term meta (update), nên chỉ thêm address/phone cho module có 'extra_fields'; thứ tự khóa giữ như cũ.
		$this->default = array_merge(
			array_fill_keys( [ 'content', 'proc1_label', 'proc1', 'proc2_label', 'proc2', 'proc3_label', 'proc3', 'proc4_label', 'proc4', 'note' ], '' ),
			array_fill_keys( $this->family_arg( 'extra_fields' ), '' ),
			array_fill_keys( array_merge( [ 'zalo' ], $this->url_keys(), [ 'file_id', 'images' ] ), '' )
		);
	}

	/** Báo lỗi cấu hình nếu khóa 'family' trong module.php có khóa lạ (gõ sai tên sẽ không có tác dụng nên cần báo). */
	private function check_family_keys() {
		$unknown = array_diff_key( (array) $this->arg( 'family', [] ), self::FAMILY_DEFAULTS, [ 'context' => true ] );
		if ( $unknown ) {
			_doing_it_wrong( __METHOD__, esc_html( sprintf( 'Module "%s": khóa family không hợp lệ: %s.', $this->slug, implode( ', ', array_keys( $unknown ) ) ) ), '4.21.0' );
		}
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
			_doing_it_wrong( __METHOD__, esc_html( sprintf( 'Module "%s" phải khai báo family.context.%s trong module.php.', $this->slug, $key ) ), '4.21.0' );
			return '';
		}
		return $family['context'][ $key ];
	}

	/** View chung của nhóm (View_Module::render). */
	protected function view_file() {
		return __DIR__ . '/view.php';
	}

	/** Token thay trong mẫu JS ngoài __SLUG__: tên tham số ngữ cảnh và đối số thêm khi gọi get_<slug>_info sau khi xóa tệp (View_Module::shared_template). */
	protected function template_tokens() {
		return [
			'__CTXP__'      => $this->ctx( 'param' ),
			'__INFO_ARGS__' => $this->family_arg( 'delete_info_save' ) ? '' : ', false',
		];
	}

	/** Khóa link của phần tử, đúng thứ tự lưu: url0 ("Link media") rồi url1..url10. */
	public function url_keys() {
		return [ 'url0', 'url1', 'url2', 'url3', 'url4', 'url5', 'url6', 'url7', 'url8', 'url9', 'url10' ];
	}

	/** Lỗi 404 nếu mục ngữ cảnh hoặc phần tử không tồn tại (cùng mã lỗi/thông báo như trước), ngược lại null. */
	private function missing_error( $ctx_id, $item, $ctx_message = 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.' ) {
		$ctx_term  = get_term_by( 'term_id', $ctx_id, $this->ctx( 'taxonomy' ) );
		$item_post = get_post( $item );

		if ($ctx_term === false) {
			return $this->error( 'rest_'.$this->ctx('param').'_not_found', $ctx_message, 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		return null;
	}

	/** Đọc tham số ngữ cảnh + phần tử từ request (absint). Trả [ id ngữ cảnh, id phần tử ]. */
	private function request_ids( \WP_REST_Request $request ) {
		$ctx_param = $this->ctx( 'param' );
		return [
			$request->has_param( $ctx_param ) ? absint( $request->get_param( $ctx_param ) ) : 0,
			$request->has_param( $this->slug ) ? absint( $request->get_param( $this->slug ) ) : 0,
		];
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

		// ispec không khai báo args cho chunk_upload (chunk_args = false), giữ nguyên như trước khi gom nhóm
		$this->route( 'chunk_upload', WP_REST_Server::CREATABLE, [ $this, 'chunk_upload' ], $this->family_arg( 'chunk_args' ) ? [
			$this->ctx('param') => $this->arg_id(),
			$this->slug => $this->arg_id(),
			'chunkIndex' => $this->arg_id(),
			'totalChunks' => $this->arg_id(),
		] : [] );

		$this->route( 'toggle-show', WP_REST_Server::CREATABLE, [ $this, 'item_toggle_show' ], [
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

	public function attachment_delete(\WP_REST_Request $request) {
		$option = $request->has_param('option')?sanitize_key($request->get_param('option')):'';
		list( $ctx_id, $item ) = $this->request_ids( $request );
		$attachment_id = $request->has_param('attachment')?absint($request->get_param('attachment')):0;

		if (!in_array($option, ['file_id', 'images'])) {
			return $this->error( 'rest_option_incorrect', 'Tùy chọn không hợp lệ.', 404 );
		}

		$missing = $this->missing_error( $ctx_id, $item, $this->family_arg('attachment_ctx_not_found') );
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

		if ($option=='images') {
			$images = $item_data['images'];
			$key = array_search($attachment_id, $images);
			if ($key !== false) {
				unset($images[$key]);
			}
			$item_data[$option] = array_values($images);
		} else {
			$item_data[$option] = '';
		}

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

			// Bỏ qua mục ngữ cảnh chưa có zalo, link nào, tệp nào, ảnh nào
			$empty = empty($item_data['zalo']);
			foreach ($this->url_keys() as $key) {
				$empty = $empty && empty($item_data[$key]);
			}
			if($empty && !($item_data['file_id']>0) && empty($item_data['images'])) {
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
				<td><?php echo ('url0' === $key) ? 'Link media:' : 'Link '.substr($key, 3).':'; ?></td>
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
			<?php
			if(!empty($item_data['images'])) {
				foreach ($item_data['images'] as $key => $attachment_id) {
					$attachment_url = wp_get_attachment_url($attachment_id);
					$basename = ($attachment_url) ? basename($attachment_url) : '-';
					?>
					<tr>
						<?php
						if($key==0) {
							?>
							<td rowspan="<?=count($item_data['images'])?>" class="align-middle">Các ảnh:</td>
							<?php
						}
						?>

						<td>
							<div class="attachment-wrap attachment-wrap-<?=$attachment_id?>">
								<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
								<button type="button" data-<?=esc_attr($this->ctx('param'))?>="<?=$ctx_item->term_id?>" data-option="images" data-<?=$this->slug?>="<?=$id?>" data-attachment="<?=$attachment_id?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->slug?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
							</div>
						</td>
					</tr>
					<?php
				}
			}
			?>
			<tr><td colspan="2" class="border-0 bg-white" style="box-shadow: unset;"></td></tr>
			<?php
		}

		if(!$has_data) {
			echo '<tr><td class="text-secondary">Không có dữ liệu</td></tr>';
		}

		echo '</table>';

		$html = ob_get_clean();

		// 4. Trả về kết quả thành công chuẩn RESTful JSON
		return $this->ok( [
					'html' => $html
				] );
	}

	public function item_toggle( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, $this->slug.'_removed', [ 'param' => $this->ctx('param'), 'taxonomy' => $this->ctx('taxonomy'), 'error' => 'rest_'.$this->ctx('param').'_not_found' ] );
	}

	public function item_toggle_show( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, $this->slug.'_show', [ 'param' => $this->ctx('param'), 'taxonomy' => $this->ctx('taxonomy'), 'error' => 'rest_'.$this->ctx('param').'_not_found' ] );
	}

	/** Một dòng ghi chú/địa chỉ/điện thoại trên thẻ hoặc trong info: chữ màu $color, kèm nút Zalo nếu là số điện thoại. */
	private function line_html( $class, $color, $text ) {
		$phone_number_2 = sanitize_phone_number($text);
		?>
		<div class="<?=esc_attr($class)?> mb-1 d-flex justify-content-center align-items-center flex-wrap">
			<span class="text-<?=esc_attr($color)?> fw-bold"><?php echo esc_html($text); ?></span>
			<?php
			if($phone_number_2!='') {
				?>
				<a href="<?=esc_url(zalo_chat_url($phone_number_2))?>" class="btn btn-sm btn-warning ms-2" target="_blank">Zalo</a>
				<?php
			}
			?>
		</div>
		<?php
	}

	/**
	 * In ghi chú theo 'note_mode' rồi các trường thêm. $extra_keys = extra_fields (get_info) hoặc card_extra_fields (thẻ trong view.php);
	 * $on_card = true thì địa chỉ giữ class "bidopening-address" của thẻ (L6).
	 */
	public function note_html( $item_data, $default_data, array $extra_keys, $on_card = false ) {
		$note_class = $this->slug.'-note';

		if ( 'both' === $this->family_arg( 'note_mode' ) ) {
			if($default_data['note']) {
				$this->line_html($note_class, 'yellow', $default_data['note']);
			}

			if($item_data['note']) {
				$this->line_html($note_class, 'red', $item_data['note']);
			}
		} else {
			$item_note = ($item_data['note'])?$item_data['note']:$default_data['note'];
			if($item_note) {
				$this->line_html($note_class, ($item_data['note'])?'red':'yellow', $item_note);
			}
		}

		foreach ($extra_keys as $key) {
			if($item_data[$key]) {
				$this->line_html(($on_card && 'address' === $key) ? 'bidopening-address' : $this->slug.'-'.$key, 'red', $item_data[$key]);
			}
		}
	}

	/** In khối nút Link 1..10 trên thẻ và trong info: $data = dữ liệu mặc định (nút xanh) hoặc dữ liệu riêng (nút đỏ). */
	public function links_html( $data, $btn_class ) {
		$any = false;
		for ($n = 1; $n <= 10; $n++) {
			if($data['url'.$n]!='') {
				$any = true;
				break;
			}
		}
		if(!$any) {
			return;
		}
		?>
		<div class="d-flex flex-wrap justify-content-center <?=$this->slug?>-urls mb-2">
			<?php
			for ($n = 1; $n <= 10; $n++) {
				if($data['url'.$n]) {
					?>
					<a class="btn btn-sm btn-<?=$btn_class?> my-1 mx-1" href="<?=esc_url($data['url'.$n])?>" target="_blank">Link <?=$n?></a>
					<?php
				}
			}
			?>
		</div>
		<?php
	}

	public function get_info(\WP_REST_Request $request) {
		list( $ctx_id, $item ) = $this->request_ids( $request );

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
			'url0' => '',
			'file_id' => '',
			'images' => '',
		];

		$default_data = $this->get_default_data($item);

		$item_data = $this->get_item_data($item, $ctx_id);

		$response['zalo'] = ($item_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($item_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response['zalo'] .= ($default_data['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default_data['zalo']).'" target="_blank">Zalo</a>':'';

		$response['file'] = ($item_data['file_id'])?'<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1" href="'.esc_url(wp_get_attachment_url($item_data['file_id'])).'" target="_blank">TẢI FILE</a>':'';

		foreach ([1, 2, 3, 4] as $n) {
			$response['proc'.$n] = (isset($item_data['proc'.$n]) && $item_data['proc'.$n]!='')?'<div class="bg-danger" title="'.esc_attr($item_data['proc'.$n.'_label']).'">'.esc_html(date('d/m', strtotime($item_data['proc'.$n]))).'</div>':'';
		}

		if($item_data['url0']) {
			ob_start();
			$url_parse = parse_url($item_data['url0']);
			if(isset($url_parse['path'])) {
				$folder_cat_slug = str_replace('/folder/', '', $url_parse['path']);
				$host_attr = $this->family_arg('info_media_host') ? ' data-host="'.esc_attr($url_parse['host']).'"' : '';
				?>
				<a class="media_url media_url_specific btn btn-sm btn-secondary btn-shadow fw-bold<?=esc_attr($this->family_arg('info_media_class'))?>" href="<?=esc_url($item_data['url0'])?>" data-slug="<?=esc_attr($folder_cat_slug)?>"<?=$host_attr?> target="_blank">Media</a>
				<?php
			}
			$response['url0'] = ob_get_clean();
		}

		ob_start();

		if($item_data['content']!='') {
			$content = '<div class="copy-text">'.wp_format_content($item_data['content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response['content'] = ob_get_clean();

		if($item_data['images']) {
			ob_start();
			foreach ($item_data['images'] as $index => $attachment_id) {
				$full_src = wp_get_attachment_image_src( $attachment_id, 'full' );

				if(empty($full_src)) {
					continue; // ảnh mất tệp (không lấy được kích thước)
				}
				?>
				<a class="<?php echo ($index>0)?'d-none':'d-block w-100 h-100'; ?>" href="<?php echo esc_url($full_src[0]); ?>" data-pswp-width="<?=absint($full_src[1])?>" data-pswp-height="<?=absint($full_src[2])?>">
					<?php if($index==0) echo wp_get_attachment_image( $attachment_id, 'large', false, ['class'=>'object-fit-cover w-100 h-100'] ); ?>
				</a>
				<?php
			}
			$response['images'] = trim(ob_get_clean());
		}

		ob_start();
		?>
		<div class="<?=$this->slug?>-title pt-3 mb-1 fs-5 text-green text-uppercase">
			<?php echo esc_html(get_the_title( $item )); ?>
		</div>
		<?php
		$this->note_html($item_data, $default_data, $this->family_arg('extra_fields'));
		$this->links_html($default_data, 'primary');
		$this->links_html($item_data, 'danger');
		$response['info'] = ob_get_clean();

		return $this->ok( $response );
	}

	public function update_item(\WP_REST_Request $request) {
		list( $ctx_id, $item ) = $this->request_ids( $request );

		$missing = $this->missing_error( $ctx_id, $item );
		if ($missing) {
			return $missing;
		}

		$slug = $this->slug;
		$text = function ( $key ) use ( $request, $slug ) {
			return $request->has_param($slug.'_'.$key)?sanitize_text_field($request->get_param($slug.'_'.$key)):'';
		};

		$item_content = $request->has_param($this->slug.'_content')?wp_kses_post($request->get_param($this->slug.'_content')):'';
		$item_images = ($request->has_param($this->slug.'_images') && is_array($request->get_param($this->slug.'_images')))?array_map('absint',$request->get_param($this->slug.'_images')):''; // không phải mảng thì coi như rỗng (tránh TypeError)
		$item_file_id = $request->has_param($this->slug.'_file_id')?absint($request->get_param($this->slug.'_file_id')):'';

		$data = $this->get_data($ctx_id);
		$item_data = $this->item_data_from_data($item, $data);

		// Thứ tự khóa như trước khi gom nhóm: content, proc1..4, note, address, phone (nếu có), zalo, url0..url10, images, file_id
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
		];

		foreach ($this->family_arg('extra_fields') as $key) {
			$new_item_data[$key] = $text($key);
		}

		$new_item_data['zalo'] = $text('zalo');

		foreach ($this->url_keys() as $key) {
			$new_item_data[$key] = $request->has_param($this->slug.'_'.$key)?sanitize_url($request->get_param($this->slug.'_'.$key)):'';
		}

		$new_item_data['images'] = $item_images;
		$new_item_data['file_id'] = ($item_file_id!=0)?$item_file_id:'';

		// B1: tệp chỉ nhận ID đang lưu / ID hợp lệ của chính người dùng, không nhận ID tùy ý từ request
		$new_item_data = $this->guard_item_attachments($new_item_data, $item_data, ['file_id'], ['images']);

		if($new_item_data['file_id']=='' || $new_item_data['file_id']==0) {
			if(isset($item_data['file_id']) && $item_data['file_id']) $this->maybe_delete_attachment($item_data['file_id']);
		}

		$data[$item] = $new_item_data;

		$this->set_data($ctx_id, $data);

		return $this->ok( [
					'msg' => '<p class="text-success">Đã lưu</p>'
				] );
	}

	public function chunk_upload(\WP_REST_Request $request) {
		$response = [
			'completed' => false,
			'file_id' => '',
			'url' => '',
			'filename' => '',
			'msg' => ''
		];

		list( $ctx_id, $item ) = $this->request_ids( $request );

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

	public function get_edit_form(\WP_REST_Request $request) {
		list( $ctx_id, $item ) = $this->request_ids( $request );

		$missing = $this->missing_error( $ctx_id, $item );
		if ($missing) {
			return $missing;
		}

		$item_data = $this->get_item_data($item, $ctx_id);

		$file_url = (isset($item_data['file_id']) && $item_data['file_id']!='')?wp_get_attachment_url($item_data['file_id']):'';

		ob_start();
		?>
		<form id="frm-edit-<?=$this->slug?>" method="POST" action="" enctype="multipart/form-data">
			<input type="hidden" id="<?=esc_attr($this->ctx('param'))?>" name="<?=esc_attr($this->ctx('param'))?>" value="<?=$ctx_id?>">
			<input type="hidden" id="<?=$this->slug?>" name="<?=$this->slug?>" value="<?=$item?>">
			<div class="row">
				<div class="col-lg-7">
					<div class="h-100">
						<div class="mb-3 sticky-top">
							Nội dung áp dụng
							<?php
							$settings = [
								'media_buttons' => false,
								'teeny'         => false,
								'quicktags'     => false,
								'editor_height' => '560',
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
						</div>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="h-100">
						<div class="<?=esc_attr($this->family_arg('form_right_class'))?>">
							<?php foreach ([1, 2, 3, 4] as $n) { ?>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($item_data['proc'.$n.'_label']!='')?esc_html($item_data['proc'.$n.'_label']):''; ?>" name="<?=$this->slug?>_proc<?=$n?>_label" id="<?=$this->slug?>_proc<?=$n?>_label" placeholder="Ghi chú ngày <?=$n?>">
								<input class="form-control" type="date" value="<?php echo ($item_data['proc'.$n]!='')?esc_html(date('Y-m-d', strtotime($item_data['proc'.$n]))):''; ?>" name="<?=$this->slug?>_proc<?=$n?>" id="<?=$this->slug?>_proc<?=$n?>">
							</div>
							<?php } ?>
							<div class="mb-3">
								Ghi chú
								<input type="text" id="<?=$this->slug?>_note" name="<?=$this->slug?>_note" class="form-control" value="<?php echo esc_attr($item_data['note']); ?>">
							</div>
							<?php foreach ($this->family_arg('extra_fields') as $key) { ?>
							<div class="mb-3">
								<?=esc_html(self::EXTRA_LABELS[$key])?>
								<input type="text" id="<?=$this->slug?>_<?=$key?>" name="<?=$this->slug?>_<?=$key?>" class="form-control" value="<?php echo esc_attr($item_data[$key]); ?>">
							</div>
							<?php } ?>
							<div class="mb-3">
								Link nhóm zalo
								<input type="text" id="<?=$this->slug?>_zalo" name="<?=$this->slug?>_zalo" class="form-control" value="<?php echo esc_attr($item_data['zalo']); ?>">
							</div>
							<?php foreach ($this->url_keys() as $key) { ?>
							<div class="mb-3">
								<?php echo ('url0' === $key) ? 'Link media' : 'Link '.substr($key, 3); ?>
								<input type="text" id="<?=$this->slug?>_<?=$key?>" name="<?=$this->slug?>_<?=$key?>" class="form-control" value="<?php echo ($item_data[$key])?esc_url($item_data[$key]):''; ?>">
							</div>
							<?php } ?>
						</div>
					</div>
				</div>
				<div class="mb-3">
					Slice ảnh
					<div class="upload_images_wrap border p-1">
						<div class="upload_images d-flex flex-wrap">
						<?php
						if($item_data['images']) {
							foreach ($item_data['images'] as $attachment_id) {
								?>
								<div class="upload_image border m-1 position-relative">
									<input type="hidden" class="upload_image_input" data-name="<?=$this->slug?>_images[]" name="<?=$this->slug?>_images[]" value="<?=absint($attachment_id)?>">
									<div class="upload_image_preview">
									<?php echo wp_get_attachment_image( $attachment_id, 'thumbnail' ); ?>
									</div>
									<a href="#" class="upload_image_remove text-red position-absolute top-0 end-0"><span class="dashicons dashicons-dismiss"></span></a>
								</div>
								<?php
							}
						}
						?>
						</div>
						<div class="upload_image border m-1 position-relative upload_image_template d-none">
							<input type="hidden" class="upload_image_input" data-name="<?=$this->slug?>_images[]" value="">
							<div class="upload_image_preview"></div>
							<a href="#" class="upload_image_remove text-red position-absolute top-0 end-0"><span class="dashicons dashicons-dismiss"></span></a>
						</div>
						<div class="mt-3 text-center"><button type="button" class="btn btn-sm btn-danger upload_images_button text-nowrap">Tải lên</button></div>
					</div>
				</div>
				<div class="mb-3">
					<div class="form-label mb-1">File dữ liệu</div>
					<div class="row row-cols-2 g-0 p-2 border rounded-2">
						<div class="col">
							<div id="attachment-uploaded">
								<input type="hidden" id="<?=$this->slug?>_file_id" name="<?=$this->slug?>_file_id" value="<?=esc_attr($item_data['file_id'])?>">
								<div class="input-group input-group-sm">
									<div class="form-control text-truncate">
										<?php
										if($file_url) {
											echo esc_html(basename($file_url));
										}
										?>
									</div>
									<button class="btn btn-sm btn-warning" id="<?=$this->slug?>_remove_file" type="button" <?php disabled( '', $file_url, true ); ?>>Xóa file</button>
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
			</div>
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

	public function get_default_data($item) {
		$data = [
			'content' => fw_get_db_post_option($item, $this->slug.'_content'),
			'content_voice' => fw_get_db_post_option($item, $this->slug.'_content_voice'),
			'note' => fw_get_db_post_option($item, $this->slug.'_note'),
			'zalo' => fw_get_db_post_option($item, $this->slug.'_zalo'),
			'url' => fw_get_db_post_option($item, $this->slug.'_url'),
			'pcpath' => fw_get_db_post_option($item, $this->slug.'_pcpath'),
		];

		for ($n = 1; $n <= 10; $n++) {
			$data['url'.$n] = fw_get_db_post_option($item, $this->slug.'_url'.$n);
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
		$this->modal( 'edit-'.$this->slug, [ 'static' => true ] );
		$this->modal( $this->slug.'-data', [ 'body' => 'Đang tải...' ] );
	}

}
