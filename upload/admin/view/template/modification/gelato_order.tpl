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
  <?php if ($order_cancelled) { ?>
    <div class="attention"><?php echo $order_cancelled; ?></div>
  <?php } ?>
  <div class="box">
    <div class="heading">
      <h1><img src="view/image/offer.png" alt="" /> <?php echo $text_order_title; ?> #<?php echo $order_id; ?></h1>
      <div class="buttons">
        <a href="<?php echo $dashboard; ?>" target="_blank" rel="noopener noreferrer" class="button ripple"><i class="fa fa-external-link"></i> &nbsp; <?php echo $button_dashboard; ?></a>
        <a href="<?php echo $view_order; ?>" class="button ripple"><?php echo $button_view_order; ?></a>
        <a href="<?php echo $cancel; ?>" class="button-cancel ripple"><?php echo $button_cancel; ?></a>
      </div>
    </div>
    <div class="content">
      <div class="tooltip"><?php echo $text_order_info; ?></div>
      <table class="form">
        <tr>
          <td><?php echo $entry_customer; ?></td>
          <td><?php echo $customer; ?></td>
        </tr>
        <tr>
          <td><?php echo $entry_order_status; ?></td>
          <td><?php echo $order_status; ?></td>
        </tr>
      </table>
      <?php if ($current) { ?>
      <h2><?php echo $text_sent_title; ?></h2>
      <table class="form">
        <tr>
          <td><?php echo $column_reference; ?></td>
          <td><?php echo $current['reference']; ?></td>
        </tr>
        <tr>
          <td><?php echo $entry_gelato_id; ?></td>
          <td><?php echo $current['gelato_id']; ?></td>
        </tr>
        <tr>
          <td><?php echo $column_date; ?></td>
          <td><?php echo $current['date']; ?></td>
        </tr>
        <tr>
          <td><?php echo $entry_type; ?></td>
          <td><?php echo $current['type']; ?></td>
        </tr>
        <tr>
          <td><?php echo $column_status; ?></td>
          <td><b><?php echo $current['status']; ?></b></td>
        </tr>
        <?php if ($current['payment']) { ?>
        <tr>
          <td><?php echo $entry_payment; ?></td>
          <td><?php echo $current['payment']; ?></td>
        </tr>
        <?php } ?>
        <?php if ($current['delivery']) { ?>
        <tr>
          <td><?php echo $entry_delivery; ?></td>
          <td><?php echo $current['delivery']; ?></td>
        </tr>
        <?php } ?>
        <?php if ($current['cost']) { ?>
        <tr>
          <td><?php echo $entry_cost; ?></td>
          <td><?php echo $current['cost']; ?></td>
        </tr>
        <?php } ?>
        <?php if ($current['tracking']) { ?>
        <tr>
          <td><?php echo $entry_tracking; ?></td>
          <td><?php foreach ($current['tracking'] as $parcel) { ?>
            <?php if ($parcel['url']) { ?>
              <a href="<?php echo $parcel['url']; ?>" target="_blank" rel="noopener noreferrer"><?php echo $parcel['code']; ?></a><br />
            <?php } else { ?>
              <?php echo $parcel['code']; ?><br />
            <?php } ?>
          <?php } ?></td>
        </tr>
        <?php } ?>
        <?php if ($current['message']) { ?>
        <tr>
          <td></td>
          <td><div class="attention"><?php echo $current['message']; ?></div></td>
        </tr>
        <?php } ?>
        <tr>
          <td></td>
          <td>
          <?php if ($current['can_confirm']) { ?>
            <a class="button button-align ripple gelato-action" data-action="<?php echo $confirm_url; ?>" data-title="<?php echo $button_production_title; ?>" data-text="<?php echo $text_confirm_production; ?>"><i class="fa fa-check"></i> &nbsp; <?php echo $button_production; ?></a>
          <?php } ?>
          <?php if ($current['can_refresh']) { ?>
            <a class="button button-align ripple gelato-action" data-action="<?php echo $refresh_url; ?>"><i class="fa fa-refresh"></i> &nbsp; <?php echo $button_refresh; ?></a>
          <?php } ?>
          <?php if ($current['can_cancel']) { ?>
            <a class="button-delete button-align ripple gelato-action" data-action="<?php echo $cancel_url; ?>" data-title="<?php echo $button_cancel_gelato_title; ?>" data-text="<?php echo $text_confirm_cancel; ?>"><?php echo $button_cancel_gelato; ?></a>
          <?php } ?>
          </td>
        </tr>
      </table>
      <form action="" method="post" enctype="multipart/form-data" id="form-action">
        <input type="hidden" name="gelato_order_id" value="<?php echo $current['gelato_order_id']; ?>" />
      </form>
      <div class="tooltip"><?php echo $text_not_sendable; ?></div>
      <?php } ?>
      <form action="<?php echo $send; ?>" method="post" enctype="multipart/form-data" id="form-order">
        <table class="list">
          <thead>
            <tr>
              <td class="left"><?php echo $column_product; ?></td>
              <td class="center"><?php echo $column_quantity; ?></td>
              <td class="left"><?php echo $column_print_variant; ?></td>
              <td class="left"><?php echo $column_proof; ?></td>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($lines as $line) { ?>
            <tr>
              <td class="left"><?php echo $line['name']; ?>
              <?php if ($line['ref']) { ?>
                <span class="help"><?php echo $column_reference; ?>: <?php echo $line['ref']; ?></span>
              <?php } ?></td>
              <td class="center"><?php echo $line['quantity']; ?></td>
              <td class="left"><select name="variant[<?php echo $line['order_product_id']; ?>]" class="gelato-variant">
                <option value="0"><?php echo $text_choose_variant; ?></option>
              <?php foreach ($line['variants'] as $variant_id => $label) { ?>
                <option value="<?php echo $variant_id; ?>"<?php if ($variant_id === $line['variant_id']) { ?> selected="selected"<?php } ?>><?php echo $label; ?></option>
              <?php } ?>
              </select></td>
              <td class="left">
              <?php if ($line['error']) { ?>
                <div class="warning"><?php echo $line['error']; ?></div>
              <?php } ?>
              <?php foreach ($line['areas'] as $area) { ?>
                <p><?php echo $area['name']; ?></p>
                <?php if ($area['proof']) { ?>
                  <div class="gelato-proof gelato-proof-small"><img src="<?php echo $area['proof']; ?>" alt="" /></div>
                  <p><a href="<?php echo $area['download']; ?>" class="button button-align ripple"><i class="fa fa-download"></i> &nbsp; <?php echo $button_download; ?></a></p>
                <?php } else { ?>
                  <div class="warning"><?php echo $area['error']; ?></div>
                <?php } ?>
              <?php } ?>
              </td>
            </tr>
          <?php } ?>
          </tbody>
        </table>
        <?php if ($can_send) { ?>
        <h2><?php echo $entry_shipping_address; ?></h2>
        <table class="form">
          <tr>
            <td><span class="required">*</span> <?php echo $entry_first_name; ?></td>
            <td><input type="text" name="recipient[first_name]" value="<?php echo $recipient['first_name']; ?>" size="30" /></td>
          </tr>
          <tr>
            <td><span class="required">*</span> <?php echo $entry_last_name; ?></td>
            <td><input type="text" name="recipient[last_name]" value="<?php echo $recipient['last_name']; ?>" size="30" /></td>
          </tr>
          <tr>
            <td><?php echo $entry_company; ?></td>
            <td><input type="text" name="recipient[company]" value="<?php echo $recipient['company']; ?>" size="60" /></td>
          </tr>
          <tr>
            <td><span class="required">*</span> <?php echo $entry_address_1; ?></td>
            <td><input type="text" name="recipient[address_1]" value="<?php echo $recipient['address_1']; ?>" size="45" /></td>
          </tr>
          <tr>
            <td><?php echo $entry_address_2; ?></td>
            <td><input type="text" name="recipient[address_2]" value="<?php echo $recipient['address_2']; ?>" size="45" /></td>
          </tr>
          <tr>
            <td><span class="required">*</span> <?php echo $entry_city; ?></td>
            <td><input type="text" name="recipient[city]" value="<?php echo $recipient['city']; ?>" size="35" /></td>
          </tr>
          <tr>
            <td><span class="required">*</span> <?php echo $entry_postcode; ?></td>
            <td><input type="text" name="recipient[postcode]" value="<?php echo $recipient['postcode']; ?>" size="15" /></td>
          </tr>
          <tr>
            <td><?php echo $entry_state; ?><span class="help"><?php echo $help_state; ?></span></td>
            <td><input type="text" name="recipient[state]" value="<?php echo $recipient['state']; ?>" size="35" /></td>
          </tr>
          <tr>
            <td><span class="required">*</span> <?php echo $entry_country_code; ?></td>
            <td><input type="text" name="recipient[country]" value="<?php echo $recipient['country']; ?>" size="3" maxlength="2" /></td>
          </tr>
          <tr>
            <td><span class="required">*</span> <?php echo $entry_email; ?></td>
            <td><input type="text" name="recipient[email]" value="<?php echo $recipient['email']; ?>" size="45" /></td>
          </tr>
          <tr>
            <td><?php echo $entry_phone; ?></td>
            <td><input type="text" name="recipient[phone]" value="<?php echo $recipient['phone']; ?>" size="25" /></td>
          </tr>
          <tr>
            <td><?php echo $entry_delivery; ?><span class="help"><?php echo $help_delivery; ?></span></td>
            <td><select name="shipment_method" id="gelato-shipment">
                <option value=""><?php echo $text_cheapest; ?></option>
              </select>
              <a id="button-gelato-quote" class="button button-align ripple"><i class="fa fa-calculator"></i> &nbsp; <?php echo $button_quote; ?></a>
              <div id="gelato-quote-result"></div></td>
          </tr>
          <tr>
            <td></td>
            <td><?php if ($send_type === 'order') { ?>
              <a id="button-gelato-send" class="button button-align ripple" data-title="<?php echo $button_send_order_title; ?>" data-text="<?php echo $text_confirm_order; ?>"><i class="fa fa-paper-plane"></i> &nbsp; <?php echo $button_send_order; ?></a>
            <?php } else { ?>
              <a id="button-gelato-send" class="button button-align ripple"><i class="fa fa-paper-plane"></i> &nbsp; <?php echo $button_send_draft; ?></a>
            <?php } ?></td>
          </tr>
        </table>
        <?php } ?>
      </form>
      <?php if ($previous) { ?>
      <h2><?php echo $text_previous; ?></h2>
      <table class="list">
        <thead>
          <tr>
            <td class="left"><?php echo $column_reference; ?></td>
            <td class="left"><?php echo $column_date; ?></td>
            <td class="left"><?php echo $entry_gelato_id; ?></td>
            <td class="left"><?php echo $column_status; ?></td>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($previous as $entry) { ?>
          <tr>
            <td class="left"><?php echo $entry['reference']; ?></td>
            <td class="left"><?php echo $entry['date']; ?></td>
            <td class="left"><?php echo $entry['gelato_id']; ?></td>
            <td class="left"><?php echo $entry['status']; ?>
            <?php if ($entry['message']) { ?>
              <span class="help"><?php echo $entry['message']; ?></span>
            <?php } ?></td>
          </tr>
        <?php } ?>
        </tbody>
      </table>
      <?php } ?>
    </div>
  </div>
