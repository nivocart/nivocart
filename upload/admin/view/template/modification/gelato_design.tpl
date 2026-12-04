<?php
// One row of the element tables, used for the saved elements and for the rows added in the browser
$template_vars = get_defined_vars();

$element_row = function ($row, array $element, string $error = '') use ($template_vars) {
  extract($template_vars, EXTR_SKIP);

  $name = 'element[' . $row . ']';
  $id = 'element-' . $row;
  $type = $element['type'];
?>
              <tr class="gelato-element">
                <td class="center"><input type="hidden" name="<?php echo $name; ?>[element_id]" value="<?php echo (int)$element['element_id']; ?>" />
                  <input type="hidden" name="<?php echo $name; ?>[area_id]" value="<?php echo $element['area_id']; ?>" />
                  <input type="hidden" name="<?php echo $name; ?>[type]" value="<?php echo $type; ?>" />
                  <input type="text" name="<?php echo $name; ?>[sort_order]" value="<?php echo $element['sort_order']; ?>" size="3" class="gelato-layer" /></td>
                <td class="left"><b><?php echo ${'text_type_' . $type}; ?></b>
                <?php if ($error) { ?>
                  <span class="error"><?php echo $error; ?></span>
                <?php } ?></td>
                <td class="left" nowrap="nowrap">
                  X <input type="text" name="<?php echo $name; ?>[x]" value="<?php echo $element['x']; ?>" size="6" />
                  Y <input type="text" name="<?php echo $name; ?>[y]" value="<?php echo $element['y']; ?>" size="6" /><br />
                  W <input type="text" name="<?php echo $name; ?>[width]" value="<?php echo $element['width']; ?>" size="6" />
                  H <input type="text" name="<?php echo $name; ?>[height]" value="<?php echo $element['height']; ?>" size="6" />
                </td>
                <td class="left">
                <?php if ($type === 'art') { ?>
                  <div class="image">
                    <img src="<?php echo $element['thumb']; ?>" alt="" id="<?php echo $id; ?>-thumb" /><br />
                    <input type="hidden" name="<?php echo $name; ?>[image]" value="<?php echo $element['image']; ?>" id="<?php echo $id; ?>-image" />
                    <a onclick="image_upload('<?php echo $id; ?>-image', '<?php echo $id; ?>-thumb');" class="button-browse"></a><a onclick="image_clear('<?php echo $id; ?>-image', '<?php echo $id; ?>-thumb');" class="button-recycle"></a>
                  </div>
                  <input type="hidden" name="<?php echo $name; ?>[label]" value="<?php echo $element['label']; ?>" />
                <?php } else { ?>
                  <?php echo $text_label; ?><br />
                  <input type="text" name="<?php echo $name; ?>[label]" value="<?php echo $element['label']; ?>" size="30" maxlength="40" />
                <?php } ?>
                <?php if ($type === 'text') { ?>
                  <br />
                  <?php echo $text_default_text; ?><br />
                  <input type="text" name="<?php echo $name; ?>[default_text]" value="<?php echo $element['default_text']; ?>" size="30" maxlength="100" /><br />
                  <?php echo $text_font; ?>
                  <select name="<?php echo $name; ?>[font]">
                  <?php foreach ($fonts as $key => $font) { ?>
                    <option value="<?php echo $key; ?>"<?php if ($key === $element['font']) { ?> selected="selected"<?php } ?>><?php echo $font; ?></option>
                  <?php } ?>
                  </select><br />
                  <?php echo $text_colour; ?>
                  <input type="color" name="<?php echo $name; ?>[colour]" value="<?php echo $element['colour']; ?>" />
                  &nbsp; <?php echo $text_align; ?>
                  <select name="<?php echo $name; ?>[align]">
                  <?php foreach (['left' => $text_left, 'center' => $text_center, 'right' => $text_right] as $key => $title) { ?>
                    <option value="<?php echo $key; ?>"<?php if ($key === $element['align']) { ?> selected="selected"<?php } ?>><?php echo $title; ?></option>
                  <?php } ?>
                  </select>
                <?php } ?>
                </td>
                <td class="left">
                <?php if ($type === 'text') { ?>
                  <input type="checkbox" name="<?php echo $name; ?>[customer_text]" value="1" id="<?php echo $id; ?>-text" class="checkbox"<?php if (!empty($element['customer_text'])) { ?> checked<?php } ?> />
                  <label for="<?php echo $id; ?>-text"><span></span> <?php echo $text_customer_text; ?></label><br />
                <?php } ?>
                <?php if ($type !== 'art') { ?>
                  <input type="checkbox" name="<?php echo $name; ?>[required]" value="1" id="<?php echo $id; ?>-required" class="checkbox"<?php if (!empty($element['required'])) { ?> checked<?php } ?> />
                  <label for="<?php echo $id; ?>-required"><span></span> <?php echo $text_required; ?></label><br />
                <?php } ?>
                <?php if ($type === 'text') { ?>
                  <input type="checkbox" name="<?php echo $name; ?>[customer_font]" value="1" id="<?php echo $id; ?>-font" class="checkbox"<?php if (!empty($element['customer_font'])) { ?> checked<?php } ?> />
                  <label for="<?php echo $id; ?>-font"><span></span> <?php echo $text_customer_font; ?></label><br />
                  <input type="checkbox" name="<?php echo $name; ?>[customer_colour]" value="1" id="<?php echo $id; ?>-colour" class="checkbox"<?php if (!empty($element['customer_colour'])) { ?> checked<?php } ?> />
                  <label for="<?php echo $id; ?>-colour"><span></span> <?php echo $text_customer_colour; ?></label><br />
                  <?php echo $text_max_length; ?>
                  <input type="text" name="<?php echo $name; ?>[max_length]" value="<?php echo $element['max_length']; ?>" size="4" />
                <?php } ?>
                </td>
                <td class="right"><a class="button-delete ripple gelato-element-remove"><?php echo $button_remove; ?></a></td>
              </tr>
<?php
};
?>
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
        <?php if ($create_url) { ?>
          <a href="<?php echo $create_url; ?>" class="button ripple" id="button-create-product"><?php echo $button_create_product; ?></a>
        <?php } ?>
        <?php if ($product_url) { ?>
          <a href="<?php echo $product_url; ?>" class="button ripple"><?php echo $button_view_product; ?></a>
        <?php } ?>
        <a onclick="$('#form').submit();" class="button-save ripple"><?php echo $button_save; ?></a>
        <a onclick="apply();" class="button-save ripple"><?php echo $button_apply; ?></a>
        <a href="<?php echo $cancel; ?>" class="button-cancel ripple"><?php echo $button_cancel; ?></a>
      </div>
    </div>
    <div class="content">
      <div id="tabs" class="htabs">
        <a href="#tab-general"><?php echo $tab_general; ?></a>
        <a href="#tab-layout"><?php echo $tab_layout; ?></a>
      </div>
      <form action="<?php echo $action; ?>" method="post" enctype="multipart/form-data" id="form">
        <div id="tab-general">
          <table class="form">
            <tr>
              <td><span class="required">*</span> <?php echo $entry_name; ?><span class="help"><?php echo $help_design_name; ?></span></td>
              <td><?php if ($error_name) { ?>
                <input type="text" name="name" value="<?php echo $name; ?>" size="60" class="input-error" />
                <span class="error"><?php echo $error_name; ?></span>
              <?php } else { ?>
                <input type="text" name="name" value="<?php echo $name; ?>" size="60" />
              <?php } ?></td>
            </tr>
            <tr>
              <td><span class="required">*</span> <?php echo $entry_blank; ?><span class="help"><?php echo $help_blank; ?></span></td>
              <td><?php if ($design_id) { ?>
                <input type="hidden" name="base_id" value="<?php echo $base_id; ?>" />
                <b><?php echo $base_name; ?></b>
              <?php } else { ?>
                <select name="base_id" id="gelato-blank">
                  <option value="0"><?php echo $text_select; ?></option>
                <?php foreach ($bases as $base) { ?>
                  <option value="<?php echo $base['base_id']; ?>"<?php if ($base['base_id'] == $base_id) { ?> selected="selected"<?php } ?>><?php echo $base['name']; ?></option>
                <?php } ?>
                </select>
                <?php if ($error_blank) { ?>
                  <span class="error"><?php echo $error_blank; ?></span>
                <?php } ?>
              <?php } ?></td>
            </tr>
            <tr>
              <td><?php echo $entry_status; ?><span class="help"><?php echo $help_design_status; ?></span></td>
              <td><input type="radio" name="status" value="1" id="status-on" class="radio"<?php if ($status) { ?> checked<?php } ?> />
                <label for="status-on"><span><span></span></span><?php echo $text_yes; ?></label>
                <input type="radio" name="status" value="0" id="status-off" class="radio"<?php if (!$status) { ?> checked<?php } ?> />
                <label for="status-off"><span><span></span></span><?php echo $text_no; ?></label></td>
            </tr>
          </table>
        </div>
        <div id="tab-layout">
          <div class="tooltip"><?php echo $text_layout_info; ?></div>
          <div id="gelato-proof-result"></div>
          <?php if ($base_id && !$areas) { ?>
            <div class="attention"><?php echo $text_no_areas_design; ?></div>
          <?php } ?>
          <?php if (!$base_id) { ?>
            <div class="attention"><?php echo $text_choose_blank; ?></div>
          <?php } ?>
          <?php foreach ($areas as $area) { ?>
          <h2><?php echo $area['name']; ?> &ndash; <?php echo sprintf($text_area_size, $area['width'], $area['height']); ?></h2>
          <?php if ($area['bleed']) { ?>
            <span class="help"><?php echo sprintf($text_bleed, $area['bleed']); ?></span>
          <?php } ?>
          <table class="list">
            <thead>
              <tr>
                <td class="center"><?php echo $column_layer; ?></td>
                <td class="left"><?php echo $column_type; ?></td>
                <td class="left"><?php echo $column_position; ?></td>
                <td class="left"><?php echo $column_content; ?></td>
                <td class="left"><?php echo $column_customer; ?></td>
                <td class="right"><?php echo $column_action; ?></td>
              </tr>
            </thead>
            <tbody class="gelato-elements" data-area="<?php echo $area['area_id']; ?>" data-width="<?php echo $area['width']; ?>" data-height="<?php echo $area['height']; ?>">
            <?php foreach ($area['elements'] as $row => $element) { ?>
              <?php $element_row($row, $element, $error_elements[$row] ?? ''); ?>
            <?php } ?>
              <tr class="gelato-no-elements">
                <td class="center" colspan="6"><?php echo $text_no_elements; ?></td>
              </tr>
            </tbody>
          </table>
          <p>
            <a class="button button-align ripple gelato-add" data-type="art" data-area="<?php echo $area['area_id']; ?>"><i class="fa fa-picture-o"></i> &nbsp; <?php echo $button_add_art; ?></a>
            <a class="button button-align ripple gelato-add" data-type="text" data-area="<?php echo $area['area_id']; ?>"><i class="fa fa-font"></i> &nbsp; <?php echo $button_add_text; ?></a>
            <a class="button button-align ripple gelato-add" data-type="photo" data-area="<?php echo $area['area_id']; ?>"><i class="fa fa-camera"></i> &nbsp; <?php echo $button_add_photo; ?></a>
            <a class="button button-align ripple gelato-proof-button"><i class="fa fa-refresh"></i> &nbsp; <?php echo $button_proof; ?></a>
            <?php if ($area['print_file']) { ?>
              <a href="<?php echo $area['print_file']; ?>" class="button button-align ripple"><i class="fa fa-download"></i> &nbsp; <?php echo $button_print_file; ?></a>
            <?php } ?>
          </p>
          <table class="form">
            <tr>
              <td><?php echo $text_proof; ?><span class="help"><?php echo $text_proof_info; ?></span></td>
              <td><div class="gelato-proof" id="gelato-proof-<?php echo $area['area_id']; ?>"></div></td>
            </tr>
          </table>
          <?php } ?>
        </div>
      </form>
    </div>
  </div>
