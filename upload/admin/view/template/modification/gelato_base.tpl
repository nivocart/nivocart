<?php echo $header; ?>
<div id="content">
  <div class="breadcrumb">
  <?php foreach ($breadcrumbs as $breadcrumb) { ?>
    <?php echo $breadcrumb['separator']; ?><a href="<?php echo $breadcrumb['href']; ?>"><?php echo $breadcrumb['text']; ?></a>
  <?php } ?>
  </div>
  <?php if ($error_warning) { ?>
    <div class="warning"><?php echo $error_warning; ?></div>
  <?php } ?>
  <?php if ($success) { ?>
    <div class="success"><?php echo $success; ?></div>
  <?php } ?>
  <div class="box">
    <div class="heading">
      <h1><img src="view/image/offer.png" alt="" /> <?php echo $form_title; ?></h1>
      <div class="buttons">
        <a onclick="$('#form').submit();" class="button-save ripple"><?php echo $button_save; ?></a>
        <a onclick="apply();" class="button-save ripple"><?php echo $button_apply; ?></a>
        <a href="<?php echo $cancel; ?>" class="button-cancel ripple"><?php echo $button_cancel; ?></a>
      </div>
    </div>
    <div class="content">
      <div id="tabs" class="htabs">
        <a href="#tab-general"><?php echo $tab_general; ?></a>
        <a href="#tab-variants"><?php echo $tab_variants; ?></a>
        <a href="#tab-areas"><?php echo $tab_areas; ?></a>
      </div>
      <form action="<?php echo $action; ?>" method="post" enctype="multipart/form-data" id="form">
        <div id="tab-general">
          <table class="form">
            <tr>
              <td><span class="required">*</span> <?php echo $entry_name; ?><span class="help"><?php echo $help_name; ?></span></td>
              <td><?php if ($error_name) { ?>
                <input type="text" name="name" value="<?php echo $name; ?>" size="60" class="input-error" />
                <span class="error"><?php echo $error_name; ?></span>
              <?php } else { ?>
                <input type="text" name="name" value="<?php echo $name; ?>" size="60" />
              <?php } ?></td>
            </tr>
            <tr>
              <td><?php echo $entry_category; ?><span class="help"><?php echo $help_category; ?></span></td>
              <td><?php if ($error_category) { ?>
                <input type="text" name="category" value="<?php echo $category; ?>" size="40" class="input-error" />
                <span class="error"><?php echo $error_category; ?></span>
              <?php } else { ?>
                <input type="text" name="category" value="<?php echo $category; ?>" size="40" />
              <?php } ?></td>
            </tr>
            <tr>
              <td><?php echo $entry_note; ?><span class="help"><?php echo $help_note; ?></span></td>
              <td><textarea name="note" cols="80" rows="4"><?php echo $note; ?></textarea></td>
            </tr>
            <tr>
              <td><?php echo $entry_status; ?><span class="help"><?php echo $help_status; ?></span></td>
              <td><input type="radio" name="status" value="1" id="status-on" class="radio"<?php if ($status) { ?> checked<?php } ?> />
                <label for="status-on"><span><span></span></span><?php echo $text_yes; ?></label>
                <input type="radio" name="status" value="0" id="status-off" class="radio"<?php if (!$status) { ?> checked<?php } ?> />
                <label for="status-off"><span><span></span></span><?php echo $text_no; ?></label></td>
            </tr>
          </table>
        </div>
        <div id="tab-variants">
          <div class="tooltip"><?php echo $text_variants_info; ?></div>
          <?php if ($variants) { ?>
          <p><a id="button-check-all" class="button button-align ripple"><i class="fa fa-refresh"></i> &nbsp; <?php echo $button_check_all; ?></a></p>
          <?php } ?>
          <div id="gelato-check-result"></div>
          <table class="list">
            <thead>
              <tr>
                <td class="center"><?php echo $column_sort; ?></td>
                <td class="left"><?php echo $column_label; ?></td>
                <td class="left"><?php echo $column_product_uid; ?></td>
                <td class="left"><?php echo $column_check; ?></td>
                <td class="right"><?php echo $column_price; ?></td>
                <td class="right"><?php echo $column_delivery; ?></td>
                <td class="center"><?php echo $column_remove; ?></td>
                <td class="right"><?php echo $column_action; ?></td>
              </tr>
            </thead>
            <tbody>
            <?php if ($variants) { ?>
              <?php foreach ($variants as $variant) { ?>
              <tr class="gelato-variant" id="variant-<?php echo $variant['variant_id']; ?>" data-id="<?php echo $variant['variant_id']; ?>">
                <td class="center"><input type="text" name="variant[<?php echo $variant['variant_id']; ?>][sort_order]" value="<?php echo $variant['sort_order']; ?>" size="3" /></td>
                <td class="left"><input type="text" name="variant[<?php echo $variant['variant_id']; ?>][label]" value="<?php echo $variant['label']; ?>" size="28" maxlength="128" class="gelato-label" /></td>
                <td class="left"><?php echo $variant['product_uid']; ?>
                  <span class="help gelato-details"><?php echo $variant['details']; ?></span></td>
                <td class="left"><span class="gelato-status<?php if ($variant['status'] === 'ok') { ?> enabled<?php } elseif ($variant['status'] !== 'unchecked') { ?> disabled<?php } ?>"><?php echo $variant['status_text']; ?></span>
                  <span class="help gelato-notes"><?php echo $variant['notes']; ?></span></td>
                <td class="right gelato-price"><?php echo $variant['price']; ?></td>
                <td class="right gelato-delivery"><?php echo $variant['delivery']; ?></td>
                <td class="center"><input type="checkbox" name="variant[<?php echo $variant['variant_id']; ?>][remove]" value="1" id="remove-<?php echo $variant['variant_id']; ?>" class="checkbox"<?php if ($variant['remove']) { ?> checked<?php } ?> />
                  <label for="remove-<?php echo $variant['variant_id']; ?>"><span></span></label></td>
                <td class="right"><a class="button ripple gelato-check"><?php echo $button_check; ?></a></td>
              </tr>
              <?php } ?>
            <?php } else { ?>
              <tr>
                <td class="center" colspan="8"><?php echo $text_no_variants; ?></td>
              </tr>
            <?php } ?>
            </tbody>
          </table>
          <table class="form">
            <tr>
              <td><?php echo $entry_new_uids; ?><span class="help"><?php echo $help_new_uids; ?></span></td>
              <td><textarea name="new_uids" cols="110" rows="6"<?php if ($error_new_uids) { ?> class="input-error"<?php } ?>><?php echo $new_uids; ?></textarea>
              <?php if ($error_new_uids) { ?>
                <span class="error"><?php echo $error_new_uids; ?></span>
              <?php } ?>
                <span class="help"><?php echo $text_save_first; ?></span></td>
            </tr>
          </table>
        </div>
        <div id="tab-areas">
          <div class="tooltip"><?php echo $text_areas_info; ?></div>
          <table class="list">
            <thead>
              <tr>
                <td class="center"><?php echo $column_sort; ?></td>
                <td class="left"><span class="required">*</span> <?php echo $column_area_name; ?></td>
                <td class="left"><span class="required">*</span> <?php echo $column_file_type; ?></td>
                <td class="left"><?php echo $column_variant; ?></td>
                <td class="center"><span class="required">*</span> <?php echo $column_width; ?></td>
                <td class="center"><span class="required">*</span> <?php echo $column_height; ?></td>
                <td class="center"><?php echo $column_bleed; ?></td>
                <td class="center"><span class="required">*</span> <?php echo $column_dpi; ?></td>
                <td class="right"><?php echo $column_pixels; ?></td>
                <td class="right"><?php echo $column_action; ?></td>
              </tr>
            </thead>
            <tbody id="gelato-areas">
            <?php foreach ($areas as $row => $area) { ?>
              <tr class="gelato-area">
                <td class="center"><input type="hidden" name="area[<?php echo $row; ?>][area_id]" value="<?php echo $area['area_id']; ?>" />
                  <input type="text" name="area[<?php echo $row; ?>][sort_order]" value="<?php echo $area['sort_order']; ?>" size="3" /></td>
                <td class="left"><input type="text" name="area[<?php echo $row; ?>][name]" value="<?php echo $area['name']; ?>" size="20" />
                <?php if (isset($error_areas[$row])) { ?>
                  <span class="error"><?php echo $error_areas[$row]; ?></span>
                <?php } ?></td>
                <td class="left"><input type="text" name="area[<?php echo $row; ?>][file_type]" value="<?php echo $area['file_type']; ?>" size="14" list="gelato-file-types" /></td>
                <td class="left"><select name="area[<?php echo $row; ?>][variant_id]">
                  <option value="0"><?php echo $text_all_variants; ?></option>
                  <?php foreach ($variants as $variant) { ?>
                    <option value="<?php echo $variant['variant_id']; ?>"<?php if ($variant['variant_id'] == $area['variant_id']) { ?> selected="selected"<?php } ?>><?php echo $variant['label'] ? $variant['label'] : $variant['product_uid']; ?></option>
                  <?php } ?>
                </select></td>
                <td class="center"><input type="text" name="area[<?php echo $row; ?>][width_mm]" value="<?php echo $area['width_mm']; ?>" size="7" class="gelato-width" /></td>
                <td class="center"><input type="text" name="area[<?php echo $row; ?>][height_mm]" value="<?php echo $area['height_mm']; ?>" size="7" class="gelato-height" /></td>
                <td class="center"><input type="text" name="area[<?php echo $row; ?>][bleed_mm]" value="<?php echo $area['bleed_mm']; ?>" size="5" class="gelato-bleed" /></td>
                <td class="center"><input type="text" name="area[<?php echo $row; ?>][dpi]" value="<?php echo $area['dpi']; ?>" size="5" class="gelato-dpi" /></td>
                <td class="right gelato-pixels"></td>
                <td class="right"><a class="button-delete ripple gelato-area-remove"><?php echo $button_remove; ?></a></td>
              </tr>
            <?php } ?>
              <tr id="gelato-no-areas">
                <td class="center" colspan="10"><?php echo $text_no_areas; ?></td>
              </tr>
            </tbody>
          </table>
          <p><a id="button-add-area" class="button button-align ripple"><i class="fa fa-plus"></i> &nbsp; <?php echo $button_add_area; ?></a></p>
          <datalist id="gelato-file-types">
            <option value="default"></option>
            <option value="back"></option>
            <option value="neck-inner"></option>
            <option value="neck-outer"></option>
            <option value="sleeve-left"></option>
            <option value="sleeve-right"></option>
          </datalist>
        </div>
      </form>
    </div>
  </div>