</div>

<script type="text/javascript"><!--
function gelatoConfirm(title, text, action) {
  $.confirm({
    title: title,
    content: text,
    icon: 'fa fa-question-circle',
    theme: 'light',
    useBootstrap: false,
    boxWidth: 580,
    animation: 'zoom',
    closeAnimation: 'scale',
    opacity: 0.1,
    buttons: {
      confirm: action,
      cancel: function() {}
    }
  });
}

var gelatoBusy = false;

function gelatoSubmit(form, button) {
  if (gelatoBusy) {
    return;
  }

  gelatoBusy = true;
  $(button).after('<span class="wait">&nbsp;<img src="view/image/loading.gif" alt="" /></span>');
  $(form).submit();
}

$('.gelato-action').on('click', function() {
  var button = this;
  var action = function() {
    $('#form-action').attr('action', $(button).attr('data-action'));
    gelatoSubmit('#form-action', button);
  };

  if ($(button).attr('data-text')) {
    gelatoConfirm($(button).attr('data-title'), $(button).attr('data-text'), action);
  } else {
    action();
  }
});

$('#button-gelato-send').on('click', function() {
  var button = this;
  var action = function() {
    gelatoSubmit('#form-order', button);
  };

  if ($(button).attr('data-text')) {
    gelatoConfirm($(button).attr('data-title'), $(button).attr('data-text'), action);
  } else {
    action();
  }
});

