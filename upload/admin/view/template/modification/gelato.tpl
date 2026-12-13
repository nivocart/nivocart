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
      <h1><img src="view/image/offer.png" alt="" /> <?php echo $heading_title; ?></h1>
      <div class="buttons">
        <a href="<?php echo $dashboard; ?>" target="_blank" rel="noopener noreferrer" class="button ripple"><i class="fa fa-external-link"></i> &nbsp; <?php echo $button_dashboard; ?></a>
        <a onclick="$('#form').submit();" class="button-save ripple"><?php echo $button_save; ?></a>
        <a href="<?php echo $cancel; ?>" class="button-cancel ripple"><?php echo $button_cancel; ?></a>
      </div>
    </div>
    <div class="content">
      <div id="tabs" class="htabs">
        <a href="#tab-products"><?php echo $tab_products; ?></a>
        <a href="#tab-designs"><?php echo $tab_designs; ?></a>
        <a href="#tab-orders"><?php echo $tab_orders; ?></a>
        <a href="#tab-personal"><?php echo $tab_personal; ?></a>
        <a href="#tab-settings"><?php echo $tab_settings; ?></a>
      </div>
      <div id="tab-products">
        <div class="tooltip"><?php echo $text_info; ?></div>
        <p>
          <a href="<?php echo $add; ?>" class="button button-align ripple"><i class="fa fa-plus"></i> &nbsp; <?php echo $button_add; ?></a>
          <a id="button-gelato-delete" class="button-delete button-align ripple"><?php echo $button_delete; ?></a>
        </p>
        <form action="<?php echo $delete; ?>" method="post" enctype="multipart/form-data" id="form-list">
          <table class="list">
            <thead>
              <tr>
                <td width="1" class="center"><input type="checkbox" onclick="$('#form-list input[name*=\'selected\']').prop('checked', this.checked);" id="check-all" class="checkbox" />
                  <label for="check-all"><span></span></label></td>
                <td class="left"><?php echo $column_name; ?></td>
                <td class="left"><?php echo $column_category; ?></td>
                <td class="center"><?php echo $column_variants; ?></td>
                <td class="center"><?php echo $column_areas; ?></td>
                <td class="right"><?php echo $column_price; ?></td>
                <td class="center"><?php echo $column_status; ?></td>
                <td class="right"><?php echo $column_action; ?></td>
              </tr>
            </thead>
            <tbody>
            <?php if ($bases) { ?>
              <?php foreach ($bases as $base) { ?>
              <tr>
                <td class="center"><input type="checkbox" name="selected[]" value="<?php echo $base['base_id']; ?>" id="selected-<?php echo $base['base_id']; ?>" class="checkbox" />
                  <label for="selected-<?php echo $base['base_id']; ?>"><span></span></label></td>
                <td class="left"><?php echo $base['name']; ?></td>
                <td class="left"><?php echo $base['category']; ?></td>
                <td class="center"><?php echo $base['variants']; ?></td>
                <td class="center"><?php echo $base['areas']; ?></td>
                <td class="right"><?php echo $base['price']; ?></td>
                <td class="center"><?php if ($base['status']) { ?>
                  <span class="enabled"><?php echo $text_enabled; ?></span>
                <?php } else { ?>
                  <span class="disabled"><?php echo $text_disabled; ?></span>
                <?php } ?></td>
                <td class="right"><a href="<?php echo $base['edit']; ?>" class="button ripple"><?php echo $text_edit; ?></a></td>
              </tr>
              <?php } ?>
            <?php } else { ?>
              <tr>
                <td class="center" colspan="8"><?php echo $text_no_results; ?></td>
              </tr>
            <?php } ?>
            </tbody>
          </table>
        </form>
        <div class="pagination"><?php echo $pagination; ?></div>
      </div>
      <div id="tab-designs">
        <div class="tooltip"><?php echo $text_designs_info; ?></div>
        <p>
          <a href="<?php echo $add_design; ?>" class="button button-align ripple"><i class="fa fa-plus"></i> &nbsp; <?php echo $button_add_design; ?></a>
          <a id="button-design-delete" class="button-delete button-align ripple"><?php echo $button_delete; ?></a>
        </p>
        <form action="<?php echo $delete_design; ?>" method="post" enctype="multipart/form-data" id="form-designs">
          <table class="list">
            <thead>
              <tr>
                <td width="1" class="center"><input type="checkbox" onclick="$('#form-designs input[name*=\'selected\']').prop('checked', this.checked);" id="check-designs" class="checkbox" />
                  <label for="check-designs"><span></span></label></td>
                <td class="left"><?php echo $column_name; ?></td>
                <td class="left"><?php echo $column_blank; ?></td>
                <td class="center"><?php echo $column_elements; ?></td>
                <td class="center"><?php echo $column_product; ?></td>
                <td class="center"><?php echo $column_status; ?></td>
                <td class="right"><?php echo $column_action; ?></td>
              </tr>
            </thead>
            <tbody>
            <?php if ($designs) { ?>
              <?php foreach ($designs as $design) { ?>
              <tr>
                <td class="center"><input type="checkbox" name="selected[]" value="<?php echo $design['design_id']; ?>" id="design-<?php echo $design['design_id']; ?>" class="checkbox" />
                  <label for="design-<?php echo $design['design_id']; ?>"><span></span></label></td>
                <td class="left"><?php echo $design['name']; ?></td>
                <td class="left"><?php echo $design['blank']; ?></td>
                <td class="center"><?php echo $design['elements']; ?></td>
                <td class="center"><?php if ($design['product_url']) { ?>
                  <a href="<?php echo $design['product_url']; ?>" class="<?php echo $design['product_status'] ? 'enabled' : 'disabled'; ?>"><?php echo $design['product']; ?></a>
                <?php } else { ?>
                  <?php echo $text_not_made; ?>
                <?php } ?></td>
                <td class="center"><?php if ($design['status']) { ?>
                  <span class="enabled"><?php echo $text_enabled; ?></span>
                <?php } else { ?>
                  <span class="disabled"><?php echo $text_disabled; ?></span>
                <?php } ?></td>
                <td class="right"><a href="<?php echo $design['edit']; ?>" class="button ripple"><?php echo $text_edit; ?></a></td>
              </tr>
              <?php } ?>
            <?php } else { ?>
              <tr>
                <td class="center" colspan="7"><?php echo $text_no_designs; ?></td>
              </tr>
            <?php } ?>
            </tbody>
          </table>
        </form>
        <div class="pagination"><?php echo $design_pagination; ?></div>
        <?php if ($blanks) { ?>
        <div class="attention"><?php echo $text_example_info; ?></div>
        <form action="<?php echo $example; ?>" method="post" enctype="multipart/form-data" id="form-example">
          <p>
            <select name="base_id">
            <?php foreach ($blanks as $blank) { ?>
              <option value="<?php echo $blank['base_id']; ?>"><?php echo $blank['name']; ?></option>
            <?php } ?>
            </select>
            <a onclick="$('#form-example').submit();" class="button button-align ripple"><i class="fa fa-magic"></i> &nbsp; <?php echo $button_example; ?></a>
          </p>
        </form>
        <?php } ?>
      </div>
      <div id="tab-orders">
        <div class="tooltip"><?php echo $text_orders_info; ?></div>
        <table class="list">
          <thead>
            <tr>
              <td class="left"><?php echo $column_order; ?></td>
              <td class="left"><?php echo $column_date; ?></td>
              <td class="left"><?php echo $column_customer; ?></td>
              <td class="right"><?php echo $column_total; ?></td>
              <td class="center"><?php echo $column_order_status; ?></td>
              <td class="center"><?php echo $column_gelato_status; ?></td>
              <td class="right"><?php echo $column_action; ?></td>
            </tr>
          </thead>
          <tbody>
          <?php if ($gelato_orders) { ?>
            <?php foreach ($gelato_orders as $gelato_order) { ?>
            <tr>
              <td class="left">#<?php echo $gelato_order['order_id']; ?></td>
              <td class="left"><?php echo $gelato_order['date']; ?></td>
              <td class="left"><?php echo $gelato_order['customer']; ?></td>
              <td class="right"><?php echo $gelato_order['total']; ?></td>
              <td class="center"><?php echo $gelato_order['order_status']; ?></td>
              <td class="center"><?php echo $gelato_order['status']; ?></td>
              <td class="right"><a href="<?php echo $gelato_order['view']; ?>" class="button ripple"><?php echo $text_view; ?></a></td>
            </tr>
            <?php } ?>
          <?php } else { ?>
            <tr>
              <td class="center" colspan="7"><?php echo $text_no_orders; ?></td>
            </tr>
          <?php } ?>
          </tbody>
        </table>
        <div class="pagination"><?php echo $order_pagination; ?></div>
      </div>
      <div id="tab-personal">
        <div class="tooltip"><?php echo $text_personal_info; ?></div>
        <table class="list">
          <thead>
            <tr>
              <td class="left"><?php echo $column_reference; ?></td>
              <td class="left"><?php echo $column_date; ?></td>
              <td class="left"><?php echo $column_shop_product; ?></td>
              <td class="left"><?php echo $column_summary; ?></td>
              <td class="center"><?php echo $column_order; ?></td>
              <td class="right"><?php echo $column_action; ?></td>
            </tr>
          </thead>
          <tbody>
          <?php if ($personalisations) { ?>
            <?php foreach ($personalisations as $personalisation) { ?>
            <tr>
              <td class="left"><?php echo $personalisation['ref']; ?></td>
              <td class="left"><?php echo $personalisation['date']; ?></td>
              <td class="left"><?php echo $personalisation['product']; ?></td>
              <td class="left"><?php echo $personalisation['summary']; ?></td>
              <td class="center"><?php if ($personalisation['order_id']) { ?>
                <a href="<?php echo $personalisation['order_url']; ?>">#<?php echo $personalisation['order_id']; ?></a>
              <?php } else { ?>
                <?php echo $text_not_ordered; ?>
              <?php } ?></td>
              <td class="right"><a href="<?php echo $personalisation['view']; ?>" class="button ripple"><?php echo $text_view; ?></a></td>
            </tr>
            <?php } ?>
          <?php } else { ?>
            <tr>
              <td class="center" colspan="6"><?php echo $text_no_personalisations; ?></td>
            </tr>
          <?php } ?>
          </tbody>
        </table>
        <div class="pagination"><?php echo $personal_pagination; ?></div>
        <table class="form">
          <tr>
            <td><?php echo $text_cleanup; ?></td>
            <td><code><?php echo $cron_command; ?></code></td>
          </tr>
          <tr>
            <td><?php echo $text_cleanup_last; ?></td>
            <td><?php echo $last_cleanup; ?></td>
          </tr>
        </table>
      </div>
      <div id="tab-settings">
        <div class="tooltip"><?php echo $text_settings_info; ?></div>
        <form action="<?php echo $action; ?>" method="post" enctype="multipart/form-data" id="form">
          <table class="form">
            <tr>
              <td><?php echo $entry_api_key; ?><span class="help"><?php echo $help_api_key; ?></span></td>
              <td><?php if ($error_api_key) { ?>
                <input type="password" name="gelato_api_key" id="gelato-api-key" value="" size="60" autocomplete="new-password" class="input-error" />
                <span class="error"><?php echo $error_api_key; ?></span>
              <?php } else { ?>
                <input type="password" name="gelato_api_key" id="gelato-api-key" value="" size="60" autocomplete="new-password" />
              <?php } ?>
              <?php if ($has_key) { ?>
                <span class="help"><?php echo sprintf($text_key_saved, $key_hint); ?></span>
                <input type="checkbox" name="gelato_api_key_remove" value="1" id="gelato-api-key-remove" class="checkbox" />
                <label for="gelato-api-key-remove"><span></span> <?php echo $entry_api_key_remove; ?></label>
              <?php } else { ?>
                <span class="help"><?php echo $text_key_missing; ?></span>
              <?php } ?></td>
            </tr>
            <tr>
              <td><?php echo $entry_test; ?><span class="help"><?php echo $help_test; ?></span></td>
              <td><a id="button-gelato-test" class="button button-align ripple"><i class="fa fa-plug"></i> &nbsp; <?php echo $button_test; ?></a>
                <div id="gelato-test-result"></div></td>
            </tr>
            <tr>
              <td><?php echo $entry_probe; ?><span class="help"><?php echo $help_probe; ?></span></td>
              <td><?php echo $entry_probe_product; ?><br />
                <input type="text" id="gelato-probe-product" value="" size="80" autocomplete="off" /><br />
                <?php echo $entry_probe_template; ?><br />
                <input type="text" id="gelato-probe-template" value="" size="40" autocomplete="off" />
                <a id="button-gelato-probe" class="button button-align ripple"><i class="fa fa-search"></i> &nbsp; <?php echo $button_probe; ?></a>
                <div id="gelato-probe-result"></div></td>
            </tr>
            <tr>
              <td><?php echo $entry_country; ?><span class="help"><?php echo $help_country; ?></span></td>
              <td><select name="gelato_country">
              <?php foreach ($countries as $country) { ?>
                <option value="<?php echo $country['iso_code_2']; ?>"<?php if ($country['iso_code_2'] == $gelato_country) { ?> selected="selected"<?php } ?>><?php echo $country['name']; ?></option>
              <?php } ?>
              </select></td>
            </tr>
            <tr>
              <td><?php echo $entry_currency; ?><span class="help"><?php echo $help_currency; ?></span></td>
              <td><select name="gelato_currency">
              <?php foreach ($currencies as $currency) { ?>
                <option value="<?php echo $currency['code']; ?>"<?php if ($currency['code'] == $gelato_currency) { ?> selected="selected"<?php } ?>><?php echo $currency['code']; ?> - <?php echo $currency['title']; ?></option>
              <?php } ?>
              </select></td>
            </tr>
            <tr>
              <td><span class="required">*</span> <?php echo $entry_quote_city; ?><span class="help"><?php echo $help_quote_address; ?></span></td>
              <td><?php if ($error_quote_city) { ?>
                <input type="text" name="gelato_quote_city" value="<?php echo $gelato_quote_city; ?>" size="30" class="input-error" />
                <span class="error"><?php echo $error_quote_city; ?></span>
              <?php } else { ?>
                <input type="text" name="gelato_quote_city" value="<?php echo $gelato_quote_city; ?>" size="30" />
              <?php } ?></td>
            </tr>
            <tr>
              <td><span class="required">*</span> <?php echo $entry_quote_postcode; ?><span class="help"><?php echo $help_quote_address; ?></span></td>
              <td><?php if ($error_quote_postcode) { ?>
                <input type="text" name="gelato_quote_postcode" value="<?php echo $gelato_quote_postcode; ?>" size="12" class="input-error" />
                <span class="error"><?php echo $error_quote_postcode; ?></span>
              <?php } else { ?>
                <input type="text" name="gelato_quote_postcode" value="<?php echo $gelato_quote_postcode; ?>" size="12" />
              <?php } ?></td>
            </tr>
            <tr>
              <td><?php echo $entry_order_mode; ?><span class="help"><?php echo $help_order_mode; ?></span></td>
              <td><input type="radio" name="gelato_order_mode" value="draft" id="gelato-mode-draft" class="radio"<?php if ($gelato_order_mode !== 'order') { ?> checked<?php } ?> />
                <label for="gelato-mode-draft"><span><span></span></span><?php echo $text_draft; ?></label> &nbsp;
                <input type="radio" name="gelato_order_mode" value="order" id="gelato-mode-order" class="radio"<?php if ($gelato_order_mode === 'order') { ?> checked<?php } ?> />
                <label for="gelato-mode-order"><span><span></span></span><?php echo $text_order; ?></label></td>
            </tr>
            <tr>
              <td><span class="required">*</span> <?php echo $entry_retention_unordered; ?><span class="help"><?php echo $help_retention_unordered; ?></span></td>
              <td><?php if ($error_retention_unordered) { ?>
                <input type="text" name="gelato_retention_unordered" value="<?php echo $gelato_retention_unordered; ?>" size="5" class="input-error" />
                <span class="error"><?php echo $error_retention_unordered; ?></span>
              <?php } else { ?>
                <input type="text" name="gelato_retention_unordered" value="<?php echo $gelato_retention_unordered; ?>" size="5" />
              <?php } ?></td>
            </tr>
            <tr>
              <td><span class="required">*</span> <?php echo $entry_retention_delivered; ?><span class="help"><?php echo $help_retention_delivered; ?></span></td>
              <td><?php if ($error_retention_delivered) { ?>
                <input type="text" name="gelato_retention_delivered" value="<?php echo $gelato_retention_delivered; ?>" size="5" class="input-error" />
                <span class="error"><?php echo $error_retention_delivered; ?></span>
              <?php } else { ?>
                <input type="text" name="gelato_retention_delivered" value="<?php echo $gelato_retention_delivered; ?>" size="5" />
              <?php } ?></td>
            </tr>
            <tr>
              <td><?php echo $entry_cancel_statuses; ?><span class="help"><?php echo $help_cancel_statuses; ?></span></td>
              <td><div class="scrollbox">
              <?php $class = 'odd'; ?>
              <?php foreach ($order_statuses as $order_status) { ?>
                <?php $class = ($class === 'even') ? 'odd' : 'even'; ?>
                <div class="<?php echo $class; ?>">
                  <input type="checkbox" name="gelato_cancel_statuses[]" value="<?php echo $order_status['order_status_id']; ?>" id="cancel-status-<?php echo $order_status['order_status_id']; ?>" class="checkbox"<?php if (in_array($order_status['order_status_id'], $cancel_statuses, true)) { ?> checked<?php } ?> />
                  <label for="cancel-status-<?php echo $order_status['order_status_id']; ?>"><span></span> <?php echo $order_status['name']; ?></label>
                </div>
              <?php } ?>
              </div></td>
            </tr>
            <tr>
              <td><?php echo $entry_webhook; ?><span class="help"><?php echo $help_webhook; ?></span></td>
              <td><input type="text" value="<?php echo $webhook_url; ?>" size="60" readonly="readonly" onclick="this.select();" /></td>
            </tr>
            <tr>
              <td><?php echo $entry_webhook_key; ?><span class="help"><?php echo $help_webhook_key; ?></span></td>
              <td><input type="text" value="<?php echo $webhook_key; ?>" size="60" readonly="readonly" onclick="this.select();" /></td>
            </tr>
          </table>
        </form>
        <?php include(DIR_TEMPLATE . 'payment/setup_reference.tpl'); ?>
      </div>
    </div>
  </div>