</div>

<script type="text/template" id="gelato-area-template">
  <tr class="gelato-area">
    <td class="center"><input type="hidden" name="area[__row__][area_id]" value="0" />
      <input type="text" name="area[__row__][sort_order]" value="0" size="3" /></td>
    <td class="left"><input type="text" name="area[__row__][name]" value="" size="20" /></td>
    <td class="left"><input type="text" name="area[__row__][file_type]" value="default" size="14" list="gelato-file-types" /></td>
    <td class="left"><select name="area[__row__][variant_id]">
      <option value="0"><?php echo $text_all_variants; ?></option>
      <?php foreach ($variants as $variant) { ?>
        <option value="<?php echo $variant['variant_id']; ?>"><?php echo $variant['label'] ? $variant['label'] : $variant['product_uid']; ?></option>
      <?php } ?>
    </select></td>
    <td class="center"><input type="text" name="area[__row__][width_mm]" value="" size="7" class="gelato-width" /></td>
    <td class="center"><input type="text" name="area[__row__][height_mm]" value="" size="7" class="gelato-height" /></td>
    <td class="center"><input type="text" name="area[__row__][bleed_mm]" value="0" size="5" class="gelato-bleed" /></td>
    <td class="center"><input type="text" name="area[__row__][dpi]" value="300" size="5" class="gelato-dpi" /></td>
    <td class="right gelato-pixels"></td>
    <td class="right"><a class="button-delete ripple gelato-area-remove"><?php echo $button_remove; ?></a></td>
  </tr>
