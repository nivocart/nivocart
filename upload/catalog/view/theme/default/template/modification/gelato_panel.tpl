<div class="gelato-panel" id="gelato-panel">
  <h2><?php echo $text_gelato_title; ?></h2>
  <?php if (!$available) { ?>
    <div class="gelato-unavailable"><?php echo $text_gelato_unavailable; ?></div>
  <?php } else { ?>
    <p class="help"><?php echo $text_gelato_info; ?></p>
    <input type="hidden" name="gelato[pending]" value="" id="gelato-pending" />
    <?php foreach ($fields as $field) { ?>
      <div class="gelato-field" data-element="<?php echo $field['element_id']; ?>" data-ratio="<?php echo $field['ratio']; ?>" data-pixels="<?php echo $field['pixels']; ?>">
        <div class="gelato-label">
          <?php if ($field['required']) { ?>
            <span class="required">* </span>
          <?php } ?>
          <b><?php echo $field['label']; ?></b>
          <?php if ($field['area']) { ?>
            <span class="help"><?php echo $field['area']; ?></span>
          <?php } ?>
        </div>
        <?php if (($field['type'] === 'text') && $field['customer_text']) { ?>
          <input type="text" name="gelato[text][<?php echo $field['element_id']; ?>]" value="<?php echo $field['value']; ?>" maxlength="<?php echo $field['max_length']; ?>" class="gelato-text" autocomplete="off" />
          <span class="help gelato-count"><span><?php echo $field['max_length']; ?></span> <?php echo $text_gelato_characters; ?></span>
        <?php } ?>
        <?php if ($field['customer_font']) { ?>
          <div class="gelato-choice">
            <label for="gelato-font-<?php echo $field['element_id']; ?>"><?php echo $text_gelato_font; ?></label>
            <select name="gelato[font][<?php echo $field['element_id']; ?>]" id="gelato-font-<?php echo $field['element_id']; ?>">
              <?php foreach ($fonts as $key => $name) { ?>
                <option value="<?php echo $key; ?>"<?php echo ($field['font'] === $key) ? ' selected="selected"' : ''; ?>><?php echo $name; ?></option>
              <?php } ?>
            </select>
          </div>
        <?php } ?>
        <?php if ($field['customer_colour']) { ?>
          <div class="gelato-choice">
            <label for="gelato-colour-<?php echo $field['element_id']; ?>"><?php echo $text_gelato_colour; ?></label>
            <select name="gelato[colour][<?php echo $field['element_id']; ?>]" id="gelato-colour-<?php echo $field['element_id']; ?>" class="gelato-colour">
              <?php foreach ($field['colours'] as $value => $name) { ?>
                <option value="<?php echo $value; ?>"<?php echo ($field['colour'] === $value) ? ' selected="selected"' : ''; ?>><?php echo $name; ?></option>
              <?php } ?>
            </select>
            <span class="gelato-swatch"></span>
          </div>
        <?php } ?>
        <?php if (($field['type'] === 'photo') && $field['customer_text']) { ?>
          <p class="help">
            <?php if ($field['has_picture'] && !$field['required']) { ?>
              <?php echo $text_gelato_photo_replace; ?>
            <?php } ?>
            <?php echo $text_gelato_photo_help; ?>
          </p>
          <div class="gelato-chosen<?php echo $field['thumb'] ? '' : ' gelato-hidden'; ?>">
            <img src="<?php echo $field['thumb']; ?>" alt="" class="gelato-thumb" />
            <input type="button" value="<?php echo $button_gelato_remove; ?>" class="button-danger gelato-remove" />
          </div>
          <div class="gelato-pick">
            <input type="file" id="gelato-file-<?php echo $field['element_id']; ?>" class="gelato-file" accept="image/jpeg,image/png,image/webp" />
          </div>
          <div class="gelato-crop gelato-hidden">
            <p class="help"><?php echo $text_gelato_crop_help; ?></p>
            <div class="gelato-crop-box">
              <img src="data:image/gif;base64,R0lGODlhAQABAAAAACw=" alt="" />
            </div>
            <div class="gelato-crop-buttons">
              <input type="button" value="<?php echo $button_gelato_use; ?>" class="button gelato-use" />
              <input type="button" value="<?php echo $button_gelato_rotate; ?>" class="button gelato-rotate" />
              <input type="button" value="<?php echo $button_gelato_undo; ?>" class="button gelato-undo" />
              <input type="button" value="<?php echo $button_gelato_cancel; ?>" class="button gelato-cancel" />
            </div>
          </div>
          <div class="gelato-message" role="status"></div>
        <?php } ?>
      </div>
    <?php } ?>
    <div class="gelato-preview">
      <b><?php echo $text_gelato_preview; ?></b>
      <div class="gelato-proofs" aria-live="polite"></div>
      <div class="gelato-status help"></div>
      <p class="help"><?php echo $text_gelato_preview_note; ?></p>
    </div>
    <div class="gelato-consent">
      <label>
        <input type="checkbox" name="gelato[consent]" value="1" />
        <span class="required">* </span><?php echo $text_gelato_consent; ?>
      </label>
      <p class="help"><?php echo $text_gelato_cancellation; ?></p>
      <p class="help"><?php echo $text_gelato_privacy; ?></p>
    </div>
  <?php } ?>
  <div id="option-<?php echo $product_option_id; ?>" class="gelato-errors"></div>
