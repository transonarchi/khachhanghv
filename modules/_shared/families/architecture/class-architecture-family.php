<?php
/**
 * Lớp dùng chung cho nhóm module: architecture (HSKT), interior (HSNT).
 * Trước đây mỗi module 1 bản chép (class + view + JS), chỉ khác slug và vài chi tiết; nay slug lấy từ $this->slug.
 * Mỗi module chỉ còn modules/<slug>/module.php: return new HV_Architecture_Family_Module( '<slug>', [...] ).
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 *
 * Tên theo slug: REST theme-api/v1/<slug>/..., tham số <slug>, term meta <slug>/<slug>_show/<slug>_removed của mục ngữ cảnh,
 * option Unyson <slug>_*, form <slug>_*, class/id HTML <slug>-*, modal #edit-<slug>, #<slug>-data, quyền edit_<slug>s.
 * JS/CSS: mẫu modules/_shared/js/architecture-family.js, modules/_shared/css/architecture-family.css
 * (__SLUG__ thay bằng slug, __CTXP__ thay bằng tên tham số ngữ cảnh, xem template_tokens()).
 *
 * Khác biệt giữa các module khai báo ở khóa 'family' trong module.php (family_arg()), mặc định ở FAMILY_DEFAULTS:
 *   context            mục ngữ cảnh (dự án) mà dữ liệu sửa nhanh được lưu vào term meta của nó:
 *                      global   tên biến toàn cục chứa term đang xem (architecture = current_aproject, interior = current_iproject)
 *                      param    tên tham số REST / data-* / input ẩn (aproject / iproject)
 *                      taxonomy taxonomy của mục ngữ cảnh (architecture_project / interior_project)
 *   route_args_strict  true = route 'update' khai báo args bắt buộc (<param>, <slug>) như các route khác (architecture).
 *                      false = không khai báo args (interior; lỗi L4 giữ nguyên hành vi, chưa chuẩn hóa).
 *   url_sanitizer      'url' = sanitize_url (architecture); 'text' = sanitize_text_field (interior, L4) cho url0..url10.
 *   content_formatter  'the_content' = wp_get_the_content() (architecture) | 'format' = wp_format_content() (interior)
 *                      cho popover "ÁP DỤNG" trong view (phần popover ở get_item_info luôn dùng wp_format_content).
 *   editor_height      chiều cao ô soạn thảo trong form sửa nhanh ('560' / '685').
 *   button_gap         'wrap' = khoảng cách nút Media nằm ở khối bao (d-flex mt-2, .<slug>-media me-1) (architecture);
 *                      'btn'  = nằm ở từng nút (me-1 mt-2) (interior).
 *   urls_margin        class khoảng cách của khối nút Link 1..10 ('mb-2' / 'mt-2').
 *   phone_class        '' = các khối điện thoại 3..5 in class <slug>-phone; chuỗi khác = in nguyên chuỗi đó
 *                      (interior in 'architecture-phone', rác chép từ architecture, không CSS/JS nào dùng, L6; giữ HTML y nguyên).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Architecture_Family_Module extends \HomeViet\Modules\View_Module
{
	/** Giá trị mặc định của khóa 'family' trong module.php (= cấu hình của architecture, trừ context). */
	const FAMILY_DEFAULTS = [
		'context'           => [
			'global'   => 'current_aproject',
			'param'    => 'aproject',
			'taxonomy' => 'architecture_project',
		],
		'route_args_strict' => true,
		'url_sanitizer'     => 'url',
		'content_formatter' => 'the_content',
		'editor_height'     => '560',
		'button_gap'        => 'wrap',
		'urls_margin'       => 'mb-2',
		'phone_class'       => '',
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
		'phone'=>'',
		'phone2'=>'',
		'phone3'=>'',
		'phone4'=>'',
		'phone5'=>'',
		'note'=>'',
		'zalo'=>'',
		'url0'=>'',
		'url1'=>'',
		'url2'=>'',
		'url3'=>'',
		'url4'=>'',
		'url5'=>'',
		'url6'=>'',
		'url7'=>'',
		'url8'=>'',
		'url9'=>'',
		'url10'=>'',
		'file1'=>'',
		'file2'=>'',
		'file3'=>'',
		'file4'=>'',
		'file5'=>'',
		'file6'=>'',
		'file7'=>'',
		'file8'=>'',
		'file9'=>'',
		'file10'=>'',
	];

	/** Giá trị cấu hình riêng của module (khóa 'family' trong module.php), có mặc định FAMILY_DEFAULTS. */
	protected function family_arg( $key ) {
		$family = array_merge( self::FAMILY_DEFAULTS, (array) $this->arg( 'family', [] ) );
		return $family[ $key ];
	}

	/** Cấu hình mục ngữ cảnh: 'global' | 'param' | 'taxonomy' (khóa 'context' trong 'family'). */
	public function ctx( $key ) {
		$context = array_merge( self::FAMILY_DEFAULTS['context'], (array) $this->family_arg( 'context' ) );
		return $context[ $key ];
	}

	/** View chung của nhóm (View_Module::render). */
	protected function view_file() {
		return __DIR__ . '/view.php';
	}

	/** Token thay trong mẫu JS/CSS ngoài __SLUG__: __CTXP__ = tên tham số ngữ cảnh (View_Module::shared_template). */
	protected function template_tokens() {
		return [ '__CTXP__' => $this->ctx( 'param' ) ];
	}

	/** Lọc link url0..url10 khi lưu: sanitize_url hoặc sanitize_text_field theo cấu hình 'url_sanitizer'. */
	protected function sanitize_link( $value ) {
		return ( 'url' === $this->family_arg( 'url_sanitizer' ) ) ? sanitize_url( $value ) : sanitize_text_field( $value );
	}

	/** HTML nội dung popover "ÁP DỤNG" trong view (khác nhau giữa các module, xem 'content_formatter'). */
	public function popover_content( $content ) {
		return ( 'the_content' === $this->family_arg( 'content_formatter' ) ) ? wp_get_the_content( $content ) : wp_format_content( $content );
	}

	/** Class khối điện thoại 3..5: '<slug>-phone', hoặc chuỗi cố định theo 'phone_class'. */
	public function phone_class() {
		$class = $this->family_arg( 'phone_class' );
		return $class ? $class : $this->slug . '-phone';
	}

	public function rest_api_init() {
		$this->route( 'get_edit_form', WP_REST_Server::CREATABLE, [ $this, 'get_edit_form' ], [
			$this->ctx('param') => $this->arg_id(),
			$this->slug => $this->arg_id(),
		] );
		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_item' ], $this->family_arg( 'route_args_strict' ) ? [
			$this->ctx('param') => $this->arg_id(),
			$this->slug => $this->arg_id(),
		] : [] );
		$this->route( 'info', WP_REST_Server::CREATABLE, [ $this, 'get_item_info' ], [
			$this->ctx('param') => $this->arg_id(),
			$this->slug => $this->arg_id(),
		] );
		$this->route( 'data', WP_REST_Server::READABLE, [ $this, 'fetch_item_data' ], [ 'id' => $this->arg_id() ] );
		$this->route( 'attachment-delete', WP_REST_Server::DELETABLE, [ $this, 'attachment_delete' ], [ 'attachment' => $this->arg_id() ] );	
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
		$project = $request->has_param($this->ctx('param'))?absint($request->get_param($this->ctx('param'))):0;
		$item = $request->has_param($this->slug)?absint($request->get_param($this->slug)):0;
		$attachment_id = $request->has_param('attachment')?absint($request->get_param('attachment')):0;

		if (!in_array($option, ['file1','file2','file3','file4','file5','file6','file7','file8','file9','file10'])) {
			return $this->error( 'rest_option_incorrect', 'Tùy chọn không hợp lệ.', 404 );
		}

		$project_term = get_term_by( 'term_id', $project, $this->ctx('taxonomy') );
		$item_post = get_post($item);

		if ($project_term === false) {
			return $this->error( 'rest_'.$this->ctx('param').'_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$attachment_id) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$data = $this->get_data($project);
		$item_data = $this->item_data_from_data($item, $data);

		// Chỉ xóa tệp đang thuộc đúng phần tử này, tránh xóa nhầm tệp bất kỳ trong Media
		if (!$this->attachment_in_item($attachment_id, $item_data, $option)) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không thuộc phần tử này hoặc đã bị xóa trước đó.', 404 );
		}

		$deleted = $this->maybe_delete_attachment($attachment_id);
		$item_data[$option] = '';
		$data[$item] = $item_data;
		$this->set_data($project, $data);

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

		$projects = get_terms([
			'taxonomy' => $this->ctx('taxonomy'),
			'hide_empty' => false,
		]);
		
		$has_data = false;

		ob_start();
		echo '<table class="'.$this->slug.'-data table table-striped table-hover table-bordered">';
		foreach ($projects as $project) {
			$item_data = $this->get_item_data($id, $project->term_id);

			// 'zalo'=>'',
			// 'url0'=>'',
			// 'url1'=>'',
			// 'url2'=>'',
			// 'url3'=>'',
			// 'url4'=>'',
			// 'url5'=>'',
			// 'url6'=>'',
			// 'url7'=>'',
			// 'url8'=>'',
			// 'url9'=>'',
			// 'url10'=>'',
			// 'file1'=>'',
			// 'file2'=>'',
			// 'file3'=>'',
			// 'file4'=>'',
			// 'file5'=>'',
			// 'file6'=>'',
			// 'file7'=>'',
			// 'file8'=>'',
			// 'file9'=>'',
			// 'file10'=>'',
			if(
				empty($item_data['zalo']) && 
				empty($item_data['url0']) && 
				empty($item_data['url2']) &&
				empty($item_data['url3']) &&
				empty($item_data['url4']) &&
				empty($item_data['url5']) &&
				empty($item_data['url6']) &&
				empty($item_data['url7']) &&
				empty($item_data['url8']) &&
				empty($item_data['url9']) &&
				empty($item_data['url10']) &&
				!($item_data['file1']>0) &&
				!($item_data['file2']>0) &&
				!($item_data['file3']>0) &&
				!($item_data['file4']>0) &&
				!($item_data['file5']>0) &&
				!($item_data['file6']>0) &&
				!($item_data['file7']>0) &&
				!($item_data['file8']>0) &&
				!($item_data['file9']>0) &&
				!($item_data['file10']>0)
			) {
				continue;
			}

			$has_data = true;
			?>
			<tr class="table-dark">
				<td colspan="2"><h6 class="text-uppercase fw-bold p-0 m-0"><?=esc_html($project->name)?></h6></td>
			</tr>
			<tr>
				<td width="150">Link nhóm zalo:</td>
				<td><a href="<?=esc_url($item_data['zalo'])?>" target="_blank"><?=esc_url($item_data['zalo'])?></a></td>
			</tr>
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
				<td>File 1:</td>
				<td>
				<?php
				if($item_data['file1']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file1']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file1']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-<?=$this->ctx('param')?>="<?=$project->term_id?>" data-option="file1" data-<?=$this->slug?>="<?=$id?>" data-attachment="<?=$item_data['file1']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->slug?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 2:</td>
				<td>
				<?php
				if($item_data['file2']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file2']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file2']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-<?=$this->ctx('param')?>="<?=$project->term_id?>" data-option="file2" data-<?=$this->slug?>="<?=$id?>" data-attachment="<?=$item_data['file2']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->slug?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 3:</td>
				<td>
				<?php
				if($item_data['file3']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file3']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file3']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-<?=$this->ctx('param')?>="<?=$project->term_id?>" data-option="file3" data-<?=$this->slug?>="<?=$id?>" data-attachment="<?=$item_data['file3']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->slug?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 4:</td>
				<td>
				<?php
				if($item_data['file4']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file4']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file4']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-<?=$this->ctx('param')?>="<?=$project->term_id?>" data-option="file4" data-<?=$this->slug?>="<?=$id?>" data-attachment="<?=$item_data['file4']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->slug?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 5:</td>
				<td>
				<?php
				if($item_data['file5']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file5']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file5']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-<?=$this->ctx('param')?>="<?=$project->term_id?>" data-option="file5" data-<?=$this->slug?>="<?=$id?>" data-attachment="<?=$item_data['file5']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->slug?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 6:</td>
				<td>
				<?php
				if($item_data['file6']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file6']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file6']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-<?=$this->ctx('param')?>="<?=$project->term_id?>" data-option="file6" data-<?=$this->slug?>="<?=$id?>" data-attachment="<?=$item_data['file6']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->slug?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 7:</td>
				<td>
				<?php
				if($item_data['file7']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file7']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file7']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-<?=$this->ctx('param')?>="<?=$project->term_id?>" data-option="file7" data-<?=$this->slug?>="<?=$id?>" data-attachment="<?=$item_data['file7']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->slug?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 8:</td>
				<td>
				<?php
				if($item_data['file8']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file8']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file8']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-<?=$this->ctx('param')?>="<?=$project->term_id?>" data-option="file8" data-<?=$this->slug?>="<?=$id?>" data-attachment="<?=$item_data['file8']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->slug?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 9:</td>
				<td>
				<?php
				if($item_data['file9']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file9']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file9']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-<?=$this->ctx('param')?>="<?=$project->term_id?>" data-option="file9" data-<?=$this->slug?>="<?=$id?>" data-attachment="<?=$item_data['file9']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->slug?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File 10:</td>
				<td>
				<?php
				if($item_data['file10']>0) {
					$attachment_url = wp_get_attachment_url($item_data['file10']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$item_data['file10']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-<?=$this->ctx('param')?>="<?=$project->term_id?>" data-option="file10" data-<?=$this->slug?>="<?=$id?>" data-attachment="<?=$item_data['file10']?>" data-basename="<?=esc_attr($basename)?>" class="<?=$this->slug?>-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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

		// 4. Trả về kết quả thành công chuẩn RESTful JSON
		return $this->ok( [
					'html' => $html
				] );
	}

	public function item_toggle(\WP_REST_Request $request) {
		$project = ($request->has_param($this->ctx('param')))?absint($request->get_param($this->ctx('param'))):0;
		$item = ($request->has_param($this->slug))?absint($request->get_param($this->slug)):0;

		$project_term = get_term_by( 'term_id', $project, $this->ctx('taxonomy') );
		$item_post = get_post($item);
		
		if ($project_term === false) {
			return $this->error( 'rest_'.$this->ctx('param').'_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$response = 0;
		
		$item_removed = get_term_meta($project, $this->slug.'_removed', true);
		if(empty($item_removed)) $item_removed = [];

		if(in_array($item, $item_removed)) {
			unset($item_removed[array_search($item, $item_removed)]);
			$response = -1;
		} else {
			$item_removed[] = $item;
			$response = 1;
		}

		update_term_meta($project, $this->slug.'_removed', $item_removed);

		return $this->ok( [
					'status' => $response
				] );
	}

	public function item_toggle_show(\WP_REST_Request $request) {
		$project = ($request->has_param($this->ctx('param')))?absint($request->get_param($this->ctx('param'))):0;
		$item = ($request->has_param($this->slug))?absint($request->get_param($this->slug)):0;

		$project_term = get_term_by( 'term_id', $project, $this->ctx('taxonomy') );
		$item_post = get_post($item);
		
		if ($project_term === false) {
			return $this->error( 'rest_'.$this->ctx('param').'_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$response = 0;

		
		$item_show = get_term_meta($project, $this->slug.'_show', true);
		if(empty($item_show)) $item_show = [];

		if(in_array($item, $item_show)) {
			unset($item_show[array_search($item, $item_show)]);
			$response = -1;
		} else {
			$item_show[] = $item;
			$response = 1;
		}

		update_term_meta($project, $this->slug.'_show', $item_show);
		
		return $this->ok( [
					'status' => $response
				] );
	}

	public function get_item_info( \WP_REST_Request $request ) {
		$project = ($request->has_param($this->ctx('param')))?absint($request->get_param($this->ctx('param'))):0;
		$item = ($request->has_param($this->slug))?absint($request->get_param($this->slug)):0;

		$project_term = get_term_by( 'term_id', $project, $this->ctx('taxonomy') );
		$item_post = get_post($item);
		
		if ($project_term === false) {
			return $this->error( 'rest_'.$this->ctx('param').'_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$response = [
			'content' => '',
			'info' => '',
			'zalo' => '',
			'url0' => '',
			'proc1' => '',
			'proc2' => '',
			'proc3' => '',
			'proc4' => '',
		];
		

		$default = $this->get_default_data($item);

		$default_files = [];

		if($default['file1']) $default_files['file1'] = $default['file1'];
		if($default['file2']) $default_files['file2'] = $default['file2'];
		if($default['file3']) $default_files['file3'] = $default['file3'];
		if($default['file4']) $default_files['file4'] = $default['file4'];
		if($default['file5']) $default_files['file5'] = $default['file5'];
		if($default['file6']) $default_files['file6'] = $default['file6'];
		if($default['file7']) $default_files['file7'] = $default['file7'];
		if($default['file8']) $default_files['file8'] = $default['file8'];
		if($default['file9']) $default_files['file9'] = $default['file9'];
		if($default['file10']) $default_files['file10'] = $default['file10'];

		$item_data = $this->get_item_data($item, $project);

		$response['zalo'] = ($item_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($item_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response['zalo'] .= ($default['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default['zalo']).'" target="_blank">Zalo</a>':'';
		
		$response['proc1'] = ($item_data['proc1']!='')?'<div class="bg-danger" title="'.esc_attr($item_data['proc1_label']).'">'.esc_html(date('d/m', strtotime($item_data['proc1']))).'</div>':'';
		$response['proc2'] = ($item_data['proc2']!='')?'<div class="bg-danger" title="'.esc_attr($item_data['proc2_label']).'">'.esc_html(date('d/m', strtotime($item_data['proc2']))).'</div>':'';
		$response['proc3'] = ($item_data['proc3']!='')?'<div class="bg-danger" title="'.esc_attr($item_data['proc3_label']).'">'.esc_html(date('d/m', strtotime($item_data['proc3']))).'</div>':'';
		$response['proc4'] = ($item_data['proc4']!='')?'<div class="bg-danger" title="'.esc_attr($item_data['proc4_label']).'">'.esc_html(date('d/m', strtotime($item_data['proc4']))).'</div>':'';

		$media_gap = ( 'btn' === $this->family_arg( 'button_gap' ) ) ? ' me-1 mt-2' : ''; // khoảng cách nút Media: ở nút (interior) hay ở khối bao (architecture)

		if($item_data['url0']) {
			ob_start();
			$url_parse = parse_url($item_data['url0']);
			if(isset($url_parse['path'])) {
				$folder_cat_slug = str_replace('/folder/', '', $url_parse['path']);
				?>
				<a class="media_url media_url_specific btn btn-sm btn-secondary btn-shadow fw-bold<?=$media_gap?>" href="<?=esc_url($item_data['url0'])?>" data-slug="<?=esc_attr($folder_cat_slug)?>" data-host="<?=esc_attr($url_parse['host'])?>" target="_blank">Media</a>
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

		ob_start();
		?>
		<div class="<?=$this->slug?>-title pt-3 mb-1">
			<div class="text-green fs-5" title="<?php echo esc_attr(get_the_title( $item )); ?>"><?php echo esc_html(get_the_title( $item )); ?></div>
		</div>
		<?php
		if($default['phone']) {
			$phone_number_2 = sanitize_phone_number($default['phone']);
			?>
			<div class="<?=$this->slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-yellow fw-bold"><?php echo esc_html($default['phone']); ?></span>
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

		if($item_data['phone']) {
			$phone_number_2 = sanitize_phone_number($item_data['phone']);
			?>
			<div class="<?=$this->slug?>-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($item_data['phone']); ?></span>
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

		if($item_data['phone2']) {
			$phone_number_2 = sanitize_phone_number($item_data['phone2']);
			?>
			<div class="<?=$this->phone_class()?> mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($item_data['phone2']); ?></span>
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

		if($item_data['phone3']) {
			$phone_number_2 = sanitize_phone_number($item_data['phone3']);
			?>
			<div class="<?=$this->phone_class()?> mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($item_data['phone3']); ?></span>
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

		if($item_data['phone4']) {
			$phone_number_2 = sanitize_phone_number($item_data['phone4']);
			?>
			<div class="<?=$this->phone_class()?> mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($item_data['phone4']); ?></span>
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

		if($item_data['phone5']) {
			$phone_number_2 = sanitize_phone_number($item_data['phone5']);
			?>
			<div class="<?=$this->phone_class()?> mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($item_data['phone5']); ?></span>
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

		if($default['note']) {
		?>
		<div class="<?=$this->slug?>-note mt-2">
			<div class="text-yellow fw-bold"><?php echo esc_html($default['note']); ?></div>
		</div>
		<?php
		}

		if($item_data['note']) {
		?>
		<div class="<?=$this->slug?>-note mt-2">
			<div class="text-red fw-bold"><?php echo esc_html($item_data['note']); ?></div>
		</div>
		<?php
		}

		if($item_data['url1']!='' || $item_data['url2']!='' || $item_data['url3']!='' || $item_data['url4']!='' || $item_data['url5']!='' || $item_data['url6']!='' || $item_data['url7']!='' || $item_data['url8']!='' || $item_data['url9']!='' || $item_data['url10']!='') {
		?>
		<div class="d-flex flex-wrap justify-content-center <?=$this->slug?>-urls <?=$this->family_arg('urls_margin')?>">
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
		
		if($default_files) {
		?>
		<div class="d-flex flex-wrap justify-content-center <?=$this->slug?>-files mt-2">
			<?php
			if(isset($default_files['file1'])) {
				$file_url = wp_get_attachment_url($default_files['file1']['attachment_id']);
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 1</a>
				<?php
			}
			if(isset($default_files['file2'])) {
				$file_url = wp_get_attachment_url($default_files['file2']['attachment_id']);
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 2</a>
				<?php
			}
			if(isset($default_files['file3'])) {
				$file_url = wp_get_attachment_url($default_files['file3']['attachment_id']);
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 3</a>
				<?php
			}
			if(isset($default_files['file4'])) {
				$file_url = wp_get_attachment_url($default_files['file4']['attachment_id']);
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 4</a>
				<?php
			}
			if(isset($default_files['file5'])) {
				$file_url = wp_get_attachment_url($default_files['file5']['attachment_id']);
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 5</a>
				<?php
			}
			if(isset($default_files['file6'])) {
				$file_url = wp_get_attachment_url($default_files['file6']['attachment_id']);
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 6</a>
				<?php
			}
			if(isset($default_files['file7'])) {
				$file_url = wp_get_attachment_url($default_files['file7']['attachment_id']);
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 7</a>
				<?php
			}
			if(isset($default_files['file8'])) {
				$file_url = wp_get_attachment_url($default_files['file8']['attachment_id']);
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 8</a>
				<?php
			}
			if(isset($default_files['file9'])) {
				$file_url = wp_get_attachment_url($default_files['file9']['attachment_id']);
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 9</a>
				<?php
			}
			if(isset($default_files['file10'])) {
				$file_url = wp_get_attachment_url($default_files['file10']['attachment_id']);
				?>
				<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 10</a>
				<?php
			}
			?>
		</div>
		<?php } ?>

		<?php

		if($item_data['file1'] || $item_data['file2'] || $item_data['file3'] || $item_data['file4'] || $item_data['file5'] || $item_data['file6'] || $item_data['file7'] || $item_data['file8'] || $item_data['file9'] || $item_data['file10']) { ?>
		<div class="d-flex flex-wrap justify-content-center <?=$this->slug?>-files mt-2">
			<?php
			if($item_data['file1']) {
				$file_url = wp_get_attachment_url($item_data['file1']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 1</a>
				<?php
			}
			if($item_data['file2']) {
				$file_url = wp_get_attachment_url($item_data['file2']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 2</a>
				<?php
			}
			if($item_data['file3']) {
				$file_url = wp_get_attachment_url($item_data['file3']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 3</a>
				<?php
			}
			if($item_data['file4']) {
				$file_url = wp_get_attachment_url($item_data['file4']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 4</a>
				<?php
			}
			if($item_data['file5']) {
				$file_url = wp_get_attachment_url($item_data['file5']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 5</a>
				<?php
			}
			if($item_data['file6']) {
				$file_url = wp_get_attachment_url($item_data['file6']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 6</a>
				<?php
			}
			if($item_data['file7']) {
				$file_url = wp_get_attachment_url($item_data['file7']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 7</a>
				<?php
			}
			if($item_data['file8']) {
				$file_url = wp_get_attachment_url($item_data['file8']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 8</a>
				<?php
			}
			if($item_data['file9']) {
				$file_url = wp_get_attachment_url($item_data['file9']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 9</a>
				<?php
			}
			if($item_data['file10']) {
				$file_url = wp_get_attachment_url($item_data['file10']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 10</a>
				<?php
			}
			?>
		</div>
		<?php }

		$response['info'] = ob_get_clean();

		return $this->ok( $response );
	}

	public function update_item( \WP_REST_Request $request ) {
		$project = ($request->has_param($this->ctx('param')))?absint($request->get_param($this->ctx('param'))):0;
		$item = ($request->has_param($this->slug))?absint($request->get_param($this->slug)):0;

		$project_term = get_term_by( 'term_id', $project, $this->ctx('taxonomy') );
		$item_post = get_post($item);
		
		if ($project_term === false) {
			return $this->error( 'rest_'.$this->ctx('param').'_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}
		
		$item_content = $request->has_param($this->slug.'_content')?wp_kses_post($request->get_param($this->slug.'_content')):'';

		$item_proc1_label = $request->has_param($this->slug.'_proc1_label')?$request->get_param($this->slug.'_proc1_label'):'';
		$item_proc1 = $request->has_param($this->slug.'_proc1')?$request->get_param($this->slug.'_proc1'):'';
		$item_proc2_label = $request->has_param($this->slug.'_proc2_label')?$request->get_param($this->slug.'_proc2_label'):'';
		$item_proc2 = $request->has_param($this->slug.'_proc2')?$request->get_param($this->slug.'_proc2'):'';
		$item_proc3_label = $request->has_param($this->slug.'_proc3_label')?$request->get_param($this->slug.'_proc3_label'):'';
		$item_proc3 = $request->has_param($this->slug.'_proc3')?$request->get_param($this->slug.'_proc3'):'';
		$item_proc4_label = $request->has_param($this->slug.'_proc4_label')?$request->get_param($this->slug.'_proc4_label'):'';
		$item_proc4 = $request->has_param($this->slug.'_proc4')?$request->get_param($this->slug.'_proc4'):'';

		$item_phone = $request->has_param($this->slug.'_phone')?sanitize_text_field($request->get_param($this->slug.'_phone')):'';
		$item_phone2 = $request->has_param($this->slug.'_phone2')?sanitize_text_field($request->get_param($this->slug.'_phone2')):'';
		$item_phone3 = $request->has_param($this->slug.'_phone3')?sanitize_text_field($request->get_param($this->slug.'_phone3')):'';
		$item_phone4 = $request->has_param($this->slug.'_phone4')?sanitize_text_field($request->get_param($this->slug.'_phone4')):'';
		$item_phone5 = $request->has_param($this->slug.'_phone5')?sanitize_text_field($request->get_param($this->slug.'_phone5')):'';

		$item_note = $request->has_param($this->slug.'_note')?sanitize_text_field($request->get_param($this->slug.'_note')):'';
		$item_zalo = $request->has_param($this->slug.'_zalo')?sanitize_text_field($request->get_param($this->slug.'_zalo')):'';
		
		$item_url0 = $request->has_param($this->slug.'_url0')?$this->sanitize_link($request->get_param($this->slug.'_url0')):'';
		$item_url1 = $request->has_param($this->slug.'_url1')?$this->sanitize_link($request->get_param($this->slug.'_url1')):'';
		$item_url2 = $request->has_param($this->slug.'_url2')?$this->sanitize_link($request->get_param($this->slug.'_url2')):'';
		$item_url3 = $request->has_param($this->slug.'_url3')?$this->sanitize_link($request->get_param($this->slug.'_url3')):'';
		$item_url4 = $request->has_param($this->slug.'_url4')?$this->sanitize_link($request->get_param($this->slug.'_url4')):'';
		$item_url5 = $request->has_param($this->slug.'_url5')?$this->sanitize_link($request->get_param($this->slug.'_url5')):'';
		$item_url6 = $request->has_param($this->slug.'_url6')?$this->sanitize_link($request->get_param($this->slug.'_url6')):'';
		$item_url7 = $request->has_param($this->slug.'_url7')?$this->sanitize_link($request->get_param($this->slug.'_url7')):'';
		$item_url8 = $request->has_param($this->slug.'_url8')?$this->sanitize_link($request->get_param($this->slug.'_url8')):'';
		$item_url9 = $request->has_param($this->slug.'_url9')?$this->sanitize_link($request->get_param($this->slug.'_url9')):'';
		$item_url10 = $request->has_param($this->slug.'_url10')?$this->sanitize_link($request->get_param($this->slug.'_url10')):'';
		
		$item_file1 = $request->has_param($this->slug.'_file1')?absint($request->get_param($this->slug.'_file1')):'';
		$item_file2 = $request->has_param($this->slug.'_file2')?absint($request->get_param($this->slug.'_file2')):'';
		$item_file3 = $request->has_param($this->slug.'_file3')?absint($request->get_param($this->slug.'_file3')):'';
		$item_file4 = $request->has_param($this->slug.'_file4')?absint($request->get_param($this->slug.'_file4')):'';
		$item_file5 = $request->has_param($this->slug.'_file5')?absint($request->get_param($this->slug.'_file5')):'';
		$item_file6 = $request->has_param($this->slug.'_file6')?absint($request->get_param($this->slug.'_file6')):'';
		$item_file7 = $request->has_param($this->slug.'_file7')?absint($request->get_param($this->slug.'_file7')):'';
		$item_file8 = $request->has_param($this->slug.'_file8')?absint($request->get_param($this->slug.'_file8')):'';
		$item_file9 = $request->has_param($this->slug.'_file9')?absint($request->get_param($this->slug.'_file9')):'';
		$item_file10 = $request->has_param($this->slug.'_file10')?absint($request->get_param($this->slug.'_file10')):'';

		$data = $this->get_data($project);
		
		$item_data = $this->item_data_from_data($item, $data);

		$new_data = [
			'content' => $item_content,
			'proc1_label' => $item_proc1_label,
			'proc1' => $item_proc1,
			'proc2_label' => $item_proc2_label,
			'proc2' => $item_proc2,
			'proc3_label' => $item_proc3_label,
			'proc3' => $item_proc3,
			'proc4_label' => $item_proc4_label,
			'proc4' => $item_proc4,
			'phone' => $item_phone,
			'phone2' => $item_phone2,
			'phone3' => $item_phone3,
			'phone4' => $item_phone4,
			'phone5' => $item_phone5,
			'note' => $item_note,
			'zalo' => $item_zalo,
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
			'file1' => $item_file1,
			'file2' => $item_file2,
			'file3' => $item_file3,
			'file4' => $item_file4,
			'file5' => $item_file5,
			'file6' => $item_file6,
			'file7' => $item_file7,
			'file8' => $item_file8,
			'file9' => $item_file9,
			'file10' => $item_file10,
		];

		// B1: tệp chỉ nhận ID đang lưu / ID hợp lệ của chính người dùng, không nhận ID tùy ý từ request
		$new_data = $this->guard_item_attachments($new_data, $item_data, [], ['file1', 'file2', 'file3', 'file4', 'file5', 'file6', 'file7', 'file8', 'file9', 'file10']);

		$data[$item] = $new_data;

		$this->set_data( $project, $data );

		return $this->ok( [
					'msg' => '<p class="text-success">Đã lưu</p>'
				] );
	}
	
	public function get_edit_form( \WP_REST_Request $request ) {
		$project = ($request->has_param($this->ctx('param')))?absint($request->get_param($this->ctx('param'))):0;
		$item = ($request->has_param($this->slug))?absint($request->get_param($this->slug)):0;

		$project_term = get_term_by( 'term_id', $project, $this->ctx('taxonomy') );
		$item_post = get_post($item);
		
		if ($project_term === false) {
			return $this->error( 'rest_'.$this->ctx('param').'_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$item_post || $item_post->post_type !== $this->post_type()) {
			return $this->error( 'rest_'.$this->slug.'_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}
			
		$item_data = $this->get_item_data($item, $project);
		
		ob_start();
		?>
		<form id="frm-edit-<?=$this->slug?>" method="POST" action="" >
			<input type="hidden" id="<?=$this->ctx('param')?>" name="<?=$this->ctx('param')?>" value="<?=$project?>">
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
								'editor_height' => $this->family_arg( 'editor_height' ),
								'tinymce'       => [
									'toolbar1' => 'bold,italic,underline,alignleft,aligncenter,alignright,alignjustify,link,unlink,bullist,numlist,fullscreen',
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
								Tên - Số điện thoại 1
								<input type="text" id="<?=$this->slug?>_phone" name="<?=$this->slug?>_phone" class="form-control" value="<?php echo esc_attr($item_data['phone']); ?>">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 2
								<input type="text" id="<?=$this->slug?>_phone2" name="<?=$this->slug?>_phone2" class="form-control" value="<?php echo esc_attr($item_data['phone2']); ?>">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 3
								<input type="text" id="<?=$this->slug?>_phone3" name="<?=$this->slug?>_phone3" class="form-control" value="<?php echo esc_attr($item_data['phone3']); ?>">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 4
								<input type="text" id="<?=$this->slug?>_phone4" name="<?=$this->slug?>_phone4" class="form-control" value="<?php echo esc_attr($item_data['phone4']); ?>">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 5
								<input type="text" id="<?=$this->slug?>_phone5" name="<?=$this->slug?>_phone5" class="form-control" value="<?php echo esc_attr($item_data['phone5']); ?>">
							</div>
							<div class="mb-3">
								Người kết nối
								<input type="text" id="<?=$this->slug?>_note" name="<?=$this->slug?>_note" class="form-control" value="<?php echo esc_attr($item_data['note']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo
								<input type="text" id="<?=$this->slug?>_zalo" name="<?=$this->slug?>_zalo" class="form-control" value="<?php echo esc_attr($item_data['zalo']); ?>">
							</div>
							
							<div class="mb-3">
								Link media
								<input type="text" id="<?=$this->slug?>_url0" name="<?=$this->slug?>_url0" class="form-control" value="<?php echo esc_attr($item_data['url0']); ?>">
							</div>
							<div class="mb-3">
								Link 1
								<input type="text" id="<?=$this->slug?>_url1" name="<?=$this->slug?>_url1" class="form-control" value="<?php echo esc_attr($item_data['url1']); ?>">
							</div>
							<div class="mb-3">
								Link 2
								<input type="text" id="<?=$this->slug?>_url2" name="<?=$this->slug?>_url2" class="form-control" value="<?php echo esc_attr($item_data['url2']); ?>">
							</div>
							<div class="mb-3">
								Link 3
								<input type="text" id="<?=$this->slug?>_url3" name="<?=$this->slug?>_url3" class="form-control" value="<?php echo esc_attr($item_data['url3']); ?>">
							</div>
							<div class="mb-3">
								Link 4
								<input type="text" id="<?=$this->slug?>_url4" name="<?=$this->slug?>_url4" class="form-control" value="<?php echo esc_attr($item_data['url4']); ?>">
							</div>
							<div class="mb-3">
								Link 5
								<input type="text" id="<?=$this->slug?>_url5" name="<?=$this->slug?>_url5" class="form-control" value="<?php echo esc_attr($item_data['url5']); ?>">
							</div>
							<div class="mb-3">
								Link 6
								<input type="text" id="<?=$this->slug?>_url6" name="<?=$this->slug?>_url6" class="form-control" value="<?php echo esc_attr($item_data['url6']); ?>">
							</div>
							<div class="mb-3">
								Link 7
								<input type="text" id="<?=$this->slug?>_url7" name="<?=$this->slug?>_url7" class="form-control" value="<?php echo esc_attr($item_data['url7']); ?>">
							</div>
							<div class="mb-3">
								Link 8
								<input type="text" id="<?=$this->slug?>_url8" name="<?=$this->slug?>_url8" class="form-control" value="<?php echo esc_attr($item_data['url8']); ?>">
							</div>
							<div class="mb-3">
								Link 9
								<input type="text" id="<?=$this->slug?>_url9" name="<?=$this->slug?>_url9" class="form-control" value="<?php echo esc_attr($item_data['url9']); ?>">
							</div>
							<div class="mb-3">
								Link 10
								<input type="text" id="<?=$this->slug?>_url10" name="<?=$this->slug?>_url10" class="form-control" value="<?php echo esc_attr($item_data['url10']); ?>">
							</div>

							<div class="mb-3">
								File 1
								<div class="<?=$this->slug?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->slug?>_file" name="<?=$this->slug?>_file1" value="<?php echo ($item_data['file1'])?absint($item_data['file1']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file1']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file1'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file1'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->slug?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 2
								<div class="<?=$this->slug?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->slug?>_file" name="<?=$this->slug?>_file2" value="<?php echo ($item_data['file2'])?absint($item_data['file2']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file2']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file2'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file2'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->slug?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 3
								<div class="<?=$this->slug?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->slug?>_file" name="<?=$this->slug?>_file3" value="<?php echo ($item_data['file3'])?absint($item_data['file3']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file3']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file3'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file3'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->slug?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 4
								<div class="<?=$this->slug?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->slug?>_file" name="<?=$this->slug?>_file4" value="<?php echo ($item_data['file4'])?absint($item_data['file4']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file4']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file4'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file4'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->slug?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 5
								<div class="<?=$this->slug?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->slug?>_file" name="<?=$this->slug?>_file5" value="<?php echo ($item_data['file5'])?absint($item_data['file5']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file5']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file5'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file5'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->slug?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 6
								<div class="<?=$this->slug?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->slug?>_file" name="<?=$this->slug?>_file6" value="<?php echo ($item_data['file6'])?absint($item_data['file6']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file6']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file6'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file6'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->slug?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 7
								<div class="<?=$this->slug?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->slug?>_file" name="<?=$this->slug?>_file7" value="<?php echo ($item_data['file7'])?absint($item_data['file7']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file7']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file7'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file7'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->slug?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 8
								<div class="<?=$this->slug?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->slug?>_file" name="<?=$this->slug?>_file8" value="<?php echo ($item_data['file8'])?absint($item_data['file8']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file8']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file8'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file8'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->slug?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 9
								<div class="<?=$this->slug?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->slug?>_file" name="<?=$this->slug?>_file9" value="<?php echo ($item_data['file9'])?absint($item_data['file9']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file9']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file9'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file9'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->slug?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 10
								<div class="<?=$this->slug?>-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="<?=$this->slug?>_file" name="<?=$this->slug?>_file10" value="<?php echo ($item_data['file10'])?absint($item_data['file10']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($item_data['file10']) {
												echo esc_html(basename(wp_get_attachment_url($item_data['file10'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($item_data['file10'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger <?=$this->slug?>_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
						</div>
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
		return [
			'content' => fw_get_db_post_option($item, $this->slug.'_content'),
			'content_voice' => fw_get_db_post_option($item, $this->slug.'_content_voice'),
			'phone' => fw_get_db_post_option($item, $this->slug.'_phone'),
			'note' => fw_get_db_post_option($item, $this->slug.'_note'),
			'zalo' => fw_get_db_post_option($item, $this->slug.'_zalo'),
			'url' => fw_get_db_post_option($item, $this->slug.'_url'),
			'pcpath' => fw_get_db_post_option($item, $this->slug.'_pcpath'),
			'slides' => fw_get_db_post_option($item, $this->slug.'_slides'),
			'file1' => fw_get_db_post_option($item, $this->slug.'_file1'),
			'file2' => fw_get_db_post_option($item, $this->slug.'_file2'),
			'file3' => fw_get_db_post_option($item, $this->slug.'_file3'),
			'file4' => fw_get_db_post_option($item, $this->slug.'_file4'),
			'file5' => fw_get_db_post_option($item, $this->slug.'_file5'),
			'file6' => fw_get_db_post_option($item, $this->slug.'_file6'),
			'file7' => fw_get_db_post_option($item, $this->slug.'_file7'),
			'file8' => fw_get_db_post_option($item, $this->slug.'_file8'),
			'file9' => fw_get_db_post_option($item, $this->slug.'_file9'),
			'file10' => fw_get_db_post_option($item, $this->slug.'_file10'),
		];
	}

	public function get_data($project) {
		$data = get_term_meta($project, $this->slug, true);
		if(!is_array($data)) $data = [];
		return $data;
	}

	public function set_data($project, $data) {
		return update_term_meta( $project, $this->slug, $data );
	}

	public function get_item_data($item, $project) {
		$data = $this->get_data($project);
		return $this->item_data_from_data($item, $data);
	}

	public function edit_modal() {
		?>
		<div class="modal fade" id="edit-<?=$this->slug?>" data-bs-backdrop="static" data-bs-focus="false" data-bs-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="edit-<?=$this->slug?>-label">
			<div class="modal-dialog modal-xl modal-dialog-scrollable">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="edit-<?=$this->slug?>-label">Sửa dự toán</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body"></div>
				</div>
			</div>
		</div>
		<div class="modal fade" id="<?=$this->slug?>-data" tabindex="-1" role="dialog" aria-labelledby="<?=$this->slug?>-data-label">
			<div class="modal-dialog modal-xl modal-dialog-scrollable">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="<?=$this->slug?>-data-label"></h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body">Đang tải...</div>
				</div>
			</div>
		</div>
		<?php
	}

}
