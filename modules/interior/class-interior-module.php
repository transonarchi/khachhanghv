<?php
/**
 * Module "interior" (chuyển từ shortcode Unyson [interior]). Khai báo trong modules/interior/module.php.
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Interior_Module extends \HomeViet\Modules\View_Module
{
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
	

	public function rest_api_init() {
		$this->route( 'get_edit_form', WP_REST_Server::CREATABLE, [ $this, 'get_edit_form' ], [
			'iproject' => $this->arg_id(),
			'interior' => $this->arg_id(),
		] );
		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_interior' ] );
		$this->route( 'info', WP_REST_Server::CREATABLE, [ $this, 'get_interior_info' ], [
			'iproject' => $this->arg_id(),
			'interior' => $this->arg_id(),
		] );
		$this->route( 'data', WP_REST_Server::READABLE, [ $this, 'fetch_interior_data' ], [ 'id' => $this->arg_id() ] );
		$this->route( 'attachment-delete', WP_REST_Server::DELETABLE, [ $this, 'attachment_delete' ], [ 'attachment' => $this->arg_id() ] );

		$this->route( 'toggle-show', WP_REST_Server::CREATABLE, [ $this, 'interior_toggle_show' ], [
			'iproject' => $this->arg_id(),
			'interior' => $this->arg_id(),
		] );

		$this->route( 'toggle', WP_REST_Server::CREATABLE, [ $this, 'interior_toggle' ], [
			'iproject' => $this->arg_id(),
			'interior' => $this->arg_id(),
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
		$iproject = $request->has_param('iproject')?absint($request->get_param('iproject')):0;
		$interior = $request->has_param('interior')?absint($request->get_param('interior')):0;
		$attachment_id = $request->has_param('attachment')?absint($request->get_param('attachment')):0;

		if (!in_array($option, ['file1','file2','file3','file4','file5','file6','file7','file8','file9','file10'])) {
			return $this->error( 'rest_option_incorrect', 'Tùy chọn không hợp lệ.', 404 );
		}

		$iproject_term = get_term_by( 'term_id', $iproject, 'interior_project' );
		$interior_post = get_post($interior);

		if ($iproject_term === false) {
			return $this->error( 'rest_iproject_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$interior_post || $interior_post->post_type !== 'interior') {
			return $this->error( 'rest_interior_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$attachment_id) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$data = $this->get_data($iproject);
		$interior_data = $this->item_data_from_data($interior, $data);

		// Chỉ xóa tệp đang thuộc đúng phần tử này, tránh xóa nhầm tệp bất kỳ trong Media
		if (!$this->attachment_in_item($attachment_id, $interior_data, $option)) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không thuộc phần tử này hoặc đã bị xóa trước đó.', 404 );
		}

		$deleted = $this->maybe_delete_attachment($attachment_id);
		$interior_data[$option] = '';
		$data[$interior] = $interior_data;
		$this->set_data($iproject, $data);

		return $this->ok( $deleted );
	}

	public function fetch_interior_data(\WP_REST_Request $request) {
		$id = ($request->has_param('id'))?absint($request->get_param('id')):0;

		if (!$id) {
			return $this->error( 'rest_interior_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$interior = get_post($id);

		if (!$interior || $interior->post_type !== 'interior') {
			return $this->error( 'rest_interior_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$iprojects = get_terms([
			'taxonomy' => 'interior_project',
			'hide_empty' => false,
		]);
		
		$has_data = false;

		ob_start();
		echo '<table class="interior-data table table-striped table-hover table-bordered">';
		foreach ($iprojects as $iproject) {
			$interior_data = $this->get_interior_data($id, $iproject->term_id);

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
				empty($interior_data['zalo']) && 
				empty($interior_data['url0']) && 
				empty($interior_data['url2']) &&
				empty($interior_data['url3']) &&
				empty($interior_data['url4']) &&
				empty($interior_data['url5']) &&
				empty($interior_data['url6']) &&
				empty($interior_data['url7']) &&
				empty($interior_data['url8']) &&
				empty($interior_data['url9']) &&
				empty($interior_data['url10']) &&
				!($interior_data['file1']>0) &&
				!($interior_data['file2']>0) &&
				!($interior_data['file3']>0) &&
				!($interior_data['file4']>0) &&
				!($interior_data['file5']>0) &&
				!($interior_data['file6']>0) &&
				!($interior_data['file7']>0) &&
				!($interior_data['file8']>0) &&
				!($interior_data['file9']>0) &&
				!($interior_data['file10']>0)
			) {
				continue;
			}

			$has_data = true;
			?>
			<tr class="table-dark">
				<td colspan="2"><h6 class="text-uppercase fw-bold p-0 m-0"><?=esc_html($iproject->name)?></h6></td>
			</tr>
			<tr>
				<td width="150">Link nhóm zalo:</td>
				<td><a href="<?=esc_url($interior_data['zalo'])?>" target="_blank"><?=esc_url($interior_data['zalo'])?></a></td>
			</tr>
			<tr>
				<td>Link media:</td>
				<td><a href="<?=esc_url($interior_data['url0'])?>" target="_blank"><?=esc_url($interior_data['url0'])?></a></td>
			</tr>
			<tr>
				<td>Link 1:</td>
				<td><a href="<?=esc_url($interior_data['url1'])?>" target="_blank"><?=esc_url($interior_data['url1'])?></a></td>
			</tr>
			<tr>
				<td>Link 2:</td>
				<td><a href="<?=esc_url($interior_data['url2'])?>" target="_blank"><?=esc_url($interior_data['url2'])?></a></td>
			</tr>
			<tr>
				<td>Link 3:</td>
				<td><a href="<?=esc_url($interior_data['url3'])?>" target="_blank"><?=esc_url($interior_data['url3'])?></a></td>
			</tr>
			<tr>
				<td>Link 4:</td>
				<td><a href="<?=esc_url($interior_data['url4'])?>" target="_blank"><?=esc_url($interior_data['url4'])?></a></td>
			</tr>
			<tr>
				<td>Link 5:</td>
				<td><a href="<?=esc_url($interior_data['url5'])?>" target="_blank"><?=esc_url($interior_data['url5'])?></a></td>
			</tr>
			<tr>
				<td>Link 6:</td>
				<td><a href="<?=esc_url($interior_data['url6'])?>" target="_blank"><?=esc_url($interior_data['url6'])?></a></td>
			</tr>
			<tr>
				<td>Link 7:</td>
				<td><a href="<?=esc_url($interior_data['url7'])?>" target="_blank"><?=esc_url($interior_data['url7'])?></a></td>
			</tr>
			<tr>
				<td>Link 8:</td>
				<td><a href="<?=esc_url($interior_data['url8'])?>" target="_blank"><?=esc_url($interior_data['url8'])?></a></td>
			</tr>
			<tr>
				<td>Link 9:</td>
				<td><a href="<?=esc_url($interior_data['url9'])?>" target="_blank"><?=esc_url($interior_data['url9'])?></a></td>
			</tr>
			<tr>
				<td>Link 10:</td>
				<td><a href="<?=esc_url($interior_data['url10'])?>" target="_blank"><?=esc_url($interior_data['url10'])?></a></td>
			</tr>
			<tr>
				<td>File 1:</td>
				<td>
				<?php
				if($interior_data['file1']>0) {
					$attachment_url = wp_get_attachment_url($interior_data['file1']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$interior_data['file1']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-iproject="<?=$iproject->term_id?>" data-option="file1" data-interior="<?=$id?>" data-attachment="<?=$interior_data['file1']?>" data-basename="<?=esc_attr($basename)?>" class="interior-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($interior_data['file2']>0) {
					$attachment_url = wp_get_attachment_url($interior_data['file2']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$interior_data['file2']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-iproject="<?=$iproject->term_id?>" data-option="file2" data-interior="<?=$id?>" data-attachment="<?=$interior_data['file2']?>" data-basename="<?=esc_attr($basename)?>" class="interior-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($interior_data['file3']>0) {
					$attachment_url = wp_get_attachment_url($interior_data['file3']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$interior_data['file3']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-iproject="<?=$iproject->term_id?>" data-option="file3" data-interior="<?=$id?>" data-attachment="<?=$interior_data['file3']?>" data-basename="<?=esc_attr($basename)?>" class="interior-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($interior_data['file4']>0) {
					$attachment_url = wp_get_attachment_url($interior_data['file4']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$interior_data['file4']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-iproject="<?=$iproject->term_id?>" data-option="file4" data-interior="<?=$id?>" data-attachment="<?=$interior_data['file4']?>" data-basename="<?=esc_attr($basename)?>" class="interior-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($interior_data['file5']>0) {
					$attachment_url = wp_get_attachment_url($interior_data['file5']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$interior_data['file5']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-iproject="<?=$iproject->term_id?>" data-option="file5" data-interior="<?=$id?>" data-attachment="<?=$interior_data['file5']?>" data-basename="<?=esc_attr($basename)?>" class="interior-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($interior_data['file6']>0) {
					$attachment_url = wp_get_attachment_url($interior_data['file6']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$interior_data['file6']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-iproject="<?=$iproject->term_id?>" data-option="file6" data-interior="<?=$id?>" data-attachment="<?=$interior_data['file6']?>" data-basename="<?=esc_attr($basename)?>" class="interior-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($interior_data['file7']>0) {
					$attachment_url = wp_get_attachment_url($interior_data['file7']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$interior_data['file7']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-iproject="<?=$iproject->term_id?>" data-option="file7" data-interior="<?=$id?>" data-attachment="<?=$interior_data['file7']?>" data-basename="<?=esc_attr($basename)?>" class="interior-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($interior_data['file8']>0) {
					$attachment_url = wp_get_attachment_url($interior_data['file8']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$interior_data['file8']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-iproject="<?=$iproject->term_id?>" data-option="file8" data-interior="<?=$id?>" data-attachment="<?=$interior_data['file8']?>" data-basename="<?=esc_attr($basename)?>" class="interior-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($interior_data['file9']>0) {
					$attachment_url = wp_get_attachment_url($interior_data['file9']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$interior_data['file9']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-iproject="<?=$iproject->term_id?>" data-option="file9" data-interior="<?=$id?>" data-attachment="<?=$interior_data['file9']?>" data-basename="<?=esc_attr($basename)?>" class="interior-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($interior_data['file10']>0) {
					$attachment_url = wp_get_attachment_url($interior_data['file10']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$interior_data['file10']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-iproject="<?=$iproject->term_id?>" data-option="file10" data-interior="<?=$id?>" data-attachment="<?=$interior_data['file10']?>" data-basename="<?=esc_attr($basename)?>" class="interior-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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

	public function interior_toggle(\WP_REST_Request $request) {
		$iproject = ($request->has_param('iproject'))?absint($request->get_param('iproject')):0;
		$interior = ($request->has_param('interior'))?absint($request->get_param('interior')):0;

		$iproject_term = get_term_by( 'term_id', $iproject, 'interior_project' );
		$interior_post = get_post($interior);
		
		if ($iproject_term === false) {
			return $this->error( 'rest_iproject_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$interior_post || $interior_post->post_type !== 'interior') {
			return $this->error( 'rest_interior_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$response = 0;
		
		$interior_removed = get_term_meta($iproject, 'interior_removed', true);
		if(empty($interior_removed)) $interior_removed = [];

		if(in_array($interior, $interior_removed)) {
			unset($interior_removed[array_search($interior, $interior_removed)]);
			$response = -1;
		} else {
			$interior_removed[] = $interior;
			$response = 1;
		}

		update_term_meta($iproject, 'interior_removed', $interior_removed);
		
		return $this->ok( [
					'status' => $response
				] );
	}

	public function interior_toggle_show(\WP_REST_Request $request) {
		$iproject = ($request->has_param('iproject'))?absint($request->get_param('iproject')):0;
		$interior = ($request->has_param('interior'))?absint($request->get_param('interior')):0;

		$iproject_term = get_term_by( 'term_id', $iproject, 'interior_project' );
		$interior_post = get_post($interior);
		
		if ($iproject_term === false) {
			return $this->error( 'rest_iproject_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$interior_post || $interior_post->post_type !== 'interior') {
			return $this->error( 'rest_interior_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$response = 0;

		$interior_show = get_term_meta($iproject, 'interior_show', true);
		if(empty($interior_show)) $interior_show = [];

		if(in_array($interior, $interior_show)) {
			unset($interior_show[array_search($interior, $interior_show)]);
			$response = -1;
		} else {
			$interior_show[] = $interior;
			$response = 1;
		}

		update_term_meta($iproject, 'interior_show', $interior_show);
		
		return $this->ok( [
					'status' => $response
				] );
	}

	public function get_interior_info(\WP_REST_Request $request) {
		$iproject = ($request->has_param('iproject'))?absint($request->get_param('iproject')):0;
		$interior = ($request->has_param('interior'))?absint($request->get_param('interior')):0;

		$iproject_term = get_term_by( 'term_id', $iproject, 'interior_project' );
		$interior_post = get_post($interior);
		
		if ($iproject_term === false) {
			return $this->error( 'rest_iproject_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$interior_post || $interior_post->post_type !== 'interior') {
			return $this->error( 'rest_interior_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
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
		
		$default = $this->get_default_data($interior);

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

		$interior_data = $this->get_interior_data($interior, $iproject);

		$response['zalo'] = ($interior_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($interior_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response['zalo'] .= ($default['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default['zalo']).'" target="_blank">Zalo</a>':'';
		
		$response['proc1'] = ($interior_data['proc1']!='')?'<div class="bg-danger" title="'.esc_attr($interior_data['proc1_label']).'">'.esc_html(date('d/m', strtotime($interior_data['proc1']))).'</div>':'';
		$response['proc2'] = ($interior_data['proc2']!='')?'<div class="bg-danger" title="'.esc_attr($interior_data['proc2_label']).'">'.esc_html(date('d/m', strtotime($interior_data['proc2']))).'</div>':'';
		$response['proc3'] = ($interior_data['proc3']!='')?'<div class="bg-danger" title="'.esc_attr($interior_data['proc3_label']).'">'.esc_html(date('d/m', strtotime($interior_data['proc3']))).'</div>':'';
		$response['proc4'] = ($interior_data['proc4']!='')?'<div class="bg-danger" title="'.esc_attr($interior_data['proc4_label']).'">'.esc_html(date('d/m', strtotime($interior_data['proc4']))).'</div>':'';

		if($interior_data['url0']) {
			ob_start();
			$url_parse = parse_url($interior_data['url0']);
			if(isset($url_parse['path'])) {
				$folder_cat_slug = str_replace('/folder/', '', $url_parse['path']);
				?>
				<a class="media_url media_url_specific btn btn-sm btn-secondary btn-shadow fw-bold me-1 mt-2" href="<?=esc_url($interior_data['url0'])?>" data-slug="<?=esc_attr($folder_cat_slug)?>" data-host="<?=esc_attr($url_parse['host'])?>" target="_blank">Media</a>
				<?php
			}
			$response['url0'] = ob_get_clean();
		}

		ob_start();
		
		if($interior_data['content']!='') {
			$content = '<div class="copy-text">'.wp_format_content($interior_data['content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response['content'] = ob_get_clean();

		ob_start();
		?>
		<div class="interior-title pt-3 mb-1">
			<div class="text-green fs-5" title="<?php echo esc_attr(get_the_title( $interior )); ?>"><?php echo esc_html(get_the_title( $interior )); ?></div>
		</div>
		<?php
		if($default['phone']) {
			$phone_number_2 = sanitize_phone_number($default['phone']);
			?>
			<div class="interior-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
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

		if($interior_data['phone']) {
			$phone_number_2 = sanitize_phone_number($interior_data['phone']);
			?>
			<div class="interior-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($interior_data['phone']); ?></span>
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

		if($interior_data['phone2']) {
			$phone_number_2 = sanitize_phone_number($interior_data['phone2']);
			?>
			<div class="architecture-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($interior_data['phone2']); ?></span>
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

		if($interior_data['phone3']) {
			$phone_number_2 = sanitize_phone_number($interior_data['phone3']);
			?>
			<div class="architecture-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($interior_data['phone3']); ?></span>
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

		if($interior_data['phone4']) {
			$phone_number_2 = sanitize_phone_number($interior_data['phone4']);
			?>
			<div class="architecture-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($interior_data['phone4']); ?></span>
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

		if($interior_data['phone5']) {
			$phone_number_2 = sanitize_phone_number($interior_data['phone5']);
			?>
			<div class="architecture-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($interior_data['phone5']); ?></span>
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
		<div class="interior-note mt-2">
			<div class="text-yellow fw-bold"><?php echo esc_html($default['note']); ?></div>
		</div>
		<?php
		}

		if($interior_data['note']) {
		?>
		<div class="interior-note mt-2">
			<div class="text-red fw-bold"><?php echo esc_html($interior_data['note']); ?></div>
		</div>
		<?php
		}

		if($interior_data['url1']!='' || $interior_data['url2']!='' || $interior_data['url3']!='' || $interior_data['url4']!='' || $interior_data['url5']!='' || $interior_data['url6']!='' || $interior_data['url7']!='' || $interior_data['url8']!='' || $interior_data['url9']!='' || $interior_data['url10']!='') {
		?>
		<div class="d-flex flex-wrap justify-content-center interior-urls mt-2">
			<?php
			if($interior_data['url1']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($interior_data['url1'])?>" target="_blank">Link 1</a>
				<?php
			}

			if($interior_data['url2']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($interior_data['url2'])?>" target="_blank">Link 2</a>
				<?php
			}

			if($interior_data['url3']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($interior_data['url3'])?>" target="_blank">Link 3</a>
				<?php
			}

			if($interior_data['url4']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($interior_data['url4'])?>" target="_blank">Link 4</a>
				<?php
			}

			if($interior_data['url5']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($interior_data['url5'])?>" target="_blank">Link 5</a>
				<?php
			}

			if($interior_data['url6']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($interior_data['url6'])?>" target="_blank">Link 6</a>
				<?php
			}

			if($interior_data['url7']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($interior_data['url7'])?>" target="_blank">Link 7</a>
				<?php
			}

			if($interior_data['url8']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($interior_data['url8'])?>" target="_blank">Link 8</a>
				<?php
			}

			if($interior_data['url9']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($interior_data['url9'])?>" target="_blank">Link 9</a>
				<?php
			}

			if($interior_data['url10']) {
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($interior_data['url10'])?>" target="_blank">Link 10</a>
				<?php
			}
			?>
		</div>
		<?php
		}
		
		if($default_files) {
		?>
		<div class="d-flex flex-wrap justify-content-center interior-files mt-2">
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
		<?php
		}

		if($interior_data['file1'] || $interior_data['file2'] || $interior_data['file3'] || $interior_data['file4'] || $interior_data['file5'] || $interior_data['file6'] || $interior_data['file7'] || $interior_data['file8'] || $interior_data['file9'] || $interior_data['file10']) {
		?>
		<div class="d-flex flex-wrap justify-content-center interior-files mt-2">
			<?php
			if($interior_data['file1']) {
				$file_url = wp_get_attachment_url($interior_data['file1']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 1</a>
				<?php
			}
			if($interior_data['file2']) {
				$file_url = wp_get_attachment_url($interior_data['file2']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 2</a>
				<?php
			}
			if($interior_data['file3']) {
				$file_url = wp_get_attachment_url($interior_data['file3']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 3</a>
				<?php
			}
			if($interior_data['file4']) {
				$file_url = wp_get_attachment_url($interior_data['file4']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 4</a>
				<?php
			}
			if($interior_data['file5']) {
				$file_url = wp_get_attachment_url($interior_data['file5']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 5</a>
				<?php
			}
			if($interior_data['file6']) {
				$file_url = wp_get_attachment_url($interior_data['file6']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 6</a>
				<?php
			}
			if($interior_data['file7']) {
				$file_url = wp_get_attachment_url($interior_data['file7']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 7</a>
				<?php
			}
			if($interior_data['file8']) {
				$file_url = wp_get_attachment_url($interior_data['file8']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 8</a>
				<?php
			}
			if($interior_data['file9']) {
				$file_url = wp_get_attachment_url($interior_data['file9']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 9</a>
				<?php
			}
			if($interior_data['file10']) {
				$file_url = wp_get_attachment_url($interior_data['file10']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 10</a>
				<?php
			}
			?>
		</div>
		<?php
		}

		$response['info'] = ob_get_clean();
		
		return $this->ok( $response );
	}

	public function update_interior(\WP_REST_Request $request) {
		$iproject = ($request->has_param('iproject'))?absint($request->get_param('iproject')):0;
		$interior = ($request->has_param('interior'))?absint($request->get_param('interior')):0;

		$iproject_term = get_term_by( 'term_id', $iproject, 'interior_project' );
		$interior_post = get_post($interior);
		
		if ($iproject_term === false) {
			return $this->error( 'rest_iproject_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$interior_post || $interior_post->post_type !== 'interior') {
			return $this->error( 'rest_interior_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}
			
		$interior_content = $request->has_param('interior_content')?wp_kses_post($request->get_param('interior_content')):'';

		$interior_proc1_label = $request->has_param('interior_proc1_label') ? $request->get_param('interior_proc1_label') : '';
		$interior_proc1 = $request->has_param('interior_proc1') ? $request->get_param('interior_proc1') : '';
		$interior_proc2_label = $request->has_param('interior_proc2_label') ? $request->get_param('interior_proc2_label') : '';
		$interior_proc2 = $request->has_param('interior_proc2') ? $request->get_param('interior_proc2') : '';
		$interior_proc3_label = $request->has_param('interior_proc3_label') ? $request->get_param('interior_proc3_label') : '';
		$interior_proc3 = $request->has_param('interior_proc3') ? $request->get_param('interior_proc3') : '';
		$interior_proc4_label = $request->has_param('interior_proc4_label') ? $request->get_param('interior_proc4_label') : '';
		$interior_proc4 = $request->has_param('interior_proc4') ? $request->get_param('interior_proc4') : '';

		$interior_phone = $request->has_param('interior_phone')?sanitize_text_field($request->get_param('interior_phone')):'';
		$interior_phone2 = $request->has_param('interior_phone2')?sanitize_text_field($request->get_param('interior_phone2')):'';
		$interior_phone3 = $request->has_param('interior_phone3')?sanitize_text_field($request->get_param('interior_phone3')):'';
		$interior_phone4 = $request->has_param('interior_phone4')?sanitize_text_field($request->get_param('interior_phone4')):'';
		$interior_phone5 = $request->has_param('interior_phone5')?sanitize_text_field($request->get_param('interior_phone5')):'';

		$interior_note = $request->has_param('interior_note') ? sanitize_text_field($request->get_param('interior_note')) : '';
		$interior_zalo = $request->has_param('interior_zalo') ? sanitize_text_field($request->get_param('interior_zalo')) : '';
		
		$interior_url0 = $request->has_param('interior_url0') ? sanitize_text_field($request->get_param('interior_url0')) : '';
		$interior_url1 = $request->has_param('interior_url1') ? sanitize_text_field($request->get_param('interior_url1')) : '';
		$interior_url2 = $request->has_param('interior_url2') ? sanitize_text_field($request->get_param('interior_url2')) : '';
		$interior_url3 = $request->has_param('interior_url3') ? sanitize_text_field($request->get_param('interior_url3')) : '';
		$interior_url4 = $request->has_param('interior_url4') ? sanitize_text_field($request->get_param('interior_url4')) : '';
		$interior_url5 = $request->has_param('interior_url5') ? sanitize_text_field($request->get_param('interior_url5')) : '';
		$interior_url6 = $request->has_param('interior_url6') ? sanitize_text_field($request->get_param('interior_url6')) : '';
		$interior_url7 = $request->has_param('interior_url7') ? sanitize_text_field($request->get_param('interior_url7')) : '';
		$interior_url8 = $request->has_param('interior_url8') ? sanitize_text_field($request->get_param('interior_url8')) : '';
		$interior_url9 = $request->has_param('interior_url9') ? sanitize_text_field($request->get_param('interior_url9')) : '';
		$interior_url10 = $request->has_param('interior_url10') ? sanitize_text_field($request->get_param('interior_url10')) : '';
		
		$interior_file1 = $request->has_param('interior_file1') ? absint($request->get_param('interior_file1')) : '';
		$interior_file2 = $request->has_param('interior_file2') ? absint($request->get_param('interior_file2')) : '';
		$interior_file3 = $request->has_param('interior_file3') ? absint($request->get_param('interior_file3')) : '';
		$interior_file4 = $request->has_param('interior_file4') ? absint($request->get_param('interior_file4')) : '';
		$interior_file5 = $request->has_param('interior_file5') ? absint($request->get_param('interior_file5')) : '';
		$interior_file6 = $request->has_param('interior_file6') ? absint($request->get_param('interior_file6')) : '';
		$interior_file7 = $request->has_param('interior_file7') ? absint($request->get_param('interior_file7')) : '';
		$interior_file8 = $request->has_param('interior_file8') ? absint($request->get_param('interior_file8')) : '';
		$interior_file9 = $request->has_param('interior_file9') ? absint($request->get_param('interior_file9')) : '';
		$interior_file10 = $request->has_param('interior_file10') ? absint($request->get_param('interior_file10')) : '';
			

		$data = $this->get_data($iproject);
		$interior_data = $this->item_data_from_data($interior, $data);

		$new_data = [
			'content' => $interior_content,
			'proc1_label' => $interior_proc1_label,
			'proc1' => $interior_proc1,
			'proc2_label' => $interior_proc2_label,
			'proc2' => $interior_proc2,
			'proc3_label' => $interior_proc3_label,
			'proc3' => $interior_proc3,
			'proc4_label' => $interior_proc4_label,
			'proc4' => $interior_proc4,
			'phone' => $interior_phone,
			'phone2' => $interior_phone2,
			'phone3' => $interior_phone3,
			'phone4' => $interior_phone4,
			'phone5' => $interior_phone5,
			'note' => $interior_note,
			'zalo' => $interior_zalo,
			'url0' => $interior_url0,
			'url1' => $interior_url1,
			'url2' => $interior_url2,
			'url3' => $interior_url3,
			'url4' => $interior_url4,
			'url5' => $interior_url5,
			'url6' => $interior_url6,
			'url7' => $interior_url7,
			'url8' => $interior_url8,
			'url9' => $interior_url9,
			'url10' => $interior_url10,
			'file1' => $interior_file1,
			'file2' => $interior_file2,
			'file3' => $interior_file3,
			'file4' => $interior_file4,
			'file5' => $interior_file5,
			'file6' => $interior_file6,
			'file7' => $interior_file7,
			'file8' => $interior_file8,
			'file9' => $interior_file9,
			'file10' => $interior_file10,
		];

		// B1: tệp chỉ nhận ID đang lưu / ID hợp lệ của chính người dùng, không nhận ID tùy ý từ request
		$new_data = $this->guard_item_attachments($new_data, $interior_data, [], ['file1', 'file2', 'file3', 'file4', 'file5', 'file6', 'file7', 'file8', 'file9', 'file10']);

		$data[$interior] = $new_data;

		$this->set_data( $iproject, $data );

		return $this->ok( [
					'msg' => '<p class="text-success">Đã lưu</p>'
				] );
	}
	
	public function get_edit_form(\WP_REST_Request $request) {
		$iproject = ($request->has_param('iproject'))?absint($request->get_param('iproject')):0;
		$interior = ($request->has_param('interior'))?absint($request->get_param('interior')):0;

		$iproject_term = get_term_by( 'term_id', $iproject, 'interior_project' );
		$interior_post = get_post($interior);
		
		if ($iproject_term === false) {
			return $this->error( 'rest_iproject_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$interior_post || $interior_post->post_type !== 'interior') {
			return $this->error( 'rest_interior_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$interior_data = $this->get_interior_data($interior, $iproject);

		ob_start();
		?>
		<form id="frm-edit-interior" method="POST" action="" >
			<input type="hidden" id="iproject" name="iproject" value="<?=$iproject?>">
			<input type="hidden" id="interior" name="interior" value="<?=$interior?>">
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
								'editor_height' => '685',
								'tinymce'       => [
									'toolbar1' => 'bold,italic,underline,alignleft,aligncenter,alignright,alignjustify,link,unlink,bullist,numlist,fullscreen',
									'toolbar2' => 'fontsizeselect,forecolor,pastetext,removeformat,charmap',
									'content_style' => 'body { font-family: Arial, Helvetica, sans-serif; font-size: 16px; }',
									'fontsize_formats' => "8px 10px 12px 14px 16px 18px 20px 22px 24px 26px 28px 30px 32px 34px 36px 38px 40px 48px"
								]
							];
							wp_editor( $interior_data['content'], 'interior_content', $settings);
							?>
							<input type="hidden" id="interior_content_settings" value="<?=esc_attr(json_encode($settings))?>">
						</div>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="h-100">
						<div class="mb-3 sticky-top">
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($interior_data['proc1_label']!='')?esc_html($interior_data['proc1_label']):''; ?>" name="interior_proc1_label" id="interior_proc1_label" placeholder="Ghi chú ngày 1">
								<input class="form-control" type="date" value="<?php echo ($interior_data['proc1']!='')?esc_html(date('Y-m-d', strtotime($interior_data['proc1']))):''; ?>" name="interior_proc1" id="interior_proc1">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($interior_data['proc2_label']!='')?esc_html($interior_data['proc2_label']):''; ?>" name="interior_proc2_label" id="interior_proc2_label" placeholder="Ghi chú ngày 2">
								<input class="form-control" type="date" value="<?php echo ($interior_data['proc2']!='')?esc_html(date('Y-m-d', strtotime($interior_data['proc2']))):''; ?>" name="interior_proc2" id="interior_proc2">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($interior_data['proc3_label']!='')?esc_html($interior_data['proc3_label']):''; ?>" name="interior_proc3_label" id="interior_proc3_label" placeholder="Ghi chú ngày 3">
								<input class="form-control" type="date" value="<?php echo ($interior_data['proc3']!='')?esc_html(date('Y-m-d', strtotime($interior_data['proc3']))):''; ?>" name="interior_proc3" id="interior_proc3">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($interior_data['proc4_label']!='')?esc_html($interior_data['proc4_label']):''; ?>" name="interior_proc4_label" id="interior_proc4_label" placeholder="Ghi chú ngày 4">
								<input class="form-control" type="date" value="<?php echo ($interior_data['proc4']!='')?esc_html(date('Y-m-d', strtotime($interior_data['proc4']))):''; ?>" name="interior_proc4" id="interior_proc4">
							</div>

							<div class="mb-3">
								Tên - Số điện thoại 1
								<input type="text" id="interior_phone" name="interior_phone" class="form-control" value="<?php echo esc_attr($interior_data['phone']); ?>">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 2
								<input type="text" id="interior_phone2" name="interior_phone2" class="form-control" value="<?php echo esc_attr($interior_data['phone2']); ?>">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 3
								<input type="text" id="interior_phone3" name="interior_phone3" class="form-control" value="<?php echo esc_attr($interior_data['phone3']); ?>">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 4
								<input type="text" id="interior_phone4" name="interior_phone4" class="form-control" value="<?php echo esc_attr($interior_data['phone4']); ?>">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 5
								<input type="text" id="interior_phone5" name="interior_phone5" class="form-control" value="<?php echo esc_attr($interior_data['phone5']); ?>">
							</div>
							<div class="mb-3">
								Người kết nối
								<input type="text" id="interior_note" name="interior_note" class="form-control" value="<?php echo esc_attr($interior_data['note']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo
								<input type="text" id="interior_zalo" name="interior_zalo" class="form-control" value="<?php echo esc_attr($interior_data['zalo']); ?>">
							</div>
							
							<div class="mb-3">
								Link media
								<input type="text" id="interior_url0" name="interior_url0" class="form-control" value="<?php echo esc_attr($interior_data['url0']); ?>">
							</div>
							<div class="mb-3">
								Link 1
								<input type="text" id="interior_url1" name="interior_url1" class="form-control" value="<?php echo esc_attr($interior_data['url1']); ?>">
							</div>
							<div class="mb-3">
								Link 2
								<input type="text" id="interior_url2" name="interior_url2" class="form-control" value="<?php echo esc_attr($interior_data['url2']); ?>">
							</div>
							<div class="mb-3">
								Link 3
								<input type="text" id="interior_url3" name="interior_url3" class="form-control" value="<?php echo esc_attr($interior_data['url3']); ?>">
							</div>
							<div class="mb-3">
								Link 4
								<input type="text" id="interior_url4" name="interior_url4" class="form-control" value="<?php echo esc_attr($interior_data['url4']); ?>">
							</div>
							<div class="mb-3">
								Link 5
								<input type="text" id="interior_url5" name="interior_url5" class="form-control" value="<?php echo esc_attr($interior_data['url5']); ?>">
							</div>
							<div class="mb-3">
								Link 6
								<input type="text" id="interior_url6" name="interior_url6" class="form-control" value="<?php echo esc_attr($interior_data['url6']); ?>">
							</div>
							<div class="mb-3">
								Link 7
								<input type="text" id="interior_url7" name="interior_url7" class="form-control" value="<?php echo esc_attr($interior_data['url7']); ?>">
							</div>
							<div class="mb-3">
								Link 8
								<input type="text" id="interior_url8" name="interior_url8" class="form-control" value="<?php echo esc_attr($interior_data['url8']); ?>">
							</div>
							<div class="mb-3">
								Link 9
								<input type="text" id="interior_url9" name="interior_url9" class="form-control" value="<?php echo esc_attr($interior_data['url9']); ?>">
							</div>
							<div class="mb-3">
								Link 10
								<input type="text" id="interior_url10" name="interior_url10" class="form-control" value="<?php echo esc_attr($interior_data['url10']); ?>">
							</div>

							<div class="mb-3">
								File 1
								<div class="interior-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="interior_file" name="interior_file1" value="<?php echo ($interior_data['file1'])?absint($interior_data['file1']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($interior_data['file1']) {
												echo esc_html(basename(wp_get_attachment_url($interior_data['file1'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($interior_data['file1'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger interior_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 2
								<div class="interior-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="interior_file" name="interior_file2" value="<?php echo ($interior_data['file2'])?absint($interior_data['file2']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($interior_data['file2']) {
												echo esc_html(basename(wp_get_attachment_url($interior_data['file2'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($interior_data['file2'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger interior_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 3
								<div class="interior-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="interior_file" name="interior_file3" value="<?php echo ($interior_data['file3'])?absint($interior_data['file3']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($interior_data['file3']) {
												echo esc_html(basename(wp_get_attachment_url($interior_data['file3'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($interior_data['file3'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger interior_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 4
								<div class="interior-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="interior_file" name="interior_file4" value="<?php echo ($interior_data['file4'])?absint($interior_data['file4']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($interior_data['file4']) {
												echo esc_html(basename(wp_get_attachment_url($interior_data['file4'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($interior_data['file4'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger interior_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 5
								<div class="interior-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="interior_file" name="interior_file5" value="<?php echo ($interior_data['file5'])?absint($interior_data['file5']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($interior_data['file5']) {
												echo esc_html(basename(wp_get_attachment_url($interior_data['file5'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($interior_data['file5'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger interior_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 6
								<div class="interior-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="interior_file" name="interior_file6" value="<?php echo ($interior_data['file6'])?absint($interior_data['file6']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($interior_data['file6']) {
												echo esc_html(basename(wp_get_attachment_url($interior_data['file6'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($interior_data['file6'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger interior_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 7
								<div class="interior-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="interior_file" name="interior_file7" value="<?php echo ($interior_data['file7'])?absint($interior_data['file7']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($interior_data['file7']) {
												echo esc_html(basename(wp_get_attachment_url($interior_data['file7'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($interior_data['file7'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger interior_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 8
								<div class="interior-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="interior_file" name="interior_file8" value="<?php echo ($interior_data['file8'])?absint($interior_data['file8']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($interior_data['file8']) {
												echo esc_html(basename(wp_get_attachment_url($interior_data['file8'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($interior_data['file8'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger interior_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 9
								<div class="interior-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="interior_file" name="interior_file9" value="<?php echo ($interior_data['file9'])?absint($interior_data['file9']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($interior_data['file9']) {
												echo esc_html(basename(wp_get_attachment_url($interior_data['file9'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($interior_data['file9'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger interior_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 10
								<div class="interior-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="interior_file" name="interior_file10" value="<?php echo ($interior_data['file10'])?absint($interior_data['file10']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($interior_data['file10']) {
												echo esc_html(basename(wp_get_attachment_url($interior_data['file10'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($interior_data['file10'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger interior_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div id="edit-interior-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-interior-submit">Lưu lại</button>
			</div>
			
		</form>
		<?php
		$form = ob_get_clean();

		return $this->ok( [
					'form' => $form
				] );
	}

	public function get_default_data($interior) {
		return [
			'content' => fw_get_db_post_option($interior, 'interior_content'),
			'content_voice' => fw_get_db_post_option($interior, 'interior_content_voice'),
			'phone' => fw_get_db_post_option($interior, 'interior_phone'),
			'note' => fw_get_db_post_option($interior, 'interior_note'),
			'zalo' => fw_get_db_post_option($interior, 'interior_zalo'),
			'url' => fw_get_db_post_option($interior, 'interior_url'),
			'pcpath' => fw_get_db_post_option($interior, 'interior_pcpath'),
			'slides' => fw_get_db_post_option($interior, 'interior_slides'),
			'file1' => fw_get_db_post_option($interior, 'interior_file1'),
			'file2' => fw_get_db_post_option($interior, 'interior_file2'),
			'file3' => fw_get_db_post_option($interior, 'interior_file3'),
			'file4' => fw_get_db_post_option($interior, 'interior_file4'),
			'file5' => fw_get_db_post_option($interior, 'interior_file5'),
			'file6' => fw_get_db_post_option($interior, 'interior_file6'),
			'file7' => fw_get_db_post_option($interior, 'interior_file7'),
			'file8' => fw_get_db_post_option($interior, 'interior_file8'),
			'file9' => fw_get_db_post_option($interior, 'interior_file9'),
			'file10' => fw_get_db_post_option($interior, 'interior_file10'),
		];
	}

	public function get_data($iproject) {
		$data = get_term_meta($iproject, 'interior', true);
		if(!is_array($data)) $data = [];
		return $data;
	}

	public function set_data($iproject, $data) {
		return update_term_meta( $iproject, 'interior', $data );
	}

	public function get_interior_data($interior, $iproject) {
		$data = $this->get_data($iproject);
		return $this->item_data_from_data($interior, $data);
	}

	public function edit_modal() {
		?>
		<div class="modal fade" id="edit-interior" data-bs-backdrop="static" data-bs-focus="false" data-bs-keyboard="false" tabindex="-1" role="dialog" aria-labelledby="edit-interior-label">
			<div class="modal-dialog modal-xl modal-dialog-scrollable">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="edit-interior-label">Sửa dự toán</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body"></div>
				</div>
			</div>
		</div>
		<div class="modal fade" id="interior-data" tabindex="-1" role="dialog" aria-labelledby="interior-data-label">
			<div class="modal-dialog modal-xl modal-dialog-scrollable">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="interior-data-label"></h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body">Đang tải...</div>
				</div>
			</div>
		</div>
		<?php
	}

}
