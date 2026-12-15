document.addEventListener('DOMContentLoaded', function(e){
	const chunkSize = 2* 1024 * 1024; // 2MB

	jQuery(function($){
		$(document).on('click', '.__POST_TYPE__-attachment-delete', function(e){
			let $button = $(this),
				option = $button.data('option'),
				client = parseInt($button.data('client')),
				doc = parseInt($button.data('__POST_TYPE__')),
				attachment = parseInt($button.data('attachment')),
				basename = $button.data('basename');

			if(confirm('Xóa file "'+basename+'"?')) {
				$button.prop('disabled', true);
				fetch(API.root+"/v1/__POST_TYPE__/attachment-delete", {
					method: "DELETE",
					headers: {
						"Content-Type": "application/json",
						"X-WP-Nonce": API.nonce
					},
					body: JSON.stringify({
						option: option,
						client: client,
						__POST_TYPE__: doc,
						attachment: attachment
					})
				})
				.then(HV.parseResponse)
				.then(response => {
					get_item_info(client, doc, false);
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

		$('#__POST_TYPE__-data').on('show.bs.modal', function (event) {
			let $modal = $(this),
				$button = $(event.relatedTarget)
				,$body = $modal.find('.modal-body')
				,doc = $button.data('__POST_TYPE__')
				,item_title = $button.data('__POST_TYPE__-title')
				;

			$('#__POST_TYPE__-data-label').text(item_title);
			$button.prop('disabled', true);

			const url = buildGetUrl(API.root+"/v1/__POST_TYPE__/data", {
				id: doc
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
				HV.showError(error, function (msg) { $body.html(msg); }, true);
			})
			.finally(() => {
				$button.prop('disabled', false);
			});
			
		}).on('hidden.bs.modal', function (e) {
			let $modal = $(this),
				$body = $modal.find('.modal-body');

			$('#__POST_TYPE__-data-label').text('');
			$body.html('Đang tải...');
		});

		let uploadId = '';
		let upload_controller = null;

		// sửa nhanh
		$('#edit-__POST_TYPE__').on('show.bs.modal', function (event) {
			let $modal = $(this),
				$button = $(event.relatedTarget)
				,$body = $modal.find('.modal-body')
				,client = $button.data('client')
				,doc = $button.data('__POST_TYPE__')
				,item_title = $button.data('__POST_TYPE__-title')
				;

			$button.prop('disabled', true);
			$('#edit-__POST_TYPE__-label').text(item_title);

			const url = buildGetUrl(API.root+"/v1/__POST_TYPE__/edit-form", {
				client:client,
				__POST_TYPE__:doc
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
			})
			.catch(error => {
				// Phân phối xử lý dựa trên mã lỗi HTTP
				HV.showError(error, function (msg) { $body.html(msg); }, true);
			})
			.finally(() => {
				$button.prop('disabled', false);
			});
		}).on('hidden.bs.modal', function (e) {
			let $modal = $(this),
				$body = $modal.find('.modal-body');

			wp.editor.remove('required_content');

			$('#edit-__POST_TYPE__-label').text('');
			$body.html('');

			if(upload_controller) {
				upload_controller.abort();
			}
		});

		function get_item_info(client, doc, save=true) {
			const url = buildGetUrl(API.root+"/v1/__POST_TYPE__/get-info", {
				client:client,
				__POST_TYPE__:doc
			});

			fetch(url, {
				method: "GET",
				headers: {
					"Content-Type": "application/json",
					"X-WP-Nonce": API.nonce // gửi theo để trong php có thông tin wp user đang đăng nhập
				}
			})
			// 1. .then() đầu tiên: Kiểm tra phản hồi từ Server (HTTP Status)
			.then(HV.parseResponse)
			// 2. .then() thứ hai: Nhận dữ liệu sạch sau khi parse thành công
			.then(response => {
				$('.__POST_TYPE__-'+doc+' .required-content').html(response.data['required_content']);
				$('.__POST_TYPE__-'+doc+' .zalo-link').html(response.data['zalo']);
				$('.__POST_TYPE__-'+doc+' .attachment-download').html(response.data['attachment']);
				$('.__POST_TYPE__-'+doc+' .__POST_TYPE__-info').html(response.data['info']);
				$('.__POST_TYPE__-'+doc+' .__POST_TYPE__-required').html(response.data['required']);
				$('.__POST_TYPE__-'+doc+' .__POST_TYPE__-created').html(response.data['created']);
				$('.__POST_TYPE__-'+doc+' .__POST_TYPE__-completed').html(response.data['completed']);
				$('.__POST_TYPE__-'+doc+' .__POST_TYPE__-sent').html(response.data['sent']);
				
				// ✅ Sau khi nội dung được thêm vào DOM, khởi tạo popover mới
				$('.__POST_TYPE__-'+doc+' .required-content [data-bs-toggle="popover"]').each(function() {
					new bootstrap.Popover(this, {
						html: true,
						sanitize: false, // ⚠️ Bắt buộc tắt sanitize ở đây
					});
				});

				if(save) {
					$('#edit-__POST_TYPE__ .btn-close').trigger('click');
				}
			})
			// 3. .catch(): Trạm xử lý lỗi tập trung
			.catch(error => {
				// Phân phối xử lý dựa trên mã lỗi HTTP
				HV.showError(error, function (msg) { console.log(msg); }, true);
			});
		}

		$(document).on('submit', '#frm-edit-__POST_TYPE__', function(e){
			e.preventDefault();
			let $form = $(this)
				,formData = new FormData($form[0])
				,$button = $form.find('[type="submit"]')
				,$response = $('#edit-__POST_TYPE__-response')
				;
			$button.prop('disabled', true);
			$response.html('<p class="text-primary">Đang xử lý...</p>');

			fetch(API.root+"/v1/__POST_TYPE__/update", {
				method: "POST",
				headers: {
					"X-WP-Nonce": API.nonce
				},
				body: formData
			})
			.then(HV.parseResponse)
			.then(response => {
				get_item_info(formData.get('client'), formData.get('__POST_TYPE__'));
				$response.html(response.data.msg);
			})
			.catch(error => {
				// Phân phối xử lý dựa trên mã lỗi HTTP
				if (error.status === 401) {
					$response.html('<p class="text-danger">Hết phiên đăng nhập. Vui lòng đăng nhập lại!</p>');
				} else if (error.status === 403) {
					// Xử lý khi bị chặn bởi permission_callback
					$response.html(`<p class="text-danger">Từ chối truy cập [${error.code}]: Bạn không có quyền.</p>`);
				} else if (error.status === 404) {
					$response.html('<p class="text-danger">Tham số không tồn tại hoặc đã bị xóa!</p>');
				} else if (!error.status) {
					// Lỗi không có trạng thái HTTP thường là lỗi rớt mạng (Network Error) hoặc chặn CORS
					$response.html('<p class="text-danger">'+error.message+'</p>');
				}
			})
			.finally(()=>{
				$button.prop('disabled', false);
			});
		});

		$(document).on('click', '#__POST_TYPE___remove_attachment', function(e){
			e.preventDefault();
			let $this = $(this), $wrap = $this.closest('.input-group');
			$('#__POST_TYPE___attachment_id').val('');
			$this.prop('disabled', true);
			$wrap.find('.form-control').html('');

		});

		$(document).on('input', '#__POST_TYPE___attachment', function() {
			let $input = $(this), $form = $input.closest('form'), files = $input.prop('files');
			$input.closest('[for="__POST_TYPE___attachment"]').find('.form-control').text($input.val().split('\\').pop());
			
			let client = $form.find('#client').val(),
				doc = $form.find('#__POST_TYPE__').val(),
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
				$input.closest('[for="__POST_TYPE___attachment"]').find('.form-control').text('');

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
					formData.append('__POST_TYPE__', doc);

					if(upload_controller) {
						upload_controller.abort();
					}

					upload_controller = new AbortController();

					fetch(API.root+"/v1/__POST_TYPE__/chunk-upload", {
						method: "POST",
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
							$uploaded.find('#__POST_TYPE___attachment_id').val(response.data.attachment_id);
							$uploaded.find('#__POST_TYPE___remove_attachment').prop('disabled', false);
							$uploaded.find('.form-control').text(response.data.filename);

							get_item_info(client, doc, false);

							setTimeout(function(){
								$uploaded.removeClass('d-none');
								$upload_bar.addClass('d-none').removeClass('d-flex');
								$input.prop('files', new DataTransfer().files);
								$input.closest('[for="__POST_TYPE___attachment"]').find('.form-control').text('');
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

				const url = buildGetUrl(API.root+"/v1/__POST_TYPE__/check-uploaded-chunks", {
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

		$('.__POST_TYPE__-hide').on('click', function(e){
			let $this = $(this),
				client = $this.data('client'),
				doc = $this.data('__POST_TYPE__'),
				doc_title = $this.data('__POST_TYPE__Title'),
				$doc = $this.closest('.__POST_TYPE__-item');

			if(confirm('Ẩn/Hiện "'+doc_title+'" ?')) {
				$this.prop('disabled', true);
				fetch(API.root+"/v1/__POST_TYPE__/toggle-hide", {
					method: "POST",
					headers: {
						"Content-Type": "application/json",
						"X-WP-Nonce": API.nonce // gửi theo để trong php có thông tin wp user đang đăng nhập
					},
					body: JSON.stringify({
						client: client,
						__POST_TYPE__: doc
					})
				})
				.then(HV.parseResponse)
				.then(response => {
					if(response.data.status===1) {
						$doc.addClass('active');
					} else if(response.data.status===-1) {
						$doc.removeClass('active');
					}
				})
				.catch(error => {
					// Phân phối xử lý dựa trên mã lỗi HTTP
					HV.showError(error, function (msg) { console.log(msg); }, true);
				})
				.finally(() => {
					$this.prop('disabled', false);
				});
			}
		});

		$('.__POST_TYPE__-toggle').on('click', function(e){
			let $this = $(this),
				client = $this.data('client'),
				doc = $this.data('__POST_TYPE__'),
				doc_title = $this.data('__POST_TYPE__Title'),
				$doc = $this.closest('.__POST_TYPE__-item');

			if(confirm((($doc.hasClass('removed'))?'Sử dụng "':'Loại bỏ "')+doc_title+'" ?')) {
				$this.prop('disabled', true);
				fetch(API.root+"/v1/__POST_TYPE__/toggle", {
					method: "POST",
					headers: {
						"Content-Type": "application/json",
						"X-WP-Nonce": API.nonce // gửi theo để trong php có thông tin wp user đang đăng nhập
					},
					body: JSON.stringify({
						client: client,
						__POST_TYPE__: doc
					})
				})
				.then(HV.parseResponse)
				.then(response => {
					if(response.data.status===1) {
						$doc.addClass('removed');
					} else if(response.data.status===-1) {
						$doc.removeClass('removed');
					}
				})
				.catch(error => {
					// Phân phối xử lý dựa trên mã lỗi HTTP
					HV.showError(error, function (msg) { console.log(msg); }, true);
				})
				.finally(() => {
					$this.prop('disabled', false);
				});
			}
		});

		$(document).on('click', '.__POST_TYPE___file_upload_button', function(e){
			e.preventDefault();
			let $wrap = $(this).closest('.__POST_TYPE__-file-upload-wrap'),
				$item_file = $wrap.find('.__POST_TYPE___file'),
				$file_preview = $wrap.find('.file_preview'),
				attachmentId = $item_file.val();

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

				$item_file.val(attachment.id);

				$file_preview.find('.filename').text(attachment.filename);
				$file_preview.find('.fileremove').removeClass('hide');
			});

			mediaUploader.open();
		});

		$(document).on('click', '.__POST_TYPE__-file-upload-wrap .fileremove', function(e){
			e.preventDefault();
			let $wrap = $(this).closest('.__POST_TYPE__-file-upload-wrap'),
				$item_file = $wrap.find('.__POST_TYPE___file'),
				$file_preview = $wrap.find('.file_preview');
			$item_file.val('');
			$file_preview.find('.filename').text('');
			$file_preview.find('.fileremove').addClass('hide');
		});

		$(".__POST_TYPE__-sortable").each(function(){
			let $sortable = $(this);
			if($sortable.find('.__POST_TYPE__-item').length>1) {
				$sortable.sortable({
					zIndex: 1022,
					handle: '.__POST_TYPE__-thumbnail',
					placeholder: "col-lg-3 col-md-6 mb-4 bg-secondary",
					update: function( event, ui ) {
						let $list = $(event.target),
							$items = $list.find('.__POST_TYPE__-item'),
							ids = [];
						$.each($items, function(){
							ids.push($(this).data('id'));
						});

						fetch(API.root+"/v1/__POST_TYPE__/sort", {
							method: "POST",
							headers: {
								"Content-Type": "application/json",
								"X-WP-Nonce": API.nonce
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
				$same_items = $('.__POST_TYPE__-item-'+id);

			$same_items.each(function(item) {
				let $item = $(this),
					$btns = $item.find('.arrange-item'),
					$items_wrap = $item.closest('.items'),
					$items = $items_wrap.find('.__POST_TYPE__-item'),
					ids = [];

				$items.each(function(){
					ids.push($(this).data('id'));
				});

				$btns.prop('disabled', true);
				$btns.removeClass('btn-warning').addClass('btn-secondary');
				
				fetch(API.root+"/v1/__POST_TYPE__/arrange-item", {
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