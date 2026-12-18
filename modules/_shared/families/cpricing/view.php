<?php if ( ! defined( 'FW' ) ) {
	die( 'Forbidden' );
}

$shortcode = $this; // module hiện tại (View_Module::render)

$per = isset($atts['per'])?absint($atts['per']):0;
if($per==0) $per = 12;
/**
 * @var array $atts
 */
global $current_client;

$item_cats = get_terms(['taxonomy' => ($this->slug . '_cat'),'parent'=>0]);

if($item_cats && $current_client) {

	$item_hide = get_term_meta($current_client->term_id, ($this->slug . '_hide'), true);
	if(empty($item_hide)) $item_hide = [];

	$item_removed = get_term_meta($current_client->term_id, ($this->slug . '_removed'), true);
	if(empty($item_removed)) $item_removed = [];

	$data = $shortcode->get_data($current_client->term_id);
	?>
	<div class="fw-shortcode-<?php echo $this->slug; ?>s">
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
	  				<?php
	  				$query = new WP_Query([
						'post_type' => $this->post_type(),
						'posts_per_page' => $per+1,
						'post_status' => 'publish',
						'fields' => 'ids',
						'no_found_rows' => true,
						'tax_query' => [
							'cat' => [
								'taxonomy' => ($this->slug . '_cat'),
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

					$has_more = $query->post_count > $per;

					if($query->have_posts()) {
					?>
						<div class="row items justify-content-center<?php if(!wp_is_mobile()) { ?> <?php echo $this->slug; ?>-sortable<?php } ?>">
						<?php
							foreach($query->posts as $i => $item_id) {
								if($i>=$per) break;
								$shortcode->display_item($item_id, $current_client, $data, $value, $item_hide, $item_removed);
							}
						?>
						</div>
						<?php
					}

					if($has_more) { ?>
					<div class="fetch-more-wrap d-flex justify-content-center" data-query="<?=esc_attr(json_encode($query->query))?>" data-per="<?=$per?>" data-client="<?=$current_client->term_id?>">
						<input type="hidden" class="current" value="1">
						<button type="button" class="<?php echo $this->slug; ?>-fetch-more btn btn-sm btn-primary m-1">Tải thêm</button>
					</div>
					<?php
					}
					?>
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