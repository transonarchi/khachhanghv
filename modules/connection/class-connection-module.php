<?php
/**
 * Module "connection" (chuyển từ shortcode Unyson [connection]). Khai báo trong modules/connection/module.php.
 * Hook, nạp view/asset, in modal: xem inc/modules/class-view-module.php
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HV_Connection_Module extends \HomeViet\Modules\View_Module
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
		'phone1'=>'',
		'phone2'=>'',
		'phone3'=>'',
		'phone4'=>'',
		'phone5'=>'',
		'note'=>'',
		'zalo'=>'',
		'media'=>'',
		'file1'=>'',
		'file2'=>'',
		'file3'=>'',
		'file4'=>'',
		'file5'=>'',
		'file_id'=>'',
		'images'=>'',
	];


	public function rest_api_init() {
		$this->route( 'data', WP_REST_Server::READABLE, [ $this, 'fetch_connection_data' ], [ 'id' => $this->arg_id() ] );

		$this->route( 'attachment-delete', WP_REST_Server::DELETABLE, [ $this, 'attachment_delete' ], [ 'attachment' => $this->arg_id() ] );

		$this->route( 'edit-form', WP_REST_Server::READABLE, [ $this, 'get_edit_form' ], [
			'ocontractor' => $this->arg_id(),
			'connection' => $this->arg_id(),
		] );

		$this->route( 'get-info', WP_REST_Server::READABLE, [ $this, 'get_info' ], [
			'ocontractor' => $this->arg_id(),
			'connection' => $this->arg_id(),
		] );

		$this->route( 'update', WP_REST_Server::CREATABLE, [ $this, 'update_connection' ] );

		$this->route( 'check_uploaded_chunks', WP_REST_Server::CREATABLE, [ $this, 'check_uploaded_chunks' ] );

		$this->route( 'chunk_upload', WP_REST_Server::CREATABLE, [ $this, 'chunk_upload' ], [
			'ocontractor' => $this->arg_id(),
			'connection' => $this->arg_id(),
			'chunkIndex' => $this->arg_id(),
			'totalChunks' => $this->arg_id(),
		] );

		$this->route( 'toggle-show', WP_REST_Server::CREATABLE, [ $this, 'connection_toggle_show' ], [
			'ocontractor' => $this->arg_id(),
			'connection' => $this->arg_id(),
		] );

		$this->route( 'toggle', WP_REST_Server::CREATABLE, [ $this, 'connection_toggle' ], [
			'ocontractor' => $this->arg_id(),
			'connection' => $this->arg_id(),
		] );

		$this->route( 'push_to_top', WP_REST_Server::CREATABLE, [ $this, 'connection_push_to_top' ], [
			'cate' => $this->arg_id(),
			'connection' => $this->arg_id(),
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
		$ocontractor = $request->has_param('ocontractor')?absint($request->get_param('ocontractor')):0;
		$connection = $request->has_param('connection')?absint($request->get_param('connection')):0;
		$attachment_id = $request->has_param('attachment')?absint($request->get_param('attachment')):0;

		if (!in_array($option, ['file1','file2','file3','file4','file5','file_id','images'])) {
			return $this->error( 'rest_option_incorrect', 'Tùy chọn không hợp lệ.', 404 );
		}

		$ocontractor_term = get_term_by( 'term_id', $ocontractor, 'ocontractor' );
		$connection_post = get_post($connection);

		if ($ocontractor_term === false) {
			return $this->error( 'rest_ocontractor_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$connection_post || $connection_post->post_type !== 'connection') {
			return $this->error( 'rest_connection_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$attachment_id) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$data = $this->get_data($ocontractor);
		$connection_data = $this->item_data_from_data($connection, $data);

		// Chỉ xóa tệp đang thuộc đúng phần tử này, tránh xóa nhầm tệp bất kỳ trong Media
		if (!$this->attachment_in_item($attachment_id, $connection_data, $option)) {
			return $this->error( 'rest_attachment_not_found', 'Tệp tin không thuộc phần tử này hoặc đã bị xóa trước đó.', 404 );
		}

		$deleted = wp_delete_attachment( $attachment_id, true );
		
		if ($option=='images') {
			$images = $connection_data['images'];
			$key = array_search($attachment_id, $images);
			if ($key !== false) {
				unset($images[$key]);
			}
			$connection_data[$option] = array_values($images);
		} else {
			$connection_data[$option] = '';
		}
		$data[$connection] = $connection_data;
		
		$this->set_data($ocontractor, $data);

		return $this->ok( $deleted );
	}

	public function fetch_connection_data(\WP_REST_Request $request) {
		$id = ($request->has_param('id'))?absint($request->get_param('id')):0;

		if (!$id) {
			return $this->error( 'rest_connection_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$connection = get_post($id);

		if (!$connection || $connection->post_type !== 'connection') {
			return $this->error( 'rest_connection_not_found', 'Thành phần không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$ocontractors = get_terms([
			'taxonomy' => 'ocontractor',
			'hide_empty' => false,
		]);
		
		$has_data = false;

		ob_start();
		echo '<table class="connection-data table table-striped table-hover table-bordered">';
		foreach ($ocontractors as $ocontractor) {
			$connection_data = $this->get_connection_data($id, $ocontractor->term_id);

			// 'zalo'=>'',
			// 'media'=>'',
			// 'file1'=>'',
			// 'file2'=>'',
			// 'file3'=>'',
			// 'file4'=>'',
			// 'file5'=>'',
			// 'file_id'=>'',
			// 'images'=>'',

			if(
				empty($connection_data['zalo']) && 
				empty($connection_data['media']) && 
				empty($connection_data['images']) && 
				!($connection_data['file1']>0) &&
				!($connection_data['file2']>0) &&
				!($connection_data['file3']>0) &&
				!($connection_data['file4']>0) &&
				!($connection_data['file5']>0) &&
				!($connection_data['file_id']>0)
			) {
				continue;
			}

			$has_data = true;
			?>
			<tr class="table-dark">
				<td colspan="2"><h6 class="text-uppercase fw-bold p-0 m-0"><?=esc_html($ocontractor->name)?></h6></td>
			</tr>
			<tr>
				<td width="150">Link nhóm zalo:</td>
				<td><a href="<?=esc_url($connection_data['zalo'])?>" target="_blank"><?=esc_url($connection_data['zalo'])?></a></td>
			</tr>
			<tr>
				<td>Link media:</td>
				<td><a href="<?=esc_url($connection_data['media'])?>" target="_blank"><?=esc_url($connection_data['media'])?></a></td>
			</tr>
			<tr>
				<td>File 1:</td>
				<td>
				<?php
				if($connection_data['file1']>0) {
					$attachment_url = wp_get_attachment_url($connection_data['file1']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$connection_data['file1']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-ocontractor="<?=$ocontractor->term_id?>" data-option="file1" data-connection="<?=$id?>" data-attachment="<?=$connection_data['file1']?>" data-basename="<?=esc_attr($basename)?>" class="connection-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($connection_data['file2']>0) {
					$attachment_url = wp_get_attachment_url($connection_data['file2']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$connection_data['file2']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-ocontractor="<?=$ocontractor->term_id?>" data-option="file2" data-connection="<?=$id?>" data-attachment="<?=$connection_data['file2']?>" data-basename="<?=esc_attr($basename)?>" class="connection-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($connection_data['file3']>0) {
					$attachment_url = wp_get_attachment_url($connection_data['file3']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$connection_data['file3']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-ocontractor="<?=$ocontractor->term_id?>" data-option="file3" data-connection="<?=$id?>" data-attachment="<?=$connection_data['file3']?>" data-basename="<?=esc_attr($basename)?>" class="connection-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($connection_data['file4']>0) {
					$attachment_url = wp_get_attachment_url($connection_data['file4']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$connection_data['file4']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-ocontractor="<?=$ocontractor->term_id?>" data-option="file4" data-connection="<?=$id?>" data-attachment="<?=$connection_data['file4']?>" data-basename="<?=esc_attr($basename)?>" class="connection-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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
				if($connection_data['file5']>0) {
					$attachment_url = wp_get_attachment_url($connection_data['file5']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$connection_data['file5']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-ocontractor="<?=$ocontractor->term_id?>" data-option="file5" data-connection="<?=$id?>" data-attachment="<?=$connection_data['file5']?>" data-basename="<?=esc_attr($basename)?>" class="connection-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<tr>
				<td>File dữ liệu:</td>
				<td>
				<?php
				if($connection_data['file_id']>0) {
					$attachment_url = wp_get_attachment_url($connection_data['file_id']);
					$basename = ($attachment_url!='')?basename($attachment_url):'-';
					?>
					<div class="attachment-wrap-<?=$connection_data['file_id']?>">
						<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
						<button type="button" data-ocontractor="<?=$ocontractor->term_id?>" data-option="file_id" data-connection="<?=$id?>" data-attachment="<?=$connection_data['file_id']?>" data-basename="<?=esc_attr($basename)?>" class="connection-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
					</div>
					<?php
				}
				?>
				</td>
			</tr>
			<?php
			if(!empty($connection_data['images'])) {
				foreach ($connection_data['images'] as $key => $attachment_id) {
					$attachment_url = wp_get_attachment_url($attachment_id);
					$basename = ($attachment_url) ? basename($attachment_url) : '-';
					?>
					<tr>
						<?php
						if($key==0) {
							?>
							<td rowspan="<?=count($connection_data['images'])?>" class="align-middle">Các ảnh:</td>
							<?php
						}
						?>
						
						<td>
							<div class="attachment-wrap attachment-wrap-<?=$attachment_id?>">
								<a href="<?=esc_url($attachment_url)?>" target="_blank"><?=esc_html($basename)?></a>
								<button type="button" data-ocontractor="<?=$ocontractor->term_id?>" data-option="images" data-connection="<?=$id?>" data-attachment="<?=$attachment_id?>" data-basename="<?=esc_attr($basename)?>" class="connection-attachment-delete btn btn-sm btn-link text-red">Xóa</button>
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

	public function connection_push_to_top(\WP_REST_Request $request) {
		global $wpdb;

		$cate = $request->has_param('cate')?absint($request->get_param('cate')):0;
		$connection = $request->has_param('connection')?absint($request->get_param('connection')):0;

		$connection_post = get_post($connection);

		if (!$connection_post || $connection_post->post_type !== 'connection') {
			return $this->error( 'rest_connection_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$response = 0;
		
		$connections = get_posts([
			'post_type' => 'connection',
			'posts_per_page' => 1,
			'post_status' => 'publish',
			'paged' => 1,
			'tax_query' => [
				'cat' => [
					'taxonomy' => 'connection_cat',
					'field' => 'id',
					'terms' => [$cate]
				]
			],
		]);

		if($connections[0]->ID != $connection) {
			$max_date = date('Y-m-d H:i:s', strtotime($connections[0]->post_date.' +1 minute'));

			// Dùng $wpdb->update (tự prepare) thay cho SQL nối chuỗi, và xóa object cache của bài
			// để các truy vấn sau trong cùng request / object cache thấy ngày mới.
			$update = $wpdb->update( $wpdb->posts, [ 'post_date' => $max_date ], [ 'ID' => $connection ], [ '%s' ], [ '%d' ] );
			clean_post_cache( $connection );

			if($update) {
				$response = 1;
			}
		}

		return $this->ok( [
					'status' => $response
				] );
	}

	public function connection_toggle( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'connection_removed', [ 'param' => 'ocontractor', 'taxonomy' => 'ocontractor', 'error' => 'rest_ocontractor_not_found' ] );
	}

	public function connection_toggle_show( \WP_REST_Request $request ) {
		return $this->rest_toggle_term_list( $request, 'connection_show', [ 'param' => 'ocontractor', 'taxonomy' => 'ocontractor', 'error' => 'rest_ocontractor_not_found' ] );
	}

	public function get_info(\WP_REST_Request $request) {
		$ocontractor = $request->has_param('ocontractor')?absint($request->get_param('ocontractor')):0;
		$connection = $request->has_param('connection')?absint($request->get_param('connection')):0;

		$ocontractor_term = get_term_by( 'term_id', $ocontractor, 'ocontractor' );
		$connection_post = get_post($connection);
		
		if ($ocontractor_term === false) {
			return $this->error( 'rest_ocontractor_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$connection_post || $connection_post->post_type !== 'connection') {
			return $this->error( 'rest_connection_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$response = [
			'content' => '',
			'info' => '',
			'zalo' => '',
			'proc1' => '',
			'proc2' => '',
			'proc3' => '',
			'proc4' => '',
			'media' => '',
			'file_id' => '',
			'images' => '',
		];
		

		$default_data = $this->get_default_data($connection);

		$default_files = [];
		
		if($default_data['file1']) $default_files['file1'] = $default_data['file1'];
		if($default_data['file2']) $default_files['file2'] = $default_data['file2'];
		if($default_data['file3']) $default_files['file3'] = $default_data['file3'];
		if($default_data['file4']) $default_files['file4'] = $default_data['file4'];
		if($default_data['file5']) $default_files['file5'] = $default_data['file5'];

		$connection_data = $this->get_connection_data($connection, $ocontractor);

		$response['zalo'] = ($connection_data['zalo'])?'<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="'.esc_url($connection_data['zalo']).'" target="_blank">Zalo</a>':'';
		$response['zalo'] .= ($default_data['zalo'])?'<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="'.esc_url($default_data['zalo']).'" target="_blank">Zalo</a>':'';

		$response['file'] = ($connection_data['file_id'])?'<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1" href="'.esc_url(wp_get_attachment_url($connection_data['file_id'])).'" target="_blank">TẢI FILE</a>':'';
		
		$response['proc1'] = (isset($connection_data['proc1']) && $connection_data['proc1']!='')?'<div class="bg-danger" title="'.esc_attr($connection_data['proc1_label']).'">'.esc_html(date('d/m', strtotime($connection_data['proc1']))).'</div>':'';
		$response['proc2'] = (isset($connection_data['proc2']) && $connection_data['proc2']!='')?'<div class="bg-danger" title="'.esc_attr($connection_data['proc2_label']).'">'.esc_html(date('d/m', strtotime($connection_data['proc2']))).'</div>':'';
		$response['proc3'] = (isset($connection_data['proc3']) && $connection_data['proc3']!='')?'<div class="bg-danger" title="'.esc_attr($connection_data['proc3_label']).'">'.esc_html(date('d/m', strtotime($connection_data['proc3']))).'</div>':'';
		$response['proc4'] = (isset($connection_data['proc4']) && $connection_data['proc4']!='')?'<div class="bg-danger" title="'.esc_attr($connection_data['proc4_label']).'">'.esc_html(date('d/m', strtotime($connection_data['proc4']))).'</div>':'';
		
		if($connection_data['media']) {
			ob_start();
			$url_parse = parse_url($connection_data['media']);
			if(isset($url_parse['path'])) {
				$folder_cat_slug = str_replace('/folder/', '', $url_parse['path']);
				?>
				<a class="media_url media_url_specific btn btn-sm btn-secondary btn-shadow fw-bold me-1 mt-2" href="<?=esc_url($connection_data['media'])?>" data-slug="<?=esc_attr($folder_cat_slug)?>" target="_blank">Media</a>
				<?php
			}
			$response['media'] = ob_get_clean();
		}

		ob_start();
		
		if($connection_data['content']!='') {
			$content = '<div class="copy-text">'.wp_format_content($connection_data['content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
			?>
			<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
			<?php
		}

		$response['content'] = ob_get_clean();

		if($connection_data['images']) {
			ob_start();
			foreach ($connection_data['images'] as $index => $attachment_id) {
				$full_src = wp_get_attachment_image_src( $attachment_id, 'full' );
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
		<div class="connection-title pt-3 mb-1 fs-5 text-green text-uppercase">
			<?php echo esc_html(get_the_title( $connection )); ?>
		</div>
		<?php
		if($default_data['phone']) {
			$phone_number_2 = sanitize_phone_number($default_data['phone']);
			?>
			<div class="connection-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-yellow fw-bold"><?php echo esc_html($default_data['phone']); ?></span>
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

		if($connection_data['phone1']) {
			$phone_number_2 = sanitize_phone_number($connection_data['phone1']);
			?>
			<div class="connection-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($connection_data['phone1']); ?></span>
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

		if($connection_data['phone2']) {
			$phone_number_2 = sanitize_phone_number($connection_data['phone2']);
			?>
			<div class="connection-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($connection_data['phone2']); ?></span>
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

		if($connection_data['phone3']) {
			$phone_number_2 = sanitize_phone_number($connection_data['phone3']);
			?>
			<div class="connection-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($connection_data['phone3']); ?></span>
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

		if($connection_data['phone4']) {
			$phone_number_2 = sanitize_phone_number($connection_data['phone4']);
			?>
			<div class="connection-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($connection_data['phone4']); ?></span>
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

		if($connection_data['phone5']) {
			$phone_number_2 = sanitize_phone_number($connection_data['phone5']);
			?>
			<div class="connection-phone mb-1 d-flex justify-content-center align-items-center flex-wrap">
				<span class="text-red fw-bold"><?php echo esc_html($connection_data['phone5']); ?></span>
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

		if($default_data['note']) {
		?>
		<div class="cservice-note mt-2">
			<div class="text-yellow fw-bold"><?php echo esc_html($default_data['note']); ?></div>
		</div>
		<?php
		}

		if($connection_data['note']) {
		?>
		<div class="cservice-note mt-2">
			<div class="text-red fw-bold"><?php echo esc_html($connection_data['note']); ?></div>
		</div>
		<?php
		}
		if($default_files) {
		?>
		<div class="d-flex flex-wrap justify-content-center connection-files mt-2">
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
			?>
		</div>
		<?php 
		}

		if($connection_data['file1'] || $connection_data['file2'] || $connection_data['file3'] || $connection_data['file4'] || $connection_data['file5']) {
		?>
		<div class="d-flex flex-wrap justify-content-center connection-files mt-2">
			<?php
			if($connection_data['file1']) {
				$file_url = wp_get_attachment_url($connection_data['file1']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 1</a>
				<?php
			}
			if($connection_data['file2']) {
				$file_url = wp_get_attachment_url($connection_data['file2']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 2</a>
				<?php
			}
			if($connection_data['file3']) {
				$file_url = wp_get_attachment_url($connection_data['file3']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 3</a>
				<?php
			}
			if($connection_data['file4']) {
				$file_url = wp_get_attachment_url($connection_data['file4']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 4</a>
				<?php
			}
			if($connection_data['file5']) {
				$file_url = wp_get_attachment_url($connection_data['file5']);
				?>
				<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 5</a>
				<?php
			}
			?>
		</div>
		<?php 
		}

		$response['info'] = ob_get_clean();
		
		return $this->ok( $response );
	}

	public function update_connection(\WP_REST_Request $request) {
		$ocontractor = $request->has_param('ocontractor')?absint($request->get_param('ocontractor')):0;
		$connection = $request->has_param('connection')?absint($request->get_param('connection')):0;

		$ocontractor_term = get_term_by( 'term_id', $ocontractor, 'ocontractor' );
		$connection_post = get_post($connection);
		
		if ($ocontractor_term === false) {
			return $this->error( 'rest_ocontractor_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$connection_post || $connection_post->post_type !== 'connection') {
			return $this->error( 'rest_connection_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$connection_content = $request->has_param('connection_content')?wp_kses_post($request->get_param('connection_content')):'';
		$connection_note = $request->has_param('connection_note')?sanitize_text_field($request->get_param('connection_note')):'';
		$connection_zalo = $request->has_param('connection_zalo')?sanitize_text_field($request->get_param('connection_zalo')):'';
		$connection_media = $request->has_param('connection_media')?sanitize_url($request->get_param('connection_media')):'';
		
		$connection_file_id = $request->has_param('connection_file_id')?absint($request->get_param('connection_file_id')):'';
		
		$connection_proc1_label = $request->has_param('connection_proc1_label')?sanitize_text_field($request->get_param('connection_proc1_label')):'';
		$connection_proc1 = $request->has_param('connection_proc1')?sanitize_text_field($request->get_param('connection_proc1')):'';
		$connection_proc2_label = $request->has_param('connection_proc2_label')?sanitize_text_field($request->get_param('connection_proc2_label')):'';
		$connection_proc2 = $request->has_param('connection_proc2')?sanitize_text_field($request->get_param('connection_proc2')):'';
		$connection_proc3_label = $request->has_param('connection_proc3_label')?sanitize_text_field($request->get_param('connection_proc3_label')):'';
		$connection_proc3 = $request->has_param('connection_proc3')?sanitize_text_field($request->get_param('connection_proc3')):'';
		$connection_proc4_label = $request->has_param('connection_proc4_label')?sanitize_text_field($request->get_param('connection_proc4_label')):'';
		$connection_proc4 = $request->has_param('connection_proc4')?sanitize_text_field($request->get_param('connection_proc4')):'';

		$connection_phone1 = $request->has_param('connection_phone1')?sanitize_text_field($request->get_param('connection_phone1')):'';
		$connection_phone2 = $request->has_param('connection_phone2')?sanitize_text_field($request->get_param('connection_phone2')):'';
		$connection_phone3 = $request->has_param('connection_phone3')?sanitize_text_field($request->get_param('connection_phone3')):'';
		$connection_phone4 = $request->has_param('connection_phone4')?sanitize_text_field($request->get_param('connection_phone4')):'';
		$connection_phone5 = $request->has_param('connection_phone5')?sanitize_text_field($request->get_param('connection_phone5')):'';

		$connection_file1 = $request->has_param('connection_file1')?absint($request->get_param('connection_file1')):'';
		$connection_file2 = $request->has_param('connection_file2')?absint($request->get_param('connection_file2')):'';
		$connection_file3 = $request->has_param('connection_file3')?absint($request->get_param('connection_file3')):'';
		$connection_file4 = $request->has_param('connection_file4')?absint($request->get_param('connection_file4')):'';
		$connection_file5 = $request->has_param('connection_file5')?absint($request->get_param('connection_file5')):'';

		$connection_images = $request->has_param('connection_images')?array_map('absint',$request->get_param('connection_images')):'';
		
		$data = $this->get_data($ocontractor);
		$connection_data = $this->item_data_from_data($connection, $data);

		$new_connection_data = [
			'content' => $connection_content,
			'proc1_label' => $connection_proc1_label,
			'proc1' => $connection_proc1,
			'proc2_label' => $connection_proc2_label,
			'proc2' => $connection_proc2,
			'proc3_label' => $connection_proc3_label,
			'proc3' => $connection_proc3,
			'proc4_label' => $connection_proc4_label,
			'proc4' => $connection_proc4,
			'phone1' => $connection_phone1,
			'phone2' => $connection_phone2,
			'phone3' => $connection_phone3,
			'phone4' => $connection_phone4,
			'phone5' => $connection_phone5,
			'note' => $connection_note,
			'zalo' => $connection_zalo,
			'media' => $connection_media,
			'file1' => $connection_file1,
			'file2' => $connection_file2,
			'file3' => $connection_file3,
			'file4' => $connection_file4,
			'file5' => $connection_file5,
			'images' => $connection_images,
			'file_id' => ($connection_file_id!=0)?$connection_file_id:'',
		];

		if($new_connection_data['file_id']=='' || $new_connection_data['file_id']==0) {
			if(isset($connection_data['file_id']) && $connection_data['file_id']) wp_delete_attachment($connection_data['file_id'], true);
		}

		$data[$connection] = $new_connection_data;

		$this->set_data($ocontractor, $data);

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

		$ocontractor = $request->has_param('ocontractor')?absint($request->get_param('ocontractor')):0;
		$connection = $request->has_param('connection')?absint($request->get_param('connection')):0;

		$ocontractor_term = get_term_by( 'term_id', $ocontractor, 'ocontractor' );
		$connection_post = get_post($connection);
		
		if ($ocontractor_term === false) {
			return $this->error( 'rest_ocontractor_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$connection_post || $connection_post->post_type !== 'connection') {
			return $this->error( 'rest_connection_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$uploadId = preg_replace('/[^a-zA-Z0-9_]/', '', $request->get_param('uploadId'));
		$chunkIndex = intval($request->get_param('chunkIndex'));
		$totalChunks = intval($request->get_param('totalChunks'));
		$fileName = sanitize_file_name($request->get_param('fileName'));
		// BẢO MẬT: kiểm tra đuôi file TRƯỚC khi ghép. File ghép nằm trong uploads/combine/ (public),
		// nếu nhận cả .php thì có thể bị thực thi. wp_check_filetype dùng danh sách MIME WordPress cho phép.
		$hv_filetype = wp_check_filetype( $fileName );
		if ( empty( $hv_filetype['ext'] ) ) {
			return $this->error( 'rest_invalid_file_type', 'Định dạng tệp không được phép tải lên.', 415 );
		}

		$target = CHUNK_TEMP_DIR.$uploadId.'.part'.$chunkIndex;
		@move_uploaded_file($request->get_file_params()['file']['tmp_name'], $target);

		// Ghép nếu là chunk cuối
		if ($chunkIndex + 1 == $totalChunks) {
			$final_path = COMBINE_DIR.$fileName;
			$out = fopen($final_path, 'wb');
			for ($i = 0; $i < $totalChunks; $i++) {
				$chunk_path = CHUNK_TEMP_DIR.$uploadId.'.part'.$i;
				fwrite($out, file_get_contents($chunk_path));
				unlink($chunk_path);
			}
			fclose($out);

			// ĐĂNG KÝ FILE VÀO MEDIA LIBRARY
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';

			$filetype = wp_check_filetype($fileName, null);

			$file = [
				'name'     => $fileName, // ex: wp-header-logo.png
				'type'     => $filetype['type'],
				'tmp_name' => $final_path,
				'error'    => 0,
				'size'     => filesize( $final_path ),
			];

			// Move the temporary file into the uploads directory.
			$attach_id = media_handle_sideload( $file, 0 );
			if ( is_wp_error( $attach_id ) && isset( $final_path ) && file_exists( $final_path ) ) {
				@unlink( $final_path ); // không để file rác/nguy hiểm nằm lại trong combine/
			}

			if(!($attach_id instanceof \WP_Error)) {
				$data = $this->get_data($ocontractor);
				$connection_data = $this->item_data_from_data($connection, $data);

				if($connection_data['file_id']) wp_delete_attachment($connection_data['file_id'], true);

				$connection_data['file_id'] = $attach_id;

				$data[$connection] = $connection_data;

				$this->set_data($ocontractor, $data);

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
		$ocontractor = $request->has_param('ocontractor')?absint($request->get_param('ocontractor')):0;
		$connection = $request->has_param('connection')?absint($request->get_param('connection')):0;

		$ocontractor_term = get_term_by( 'term_id', $ocontractor, 'ocontractor' );
		$connection_post = get_post($connection);
		
		if ($ocontractor_term === false) {
			return $this->error( 'rest_ocontractor_not_found', 'Chủ đầu tư không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		if (!$connection_post || $connection_post->post_type !== 'connection') {
			return $this->error( 'rest_connection_not_found', 'Phần tử không tồn tại hoặc đã bị xóa trước đó.', 404 );
		}

		$connection_data = $this->get_connection_data($connection, $ocontractor);

		$file_url = (isset($connection_data['file_id']) && $connection_data['file_id']!='')?wp_get_attachment_url($connection_data['file_id']):'';

		ob_start();
		?>
		<form id="frm-edit-connection" method="POST" action="" enctype="multipart/form-data">
			<input type="hidden" id="ocontractor" name="ocontractor" value="<?=$ocontractor?>">
			<input type="hidden" id="connection" name="connection" value="<?=$connection?>">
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
							wp_editor( $connection_data['content'], 'connection_content', $settings);
							?>
							<input type="hidden" id="connection_content_settings" value="<?=esc_attr(json_encode($settings))?>">
						</div>
					</div>
				</div>
				<div class="col-lg-5">
					<div class="h-100">
						<div class="mb-3 sticky-top">
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($connection_data['proc1_label']!='')?esc_html($connection_data['proc1_label']):''; ?>" name="connection_proc1_label" id="connection_proc1_label" placeholder="Ghi chú ngày 1">
								<input class="form-control" type="date" value="<?php echo ($connection_data['proc1']!='')?esc_html(date('Y-m-d', strtotime($connection_data['proc1']))):''; ?>" name="connection_proc1" id="connection_proc1">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($connection_data['proc2_label']!='')?esc_html($connection_data['proc2_label']):''; ?>" name="connection_proc2_label" id="connection_proc2_label" placeholder="Ghi chú ngày 2">
								<input class="form-control" type="date" value="<?php echo ($connection_data['proc2']!='')?esc_html(date('Y-m-d', strtotime($connection_data['proc2']))):''; ?>" name="connection_proc2" id="connection_proc2">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($connection_data['proc3_label']!='')?esc_html($connection_data['proc3_label']):''; ?>" name="connection_proc3_label" id="connection_proc3_label" placeholder="Ghi chú ngày 3">
								<input class="form-control" type="date" value="<?php echo ($connection_data['proc3']!='')?esc_html(date('Y-m-d', strtotime($connection_data['proc3']))):''; ?>" name="connection_proc3" id="connection_proc3">
							</div>
							<div class="mb-3">
								<input class="form-control mb-2" type="text" value="<?php echo ($connection_data['proc4_label']!='')?esc_html($connection_data['proc4_label']):''; ?>" name="connection_proc4_label" id="connection_proc4_label" placeholder="Ghi chú ngày 4">
								<input class="form-control" type="date" value="<?php echo ($connection_data['proc4']!='')?esc_html(date('Y-m-d', strtotime($connection_data['proc4']))):''; ?>" name="connection_proc4" id="connection_proc4">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 1
								<input type="text" id="connection_phone1" name="connection_phone1" class="form-control" value="<?php echo esc_attr($connection_data['phone1']); ?>">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 2
								<input type="text" id="connection_phone2" name="connection_phone2" class="form-control" value="<?php echo esc_attr($connection_data['phone2']); ?>">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 3
								<input type="text" id="connection_phone3" name="connection_phone3" class="form-control" value="<?php echo esc_attr($connection_data['phone3']); ?>">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 4
								<input type="text" id="connection_phone4" name="connection_phone4" class="form-control" value="<?php echo esc_attr($connection_data['phone4']); ?>">
							</div>
							<div class="mb-3">
								Tên - Số điện thoại 5
								<input type="text" id="connection_phone5" name="connection_phone5" class="form-control" value="<?php echo esc_attr($connection_data['phone5']); ?>">
							</div>
							<div class="mb-3">
								Người kết nối
								<input type="text" id="connection_note" name="connection_note" class="form-control" value="<?php echo esc_attr($connection_data['note']); ?>">
							</div>
							<div class="mb-3">
								Link nhóm zalo
								<input type="text" id="connection_zalo" name="connection_zalo" class="form-control" value="<?php echo esc_attr($connection_data['zalo']); ?>">
							</div>
							<div class="mb-3">
								Link media
								<input type="text" id="connection_media" name="connection_media" class="form-control" value="<?php echo ($connection_data['media'])?esc_url($connection_data['media']):''; ?>">
							</div>
							<div class="mb-3">
								File 1
								<div class="connection-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="connection_file" name="connection_file1" value="<?php echo ($connection_data['file1'])?absint($connection_data['file1']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($connection_data['file1']) {
												echo esc_html(basename(wp_get_attachment_url($connection_data['file1'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($connection_data['file1'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger connection_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 2
								<div class="connection-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="connection_file" name="connection_file2" value="<?php echo ($connection_data['file2'])?absint($connection_data['file2']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($connection_data['file2']) {
												echo esc_html(basename(wp_get_attachment_url($connection_data['file2'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($connection_data['file2'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger connection_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 3
								<div class="connection-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="connection_file" name="connection_file3" value="<?php echo ($connection_data['file3'])?absint($connection_data['file3']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($connection_data['file3']) {
												echo esc_html(basename(wp_get_attachment_url($connection_data['file3'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($connection_data['file3'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger connection_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 4
								<div class="connection-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="connection_file" name="connection_file4" value="<?php echo ($connection_data['file4'])?absint($connection_data['file4']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($connection_data['file4']) {
												echo esc_html(basename(wp_get_attachment_url($connection_data['file4'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($connection_data['file4'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger connection_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
							<div class="mb-3">
								File 5
								<div class="connection-file-upload-wrap d-flex border p-1">
									<input type="hidden" class="connection_file" name="connection_file5" value="<?php echo ($connection_data['file5'])?absint($connection_data['file5']):''; ?>">
									<div class="flex-grow-1 file_preview">
										<div class="d-flex align-items-start flex-wrap">
											<span class="filename">
											<?php
											if($connection_data['file5']) {
												echo esc_html(basename(wp_get_attachment_url($connection_data['file5'])));
											}
											?>
											</span>
											<a href="#" class="fileremove text-red ms-2<?php echo ($connection_data['file5'])?'':' hide'; ?>"><span class="dashicons dashicons-dismiss"></span></a>
										</div>
									</div>
									<div class=""><button type="button" class="btn btn-sm btn-danger connection_file_upload_button text-nowrap">Tải lên</button></div>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div class="mb-3">
					Slice ảnh
					<div class="upload_images_wrap border p-1">
						<div class="upload_images d-flex flex-wrap">
						<?php
						if($connection_data['images']) {
							foreach ($connection_data['images'] as $attachment_id) {
								?>
								<div class="upload_image border m-1 position-relative">
									<input type="hidden" class="upload_image_input" data-name="connection_images[]" name="connection_images[]" value="<?=absint($attachment_id)?>">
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
							<input type="hidden" class="upload_image_input" data-name="connection_images[]" value="">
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
								<input type="hidden" id="connection_file_id" name="connection_file_id" value="<?=esc_attr($connection_data['file_id'])?>">
								<div class="input-group input-group-sm">
									<div class="form-control text-truncate">
										<?php
										if($file_url) {
											echo esc_html(basename($file_url));
										}
										?>	
									</div>
									<button class="btn btn-sm btn-warning" id="connection_remove_file" type="button" <?php disabled( '', $file_url, true ); ?>>Xóa file</button>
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
						<label class="col d-block ps-5" for="connection_file">
							<div class="input-group input-group-sm">
								<div class="form-control text-nowrap text-truncate">Chọn file cần tải lên</div>
								<span class="btn btn-primary">Bấm tải lên</span>
							</div>
							<div style="width: 0;height: 0;overflow: hidden;">
								<input type="file" id="connection_file" name="connection_file" class="form-control">
							</div>
						</label>
					</div>
				</div>
			</div>
			<div id="edit-connection-response" class="text-center"></div>
			<div class="mb-3">
				<button type="submit" class="btn btn-lg btn-danger text-uppercase fw-bold text-yellow text-nowrap d-block w-100" id="edit-connection-submit">Lưu lại</button>
			</div>
		</form>
		<?php
		$form = ob_get_clean();

		return $this->ok( [
					'form' => $form
				] );
	}

	public function get_default_data($connection) {
		return [
			'content' => fw_get_db_post_option($connection, 'connection_content'),
			'content_voice' => fw_get_db_post_option($connection, 'connection_content_voice'),
			'phone' => fw_get_db_post_option($connection, 'connection_phone'),
			'note' => fw_get_db_post_option($connection, 'connection_note'),
			'zalo' => fw_get_db_post_option($connection, 'connection_zalo'),
			'url' => fw_get_db_post_option($connection, 'connection_url'),
			'pcpath' => fw_get_db_post_option($connection, 'connection_pcpath'),
			// File mặc định khai báo trong options/posts/connection.php là connection_file1..5
			// (trước đây đọc nhầm connection_url1..5 do chép code => view luôn báo thiếu khóa 'fileN').
			'file1' => fw_get_db_post_option($connection, 'connection_file1'),
			'file2' => fw_get_db_post_option($connection, 'connection_file2'),
			'file3' => fw_get_db_post_option($connection, 'connection_file3'),
			'file4' => fw_get_db_post_option($connection, 'connection_file4'),
			'file5' => fw_get_db_post_option($connection, 'connection_file5'),
		];
	}

	public function get_data($ocontractor) {
		$data = get_term_meta($ocontractor, 'connection', true);
		if(!is_array($data)) $data = [];
		return $data;
	}

	public function set_data($ocontractor, $data) {
		return update_term_meta( $ocontractor, 'connection', $data );
	}

	public function get_connection_data($connection, $ocontractor) {
		$data = $this->get_data($ocontractor);
		return $this->item_data_from_data($connection, $data);
	}

	public function edit_modal() {
		$this->modal( 'edit-connection', [ 'static' => true ] );
		$this->modal( 'connection-data', [ 'body' => 'Đang tải...' ] );
	}

}