$('.gelato-variant').on('change', function() {
  $('#form-order').attr('action', $('<textarea></textarea>').html(<?php echo json_encode($reload); ?>).text()).submit();
});

$('#form-order').on('change', 'input, select:not(#gelato-shipment)', function() {
  $('#gelato-shipment option:not(:first)').remove();
  $('#gelato-quote-result').empty();
});

$('#button-gelato-quote').on('click', function() {
  $.ajax({
    url: <?php echo json_encode($quote); ?>,
    type: 'post',
    dataType: 'json',
    data: $('#form-order').serialize(),
    beforeSend: function() {
      $('#button-gelato-quote').after('<span class="wait">&nbsp;<img src="view/image/loading.gif" alt="" /></span>');
      $('#gelato-quote-result').empty();
      $('#gelato-shipment option:not(:first)').remove();
    },
    complete: function() {
      $('.wait').remove();
    },
    success: function(json) {
      if (json['error']) {
        $('#gelato-quote-result').append($('<div class="warning"></div>').text(json['error']));
        return;
      }

      $.each(json['methods'] || [], function(index, method) {
        if (method['uid']) {
          $('#gelato-shipment').append($('<option></option>').val(method['uid']).text(method['label']));
        } else {
          $('#gelato-quote-result').append($('<p></p>').text(method['label']));
        }
      });

      if ($('#gelato-shipment option').length > 1) {
        $('#gelato-shipment').prop('selectedIndex', 1);
      }

      $('#gelato-quote-result').prepend($('<div class="success"></div>').text(json['price']));
    },
    error: function(xhr, ajaxOptions, thrownError) {
      $('#gelato-quote-result').append($('<div class="warning"></div>').text(thrownError + ' ' + xhr.statusText));
    }
  });
});
//--></script>

<?php echo $footer; ?>