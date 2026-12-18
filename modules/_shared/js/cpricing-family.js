document.addEventListener('DOMContentLoaded', function(e){
	const chunkSize = 2* 1024 * 1024; // 2MB
	
	jQuery(function($){

		$('#__SLUG__-data').on('show.bs.modal', function (event) {
			let $modal = $(this),
				$button = $(event.relatedTarget)
				,$body = $modal.find('.modal-body')
				,__SLUG__ = $button.data('__SLUG__')
				,__SLUG___title = $button.data('__SLUG__-title')
				;

			$('#__SLUG__-data-label').text(__SLUG___title);
			$button.prop('disabled', true);

			const url = buildGetUrl(API.root+"/v1/__SLUG__/data", {
				id: __SLUG__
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
				$body.html(response.data.html);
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

			$('#__SLUG__-data-label').text('');
			$body.html('Đang tải...');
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

		$(document).on('click', '.__SLUG__-fetch-more', function(e){
			let $this = $(this),
				$wrap = $this.closest('.fetch-more-wrap'),
				//$container = $wrap.closest('section.accordion-item'),
				$items = $wrap.prev('.items'),
				$current = $wrap.find('.current'),
				per = $wrap.data('per'),
				client = $wrap.data('client'),
				query = $wrap.data('query'),
				//current = parseInt($current.val()),
				paged = parseInt($current.val())+1;

			//console.log(current);

			$this.prop('disabled', true);

			fetch(API.root+"/v1/__SLUG__/fetchmore", {
				method: "POST",
				headers: {
					"Content-Type": "application/json",
					"X-WP-Nonce": API.nonce
				},
				body: JSON.stringify({
					client:client,
					per:per,
					query: query,
					paged: paged
				})
			})
			.then(HV.parseResponse)
			.then(response => {
				$items.append(response.data.items);
				$current.val(paged);
				
				if(response.data.more) {
					$this.prop('disabled', false);
				} else {
					$this.prop('disabled', true);
					$this.removeClass('btn-primary').addClass('btn-secondary');
				}
			})
			.catch(error => {
				// Phân phối xử lý dựa trên mã lỗi HTTP
				HV.showError(error, function (msg) { $this.text(msg); });
			});
			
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
						// 1. .then() đầu tiên: Kiểm tra phản hồi từ Server (HTTP Status)
						.then(HV.parseResponse)
						// 2. .then() thứ hai: Nhận dữ liệu sạch sau khi parse thành công
						.then(response => {
							//console.log(response);
						})
						// 3. .catch(): Trạm xử lý lỗi tập trung
						.catch(error => {
							// Phân phối xử lý dựa trên mã lỗi HTTP
							HV.showError(error, function (msg) { console.log(msg); });
						})
						// 4. .finally(): Luôn luôn chạy bất kể thành công hay thất bại
						.finally(() => {
							
						});
					}
				});
			}
		});

		function upload_images_sortable($wrap) {
			$wrap.sortable({
				placeholder: "border m-1 ui-state-highlight"
			});
		}

		let lightbox;

		function initLightbox() {
			if (lightbox) {
				lightbox.destroy();
			}

			lightbox = new PhotoSwipeLightbox({
				gallery: '.__SLUG__-images',
				children: 'a',
				pswpModule: PhotoSwipe
			});

			lightbox.addFilter('domItemData', (itemData, el, link) => {
				itemData.src = link.href;
				itemData.w = +link.dataset.pswpWidth;
				itemData.h = +link.dataset.pswpHeight;
				itemData.title = link.querySelector('img')?.alt || '';
				return itemData;
			});

			lightbox.on('openingAnimationEnd', () => {
				
			});
			lightbox.on('closingAnimationStart', () => {
				
			});
			

			lightbox.init();
		}
		initLightbox();

		$(document).on('click', '.upload_images_button', function(e){
			e.preventDefault();
			let $wrap = $(this).closest('.upload_images_wrap');
			let $upload_images = $wrap.find('.upload_images');
			let $upload_image_template = $wrap.find('.upload_image_template');
			let $attachments = $wrap.find('.upload_images .upload_image_input');

			let mediaUploader = wp.media({
				title: 'Chọn hoặc upload file',
				button: {
					text: 'Chọn file'
				},
				library: {
					type: [ 'image' ]
				},
				multiple: true
			});

			mediaUploader.on('open', function () {
				let selection = mediaUploader.state().get('selection');
				selection.reset();

				$.each($attachments, function(index, item){
					let attachment = wp.media.attachment($(item).val());
					attachment.fetch();
					selection.add(attachment);
				});
			});

			mediaUploader.on('select', function () {
				const attachments = mediaUploader.state().get('selection').toJSON();
				if(attachments.length) {
					$upload_images.html('');
					$.each(attachments, function(index, item){
						let $upload_image = $upload_image_template.clone(),
							$upload_image_input = $upload_image.find('.upload_image_input');
						
						$upload_image_input.attr('name', $upload_image_input.data('name'));
						$upload_image_input.val(item.id);
						$upload_image.find('.upload_image_preview').html(`<img src="${item.sizes.thumbnail.url}" width="${item.sizes.thumbnail.width}" width="${item.sizes.thumbnail.height}">`);
						$upload_image.removeClass('upload_image_template').removeClass('d-none');
						$upload_images.append($upload_image);
					});

					upload_images_sortable($upload_images);
				}

			});

			mediaUploader.open();
		});

		$(document).on('click', 'a.upload_image_remove', function(e){
			e.preventDefault();
			let $wrap = $(this).closest('.upload_image'),
				client = $('#client').val(),
				__SLUG__ = $('#__SLUG__').val(),
				image_id = $wrap.find('.upload_image_input').val();

			$wrap.remove();

		});

		// __SLUG__
		let uploadId = '';
		let upload_controller = null;

		$('#edit-__SLUG__').on('show.bs.modal', function (event) {
			let $modal = $(this),
				$button = $(event.relatedTarget)
				,$body = $modal.find('.modal-body')
				,client = $button.data('client')
				,__SLUG__ = $button.data('__SLUG__')
				,__SLUG___title = $button.data('__SLUG__-title')
				;

			$button.prop('disabled', true);
			$('#edit-__SLUG__-label').text(__SLUG___title);

			const url = buildGetUrl(API.root+"/v1/__SLUG__/get_edit_form", {
				client: client,
				__SLUG__: __SLUG__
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
				wp.editor.initialize("required_content", JSON.parse($('#required_content_settings').val()));

				if($('#processing_request_text_settings').length) {
					wp.editor.initialize("processing_request_text", JSON.parse($('#processing_request_text_settings').val()));
				}

				upload_images_sortable($modal.find('.upload_images'));
			})
			.catch(error => {
				// Phân phối xử lý dựa trên mã lỗi HTTP
				HV.showError(error, function (msg) { $body.text(msg); });
			})
			.finally(() => {
				$button.prop('disabled', false);
			});
			
		}).on('hidden.bs.modal', function (e) {
			let $modal = $(this),
				$body = $modal.find('.modal-body');

			wp.editor.remove('required_content');
			if($('#processing_request_text_settings').length) {
				wp.editor.remove('processing_request_text');
			}

			$('#edit-__SLUG__-label').text('');
			$body.text('');

			if(upload_controller) {
				upload_controller.abort();
			}

		});

		function get___SLUG___info(client, __SLUG__, save=true) {
			const url = buildGetUrl(API.root+"/v1/__SLUG__/info", {
				client: client,
				__SLUG__: __SLUG__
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
				$('.__SLUG__-'+__SLUG__+' .required-content').html(response.data['required_content']);
				$('.__SLUG__-'+__SLUG__+' .__SLUG__-info').html(response.data['info']);
				$('.__SLUG__-'+__SLUG__+' .zalo-link').html(response.data['zalo']);
				$('.__SLUG__-'+__SLUG__+' .pcpath').html(response.data['pcpath']);
				$('.__SLUG__-'+__SLUG__+' .file-download').html(response.data['file']);
				$('.__SLUG__-'+__SLUG__+' .__SLUG__-required').html(response.data['required']);
				$('.__SLUG__-'+__SLUG__+' .__SLUG__-received').html(response.data['received']);
				$('.__SLUG__-'+__SLUG__+' .__SLUG__-completed').html(response.data['completed']);
				$('.__SLUG__-'+__SLUG__+' .__SLUG__-sent').html(response.data['sent']);
				$('.__SLUG__-'+__SLUG__+' .__SLUG__-images').html(response.data['images']);

				if(response.data['images']!='') {
					$('.__SLUG__-'+__SLUG__+' .__SLUG__-images').addClass('z-2');
				} else {
					$('.__SLUG__-'+__SLUG__+' .__SLUG__-images').removeClass('z-2');
				}
				
				// ✅ Sau khi nội dung được thêm vào DOM, khởi tạo popover mới
				$('.__SLUG__-'+__SLUG__+' .required-content [data-bs-toggle="popover"]').each(function() {
					new bootstrap.Popover(this, {
						html: true,
						sanitize: false
					});
				});
					
				if(response.data['processing_request']=='on') {
					$('.__SLUG__-'+__SLUG__+' .processing-request').removeClass('d-none');
				} else {
					$('.__SLUG__-'+__SLUG__+' .processing-request').addClass('d-none');
				}

				new bootstrap.Popover($('.__SLUG__-'+__SLUG__+' .processing-request').get(0), {
					html: true,
					sanitize: false,
					content: response.data['processing_request_text']
				});
					
				if(save) {
					$('#edit-__SLUG__ .btn-close').trigger('click');
				}

				initLightbox();
			})
			.catch(error => {
				// Phân phối xử lý dựa trên mã lỗi HTTP
				// Không tải lại được thông tin thẻ: báo ở vùng thông báo của form sửa nhanh nếu đang mở,
				// ngược lại ghi console (trước đây gọi $body không có trong hàm này => ReferenceError, mất thông báo)
				HV.showError(error, function (msg) {
					const $response = $('#edit-__SLUG__-response');
					if ($response.length) {
						$response.html('<p class="text-danger">' + msg + '</p>');
					} else {
						console.error(msg);
					}
				});
			});
		}

		$(document).on('submit', '#frm-edit-__SLUG__', function(e){
			e.preventDefault();
			let $form = $(this),
				formData = new FormData($form[0]),
				$button = $form.find('[type="submit"]'),
				$response = $('#edit-__SLUG__-response');

			$button.prop('disabled', true);
			$response.html('<p class="text-primary">Đang xử lý...</p>');

			fetch(API.root+"/v1/__SLUG__/update", {
				method: "POST",
				headers: {
					"X-WP-Nonce": API.nonce
				},
				body: formData
			})
			.then(HV.parseResponse)
			.then(response => {
				get___SLUG___info(formData.get('client'), formData.get('__SLUG__'));
				$response.html(response.data.msg);
			})
			.catch(error => {
				// Phân phối xử lý dựa trên mã lỗi HTTP
				HV.showError(error, function (msg) { $response.html('<p class="text-danger">' + msg + '</p>'); });
				alert(error.message);
			})
			.finally(()=>{
				$button.prop('disabled', false);
			});
			
		});

		$(document).on('click', '#__SLUG___remove_file', function(e){
			e.preventDefault();
			let $this = $(this), $wrap = $this.closest('.input-group');
			$('#__SLUG___file_id').val('');
			$this.prop('disabled', true);
			$wrap.find('.form-control').html('');

		});

		$(document).on('input', '#__SLUG___file', function() {
			let $input = $(this), $form = $input.closest('form'), files = $input.prop('files');
			$input.closest('[for="__SLUG___file"]').find('.form-control').text($input.val().split('\\').pop());
			
			let client = $form.find('#client').val(),
				__SLUG__ = $form.find('#__SLUG__').val(),
				$uploaded = $form.find('#attachment-uploaded'),
				$uploaded_error = $form.find('#attachment-uploaded-error'),
				$upload_bar = $form.find('#attachment-upload-bar');

			$upload_bar.removeClass('d-none').addClass('d-flex');
			$uploaded.addClass('d-none');
			$uploaded_error.addClass('d-none');

			$upload_bar.find('.abort').on('click', function(e){
				if(upload_controller) {
					upload_controller.abort();
				}

				$uploaded.removeClass('d-none');
				$upload_bar.addClass('d-none').removeClass('d-flex');

				$input.prop('files', new DataTransfer().files);
				$input.closest('[for="__SLUG___file"]').find('.form-control').text('');

			});

			if(files.length>0) {

				const file = files[0];
				
				if (!file) return alert("Chọn file!");

				const totalChunks = Math.ceil(file.size / chunkSize);
				uploadId = btoaUtf8(file.name + '_' + file.size);

				let chunkIndex = 0;

				function uploadNext(uploadedChunks) {
					if (chunkIndex >= totalChunks) {
						return;
					}

					if (uploadedChunks.includes(chunkIndex)) {
						chunkIndex++;
						uploadNext(uploadedChunks);
						return;
					}

					const start = chunkIndex * chunkSize;
					const end = Math.min(start + chunkSize, file.size);
					const blob = file.slice(start, end);

					const formData = new FormData();
					formData.append('file', blob);
					formData.append('uploadId', uploadId);
					formData.append('fileName', file.name);
					formData.append('chunkIndex', chunkIndex);
					formData.append('totalChunks', totalChunks);
					formData.append('client', client);
					formData.append('__SLUG__', __SLUG__);

					if (upload_controller) {
						upload_controller.abort();
					}
					upload_controller = new AbortController();

					fetch(API.root+"/v1/__SLUG__/chunk-upload", {
						method: "POST",
						//cache: 'no-store',
						signal: upload_controller.signal,
						headers: {
							//"Content-Type": "application/json",
							"X-WP-Nonce": API.nonce // gửi theo để trong php có thông tin wp user đang đăng nhập
						},
						body: formData
					})
					.then(response => {
						if (!response.ok) {
							// Lấy nội dung lỗi JSON từ WP_Error (nếu có) rồi ném (throw) lỗi ra ngoài
							return response.json().then(errBody => {
								const error = new Error(errBody.message || `Lỗi HTTP: ${response.status}`);
								error.status = response.status;
								error.code = errBody.code;
								throw error; // Lệnh throw này sẽ đẩy luồng dữ liệu nhảy xuống .catch()
							});
						}
						return response.json(); // chuyển kết quả thành JSON
					})
					.then(response => {
						chunkIndex++;
						let percent = Math.floor((chunkIndex / totalChunks) * 100);
						
						$upload_bar.find('.progress').attr('aria-valuenow', percent);
						$upload_bar.find('.progress-bar').css('width', percent+'%');
						$upload_bar.find('.percent').text(percent+'%');
						
						uploadNext(uploadedChunks);

						if(response.data.completed) {
							$uploaded.find('#__SLUG___file_id').val(response.data.file_id);
							$uploaded.find('#__SLUG___remove_file').prop('disabled', false);
							$uploaded.find('.form-control').text(response.data.filename);

							get___SLUG___info(client, __SLUG__, false);

							setTimeout(function(){
								$uploaded.removeClass('d-none');
								$upload_bar.addClass('d-none').removeClass('d-flex');
								$input.prop('files', new DataTransfer().files);
								$input.closest('[for="__SLUG___file"]').find('.form-control').text('');
							},1000);

						} else if (chunkIndex == totalChunks) {
							$uploaded_error.html(response.data.msg);
							$uploaded_error.removeClass('d-none');
						}
					})
					.catch(error => {
						$upload_bar.find('.percent').text(error.status);
						upload_controller.abort();
					});
				}

				const url = buildGetUrl(API.root+"/v1/__SLUG__/check-uploaded-chunks", {
					uploadId:uploadId
				});

				// Gọi để kiểm tra chunk đã upload (resume)
				fetch(url, {
					method: "GET",
					headers: {
						"Content-Type": "application/json",
						"X-WP-Nonce": API.nonce // gửi theo để trong php có thông tin wp user đang đăng nhập
					}
				})
				.then(response => {
					if (!response.ok) {
						// Lấy nội dung lỗi JSON từ WP_Error (nếu có) rồi ném (throw) lỗi ra ngoài
						return response.json().then(errBody => {
							const error = new Error(errBody.message || `Lỗi HTTP: ${response.status}`);
							error.status = response.status;
							error.code = errBody.code;
							throw error; // Lệnh throw này sẽ đẩy luồng dữ liệu nhảy xuống .catch()
						});
					}
					return response.json(); // chuyển kết quả thành JSON
				})
				.then(response => {
					if (Array.isArray(response.data.chunks)) {
						uploadNext(response.data.chunks);
					} else {
						uploadNext([]);
					}
				})
				.catch(error => {
					$upload_bar.find('.percent').text(error.status);
				});
			}
		});

		$(document).on('click', '.__SLUG__-hide', function(e){
			let $this = $(this),
				client = $this.data('client'),
				__SLUG__ = $this.data('__SLUG__'),
				__SLUG___title = $this.data('__SLUG__Title'),
				$__SLUG__ = $this.closest('.__SLUG__-item');

			if(confirm('Ẩn/Hiện "'+__SLUG___title+'" ?')) {
				$this.prop('disabled', true);
				fetch(API.root+"/v1/__SLUG__/toggle-hide", {
					method: "POST",
					headers: {
						"Content-Type": "application/json",
						"X-WP-Nonce": API.nonce // gửi theo để trong php có thông tin wp user đang đăng nhập
					},
					body: JSON.stringify({
						client: client,
						__SLUG__: __SLUG__
					})
				})
				.then(HV.parseResponse)
				.then(response => {
					if(response.data.status===1) {
						$__SLUG__.addClass('active');
					} else if(response.data.status===-1) {
						$__SLUG__.removeClass('active');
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

		$(document).on('click', '.__SLUG__-toggle', function(e){
			let $this = $(this),
				client = $this.data('client'),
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
						client: client,
						__SLUG__: __SLUG__
					})
				})
				.then(HV.parseResponse)
				.then(response => {
					if(response.data.status===1) {
						$__SLUG__.addClass('removed');
					} else if(response.data.status===-1) {
						$__SLUG__.removeClass('removed');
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

		$(document).on('click', '.__SLUG__-attachment-delete', function(e){
			let $button = $(this),
				option = $button.data('option'),
				client = parseInt($button.data('client')),
				__SLUG__ = parseInt($button.data('__SLUG__')),
				attachment = parseInt($button.data('attachment')),
				basename = $button.data('basename');

			if(confirm('Xóa file "'+basename+'"?')) {
				$button.prop('disabled', true);
				fetch(API.root+"/v1/__SLUG__/attachment-delete", {
					method: "DELETE",
					headers: {
						"Content-Type": "application/json",
						"X-WP-Nonce": API.nonce
					},
					body: JSON.stringify({
						option: option,
						client: client,
						__SLUG__: __SLUG__,
						attachment: attachment
					})
				})
				.then(HV.parseResponse)
				.then(response => {
					get___SLUG___info(client, __SLUG__);
					$('.attachment-wrap-'+attachment).remove();
					$button.remove();
				})
				.catch(error => {
					// Phân phối xử lý dựa trên mã lỗi HTTP
					HV.showError(error, function (msg) { console.log(msg); });
					alert(error.message);
				})
				.finally(()=>{
					$button.prop('disabled', false);
				});
			}
		});
	});
});