</div>

<script type="text/javascript"><!--
$('#tabs a').tabs();

<?php if ($open_designs) { ?>
$('#tabs a[href="#tab-designs"]').trigger('click');
<?php } ?>

<?php if ($open_orders) { ?>
$('#tabs a[href="#tab-orders"]').trigger('click');
<?php } ?>

<?php if ($open_personal) { ?>
$('#tabs a[href="#tab-personal"]').trigger('click');
<?php } ?>

<?php if ($settings_error) { ?>
$('#tabs a[href="#tab-settings"]').trigger('click');
<?php } ?>
//--></script>

<script type="text/javascript"><!--
$('#button-gelato-delete').on('click', function() {
  if (!$('#form-list input[name="selected[]"]:checked').length) {
    return;
  }

  $.confirm({
    title: <?php echo json_encode($button_delete_title); ?>,
    content: <?php echo json_encode($text_confirm_delete); ?>,
    icon: 'fa fa-question-circle',
    theme: 'light',
    useBootstrap: false,
    boxWidth: 580,
    animation: 'zoom',
    closeAnimation: 'scale',
    opacity: 0.1,
    buttons: {
      confirm: function() {
        $('#form-list').submit();
      },
      cancel: function() {}
    }
  });
});

$('#button-design-delete').on('click', function() {
  if (!$('#form-designs input[name="selected[]"]:checked').length) {
    return;
  }

  $.confirm({
    title: <?php echo json_encode($button_delete_design_title); ?>,
    content: <?php echo json_encode($text_confirm_delete_design); ?>,
    icon: 'fa fa-question-circle',
    theme: 'light',
    useBootstrap: false,
    boxWidth: 580,
    animation: 'zoom',
    closeAnimation: 'scale',
    opacity: 0.1,
    buttons: {
      confirm: function() {
        $('#form-designs').submit();
      },
      cancel: function() {}
    }
  });
});

