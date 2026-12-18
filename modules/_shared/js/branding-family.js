document.addEventListener('DOMContentLoaded', function(e){
	jQuery(function($){

		$('#edit-__SLUG__s').on('show.bs.modal', function (event) {
			let $modal = $(this),
				$button = $(event.relatedTarget)
				,$body = $modal.find('.modal-body')
				,__SLUG__ = $button.data('__SLUG__')
				,__SLUG__s_title = $button.data('__SLUG__s-title')
				;

			$('#edit-__SLUG__s-label').text(__SLUG__s_title);
			$body.text('Đang tải...');
			$button.prop('disabled', true);

			const url = buildGetUrl(API.root+"/v1/__SLUG__/edit-form", {
				__SLUG__:__SLUG__
			});

			fetch(url, {
				method: "GET",
				headers: {
					"Content-Type": "application/json",
					"X-WP-Nonce": API.nonce // gửi theo để trong php có thông tin wp user đang đăng nhập
				}
			})
			.then(HV.parseResponse)
			.then(response => {
				$body.html(response.data.form);
				// Khởi tạo lại TinyMCE
				wp.editor.initialize("__SLUG___content", JSON.parse($('#__SLUG___content_settings').val()));
			})
			.catch(error => {
				// Phân phối xử lý dựa trên mã lỗi HTTP
				HV.showError(error, function (msg) { $body.html(msg); });
			})
			.finally(() => {
				$button.prop('disabled', false);
			});
		}).on('hidden.bs.modal', function (e) {
			let $modal = $(this),
				$body = $modal.find('.modal-body');

			$('#edit-__SLUG__s-label').text('');

			wp.editor.remove('__SLUG___content');
			
			$body.html('');
		});

		function get___SLUG___info(__SLUG__) {
			const url = buildGetUrl(API.root+"/v1/__SLUG__/get-info", {
				__SLUG__:__SLUG__
			});

			fetch(url, {
				method: "GET",
				headers: {
					"Content-Type": "application/json",
					"X-WP-Nonce": API.nonce // gửi theo để trong php có thông tin wp user đang đăng nhập
				}
			})
			.then(HV.parseResponse)
			.then(response => {
				$('.__SLUG__-'+__SLUG__+' .__SLUG__-content').html(response.data['content']);
				$('.__SLUG__-'+__SLUG__+' .__SLUG__-info').html(response.data['info']);
				$('.__SLUG__-'+__SLUG__+' .zalo-link').html(response.data['zalo']);
				$('.__SLUG__-'+__SLUG__+' .__SLUG__-slides').html(response.data['slides']);
				$('.__SLUG__-'+__SLUG__+' .__SLUG__-proc1').html(response.data['proc1']);
				$('.__SLUG__-'+__SLUG__+' .__SLUG__-proc2').html(response.data['proc2']);
				$('.__SLUG__-'+__SLUG__+' .__SLUG__-proc3').html(response.data['proc3']);
				$('.__SLUG__-'+__SLUG__+' .__SLUG__-proc4').html(response.data['proc4']);

				// ✅ Sau khi nội dung được thêm vào DOM, khởi tạo popover mới
				$('.__SLUG__-'+__SLUG__+' .__SLUG__-content [data-bs-toggle="popover"]').each(function() {
					new bootstrap.Popover(this, {
						html: true,
						sanitize: false, // ⚠️ Bắt buộc tắt sanitize ở đây
					});
				});
				
				$('#edit-__SLUG__s .btn-close').trigger('click');
			})
			.catch(error => {
				// Phân phối xử lý dựa trên mã lỗi HTTP
				HV.showError(error, function (msg) { console.log(msg); });
			});
		}

		$(document).on('submit', '#frm-edit-__SLUG__', function(e){
			e.preventDefault();
			let $form = $(this)
				,formData = new FormData($form[0])
				,$button = $form.find('[type="submit"]')
				,$response = $('#edit-__SLUG__-response')
				;
			$button.prop('disabled', true);
			$response.html('<p class="text-info">Đang xử lý...</p>');

			fetch(API.root+"/v1/__SLUG__/update", {
				method: "POST",
				headers: {
					"X-WP-Nonce": API.nonce
				},
				body: formData
			})
			.then(HV.parseResponse)
			.then(response => {
				get___SLUG___info(formData.get('__SLUG__'));
				$response.html(response.data.msg);
			})
			.catch(error => {
				// Phân phối xử lý dựa trên mã lỗi HTTP
				HV.showError(error, function (msg) { $response.html('<p class="text-danger">' + msg + '</p>'); });
			})
			.finally(()=>{
				$button.prop('disabled', false);
			});
		});

		$('.__SLUG__-hide').on('click', function(e){
			let $this = $(this),
				__SLUG__ = $this.data('__SLUG__'),
				__SLUG___title = $this.data('__SLUG__Title'),
				$__SLUG__ = $this.closest('.__SLUG__-item');

			if(confirm((($__SLUG__.hasClass('active'))?'Ẩn "':'Hiện "')+__SLUG___title+'" ?')) {
				$this.prop('disabled', true);
				fetch(API.root+"/v1/__SLUG__/toggle-hide", {
					method: "POST",
					headers: {
						"Content-Type": "application/json",
						"X-WP-Nonce": API.nonce // gửi theo để trong php có thông tin wp user đang đăng nhập
					},
					body: JSON.stringify({
						__SLUG__: __SLUG__
					})
				})
				.then(HV.parseResponse)
				.then(response => {
					const tooltip = bootstrap.Tooltip.getOrCreateInstance($this.get(0));
					if(response.data.status===-1) {
						$__SLUG__.addClass('active');
						tooltip.setContent({ '.tooltip-inner': 'Ẩn' });
					} else if(response.data.status===1) {
						$__SLUG__.removeClass('active');
						tooltip.setContent({ '.tooltip-inner': 'Hiện' });
					}
				})
				.catch(error => {
					// Phân phối xử lý dựa trên mã lỗi HTTP
					HV.showError(error, function (msg) { console.log(msg); });
					alert(error.message);
				})
				.finally(() => {
					$this.prop('disabled', false);
				});
			}
		});

		$('.__SLUG__-toggle').on('click', function(e){
			let $this = $(this),
				__SLUG__ = $this.data('__SLUG__'),
				__SLUG___title = $this.data('__SLUG__Title'),
				$__SLUG__ = $this.closest('.__SLUG__-item');

			if(confirm((($__SLUG__.hasClass('removed'))?'Sử dụng "':'Loại bỏ "')+__SLUG___title+'" ?')) {
				$this.prop('disabled', true);
				fetch(API.root+"/v1/__SLUG__/toggle", {
					method: "POST",
					headers: {
						"Content-Type": "application/json",
						"X-WP-Nonce": API.nonce // gửi theo để trong php có thông tin wp user đang đăng nhập
					},
					body: JSON.stringify({
						__SLUG__: __SLUG__
					})
				})
				.then(HV.parseResponse)
				.then(response => {
					const tooltip = bootstrap.Tooltip.getOrCreateInstance($this.get(0));
					if(response.data.status===1) {
						$__SLUG__.addClass('removed');
						tooltip.setContent({ '.tooltip-inner': 'Sử dụng' });
					} else if(response.data.status===-1) {
						$__SLUG__.removeClass('removed');
						tooltip.setContent({ '.tooltip-inner': 'Loại bỏ' });
					}
				})
				.catch(error => {
					// Phân phối xử lý dựa trên mã lỗi HTTP
					HV.showError(error, function (msg) { console.log(msg); });
					alert(error.message);
				})
				.finally(() => {
					$this.prop('disabled', false);
				});
			}
		});

		$(document).on('click', '.__SLUG___file_upload_button', function(e){
			e.preventDefault();
			let $wrap = $(this).closest('.__SLUG__-file-upload-wrap'),
				$__SLUG___file = $wrap.find('.__SLUG___file'),
				$file_preview = $wrap.find('.file_preview'),
				attachmentId = $__SLUG___file.val();

			let mediaUploader = wp.media({
				title: 'Chọn hoặc upload file',
				button: {
					text: 'Chọn file'
				},
				multiple: false
			});

			mediaUploader.on('open', function () {
				if (attachmentId) {
					let selection = mediaUploader.state().get('selection');
					let attachment = wp.media.attachment(attachmentId);

					attachment.fetch();
					selection.reset([attachment]);
				}
			});

			mediaUploader.on('select', function () {
				const attachment = mediaUploader.state().get('selection').first().toJSON();

				$__SLUG___file.val(attachment.id);

				$file_preview.find('.filename').text(attachment.filename);
				$file_preview.find('.fileremove').removeClass('hide');
			});

			mediaUploader.open();
		});

		$(document).on('click', '.__SLUG__-file-upload-wrap .fileremove', function(e){
			e.preventDefault();
			let $wrap = $(this).closest('.__SLUG__-file-upload-wrap'),
				$__SLUG___file = $wrap.find('.__SLUG___file'),
				$file_preview = $wrap.find('.file_preview');
			$__SLUG___file.val('');
			$file_preview.find('.filename').text('');
			$file_preview.find('.fileremove').addClass('hide');
		});

		$(".__SLUG__-sortable").each(function(){
			let $sortable = $(this);
			if($sortable.find('.__SLUG__-item').length>1) {
				$sortable.sortable({
					zIndex: 1022,
					handle: '.__SLUG__-thumbnail',
					placeholder: "col-lg-3 col-md-6 mb-4 bg-secondary",
					update: function( event, ui ) {
						let $list = $(event.target),
							$items = $list.find('.__SLUG__-item'),
							ids = [];
						$.each($items, function(){
							ids.push($(this).data('id'));
						});

						fetch(API.root+"/v1/__SLUG__/sort", {
							method: "POST",
							headers: {
								"Content-Type": "application/json",
								"X-WP-Nonce": API.nonce // gửi theo để trong php có thông tin wp user đang đăng nhập
							},
							body: JSON.stringify({
								ids:ids
							})
						})
						.then(HV.parseResponse)
						.then(response => {
							//console.log(response);
						})
						.catch(error => {
							HV.showError(error, function (msg) { console.log(msg); });
						});
					}
				});
			}
		});

		$(document).on('click', '.arrange-item', function(e){
			let $button = $(this),
				id = $button.data('id'),
				direction = $button.data('direction'),
				$__SLUG___items = $('.__SLUG__-item-'+id);

			$__SLUG___items.each(function(item) {
				let $item = $(this),
					$btns = $item.find('.arrange-item'),
					$items_wrap = $item.closest('.items'),
					$items = $items_wrap.find('.__SLUG__-item'),
					ids = [];

				$items.each(function(){
					ids.push($(this).data('id'));
				});

				$btns.prop('disabled', true);
				$btns.removeClass('btn-warning').addClass('btn-secondary');
				
				fetch(API.root+"/v1/__SLUG__/arrange-item", {
					method: "POST",
					headers: {
						"Content-Type": "application/json",
						"X-WP-Nonce": API.nonce
					},
					body: JSON.stringify({
						id:id,
						ids:ids,
						direction:direction
					})
				})
				.then(HV.parseResponse)
				.then(response => {
					if(response.success) {
						//console.log(response.data.ids);
						if(direction=='start') {
							$item.prependTo($items_wrap);
						} else if (direction=='end') {
							$item.appendTo($items_wrap);
						}
					}
				})
				.catch(error => {
					// Phân phối xử lý dựa trên mã lỗi HTTP
					HV.showError(error, function (msg) { alert(msg); });
				})
				.finally(() => {
					$btns.prop('disabled', false);
					$btns.removeClass('btn-secondary').addClass('btn-warning');
				});
			});
		});
	});
});