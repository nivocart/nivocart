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
  <div class="box">
    <div class="heading">
      <h1><img src="view/image/offer.png" alt="" /> <?php echo $text_personal_title; ?> <?php echo $ref; ?></h1>
      <div class="buttons">
        <a id="button-personal-delete" class="button-delete ripple"><?php echo $button_delete; ?></a>
        <a href="<?php echo $cancel; ?>" class="button-cancel ripple"><?php echo $button_cancel; ?></a>
      </div>
    </div>
    <div class="content">
      <div class="tooltip"><?php echo $text_personal_view_info; ?></div>
      <table class="form">
        <tr>
          <td><?php echo $column_reference; ?></td>
          <td><?php echo $ref; ?></td>
        </tr>
        <tr>
          <td><?php echo $column_date; ?></td>
          <td><?php echo $date; ?></td>
        </tr>
        <tr>
          <td><?php echo $column_shop_product; ?></td>
          <td><?php echo $product; ?></td>
        </tr>
        <tr>
          <td><?php echo $column_summary; ?></td>
          <td><?php echo $summary; ?></td>
        </tr>
        <tr>
          <td><?php echo $column_order; ?></td>
          <td><?php if ($order_id) { ?>
            <a href="<?php echo $order_url; ?>">#<?php echo $order_id; ?></a>
          <?php } else { ?>
            <?php echo $text_not_ordered; ?>
          <?php } ?></td>
        </tr>
        <?php foreach ($areas as $area) { ?>
        <tr>
          <td><?php echo $entry_print_area; ?><span class="help"><?php echo $area['name']; ?></span></td>
          <td><?php if ($area['proof']) { ?>
            <div class="gelato-proof"><img src="<?php echo $area['proof']; ?>" alt="" /></div>
            <p><a href="<?php echo $area['download']; ?>" class="button button-align ripple"><i class="fa fa-download"></i> &nbsp; <?php echo $button_download; ?></a></p>
          <?php } else { ?>
            <div class="warning"><?php echo $area['error']; ?></div>
          <?php } ?></td>
        </tr>
        <?php } ?>
      </table>
      <form action="<?php echo $delete; ?>" method="post" enctype="multipart/form-data" id="form-delete"></form>
    </div>
  </div>
</div>

<script type="text/javascript"><!--
$('#button-personal-delete').on('click', function() {
  $.confirm({
    title: <?php echo json_encode($button_delete_personal_title); ?>,
    content: <?php echo json_encode($text_confirm_delete_personal); ?>,
    icon: 'fa fa-question-circle',
    theme: 'light',
    useBootstrap: false,
    boxWidth: 580,
    animation: 'zoom',
    closeAnimation: 'scale',
    opacity: 0.1,
    buttons: {
      confirm: function() {
        $('#form-delete').submit();
      },
      cancel: function() {}
    }
  });
});
//--></script>

<?php echo $footer; ?>