</div>

<?php foreach (['art', 'text', 'photo'] as $type) { ?>
<script type="text/template" id="gelato-template-<?php echo $type; ?>">
<?php $element_row('__row__', [
  'element_id' => 0, 'area_id' => '__area__', 'type' => $type, 'sort_order' => '__layer__',
  'x' => '__x__', 'y' => '__y__', 'width' => '__width__', 'height' => '__height__',
  'label' => '', 'image' => '', 'thumb' => $no_image, 'default_text' => '', 'font' => 'poppins', 'colour' => '#1e1e1e',
  'align' => 'center', 'max_length' => 20, 'customer_text' => 1, 'customer_font' => 0, 'customer_colour' => 0,
  'required' => ($type === 'photo') ? 1 : 0
]); ?>
</script>
<?php } ?>

<script type="text/javascript"><!--
$('#tabs a').tabs();

<?php if ($error_tab) { ?>
$('#tabs a[href="<?php echo $error_tab; ?>"]').trigger('click');
<?php } elseif ($design_id) { ?>
$('#tabs a[href="#tab-layout"]').trigger('click');
<?php } ?>

$('#gelato-blank').on('change', function() {
  var url = '<?php echo str_replace('&amp;', '&', $blank_url); ?>';

  location.href = url + '&base_id=' + encodeURIComponent($(this).val());
});
//--></script>

