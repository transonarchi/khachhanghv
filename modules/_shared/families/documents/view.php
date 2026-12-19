<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

/**
 * View chung của nhóm documents (Hồ sơ thiết kế, Cộng tác). Tên riêng lấy theo post type: xem class-documents-family.php
 *
 * @var HV_Documents_Family_Module $this
 */
$shortcode = $this; // module hiện tại (View_Module::render)
$pt = $this->post_type();

/**
 * @var array $atts
 */
global $current_client;

$item_cats = get_terms(['taxonomy' => $pt.'_cat','parent'=>0]);

if($item_cats && $current_client) {
	
	$item_hide = get_term_meta($current_client->term_id, $pt.'_hide', true);
	if(empty($item_hide)) $item_hide = [];

	$item_removed = get_term_meta($current_client->term_id, $pt.'_removed', true);
	if(empty($item_removed)) $item_removed = [];

	?>
	<div class="fw-shortcode-<?=esc_attr($this->slug)?>">
		<div class="accordion">
		<?php
		foreach ($item_cats as $key => $value) {
		?>
		<section class="accordion-item mb-3">
			<h2 class="accordion-header" id="accordion-header-<?=$value->term_id?>">
				<button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#panels-<?=$key?>" aria-expanded="true" aria-controls="panels-<?=$key?>"><?=esc_html($value->name)?></button>
			</h2>
			<div id="panels-<?=$key?>" class="accordion-collapse collapse show">
  				<div class="accordion-body">
					<div class="row items justify-content-center<?php if(!wp_is_mobile()) { ?> <?=$pt?>-sortable<?php } ?>">
					<?php
					$items = get_posts([
						'post_type' => $pt,
						'posts_per_page' => -1,
						'post_status' => 'publish',
						'fields' => 'ids',
						'tax_query' => [
							'cat' => [
								'taxonomy' => $pt.'_cat',
								'field' => 'id',
								'terms' => [$value->term_id]
							]
						],
						'orderby' => [
							'menu_order' => 'ASC',
							'date' => 'DESC',
							'ID' => 'DESC'
						]
					]);
					if($items) {
						foreach($items as $item_id) {
							
							$default_data = $shortcode->get_default_data($item_id);
							$item_data = $shortcode->get_item_data($item_id, $current_client->term_id);
							
							$item_class = '';

							if(in_array($item_id, $item_hide)) {
								$item_class .= ' active';
							}

							if(in_array($item_id, $item_removed)) {
								$item_class .= ' removed';
							}
							?>
							<div class="col-lg-3 col-md-6 <?=$pt?>-item <?=$pt?>-item-<?=$item_id?> mb-4<?=$item_class?>" data-id="<?=$item_id?>">
								<div class="<?=$pt?> <?=$pt?>-<?=$item_id?> border border-dark h-100 bg-black position-relative pb-5">
									<div class="row g-0 progressing-bar <?=$pt?>-progress text-center text-yellow">
										<div class="col <?=$pt?>-required">
										<?php
										if($item_data['required']!='') {
											?>
											<div class="bg-danger" title="<?=esc_attr($item_data['required_label'])?>">
												<?php echo esc_html(date('d/m', strtotime($item_data['required']))); ?>
											</div>
											<?php
										}
										?>
										</div>
										<div class="col <?=$pt?>-created">
											<?php
											if($item_data['created']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($item_data['created_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($item_data['created']))); ?>
												</div>
												<?php
											}
											?>
										</div>
										<div class="col <?=$pt?>-completed">
											<?php
											if($item_data['completed']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($item_data['completed_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($item_data['completed']))); ?>
												</div>
												<?php
											}
											?>
										</div>
										<div class="col <?=$pt?>-sent">
											<?php
											if($item_data['sent']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($item_data['sent_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($item_data['sent']))); ?>
												</div>
												<?php
											}
											?>
										</div>
									</div>
									<div class="<?=$pt?>-thumbnail position-relative">
										<div class="<?=$pt?>-control position-absolute top-0 start-0 p-1 z-3 d-flex flex-wrap">
											<div class="<?=$pt?>-require-content">
											<?php
											if($default_data['content']!='') {
												$item_content = '<div class="copy-text">'.wp_format_content($default_data['content']).'</div><div class="text-end mb-3">';

												if(isset($default_data['content_voice']['attachment_id'])) {
													$item_content .= '<div class="require-content-voice d-flex">'.wp_audio_shortcode(['src'=>$default_data['content_voice']['url'], 'preload'  => 'none', 'class'=>'wp-audio-shortcode', 'style'=>'width: 300px;']);

													$item_content .= '<a href="'.admin_url("admin-ajax.php").'?action=force_download_attachment&id='.$default_data['content_voice']['attachment_id'].'" download class="audio-download d-flex align-items-center px-2 text-white"><span class="dashicons dashicons-download" target="_blank"></span></a></div>';
												}

												$item_content .= '<a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
												?>
												<button type="button" class="btn-shadow btn btn-sm btn-primary fw-bold me-1" data-bs-toggle="popover"<?php echo (isset($default_data['content_voice']['attachment_id']))?' data-bs-custom-class="popover-has-voice"':''?> data-bs-title="Nội dung yêu cầu" data-bs-content="<?=esc_attr($item_content)?>" data-bs-html="true" data-bs-sanitize="false">Đề bài</button>
												<?php
											}
											?>
											</div>
											<div class="required-content">
											<?php
											if($item_data['required_content']!='') {
												$required_content = '<div class="copy-text">'.wp_format_content($item_data['required_content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
												?>
												<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($required_content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
												<?php
											}
											?>
											</div>
											<div class="w-100 mt-2">
												<div class="attachment-download">
												<?php
												if($item_data['attachment_id']!='') {
													$attachment_url = wp_get_attachment_url($item_data['attachment_id']);
													if($attachment_url) {
													?>
													<a class="btn-shadow btn btn-sm btn-danger fw-bold me-1" href="<?=esc_url($attachment_url)?>" target="_blank">TẢI FILE</a>
													<?php
													}
												}
												?>
												</div>
											</div>
										</div>

										<div class="thumbnail-image position-absolute w-100 h-100 start-0 top-0 border-bottom border-top border-dark">
											<?php
											if(has_post_thumbnail( $item_id )) {
												echo get_the_post_thumbnail( $item_id, 'full' );
											} else {
												?>
												<div class="thumbnail-title d-flex w-100 h-100 align-items-center text-center justify-content-center">
													<?=nl2br(esc_textarea(get_post_meta($item_id, '_thumbnail_title', true)))?>
												</div>
												<?php
											}
											?>
										</div>
										
										<div class="<?=$pt?>-control position-absolute bottom-0 start-0 m-1 d-flex">
											<?php if($default_data['url']) { ?>
											<a class="btn btn-sm btn-primary btn-shadow fw-bold me-1" href="<?=esc_url($default_data['url'])?>" target="_blank">Gốc</a>
											<?php } ?>
											<?php if($default_data['pcpath']) { ?>
											<a class="btn btn-sm btn-primary btn-shadow fw-bold me-1" href="openfolder://open?path=<?=esc_attr($default_data['pcpath'])?>" target="_blank">Thư mục</a>
											<?php } ?>
										</div>

										<div class="<?=$pt?>-control position-absolute bottom-0 end-0 m-1">
										<?php if(current_user_can($this->cap_edit())) { ?>
											<div class="d-flex mt-2 justify-content-end">
												<button class="<?=$pt?>-data btn btn-sm btn-info ms-1 dashicons-before dashicons-info-outline" type="button" data-bs-toggle="modal" data-bs-target="#<?=$pt?>-data" data-<?=$pt?>="<?=$item_id?>" data-<?=$pt?>-title="<?php echo esc_attr(get_the_title( $item_id )); ?>">
												</button>
											</div>
											<div class="d-flex mt-2 justify-content-end">
												<button class="<?=$pt?>-toggle btn btn-sm btn-danger text-yellow ms-1" type="button" data-client="<?=$current_client->term_id?>" data-<?=$pt?>="<?=$item_id?>" data-<?=$pt?>-title="<?php echo esc_attr(get_the_title( $item_id )); ?>" title="<?php echo (in_array($item_id, $item_removed))?'Sử dụng':'Loại bỏ'; ?>"></button>

												<button class="<?=$pt?>-hide btn btn-sm btn-danger text-yellow ms-1" type="button" data-client="<?=$current_client->term_id?>" data-<?=$pt?>="<?=$item_id?>" data-<?=$pt?>-title="<?php echo esc_attr(get_the_title( $item_id )); ?>" title="Ẩn/Hiện"></button>
												
												<a href="<?php echo esc_url( get_edit_post_link( $item_id ) ); ?>" class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" target="blank" title="Sửa chi tiết"><span class="dashicons dashicons-edit-page"></span></a>

												<button type="button" class="btn btn-sm btn-danger btn-shadow text-yellow fw-bold ms-1" data-bs-toggle="modal" data-bs-target="#edit-<?=$pt?>" data-client="<?=$current_client->term_id?>" data-<?=$pt?>="<?=$item_id?>" data-<?=$pt?>-title="<?php echo esc_attr(get_the_title( $item_id )); ?>"><span class="dashicons dashicons-edit" title="Sửa nhanh"></span></button>
											</div>
											<?php } ?>
										</div>
										
										<div class="<?=$pt?>-control zalo-link position-absolute top-0 end-0 p-1 d-flex">
										<?php if($item_data['zalo']) { ?>
											<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="<?=esc_url($item_data['zalo'])?>" target="_blank">Zalo</a>
										<?php } ?>
										<?php if($default_data['zalo']) { ?>
											<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="<?=esc_url($default_data['zalo'])?>" target="_blank">Zalo</a>
										<?php } ?>
										</div>
									</div>
									<div class="<?=$pt?>-info text-center px-1">
										<div class="<?=$pt?>-title pt-3 mb-1 fs-5 text-green text-uppercase">
											<?php echo esc_html(get_the_title( $item_id )); ?>
										</div>
										<?php
										if(!empty($default_data['file1']) || !empty($default_data['file2']) || !empty($default_data['file3']) || !empty($default_data['file4']) || !empty($default_data['file5']) || !empty($default_data['file6']) || !empty($default_data['file7']) || !empty($default_data['file8']) || !empty($default_data['file9']) || !empty($default_data['file10'])) {
											?>
											<div class="d-flex flex-wrap justify-content-center architecture-files mt-2">
												<?php
												if(!empty($default_data['file1'])) {
													$file_url = wp_get_attachment_url($default_data['file1']['attachment_id']);
													?>
													<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 1</a>
													<?php
												}
												if(!empty($default_data['file2'])) {
													$file_url = wp_get_attachment_url($default_data['file2']['attachment_id']);
													?>
													<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 2</a>
													<?php
												}
												if(!empty($default_data['file3'])) {
													$file_url = wp_get_attachment_url($default_data['file3']['attachment_id']);
													?>
													<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 3</a>
													<?php
												}
												if(!empty($default_data['file4'])) {
													$file_url = wp_get_attachment_url($default_data['file4']['attachment_id']);
													?>
													<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 4</a>
													<?php
												}
												if(!empty($default_data['file5'])) {
													$file_url = wp_get_attachment_url($default_data['file5']['attachment_id']);
													?>
													<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 5</a>
													<?php
												}
												if(!empty($default_data['file6'])) {
													$file_url = wp_get_attachment_url($default_data['file6']['attachment_id']);
													?>
													<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 6</a>
													<?php
												}
												if(!empty($default_data['file7'])) {
													$file_url = wp_get_attachment_url($default_data['file7']['attachment_id']);
													?>
													<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 7</a>
													<?php
												}
												if(!empty($default_data['file8'])) {
													$file_url = wp_get_attachment_url($default_data['file8']['attachment_id']);
													?>
													<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 8</a>
													<?php
												}
												if(!empty($default_data['file9'])) {
													$file_url = wp_get_attachment_url($default_data['file9']['attachment_id']);
													?>
													<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 9</a>
													<?php
												}
												if(!empty($default_data['file10'])) {
													$file_url = wp_get_attachment_url($default_data['file10']['attachment_id']);
													?>
													<a class="btn btn-sm btn-primary my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 10</a>
													<?php
												}
												?>
											</div>
										<?php } ?>
										
										<?php if($item_data['file0'] || $item_data['file1'] || $item_data['file2'] || $item_data['file3'] || $item_data['file4'] || $item_data['file5'] || $item_data['file6'] || $item_data['file7'] || $item_data['file8'] || $item_data['file9']) { ?>
										<div class="d-flex flex-wrap justify-content-center <?=$pt?>-files mt-2">
											<?php
											if($item_data['file0']) {
												$file_url = wp_get_attachment_url($item_data['file0']);
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 1</a>
												<?php
											}
											if($item_data['file1']) {
												$file_url = wp_get_attachment_url($item_data['file1']);
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 2</a>
												<?php
											}
											if($item_data['file2']) {
												$file_url = wp_get_attachment_url($item_data['file2']);
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 3</a>
												<?php
											}
											if($item_data['file3']) {
												$file_url = wp_get_attachment_url($item_data['file3']);
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 4</a>
												<?php
											}
											if($item_data['file4']) {
												$file_url = wp_get_attachment_url($item_data['file4']);
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 5</a>
												<?php
											}
											if($item_data['file5']) {
												$file_url = wp_get_attachment_url($item_data['file5']);
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 6</a>
												<?php
											}
											if($item_data['file6']) {
												$file_url = wp_get_attachment_url($item_data['file6']);
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 7</a>
												<?php
											}
											if($item_data['file7']) {
												$file_url = wp_get_attachment_url($item_data['file7']);
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 8</a>
												<?php
											}
											if($item_data['file8']) {
												$file_url = wp_get_attachment_url($item_data['file8']);
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 9</a>
												<?php
											}
											if($item_data['file9']) {
												$file_url = wp_get_attachment_url($item_data['file9']);
												?>
												<a class="btn btn-sm btn-danger my-1 mx-1" href="<?=esc_url($file_url)?>" target="_blank">File 10</a>
												<?php
											}
											?>
										</div>
										<?php } ?>

										<div class="d-flex flex-wrap justify-content-center <?=$pt?>-links mb-3">
										<?php
										if($item_data['link']) {
											?>
											<a class="btn btn-sm btn-danger my-1 mx-2" href="<?=esc_url($item_data['link'])?>" target="_blank">Xem chi tiết</a>
											<?php
										}
										if($item_data['pcpath']) {
											?>
											<a class="btn btn-sm btn-danger my-1 mx-1" href="openfolder://open?path=<?=esc_attr($item_data['pcpath'])?>" target="_blank">Thư mục PC</a>
											<?php
										}
										?>
										</div>
									</div>

									<button type="button" class="arrange-item btn btn-sm btn-warning dashicons-before dashicons-arrow-up-alt position-absolute start-0 bottom-0 ms-1 mb-1" data-direction="start" data-id="<?=$item_id?>" title="Đẩy lên đầu"></button>
									<button type="button" class="arrange-item btn btn-sm btn-warning dashicons-before dashicons-arrow-down-alt position-absolute end-0 bottom-0 me-1 mb-1" data-direction="end" data-id="<?=$item_id?>" title="Đẩy xuống cuối"></button>
								</div>
							</div>
					<?php }
					}
					?>
					</div>
				</div>
			</div>
		</section>
		<?php
		}
		?>
		</div>
	</div>
	<?php
}