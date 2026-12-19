<?php
/**
 * Lớp dùng chung cho nhóm module: hotel (Khách Sạn), advisory (QLDA).
 * Trước đây mỗi module 1 bản chép (class + view + JS), chỉ khác slug, ngữ cảnh và vài chi tiết; nay slug lấy từ $this->slug.
 * Mỗi module chỉ còn modules/<slug>/module.php: return new HV_Advisory_Family_Module( '<slug>', [...] ).
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 *
 * Tên theo slug: REST theme-api/v1/<slug>/..., tham số <slug>, term meta <slug>/<slug>_show/<slug>_removed của mục ngữ cảnh,
 * option Unyson <slug>_*, form <slug>_*, class/id HTML <slug>-*, modal #edit-<slug>, #<slug>-data, quyền edit_<slug>s.
 * Mỗi phần tử có nhiều ảnh (images) và url0 ("Link media"), url1..url10, tệp file_id; dữ liệu sửa nhanh lưu ở term meta của mục ngữ cảnh.
 * JS/CSS: mẫu modules/_shared/js/advisory-family.js (__SLUG__, __CTXP__, __LOAD_ERROR__); CSS dùng advisory-family.css (khóa 'assets').
 *
 * Khác biệt giữa các module khai báo ở khóa 'family' trong module.php (family_arg()), mặc định ở FAMILY_DEFAULTS.
 * Khóa lạ bị báo _doing_it_wrong (HV_Advisory_Family_Module::check_family_keys()).
 *   context        BẮT BUỘC, không có mặc định (thiếu thì ctx() báo _doing_it_wrong). Mục ngữ cảnh mà dữ liệu sửa nhanh được lưu vào term meta của nó:
 *                  global   tên biến toàn cục chứa term đang xem (hotel: current_hotel_project, advisory: current_avproject)
 *                  param    tên tham số REST / data-* / input ẩn (hotel: hotel_project, advisory: avproject)
 *                  taxonomy taxonomy của mục ngữ cảnh (trùng với param ở cả 2 module)
 *   zalo_groups    true = có thêm "Link nhóm zalo 1..5" (zalo1..zalo5): form sửa nhanh, bảng dữ liệu, khối nút "Zalo 1..5" trên thẻ và trong get-info,
 *                  khóa zalo1..5 trong term meta và trong route update (advisory). false = không có, route update không nhận/không lưu các khóa này (hotel).
 *   item_class_dup true = thẻ phần tử có class <slug>-item-<id> lặp 2 lần (advisory, chép từ trước, giữ nguyên HTML); false = 1 lần (hotel).
 *   load_error     'hv' = lỗi khi mở modal sửa nhanh dùng HV.showError (advisory); 'inline' = xử lý 401/403/404/rớt mạng tại chỗ, thông báo như cũ (hotel).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Advisory_Family_Module extends \HomeViet\Modules\View_Module
{
	const FAMILY_DEFAULTS = [
		'zalo_groups'    => false,
		'item_class_dup' => false,
		'load_error'     => 'hv',
	];

	/** Các khóa Link nhóm zalo thêm 1..5 (chỉ khi family.zalo_groups). */
	public function zalo_keys() {
		return $this->family_arg( 'zalo_groups' ) ? [ 'zalo1', 'zalo2', 'zalo3', 'zalo4', 'zalo5' ] : [];
	}

	public function __construct( $slug, array $args = [] ) {
		parent::__construct( $slug, $args );

		$this->check_family_keys();

		// $default quyết định các khóa được ghi vào term meta (update): zalo1..5 chỉ có ở module bật 'zalo_groups'; thứ tự khóa giữ như cũ.
		$this->default = array_merge(
			array_fill_keys( [ 'content', 'proc1_label', 'proc1', 'proc2_label', 'proc2', 'proc3_label', 'proc3', 'proc4_label', 'proc4', 'note', 'zalo' ], '' ),
			array_fill_keys( $this->zalo_keys(), '' ),
			array_fill_keys( [ 'url0', 'url1', 'url2', 'url3', 'url4', 'url5', 'url6', 'url7', 'url8', 'url9', 'url10', 'file_id', 'images' ], '' )
		);
	}

	/** Báo lỗi cấu hình nếu khóa 'family' trong module.php có khóa lạ (gõ sai tên sẽ không có tác dụng nên cần báo). */
	private function check_family_keys() {
		$unknown = array_diff_key( (array) $this->arg( 'family', [] ), self::FAMILY_DEFAULTS, [ 'context' => true ] );
		if ( $unknown ) {
			_doing_it_wrong( __METHOD__, esc_html( sprintf( 'Module "%s": khóa family không hợp lệ: %s.', $this->slug, implode( ', ', array_keys( $unknown ) ) ) ), '4.23.0' );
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
			_doing_it_wrong( __METHOD__, esc_html( sprintf( 'Module "%s" phải khai báo family.context.%s trong module.php.', $this->slug, $key ) ), '4.23.0' );
			return '';
		}
		return $family['context'][ $key ];
	}

	/** View chung của nhóm (View_Module::render). */
	protected function view_file() {
		return __DIR__ . '/view.php';
	}

	/** Token thay trong mẫu JS ngoài __SLUG__: tên tham số ngữ cảnh và khối xử lý lỗi khi mở modal sửa nhanh (View_Module::shared_template). */
	protected function template_tokens() {
		return [
			'__CTXP__'       => $this->ctx( 'param' ),
			'__LOAD_ERROR__' => 'inline' === $this->family_arg( 'load_error' ) ? $this->load_error_inline_js() : 'HV.showError(error, function (msg) { $body.text(msg); });',
		];
	}

	/** Khối JS xử lý lỗi tại chỗ khi mở modal sửa nhanh (load_error = 'inline', hotel). */
	private function load_error_inline_js() {
		return <<<'JS'
if (error.status === 401) {
					$body.text('Hết phiên đăng nhập. Vui lòng đăng nhập lại!');
				} else if (error.status === 403) {
					// Xử lý khi bị chặn bởi permission_callback
					$body.text(`Từ chối truy cập [${error.code}]: Bạn không có quyền.`);
				} else if (error.status === 404) {
					$body.text('Tham số không tồn tại hoặc đã bị xóa!');
				} else if (!error.status) {
					// Lỗi không có trạng thái HTTP thường là lỗi rớt mạng (Network Error) hoặc chặn CORS
					$body.text('Không thể kết nối tới máy chủ. Vui lòng kiểm tra đường truyền.');
					console.log(error);
				}
JS;
	}


	public function rest_api_init() {
		$this->route( 'edit-form', WP_REST_Server::READABLE, [ $this, 'get_edit_form' ], [
			$this->ctx('param') => $this->arg_id(),
			$this->slug => $this->arg_id(),
		] );

		$this->route( 'get-info', WP_REST_Server::READABLE, [ $this, 'get_info' ], [
			$this->ctx('param') => $this->arg_id(),
			$this->slug => $this->arg_id(),
		] );

		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_item' ] );

		$this->route( 'check-uploaded-chunks', WP_REST_Server::READABLE, [ $this, 'check_uploaded_chunks' ] );

		$this->route( 'chunk-upload', WP_REST_Server::CREATABLE, [ $this, 'chunk_upload' ] );

		$this->route( 'toggle-show', WP_REST_Server::CREATABLE, [ $this, 'item_toggle_show' ], [
			$this->ctx('param') => $this->arg_id(),
			$this->slug => $this->arg_id(),
		] );

		$this->route( 'toggle', WP_REST_Server::CREATABLE, [ $this, 'item_toggle' ], [
			$this->ctx('param') => $this->arg_id(),
			$this->slug => $this->arg_id(),
		] );

		$this->route( 'data', WP_REST_Server::READABLE, [ $this, 'fetch_item_data' ], [ 'id' => $this->arg_id() ] );

		$this->route( 'attachment-delete', WP_REST_Server::DELETABLE, [ $this, 'attachment_delete' ], [ 'attachment' => $this->arg_id() ] );

		$this->route( 'sort', WP_REST_Server::CREATABLE, [ $this, 'sort' ], [ 'ids' => $this->arg_ids() ] );

		$this->route( 'arrange-item', 'POST', [ $this, 'arrange_item' ], [
			'id' => $this->arg_id(),
			'ids' => $this->arg_ids(),
			'direction' => $this->arg_direction(),
		] );
	}

	
	public function attachment_delete(\WP_REST_Request $request) {
		$option = $request->has_param('option')?sanitize_key($request->get_param('option')):'';
		$ctx_id = $request->has_param($this->ctx('param'))?absint($request->get_param($this->ctx('param'))):0;
		$item = $request->has_param($this->slug)?absint($request->get_param($this->slug)):0;
		$attachment_id = $request->has_param('attachment')?absint($request->get_param('attachment')):0;

		if (!in_array($option, ['file_id', 'images'])) {
			return $this->error( 'rest_option_incorrect', 'Tùy chọn không hợp lệ.', 404 );
		}

		$ctx_term = get_term_by( 'term_id', $ctx_id, $this->ctx('taxonomy') );
		$item_post = get_post($item);

		if ($ctx_term === false) {
			return $this->error( 'rest_'.$this->ctx('param').'_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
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

		if ($option=='file_id') {
			$item_data[$option] = '';	
		} elseif ($option=='images') {
			$images = $item_data['images'];
			$key = array_search($attachment_id, $images);
			if ($key !== false) {
				unset($images[$key]);
			}
			$item_data[$option] = array_values($images);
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
		$zalo_keys = $this->zalo_keys();

		ob_start();
		echo '<table class="'.$this->slug.'-data table table-striped table-hover table-bordered">';
		foreach ($ctx_terms as $ctx_item) {
			$item_data = $this->get_item_data($id, $ctx_item->term_id);

			$zalo_groups_empty = true;
			foreach ($zalo_keys as $zalo_key) {
				if (!empty($item_data[$zalo_key])) {
					$zalo_groups_empty = false;
				}
			}

			if(
				empty($item_data['zalo']) && 
				$zalo_groups_empty && 
				empty($item_data['url0']) && 
				empty($item_data['url1']) && 
				empty($item_data['url2']) &&
				empty($item_data['url3']) &&
				empty($item_data['url4']) &&
				empty($item_data['url5']) &&
				empty($item_data['url6']) &&
				empty($item_data['url7']) &&
				empty($item_data['url8']) &&
				empty($item_data['url9']) &&
				empty($item_data['url10']) &&
				!($item_data['file_id']>0) &&
				empty($item_data['images'])
			) {
				continue;
			}

			$has_data = true;
			?>
			<tr class="table-dark">
				<td colspan="2">
					<h6 class="text-uppercase fw-bold p-0 m-0"><?=esc_html($ctx_item->name)?></h6>
				</td>
			</tr>
			<tr>
				<td width="150">Link nhóm zalo:</td>
				<td><a href="<?=esc_url($item_data['zalo'])?>" target="_blank"><?=esc_url($item_data['zalo'])?></a></td>
			</tr>
			<?php foreach ($zalo_keys as $zalo_key) { ?>
			<tr>
				<td>Link nhóm zalo <?=substr($zalo_key, 4)?>:</td>
				<td><a href="<?=esc_url($item_data[$zalo_key])?>" target="_blank"><?=esc_url($item_data[$zalo_key])?></a></td>
			</tr>
			<?php } ?>
			<tr>
				<td>Link media:</td>
				<td><a href="<?=esc_url($item_data['url0'])?>" target="_blank"><?=esc_url($item_data['url0'])?></a></td>
			</tr>
			<tr>
				<td>Link 1:</td>
				<td><a href="<?=esc_url($item_data['url1'])?>" target="_blank"><?=esc_url($item_data['url1'])?></a></td>
			</tr>
			<tr>
				<td>Link 2:</td>
				<td><a href="<?=esc_url($item_data['url2'])?>" target="_blank"><?=esc_url($item_data['url2'])?></a></td>
			</tr>
			<tr>
				<td>Link 3:</td>
				<td><a href="<?=esc_url($item_data['url3'])?>" target="_blank"><?=esc_url($item_data['url3'])?></a></td>
			</tr>
			<tr>
				<td>Link 4:</td>
				<td><a href="<?=esc_url($item_data['url4'])?>" target="_blank"><?=esc_url($item_data['url4'])?></a></td>
			</tr>
			<tr>
				<td>Link 5:</td>
				<td><a href="<?=esc_url($item_data['url5'])?>" target="_blank"><?=esc_url($item_data['url5'])?></a></td>
			</tr>
			<tr>
				<td>Link 6:</td>
				<td><a href="<?=esc_url($item_data['url6'])?>" target="_blank"><?=esc_url($item_data['url6'])?></a></td>
			</tr>
			<tr>
				<td>Link 7:</td>
				<td><a href="<?=esc_url($item_data['url7'])?>" target="_blank"><?=esc_url($item_data['url7'])?></a></td>
			</tr>
			<tr>
				<td>Link 8:</td>
				<td><a href="<?=esc_url($item_data['url8'])?>" target="_blank"><?=esc_url($item_data['url8'])?></a></td>
			</tr>
			<tr>
				<td>Link 9:</td>
				<td><a href="<?=esc_url($item_data['url9'])?>" target="_blank"><?=esc_url($item_data['url9'])?></a></td>
			</tr>
			<tr>
				<td>Link 10:</td>
				<td><a href="<?=esc_url($item_data['url10'])?>" target="_blank"><?=esc_url($item_data['url10'])?></a></td>
			</tr>
			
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
		return $this->rest_toggle_term_list( $request, $this->slug.'_show', [ 'param' => $this->ctx('param'), 'taxonomy' => $this->ctx('taxonomy'), 'error' => 'rest_'.$this->ctx('param').'_not_found', 'message' => 'Dự án không tồn tại hoặc đã bị xóa trước đó.' ] );
	}

	public function chunk_upload( \WP_REST_Request $request ) {
		$response_data = [
			'completed' => false,
			'file_id' => 0,
			'url' => '',
			'filename' => '',
			'msg' => ''
		];

		$ctx_id = $request->has_param($this->ctx('param'))?absint($request->get_param($this->ctx('param'))):0;
		$item = $request->has_param($this->slug)?absint($request->get_param($this->slug)):0;

		$ctx_term = get_term_by( 'term_id', $ctx_id, $this->ctx('taxonomy') );
		$item_post = get_post($item);

		if ($ctx_term === false) {
			return $this->error( 'rest_'.$this->ctx('param').'_not_found', 'Dự án không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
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
				$response_data['completed'] = true;
				$response_data['file_id'] = $attach_id;
				$response_data['url'] = $file_url;
				$response_data['filename'] = $fileName;
			} else {
				$response_data['msg'] = $attach_id->get_error_message();
			}
		}

		return $this->ok( $response_data );
	}

	public function update_item( \WP_REST_Request $request ) {
		
		$ctx_id = $request->get_param($this->ctx('param'));
		$item = $request->get_param($this->slug);

		$ctx_term = get_term_by( 'term_id', $ctx_id, $this->ctx('taxonomy') );
		$item_post = get_post($item);

		if ($ctx_term === false) {
			return $this->error( 'rest_'.$this->ctx('param').'_not_found', 'Dự án không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$item_content = $request->has_param($this->slug.'_content')?wp_kses_post($request->get_param($this->slug.'_content')):'';
		$item_note = $request->has_param($this->slug.'_note')?sanitize_text_field($request->get_param($this->slug.'_note')):'';
		$item_zalo = $request->has_param($this->slug.'_zalo')?sanitize_text_field($request->get_param($this->slug.'_zalo')):'';
		$item_zalo_groups = [];
		foreach ($this->zalo_keys() as $zalo_key) {
			$item_zalo_groups[$zalo_key] = $request->has_param($this->slug.'_'.$zalo_key)?sanitize_text_field($request->get_param($this->slug.'_'.$zalo_key)):'';
		}
		$item_url0 = $request->has_param($this->slug.'_url0')?sanitize_url($request->get_param($this->slug.'_url0')):'';
		$item_url1 = $request->has_param($this->slug.'_url1')?sanitize_url($request->get_param($this->slug.'_url1')):'';
		$item_url2 = $request->has_param($this->slug.'_url2')?sanitize_url($request->get_param($this->slug.'_url2')):'';
		$item_url3 = $request->has_param($this->slug.'_url3')?sanitize_url($request->get_param($this->slug.'_url3')):'';
		$item_url4 = $request->has_param($this->slug.'_url4')?sanitize_url($request->get_param($this->slug.'_url4')):'';
		$item_url5 = $request->has_param($this->slug.'_url5')?sanitize_url($request->get_param($this->slug.'_url5')):'';
		$item_url6 = $request->has_param($this->slug.'_url6')?sanitize_url($request->get_param($this->slug.'_url6')):'';
		$item_url7 = $request->has_param($this->slug.'_url7')?sanitize_url($request->get_param($this->slug.'_url7')):'';
		$item_url8 = $request->has_param($this->slug.'_url8')?sanitize_url($request->get_param($this->slug.'_url8')):'';
		$item_url9 = $request->has_param($this->slug.'_url9')?sanitize_url($request->get_param($this->slug.'_url9')):'';
		$item_url10 = $request->has_param($this->slug.'_url10')?sanitize_url($request->get_param($this->slug.'_url10')):'';
		
		$item_file_id = $request->has_param($this->slug.'_file_id')?absint($request->get_param($this->slug.'_file_id')):0;
		
		$item_proc1_label = $request->has_param($this->slug.'_proc1_label')?sanitize_text_field($request->get_param($this->slug.'_proc1_label')):'';
		$item_proc1 = $request->has_param($this->slug.'_proc1')?sanitize_text_field($request->get_param($this->slug.'_proc1')):'';
		$item_proc2_label = $request->has_param($this->slug.'_proc2_label')?sanitize_text_field($request->get_param($this->slug.'_proc2_label')):'';
		$item_proc2 = $request->has_param($this->slug.'_proc2')?sanitize_text_field($request->get_param($this->slug.'_proc2')):'';
		$item_proc3_label = $request->has_param($this->slug.'_proc3_label')?sanitize_text_field($request->get_param($this->slug.'_proc3_label')):'';
		$item_proc3 = $request->has_param($this->slug.'_proc3')?sanitize_text_field($request->get_param($this->slug.'_proc3')):'';
		$item_proc4_label = $request->has_param($this->slug.'_proc4_label')?sanitize_text_field($request->get_param($this->slug.'_proc4_label')):'';
		$item_proc4 = $request->has_param($this->slug.'_proc4')?sanitize_text_field($request->get_param($this->slug.'_proc4')):'';
		$item_images = $request->has_param($this->slug.'_images')?$request->get_param($this->slug.'_images'):'';

		$data = $this->get_data($ctx_id);
		$item_data = $this->item_data_from_data($item, $data);

		$new_item_data = [
			'content' => $item_content,
			'proc1_label' => $item_proc1_label,
			'proc1' => $item_proc1,
			'proc2_label' => $item_proc2_label,
			'proc2' => $item_proc2,
			'proc3_label' => $item_proc3_label,
			'proc3' => $item_proc3,
			'proc4_label' => $item_proc4_label,
			'proc4' => $item_proc4,
			'note' => $item_note,
			'zalo' => $item_zalo,
		] + $item_zalo_groups + [
			'url0' => $item_url0,
			'url1' => $item_url1,
			'url2' => $item_url2,
			'url3' => $item_url3,
			'url4' => $item_url4,
			'url5' => $item_url5,
			'url6' => $item_url6,
			'url7' => $item_url7,
			'url8' => $item_url8,
			'url9' => $item_url9,
			'url10' => $item_url10,
			'images' => $item_images,
			'file_id' => ($item_file_id!=0)?$item_file_id:'',
		];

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

	public function get_info(\WP_REST_Request $request) {
		$ctx_id = $request->get_param($this->ctx('param'));
		$item = $request->get_param($this->slug);

		$ctx_term = get_term_by( 'term_id', $ctx_id, $this->ctx('taxonomy') );
		$item_post = get_post($item);

		if ($ctx_term === false) {
			return $this->error( 'rest_'.$this->ctx('param').'_not_found', 'Dự án không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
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
		
		$response['proc1'] = (isset($item_data['proc1']) && $item_data['proc1']!='')?'<div class="bg-danger" title="'.esc_attr($item_data['proc1_label']).'">'.esc_html(date('d/m', strtotime($item_data['proc1']))).'</div>':'';
		$response['proc2'] = (isset($item_data['proc2']) && $item_data['proc2']!='')?'<div class="bg-danger" title="'.esc_attr($item_data['proc2_label']).'">'.esc_html(date('d/m', strtotime($item_data['proc2']))).'</div>':'';
		$response['proc3'] = (isset($item_data['proc3']) && $item_data['proc3']!='')?'<div class="bg-danger" title="'.esc_attr($item_data['proc3_label']).'">'.esc_html(date('d/m', strtotime($item_data['proc3']))).'</div>':'';
		$response['proc4'] = (isset($item_data['proc4']) && $item_data['proc4']!='')?'<div class="bg-danger" title="'.esc_attr($item_data['proc4_label']).'">'.esc_html(date('d/m', strtotime($item_data['proc4']))).'</div>':'';
		
		if($item_data['url0']) {
			ob_start();
			$url_parse = parse_url($item_data['url0']);
			if(isset($url_parse['path'])) {
				$folder_cat_slug = str_replace('/folder/', '', $url_parse['path']);
				?>
				<a class="media_url media_url_specific btn btn-sm btn-secondary btn-shadow fw-bold" href="<?=esc_url($item_data['url0'])?>" data-slug="<?=esc_attr($folder_cat_slug)?>" target="_blank">Media</a>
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
		if($default_data['note']) {
			$phone_number_2 = sanitize_phone_number($default_data['note']);
			?>
			<div class="<?=$this->slug?>-note mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-yellow fw-bold"><?php echo esc_html($default_data['note']); ?></span>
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

		if($item_data['note']) {
			$phone_number_2 = sanitize_phone_number($item_data['note']);
			?>
			<div class="<?=$this->slug?>-note mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($item_data['note']); ?></span>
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

		$zalo_groups = [];
		foreach ($this->zalo_keys() as $zalo_key) {
			if ($item_data[$zalo_key]!='') {
				$zalo_groups[$zalo_key] = $item_data[$zalo_key];
			}
		}

		if($zalo_groups) {
		?>
		<div class="d-flex flex-wrap justify-content-center <?=$this->slug?>-zalos mb-2">
			<?php
			foreach ($zalo_groups as $zalo_key => $zalo_url) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($zalo_url)?>" target="_blank">Zalo <?=substr($zalo_key, 4)?></a>
				<?php
			}
			?>
		</div>
		<?php
		}

		if($default_data['url1']!='' || $default_data['url2']!='' || $default_data['url3']!='' || $default_data['url4']!='' || $default_data['url5']!='' || $default_data['url6']!='' || $default_data['url7']!='' || $default_data['url8']!='' || $default_data['url9']!='' || $default_data['url10']!='') {
		?>
		<div class="d-flex flex-wrap justify-content-center <?=$this->slug?>-urls mb-2">
			<?php
			if($default_data['url1']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url1'])?>" target="_blank">Link 1</a>
				<?php
			}

			if($default_data['url2']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url2'])?>" target="_blank">Link 2</a>
				<?php
			}

			if($default_data['url3']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url3'])?>" target="_blank">Link 3</a>
				<?php
			}

			if($default_data['url4']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url4'])?>" target="_blank">Link 4</a>
				<?php
			}

			if($default_data['url5']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url5'])?>" target="_blank">Link 5</a>
				<?php
			}

			if($default_data['url6']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url6'])?>" target="_blank">Link 6</a>
				<?php
			}

			if($default_data['url7']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url7'])?>" target="_blank">Link 7</a>
				<?php
			}

			if($default_data['url8']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url8'])?>" target="_blank">Link 8</a>
				<?php
			}

			if($default_data['url9']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url9'])?>" target="_blank">Link 9</a>
				<?php
			}

			if($default_data['url10']) {
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($default_data['url10'])?>" target="_blank">Link 10</a>
				<?php
			}
			?>
		</div>
		<?php
		}
		
		if($item_data['url1']!='' || $item_data['url2']!='' || $item_data['url3']!='' || $item_data['url4']!='' || $item_data['url5']!='' || $item_data['url6']!='' || $item_data['url7']!='' || $item_data['url8']!='' || $item_data['url9']!='' || $item_data['url10']!='') {
		?>
		<div class="d-flex flex-wrap justify-content-center <?=$this->slug?>-urls mb-2">
			<?php
			if($item_data['url1']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($item_data['url1'])?>" target="_blank">Link 1</a>
				<?php
			}

			if($item_data['url2']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($item_data['url2'])?>" target="_blank">Link 2</a>
				<?php
			}

			if($item_data['url3']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($item_data['url3'])?>" target="_blank">Link 3</a>
				<?php
			}

			if($item_data['url4']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($item_data['url4'])?>" target="_blank">Link 4</a>
				<?php
			}

			if($item_data['url5']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($item_data['url5'])?>" target="_blank">Link 5</a>
				<?php
			}

			if($item_data['url6']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($item_data['url6'])?>" target="_blank">Link 6</a>
				<?php
			}

			if($item_data['url7']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($item_data['url7'])?>" target="_blank">Link 7</a>
				<?php
			}

			if($item_data['url8']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($item_data['url8'])?>" target="_blank">Link 8</a>
				<?php
			}

			if($item_data['url9']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($item_data['url9'])?>" target="_blank">Link 9</a>
				<?php
			}

			if($item_data['url10']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($item_data['url10'])?>" target="_blank">Link 10</a>
				<?php
			}
			?>
		</div>
		<?php
		}	

		$response['info'] = ob_get_clean();

		return $this->ok( $response );
	}

	public function get_edit_form(\WP_REST_Request $request) {
		$ctx_id = $request->get_param($this->ctx('param'));
		$item = $request->get_param($this->slug);

		$ctx_term = get_term_by( 'term_id', $ctx_id, $this->ctx('taxonomy') );
		$item_post = get_post($item);

		if ($ctx_term === false) {
			return $this->error( 'rest_'.$this->ctx('param').'_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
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
								'editor_height' => '600',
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
						<div class="mb-3 sticky-top">
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($item_data['proc1_label']!='')?esc_html($item_data['proc1_label']):''; ?>" name="<?=$this->slug?>_proc1_label" id="<?=$this->slug?>_proc1_label" placeholder="Ghi chú ngày 1">
								<input class="form-control" type="date" value="<?php echo ($item_data['proc1']!='')?esc_html(date('Y-m-d', strtotime($item_data['proc1']))):''; ?>" name="<?=$this->slug?>_proc1" id="<?=$this->slug?>_proc1">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($item_data['proc2_label']!='')?esc_html($item_data['proc2_label']):''; ?>" name="<?=$this->slug?>_proc2_label" id="<?=$this->slug?>_proc2_label" placeholder="Ghi chú ngày 2">
								<input class="form-control" type="date" value="<?php echo ($item_data['proc2']!='')?esc_html(date('Y-m-d', strtotime($item_data['proc2']))):''; ?>" name="<?=$this->slug?>_proc2" id="<?=$this->slug?>_proc2">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($item_data['proc3_label']!='')?esc_html($item_data['proc3_label']):''; ?>" name="<?=$this->slug?>_proc3_label" id="<?=$this->slug?>_proc3_label" placeholder="Ghi chú ngày 3">
								<input class="form-control" type="date" value="<?php echo ($item_data['proc3']!='')?esc_html(date('Y-m-d', strtotime($item_data['proc3']))):''; ?>" name="<?=$this->slug?>_proc3" id="<?=$this->slug?>_proc3">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($item_data['proc4_label']!='')?esc_html($item_data['proc4_label']):''; ?>" name="<?=$this->slug?>_proc4_label" id="<?=$this->slug?>_proc4_label" placeholder="Ghi chú ngày 4">
								<input class="form-control" type="date" value="<?php echo ($item_data['proc4']!='')?esc_html(date('Y-m-d', strtotime($item_data['proc4']))):''; ?>" name="<?=$this->slug?>_proc4" id="<?=$this->slug?>_proc4">
							</div>
							<div class="mb-3">
								Ghi chú
								<input type="text" id="<?=$this->slug?>_note" name="<?=$this->slug?>_note" class="form-control" value="<?php echo esc_attr($item_data['note']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo
								<input type="text" id="<?=$this->slug?>_zalo" name="<?=$this->slug?>_zalo" class="form-control" value="<?php echo esc_attr($item_data['zalo']); ?>">
							</div>
							<?php foreach ($this->zalo_keys() as $zalo_key) { ?>
							<div class="mb-3">
								Link nhóm zalo <?=substr($zalo_key, 4)?>

								<input type="text" id="<?=$this->slug?>_<?=$zalo_key?>" name="<?=$this->slug?>_<?=$zalo_key?>" class="form-control" value="<?php echo esc_attr($item_data[$zalo_key]); ?>">
							</div>
							<?php } ?>
							<div class="mb-3">
								Link media
								<input type="text" id="<?=$this->slug?>_url0" name="<?=$this->slug?>_url0" class="form-control" value="<?php echo ($item_data['url0'])?esc_url($item_data['url0']):''; ?>">
							</div>
							<div class="mb-3">
								Link 1
								<input type="text" id="<?=$this->slug?>_url1" name="<?=$this->slug?>_url1" class="form-control" value="<?php echo ($item_data['url1'])?esc_url($item_data['url1']):''; ?>">
							</div>
							<div class="mb-3">
								Link 2
								<input type="text" id="<?=$this->slug?>_url2" name="<?=$this->slug?>_url2" class="form-control" value="<?php echo ($item_data['url2'])?esc_url($item_data['url2']):''; ?>">
							</div>
							<div class="mb-3">
								Link 3
								<input type="text" id="<?=$this->slug?>_url3" name="<?=$this->slug?>_url3" class="form-control" value="<?php echo ($item_data['url3'])?esc_url($item_data['url3']):''; ?>">
							</div>
							<div class="mb-3">
								Link 4
								<input type="text" id="<?=$this->slug?>_url4" name="<?=$this->slug?>_url4" class="form-control" value="<?php echo ($item_data['url4'])?esc_url($item_data['url4']):''; ?>">
							</div>
							<div class="mb-3">
								Link 5
								<input type="text" id="<?=$this->slug?>_url5" name="<?=$this->slug?>_url5" class="form-control" value="<?php echo ($item_data['url5'])?esc_url($item_data['url5']):''; ?>">
							</div>
							<div class="mb-3">
								Link 6
								<input type="text" id="<?=$this->slug?>_url6" name="<?=$this->slug?>_url6" class="form-control" value="<?php echo ($item_data['url6'])?esc_url($item_data['url6']):''; ?>">
							</div>
							<div class="mb-3">
								Link 7
								<input type="text" id="<?=$this->slug?>_url7" name="<?=$this->slug?>_url7" class="form-control" value="<?php echo ($item_data['url7'])?esc_url($item_data['url7']):''; ?>">
							</div>
							<div class="mb-3">
								Link 8
								<input type="text" id="<?=$this->slug?>_url8" name="<?=$this->slug?>_url8" class="form-control" value="<?php echo ($item_data['url8'])?esc_url($item_data['url8']):''; ?>">
							</div>
							<div class="mb-3">
								Link 9
								<input type="text" id="<?=$this->slug?>_url9" name="<?=$this->slug?>_url9" class="form-control" value="<?php echo ($item_data['url9'])?esc_url($item_data['url9']):''; ?>">
							</div>
							<div class="mb-3">
								Link 10
								<input type="text" id="<?=$this->slug?>_url10" name="<?=$this->slug?>_url10" class="form-control" value="<?php echo ($item_data['url10'])?esc_url($item_data['url10']):''; ?>">
							</div>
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
								<input type="file" id="<?=$this->slug?>_file" class="form-control">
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

		// 4. Trả về kết quả thành công chuẩn RESTful JSON
		return $this->ok( [
					'form' => $form
				] );		
	}

	public function get_default_data($item) {
		return [
			'content' => fw_get_db_post_option($item,$this->slug.'_content'),
			'content_voice' => fw_get_db_post_option($item,$this->slug.'_content_voice'),
			'url' => fw_get_db_post_option($item,$this->slug.'_url'),
			'zalo' => fw_get_db_post_option($item,$this->slug.'_zalo'),
			'note' => fw_get_db_post_option($item,$this->slug.'_note'),
			'pcpath' => fw_get_db_post_option($item,$this->slug.'_pcpath'),
			'url1' => fw_get_db_post_option($item,$this->slug.'_url1'),
			'url2' => fw_get_db_post_option($item,$this->slug.'_url2'),
			'url3' => fw_get_db_post_option($item,$this->slug.'_url3'),
			'url4' => fw_get_db_post_option($item,$this->slug.'_url4'),
			'url5' => fw_get_db_post_option($item,$this->slug.'_url5'),
			'url6' => fw_get_db_post_option($item,$this->slug.'_url6'),
			'url7' => fw_get_db_post_option($item,$this->slug.'_url7'),
			'url8' => fw_get_db_post_option($item,$this->slug.'_url8'),
			'url9' => fw_get_db_post_option($item,$this->slug.'_url9'),
			'url10' => fw_get_db_post_option($item,$this->slug.'_url10'),
		];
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