$('#button-gelato-test').on('click', function() {
  $.ajax({
    url: 'index.php?route=modification/gelato/test&token=<?php echo $token; ?>',
    type: 'post',
    dataType: 'json',
    data: {gelato_api_key: $('#gelato-api-key').val()},
    beforeSend: function() {
      $('#button-gelato-test').after('<span class="wait">&nbsp;<img src="view/image/loading.gif" alt="" /></span>');
      $('#gelato-test-result').empty();
    },
    complete: function() {
      $('.wait').remove();
    },
    success: function(json) {
      if (json['error']) {
        $('#gelato-test-result').append($('<div class="warning"></div>').text(json['error']));
      }

      if (json['success']) {
        $('#gelato-test-result').append($('<div class="success"></div>').text(json['success']));
      }
    },
    error: function(xhr, ajaxOptions, thrownError) {
      $('#gelato-test-result').append($('<div class="warning"></div>').text(thrownError + ' ' + xhr.statusText));
    }
  });
});

$('#button-gelato-probe').on('click', function() {
  $.ajax({
    url: 'index.php?route=modification/gelato/probe&token=<?php echo $token; ?>',
    type: 'post',
    dataType: 'json',
    data: {product_uid: $('#gelato-probe-product').val(), template_id: $('#gelato-probe-template').val()},
    beforeSend: function() {
      $('#button-gelato-probe').after('<span class="wait">&nbsp;<img src="view/image/loading.gif" alt="" /></span>');
      $('#gelato-probe-result').empty();
    },
    complete: function() {
      $('.wait').remove();
    },
    success: function(json) {
      var box = $('#gelato-probe-result');

      if (json['error']) {
        box.append($('<div class="warning"></div>').text(json['error']));
      }

      $.each(json['results'] || [], function(index, result) {
        var section = $('<div></div>');

        section.append($('<h3></h3>').text(result['title']));

        if (!result['ok']) {
          section.append($('<div class="warning"></div>').text(result['error']));
          box.append(section);

          return;
        }

        if (result['found'].length) {
          section.append($('<p></p>').text(<?php echo json_encode($text_probe_found); ?>));
          section.append($('<textarea readonly="readonly" cols="100"></textarea>').attr('rows', Math.min(result['found'].length, 16) + 1).val(result['found'].join('\n')));
        } else {
          section.append($('<div class="attention"></div>').text(<?php echo json_encode($text_probe_none); ?>));
        }

        section.append($('<p></p>').text(<?php echo json_encode($text_probe_raw); ?>));
        section.append($('<textarea readonly="readonly" cols="100" rows="16"></textarea>').val(result['raw']));

        box.append(section);
      });
    },
    error: function(xhr, ajaxOptions, thrownError) {
      $('#gelato-probe-result').append($('<div class="warning"></div>').text(thrownError + ' ' + xhr.statusText));
    }
  });
});
//--></script>

<?php echo $footer; ?>