<script type="text/javascript"><!--
var elementRow = <?php echo (int)$element_row_count; ?>;
var proofTimer = null;
var proofRequest = null;

function elementEmpty() {
  $('.gelato-elements').each(function() {
    $(this).find('.gelato-no-elements').toggle(!$(this).find('.gelato-element').length);
  });
}

function proofSoon() {
  clearTimeout(proofTimer);

  proofTimer = setTimeout(proofNow, 700);
}

function proofNow() {
  clearTimeout(proofTimer);

  if (!$('.gelato-proof').length) {
    return;
  }

  if (proofRequest) {
    proofRequest.abort();
  }

  proofRequest = $.ajax({
    url: 'index.php?route=modification/gelato/designProof&token=<?php echo $token; ?>',
    type: 'post',
    dataType: 'json',
    data: $('#form').find('input[name="base_id"], select[name="base_id"], .gelato-elements :input').serialize(),
    success: function(json) {
      $('#gelato-proof-result').empty();

      if (json['error']) {
        $('#gelato-proof-result').append($('<div class="warning"></div>').text(json['error']));
      }

      $.each(json['errors'] || [], function(index, message) {
        $('#gelato-proof-result').append($('<div class="warning"></div>').text(message));
      });

      $.each(json['areas'] || {}, function(area, source) {
        $('#gelato-proof-' + area).empty().append($('<img alt="" />').attr('src', source));
      });
    },
    error: function(xhr, status, thrownError) {
      if (status !== 'abort') {
        $('#gelato-proof-result').empty().append($('<div class="warning"></div>').text(thrownError + ' ' + xhr.statusText));
      }
    }
  });
}