</script>

<script type="text/javascript"><!--
$('#tabs a').tabs();

<?php if ($error_tab) { ?>
$('#tabs a[href="<?php echo $error_tab; ?>"]').trigger('click');
<?php } ?>
//--></script>

<script type="text/javascript"><!--
var areaRow = <?php echo count($areas); ?>;

function areaPixels(row) {
  var width = parseFloat(String(row.find('.gelato-width').val()).replace(',', '.'));
  var height = parseFloat(String(row.find('.gelato-height').val()).replace(',', '.'));
  var bleed = parseFloat(String(row.find('.gelato-bleed').val()).replace(',', '.')) || 0;
  var dpi = parseInt(row.find('.gelato-dpi').val(), 10);
  var text = '';

  if (width > 0 && height > 0 && dpi > 0) {
    var x = Math.round((width + 2 * bleed) / 25.4 * dpi);
    var y = Math.round((height + 2 * bleed) / 25.4 * dpi);

    text = x + ' x ' + y;

    if (x * y > 40000000) {
      text += ' ' + <?php echo json_encode($text_very_large); ?>;
    }
  }

  row.find('.gelato-pixels').text(text);
}

function areaEmpty() {
  $('#gelato-no-areas').toggle(!$('#gelato-areas .gelato-area').length);
}