</div>
<?php if ($available) { ?>
<script type="text/javascript"><!--
$(document).ready(function() {
	var panel = $('#gelato-panel');
	var productId = <?php echo $product_id; ?>;
	var pickText = <?php echo json_encode(html_entity_decode($text_gelato_pick, ENT_QUOTES, 'UTF-8')); ?>;
	var browseText = <?php echo json_encode(html_entity_decode($button_gelato_browse, ENT_QUOTES, 'UTF-8')); ?>;
	var updatingText = <?php echo json_encode($text_gelato_updating); ?>;
	var uploadingText = <?php echo json_encode($text_gelato_uploading); ?>;
	var lowText = <?php echo json_encode($text_gelato_low); ?>;
	var fileError = <?php echo json_encode($error_gelato_file); ?>;
	var uploadError = <?php echo json_encode($error_gelato_upload); ?>;
	var timer = null;
	var sequence = 0;

	function preview(delay) {
		clearTimeout(timer);

		timer = setTimeout(function() {
			var current = ++sequence;
			var data = panel.find('input[type="text"], input[type="hidden"], select').serializeArray();

			data.push({ name: 'product_id', value: productId });

			panel.find('.gelato-status').text(updatingText);

			$.ajax({
				url: 'index.php?route=modification/gelato/preview',
				type: 'post',
				data: data,
				dataType: 'json'
			}).done(function(json) {
				// A newer change may already be on its way
				if (current !== sequence) {
					return;
				}

				if (json['error']) {
					panel.find('.gelato-status').html(json['error']);
					return;
				}

				var proofs = panel.find('.gelato-proofs').empty();

				$.each(json['images'], function(i, image) {
					var figure = $('<div class="gelato-proof"></div>').appendTo(proofs);

					$('<img />').attr({ src: image['src'], alt: image['name'] }).appendTo(figure);

					if (json['images'].length > 1) {
						$('<span class="help"></span>').text(image['name']).appendTo(figure);
					}
				});

				panel.find('.gelato-status').html(json['messages'].join('<br />'));
			}).fail(function() {
				panel.find('.gelato-status').empty();
			});
		}, delay);
	}

	function counter(input) {
		input.next('.gelato-count').find('span').text(Math.max(0, input.attr('maxlength') - input.val().length));
	}

	function swatch(select) {
		select.next('.gelato-swatch').css('background-color', select.val());
	}

	panel.find('.gelato-text').each(function() {
		counter($(this));
	}).on('input', function() {
		counter($(this));
		preview(600);
	}).on('keypress', function(e) {
		if (e.which === 13) {
			e.preventDefault();
		}
	});

	panel.find('.gelato-colour').each(function() {
		swatch($(this));
	});

	panel.find('select').on('change', function() {
		swatch($(this).filter('.gelato-colour'));
		preview(100);
	});

	panel.find('.gelato-file').each(function() {
		var input = $(this);
		var field = input.closest('.gelato-field');
		var crop = field.find('.gelato-crop');
		var image = crop.find('.gelato-crop-box img');
		var chosen = field.find('.gelato-chosen');
		var message = field.find('.gelato-message');
		var cropper = null;
		var address = null;

		input.simpleFileInput({
			placeholder: pickText,
			buttonText: browseText,
			allowedExts: ['jpg', 'jpeg', 'png', 'webp', 'JPG', 'JPEG', 'PNG', 'WEBP', 'Jpg', 'Jpeg', 'Png'],
			width: 282,
			onError: function() {
				message.text(fileError);
			}
		});

		function resetPicker() {
			input.val('');
			input.next('.sfi-wrapper').removeClass('sfi-valid sfi-error').find('.sfi-filename').text(pickText);
		}

		function closeCrop() {
			if (cropper) {
				cropper.destroy();
				cropper = null;
			}

			if (address) {
				URL.revokeObjectURL(address);
				address = null;
			}

			crop.addClass('gelato-hidden');
			$('#gelato-pending').val('');
			resetPicker();
		}

		input.on('change', function() {
			var file = this.files && this.files[0];

			if (!file) {
				return;
			}

			// Only one photo is placed at a time
			panel.find('.gelato-crop').not('.gelato-hidden').find('.gelato-cancel').trigger('click');

			message.empty();

			address = URL.createObjectURL(file);

			image.off('load error').one('load', function() {
				if (cropper) {
					cropper.destroy();
				}

				cropper = new Cropper(image[0], {
					aspectRatio: parseFloat(field.data('ratio')),
					viewMode: 1,
					dragMode: 'move',
					autoCropArea: 1,
					toggleDragModeOnDblclick: false
				});
			}).one('error', function() {
				closeCrop();
				message.text(fileError);
			});

			crop.removeClass('gelato-hidden');
			$('#gelato-pending').val(field.data('element'));
			image.attr('src', address);
		});

		field.find('.gelato-rotate').on('click', function() {
			if (cropper) {
				cropper.rotate(90);
			}
		});

		field.find('.gelato-undo').on('click', function() {
			if (cropper) {
				cropper.reset();
			}
		});

		field.find('.gelato-cancel').on('click', function() {
			closeCrop();
		});

		field.find('.gelato-use').on('click', function() {
			if (!cropper) {
				return;
			}

			var button = $(this);
			var pixels = parseInt(field.data('pixels'), 10);

			var canvas = cropper.getCroppedCanvas({
				maxWidth: pixels,
				maxHeight: pixels,
				fillColor: '#ffffff',
				imageSmoothingQuality: 'high'
			});

			if (!canvas) {
				message.text(uploadError);
				return;
			}

			button.prop('disabled', true);
			message.text(uploadingText);

			canvas.toBlob(function(blob) {
				if (!blob) {
					button.prop('disabled', false);
					message.text(uploadError);
					return;
				}

				var data = new FormData();

				data.append('product_id', productId);
				data.append('element_id', field.data('element'));
				data.append('file', blob, 'photo.jpg');

				$.ajax({
					url: 'index.php?route=modification/gelato/upload',
					type: 'post',
					data: data,
					processData: false,
					contentType: false,
					dataType: 'json'
				}).done(function(json) {
					if (json['error']) {
						message.html(json['error']);
						return;
					}

					closeCrop();

					chosen.removeClass('gelato-hidden').find('.gelato-thumb').attr('src', json['thumb']);
					message.text(json['low'] ? lowText : '');

					preview(0);
				}).fail(function() {
					message.text(uploadError);
				}).always(function() {
					button.prop('disabled', false);
				});
			}, 'image/jpeg', 0.9);
		});

		field.find('.gelato-remove').on('click', function() {
			$.ajax({
				url: 'index.php?route=modification/gelato/remove',
				type: 'post',
				data: { product_id: productId, element_id: field.data('element') },
				dataType: 'json'
			}).done(function(json) {
				if (json['error']) {
					message.html(json['error']);
					return;
				}

				chosen.addClass('gelato-hidden').find('.gelato-thumb').attr('src', '');
				message.empty();
				closeCrop();
				preview(0);
			}).fail(function() {
				message.text(uploadError);
			});
		});
	});

	preview(0);
});
//--></script>
<?php } ?>