$('.gelato-add').on('click', function() {
  var type = $(this).data('type');
  var area = $(this).data('area');
  var list = $('.gelato-elements[data-area="' + area + '"]');
  var width = parseFloat(list.data('width'));
  var height = parseFloat(list.data('height'));
  var layer = 0;

  list.find('.gelato-layer').each(function() {
    layer = Math.max(layer, parseInt($(this).val(), 10) || 0);
  });

  // A new element starts in the middle, half the width of the print area
  var box = {
    x: Math.round(width * 0.25),
    y: Math.round(height * (type === 'text' ? 0.4 : 0.2)),
    width: Math.round(width * 0.5),
    height: Math.round(height * (type === 'text' ? 0.2 : 0.6))
  };

  var html = $.trim($('#gelato-template-' + type).html())
    .replace(/__row__/g, elementRow++)
    .replace(/__area__/g, area)
    .replace(/__layer__/g, layer + 1)
    .replace(/__x__/g, box.x)
    .replace(/__y__/g, box.y)
    .replace(/__width__/g, box.width)
    .replace(/__height__/g, box.height);

  list.find('.gelato-no-elements').before(html);

  elementEmpty();
  proofSoon();
});

$('.gelato-elements').on('click', '.gelato-element-remove', function() {
  $(this).closest('tr').remove();

  elementEmpty();
  proofSoon();
});

$('.gelato-elements').on('input change', ':input', proofSoon);

$('.gelato-proof-button').on('click', proofNow);

elementEmpty();
proofNow();
//--></script>

<script type="text/javascript"><!--
function image_clear(field, thumb) {
  $('#' + thumb).attr('src', '<?php echo $no_image; ?>');
  $('#' + field).attr('value', '');

  proofSoon();
}

function image_upload(field, thumb) {
  $('#dialog').remove();

  $('#content').prepend('<div id="dialog"><iframe src="index.php?route=common/filemanager&token=<?php echo $token; ?>&field=' + encodeURIComponent(field) + '" width="100%" height="100%" frameborder="no" scrolling="auto"></iframe></div>');

  $('#dialog').dialog({
    title: <?php echo json_encode($text_image_manager); ?>,
    close: function(event, ui) {
      if ($('#' + field).attr('value')) {
        $.ajax({
          url: 'index.php?route=common/filemanager/image&token=<?php echo $token; ?>&image=' + encodeURIComponent($('#' + field).attr('value')),
          dataType: 'text',
          success: function(text) {
            $('#' + thumb).attr('src', text);
          }
        });
      } else {
        $('#' + thumb).attr('src', '<?php echo $no_image; ?>');
      }

      proofSoon();
    },
    bgiframe: false,
    width: Math.min($(window).width() - 20, 1400),
    height: Math.min($(window).height() - 20, 500),
    resizable: false,
    modal: false
  });
}
//--></script>

<?php echo $footer; ?>