$('#button-add-area').on('click', function() {
  var row = $($.trim($('#gelato-area-template').html()).replace(/__row__/g, areaRow++));

  $('#gelato-no-areas').before(row);

  areaPixels(row);
  areaEmpty();
});

$('#gelato-areas').on('click', '.gelato-area-remove', function() {
  $(this).closest('tr').remove();

  areaEmpty();
});

$('#gelato-areas').on('input', 'input', function() {
  areaPixels($(this).closest('tr'));
});

$('#gelato-areas .gelato-area').each(function() {
  areaPixels($(this));
});

areaEmpty();
//--></script>

<script type="text/javascript"><!--
function checkVariant(row) {
  var button = row.find('.gelato-check');

  return $.ajax({
    url: 'index.php?route=modification/gelato/check&token=<?php echo $token; ?>',
    type: 'post',
    dataType: 'json',
    data: {variant_id: row.data('id')},
    beforeSend: function() {
      row.find('.gelato-status').removeClass('enabled disabled').text(<?php echo json_encode($text_checking); ?>);
    },
    success: function(json) {
      if (json['row']) {
        var data = json['row'];
        var label = row.find('.gelato-label');
        var status = row.find('.gelato-status');

        if (!label.val()) {
          label.val(data['label']);
        }

        status.text(data['status_text']);

        if (data['status'] === 'ok') {
          status.addClass('enabled');
        } else if (data['status'] !== 'unchecked') {
          status.addClass('disabled');
        }

        // These values are already escaped by the controller
        row.find('.gelato-details').html(data['details']);
        row.find('.gelato-notes').html(data['notes']);
        row.find('.gelato-price').html(data['price']);
        row.find('.gelato-delivery').html(data['delivery']);
      } else {
        row.find('.gelato-status').text('');
      }

      if (json['error']) {
        checkError(row, json['error']);
      }
    },
    error: function(xhr, ajaxOptions, thrownError) {
      row.find('.gelato-status').text('');

      checkError(row, thrownError + ' ' + xhr.statusText);
    }
  });
}

function checkError(row, message) {
  var name = row.find('.gelato-label').val() || row.data('id');

  $('#gelato-check-result').append($('<div class="warning"></div>').text(name + ': ' + message));
}

$('.gelato-check').on('click', function() {
  $('#gelato-check-result').empty();

  checkVariant($(this).closest('tr'));
});

$('#button-check-all').on('click', function() {
  $.confirm({
    title: <?php echo json_encode($button_check_title); ?>,
    content: <?php echo json_encode($text_confirm_check_all); ?>,
    icon: 'fa fa-question-circle',
    theme: 'light',
    useBootstrap: false,
    boxWidth: 580,
    animation: 'zoom',
    closeAnimation: 'scale',
    opacity: 0.1,
    buttons: {
      confirm: function() {
        $('#gelato-check-result').empty();
        checkNext($('.gelato-variant').toArray());
      },
      cancel: function() {}
    }
  });
});

function checkNext(rows) {
  if (!rows.length) {
    return;
  }

  checkVariant($(rows.shift())).always(function(json) {
    // Stop when the key is missing or refused, every other line would fail the same way
    if (json && json['stop']) {
      return;
    }

    checkNext(rows);
  });
}
//--></script>

<?php echo $footer; ?>