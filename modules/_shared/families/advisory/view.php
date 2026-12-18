<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$shortcode = $this; // module hiện tại (View_Module::render)

/**
 * @var array $atts
 */
// mục ngữ cảnh đang xem (term), xem HV_Advisory_Family_Module::ctx()
$current_ctx = isset($GLOBALS[$this->ctx('global')]) ? $GLOBALS[$this->ctx('global')] : null;

$item_class_dup = $this->family_arg('item_class_dup'); // advisory: class <slug>-item-<id> lặp 2 lần (giữ nguyên HTML cũ)

$item_cats = get_terms(['taxonomy' => $this->taxonomy(),'parent'=>0]);

if($item_cats && $current_ctx) {

	$item_show = get_term_meta($current_ctx->term_id, ($this->slug . '_show'), true);
	if(empty($item_show)) $item_show = [];

	$item_removed = get_term_meta($current_ctx->term_id, ($this->slug . '_removed'), true);
	if(empty($item_removed)) $item_removed = [];

	$data = $shortcode->get_data($current_ctx->term_id);

	?>
	<div class="fw-shortcode-<?=$this->slug?>s">
		<div class="accordion">
		<?php
		foreach ($item_cats as $key => $value) {
		?>
		<section class="accordion-item mb-3">
			<h2 class="accordion-header" id="accordion-header-<?=$value->term_id?>">
				<button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#panels-<?=$value->term_id?>" aria-expanded="true" aria-controls="panels-<?=$value->term_id?>"><?=esc_html($value->name)?></button>
			</h2>
			<div id="panels-<?=$value->term_id?>" class="accordion-collapse collapse show">
  				<div class="accordion-body">
					<div class="row items justify-content-center<?php if(!wp_is_mobile()) { ?> <?=$this->slug?>-sortable<?php } ?>">
					<?php
					$items = get_posts([
						'post_type' => $this->post_type(),
						'posts_per_page' => -1,
						'post_status' => 'publish',
						'fields' => 'ids',
						'tax_query' => [
							'cat' => [
								'taxonomy' => $this->taxonomy(),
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

							$item_data = $shortcode->item_data_from_data($item_id, $data);

							$item_class = '';

							if(in_array($item_id, $item_show)) {
								$item_class .= ' active';
							}

							if(in_array($item_id, $item_removed)) {
								$item_class .= ' removed';
							}
							?>
							<div class="col-lg-3 col-md-6 <?=$this->slug?>-item <?=$this->slug?>-item-<?=$item_id?><?php if($item_class_dup) echo ' '.$this->slug.'-item-'.$item_id; ?> mb-4<?=$item_class?>" data-id="<?=$item_id?>">
								<div class="<?=$this->slug?> <?=$this->slug?>-<?=$item_id?> border border-dark h-100 bg-black position-relative pb-5">
									<div class="row g-0 progressing-bar <?=$this->slug?>-progress text-center text-yellow">
										<div class="col <?=$this->slug?>-proc1">
										<?php
										if($item_data['proc1']!='') {
											?>
											<div class="bg-danger" title="<?=esc_attr($item_data['proc1_label'])?>">
												<?php echo esc_html(date('d/m', strtotime($item_data['proc1']))); ?>
											</div>
											<?php
										}
										?>
										</div>
										<div class="col <?=$this->slug?>-proc2">
											<?php
											if($item_data['proc2']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($item_data['proc2_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($item_data['proc2']))); ?>
												</div>
												<?php
											}
											?>
										</div>
										<div class="col <?=$this->slug?>-proc3">
											<?php
											if($item_data['proc3']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($item_data['proc3_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($item_data['proc3']))); ?>
												</div>
												<?php
											}
											?>
										</div>
										<div class="col <?=$this->slug?>-proc4">
											<?php
											if($item_data['proc4']!='') {
												?>
												<div class="bg-danger" title="<?=esc_attr($item_data['proc4_label'])?>">
													<?php echo esc_html(date('d/m', strtotime($item_data['proc4']))); ?>
												</div>
												<?php
											}
											?>
										</div>	
									</div>
									<div class="<?=$this->slug?>-thumbnail position-relative">
										<div class="<?=$this->slug?>-images position-absolute w-100 h-100<?php echo ($item_data['images'])?' z-2':''; ?>">
											<?php
											if($item_data['images']) {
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
											}
											?>
										</div>
										<div class="<?=$this->slug?>-control position-absolute top-0 start-0 p-1 z-3 d-flex flex-wrap">
											<div class="<?=$this->slug?>-default-content">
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
											<div class="<?=$this->slug?>-content">
											<?php
										
											if($item_data['content']!='') {
												$content = '<div class="copy-text">'.wp_format_content($item_data['content']).'</div><div class="text-end mb-3"><a class="zalo-copy btn btn-sm btn-primary" href="#">Copy</a></div>';
												?>
												<button type="button" class="btn-shadow btn btn-sm btn-danger fw-bold me-1" data-bs-toggle="popover" data-bs-title="Nội dung áp dụng" data-bs-content="<?=esc_attr($content)?>" data-bs-html="true" data-bs-sanitize="false">ÁP DỤNG</button>
												<?php
											}
											?>
											</div>
											<div class="w-100 mt-2">
												<div class="file-download">
												<?php
												if($item_data['file_id']!='') {
													$attachment_url = wp_get_attachment_url($item_data['file_id']);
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
										<div class="thumbnail-image position-absolute w-100 h-100 start-0 top-0 border-top border-bottom border-dark">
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

										<div class="<?=$this->slug?>-control position-absolute bottom-0 end-0 m-1 z-3">
										<?php if(current_user_can('edit_'.$this->slug.'s')) { ?>
											<div class="d-flex mt-2 justify-content-end">
												<button class="<?=$this->slug?>-data btn btn-sm btn-info ms-1 dashicons-before dashicons-info-outline" type="button" data-bs-toggle="modal" data-bs-target="#<?=$this->slug?>-data" data-<?=$this->slug?>="<?=$item_id?>" data-<?=$this->slug?>-title="<?php echo esc_attr(get_the_title( $item_id )); ?>">
												</button>
											</div>
											<div class="d-flex mt-2 justify-content-end">
												<button class="<?=$this->slug?>-toggle btn btn-sm btn-danger ms-1" type="button" data-<?=esc_attr($this->ctx('param'))?>="<?=$current_ctx->term_id?>" data-<?=$this->slug?>="<?=$item_id?>" data-<?=$this->slug?>-title="<?php echo esc_attr(get_the_title( $item_id )); ?>" title="<?php echo (in_array($item_id, $item_removed))?'Sử dụng':'Loại bỏ'; ?>"></button>

												<button class="<?=$this->slug?>-show btn btn-sm btn-danger text-yellow ms-1" type="button" data-<?=esc_attr($this->ctx('param'))?>="<?=$current_ctx->term_id?>" data-<?=$this->slug?>="<?=$item_id?>" data-<?=$this->slug?>-title="<?php echo esc_attr(get_the_title( $item_id )); ?>" title="Ẩn/Hiện"></button>

												<a href="<?php echo esc_url( get_edit_post_link( $item_id ) ); ?>" class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" target="blank" title="Sửa chi tiết"><span class="dashicons dashicons-edit-page"></span></a>
											
												<button type="button" class="btn btn-sm btn-danger btn-shadow text-yellow fw-bold ms-1" data-bs-toggle="modal" data-bs-target="#edit-<?=$this->slug?>" data-<?=esc_attr($this->ctx('param'))?>="<?=$current_ctx->term_id?>" data-<?=$this->slug?>="<?=$item_id?>" data-<?=$this->slug?>-title="<?php echo esc_attr(get_the_title( $item_id )); ?>"><span class="dashicons dashicons-edit" title="Sửa nhanh"></span></button>
											</div>
										<?php } ?>
										</div>
										
										<div class="<?=$this->slug?>-control zalo-link position-absolute top-0 end-0 p-1 d-flex z-3">
										<?php if($item_data['zalo']) { ?>
											<a class="btn btn-sm btn-danger btn-shadow fw-bold ms-1" href="<?=esc_url($item_data['zalo'])?>" target="_blank">Zalo</a>
										<?php } ?>
										<?php if($default_data['zalo']) { ?>
											<a class="btn btn-sm btn-primary btn-shadow fw-bold ms-1" href="<?=esc_url($default_data['zalo'])?>" target="_blank">Zalo</a>
										<?php } ?>
										</div>

										<div class="<?=$this->slug?>-control position-absolute start-0 bottom-0 p-1 z-3">
											<div class="d-flex mt-2">
												<?php
												if($default_data['url']) {
													$url_parse = parse_url($default_data['url']);
													if(isset($url_parse['path'])) {
														$folder_cat_slug = str_replace('/folder/', '', $url_parse['path']);
														?>
														<a class="media_url btn btn-sm btn-secondary btn-shadow fw-bold me-1" href="<?=esc_url($default_data['url'])?>" data-host="<?=esc_attr($url_parse['host'])?>" data-slug="<?=esc_attr($folder_cat_slug)?>" target="_blank">Media Gốc</a>
														<?php
													}
												}
												?>
											</div>
											<div class="d-flex mt-2">
												<div class="<?=$this->slug?>-media me-1">
												<?php
												if($item_data['url0']) {
													$url_parse = parse_url($item_data['url0']);
													if(isset($url_parse['path'])) {
														$folder_cat_slug = str_replace('/folder/', '', $url_parse['path']);
														?>
														<a class="media_url media_url_specific btn btn-sm btn-secondary btn-shadow fw-bold" href="<?=esc_url($item_data['url0'])?>" data-host="<?=esc_attr($url_parse['host'])?>" data-slug="<?=esc_attr($folder_cat_slug)?>" target="_blank">Media</a>
														<?php
													}
												}
												?>
												</div>
												<?php if($default_data['pcpath']) { ?>
													<a class="btn btn-sm btn-primary btn-shadow fw-bold me-1" href="openfolder://open?path=<?=esc_attr($default_data['pcpath'])?>" target="_blank">Thư mục</a>
												<?php } ?>
											</div>
										</div>
									</div>
									<div class="<?=$this->slug?>-info text-center px-1 pb-2">
										<div class="<?=$this->slug?>-title pt-3 mb-1 fs-5 text-green text-uppercase">
											<?php echo esc_html(get_the_title( $item_id )); ?>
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
										?>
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