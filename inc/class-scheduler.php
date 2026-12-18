<?php
namespace HomeViet;

class Scheduler {

	private static $instance = null;

	private function __construct() {
		
		add_action('init', [$this, 'schedule'], 20);

		add_action('cleanup_temp_files', [$this, 'cleanup_temp_files']);
	}

	public function cleanup_temp_files() {
		$upload_dir = wp_upload_dir();

		// Dọn cả chunk_temp/ (mảnh upload dở) lẫn combine/ (file ghép bị bỏ lại khi
		// media_handle_sideload lỗi). Giữ lại index.php bảo vệ thư mục.
		$dirs = [
			$upload_dir['basedir'] . '/chunk_temp/',
			$upload_dir['basedir'] . '/combine/',
		];

		foreach ($dirs as $tmp_dir) {
			if (!is_dir($tmp_dir)) {
				continue;
			}

			$files = glob($tmp_dir . '*');
			if (!$files) {
				continue;
			}

			foreach ($files as $file) {
				if (basename($file) === 'index.php') {
					continue;
				}
				// Xóa file nếu cũ hơn 24 giờ
				if (is_file($file) && filemtime($file) < time() - DAY_IN_SECONDS) {
					@unlink($file);
				}
			}
		}
	}

	public function schedule() {
		//as_unschedule_action('cleanup_temp_files',[],'upload');
		// Action Scheduler đến từ plugin (WooCommerce, Rank Math...). Thiếu plugin => bỏ qua thay vì Fatal error.
		if (!function_exists('as_has_scheduled_action')) {
			// Không có Action Scheduler: dùng WP-Cron hằng ngày để vẫn dọn được mảnh upload dở / file ghép cũ.
			if (!wp_next_scheduled('cleanup_temp_files')) {
				wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'cleanup_temp_files');
			}
			return;
		}
		// Đã chuyển sang Action Scheduler: gỡ lịch WP-Cron cũ (nếu có) để không dọn 2 lần.
		if (wp_next_scheduled('cleanup_temp_files')) {
			wp_clear_scheduled_hook('cleanup_temp_files');
		}
		if (!as_has_scheduled_action('cleanup_temp_files')) {
			as_schedule_cron_action(
				strtotime('19:00', current_time('timestamp')), // 17h UTC = 2h sáng giờ Việt Nam
            	'0 19 * * *',                                            // cron biểu thức: 2h sáng
				'cleanup_temp_files',    // Hook tên tác vụ
				[],                       // Không cần tham số
				'upload',
				true
			);
		}
	}

	public static function instance() {
		if(empty(self::$instance))
			self::$instance = new self;

		return self::$instance;
	}
}

Scheduler::instance();