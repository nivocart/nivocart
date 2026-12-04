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
      <h1><img src="view/image/offer.png" alt="" /> <?php echo $text_product_title; ?></h1>
      <div class="buttons">
        <a onclick="$('#form').submit();" class="button-save ripple"><?php echo $button_create_product; ?></a>
        <a href="<?php echo $cancel; ?>" class="button-cancel ripple"><?php echo $button_cancel; ?></a>
      </div>
    </div>
    <div class="content">
      <div class="tooltip"><?php echo $text_product_info; ?></div>
      <form action="<?php echo $action; ?>" method="post" enctype="multipart/form-data" id="form">
        <table class="form">
          <?php if ($preview) { ?>
          <tr>
            <td><?php echo $entry_preview; ?></td>
            <td><div class="image"><img src="<?php echo $preview; ?>" alt="" /></div></td>
          </tr>
          <?php } ?>
          <tr>
            <td><span class="required">*</span> <?php echo $entry_product_name; ?><span class="help"><?php echo $help_product_name; ?></span></td>
            <td><?php if ($error_product_name) { ?>
              <input type="text" name="product_name" value="<?php echo $product_name; ?>" size="60" class="input-error" />
              <span class="error"><?php echo $error_product_name; ?></span>
            <?php } else { ?>
              <input type="text" name="product_name" value="<?php echo $product_name; ?>" size="60" />
            <?php } ?></td>
          </tr>
          <tr>
            <td><span class="required">*</span> <?php echo $entry_model; ?><span class="help"><?php echo $help_model; ?></span></td>
            <td><?php if ($error_model) { ?>
              <input type="text" name="model" value="<?php echo $model; ?>" size="30" maxlength="64" class="input-error" />
              <span class="error"><?php echo $error_model; ?></span>
            <?php } else { ?>
              <input type="text" name="model" value="<?php echo $model; ?>" size="30" maxlength="64" />
            <?php } ?></td>
          </tr>
          <tr>
            <td><?php echo $entry_categories; ?><span class="help"><?php echo $help_categories; ?></span></td>
            <td><div class="scrollbox">
            <?php $class = 'odd'; ?>
            <?php foreach ($categories as $category) { ?>
              <?php $class = ($class === 'even') ? 'odd' : 'even'; ?>
              <div class="<?php echo $class; ?>">
                <input type="checkbox" name="category[]" value="<?php echo $category['category_id']; ?>" id="category-<?php echo $category['category_id']; ?>" class="checkbox"<?php if (in_array((int)$category['category_id'], $categories_selected, true)) { ?> checked<?php } ?> />
                <label for="category-<?php echo $category['category_id']; ?>"><span></span> <?php echo $category['name']; ?></label>
              </div>
            <?php } ?>
            </div></td>
          </tr>
          <tr>
            <td><?php echo $entry_tax_class; ?><span class="help"><?php echo $help_tax_class; ?></span></td>
            <td><select name="tax_class_id">
              <option value="0"><?php echo $text_none; ?></option>
            <?php foreach ($tax_classes as $tax_class) { ?>
              <option value="<?php echo $tax_class['tax_class_id']; ?>"<?php if ($tax_class['tax_class_id'] == $tax_class_id) { ?> selected="selected"<?php } ?>><?php echo $tax_class['title']; ?></option>
            <?php } ?>
            </select></td>
          </tr>
          <tr>
            <td><?php echo $entry_description; ?><span class="help"><?php echo $help_description; ?></span></td>
            <td><textarea name="description" cols="80" rows="6"><?php echo $description; ?></textarea></td>
          </tr>
          <?php if (count($variants) > 1) { ?>
          <tr>
            <td><span class="required">*</span> <?php echo $entry_option_name; ?><span class="help"><?php echo $existing_option ? $help_option_existing : $help_option_name; ?></span></td>
            <td><?php if ($existing_option) { ?>
              <b><?php echo $existing_option; ?></b>
            <?php } else { ?>
              <input type="text" name="option_name" value="<?php echo $option_name; ?>" size="40" />
              <?php if ($error_option_name) { ?>
                <span class="error"><?php echo $error_option_name; ?></span>
              <?php } ?>
            <?php } ?></td>
          </tr>
          <?php } ?>
        </table>
        <h2><?php echo $entry_variants; ?></h2>
        <span class="help"><?php echo $help_variants; ?></span>
        <?php if ($error_variants) { ?>
          <span class="error"><?php echo $error_variants; ?></span>
        <?php } ?>
        <table class="list">
          <thead>
            <tr>
              <td class="center"><?php echo $column_include; ?></td>
              <td class="left"><?php echo $column_label; ?></td>
              <td class="right"><?php echo $column_cost; ?> (<?php echo $currency; ?>)</td>
              <td class="right"><?php echo $column_delivery; ?> (<?php echo $currency; ?>)</td>
              <td class="right"><span class="required">*</span> <?php echo $column_selling_price; ?> (<?php echo $currency; ?>)</td>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($variants as $variant) { ?>
            <tr>
              <td class="center"><input type="checkbox" name="variant[<?php echo $variant['variant_id']; ?>][include]" value="1" id="include-<?php echo $variant['variant_id']; ?>" class="checkbox"<?php if ($variant['include']) { ?> checked<?php } ?> />
                <label for="include-<?php echo $variant['variant_id']; ?>"><span></span></label></td>
              <td class="left"><?php echo $variant['label']; ?></td>
              <td class="right"><?php echo $variant['cost']; ?></td>
              <td class="right"><?php echo $variant['delivery']; ?></td>
              <td class="right"><input type="text" name="variant[<?php echo $variant['variant_id']; ?>][price]" value="<?php echo htmlspecialchars(html_entity_decode($variant['price'], ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8'); ?>" size="8" />
              <?php if (isset($error_price[$variant['variant_id']])) { ?>
                <span class="error"><?php echo $error_price[$variant['variant_id']]; ?></span>
              <?php } ?></td>
            </tr>
          <?php } ?>
          </tbody>
        </table>
      </form>
    </div>
  </div>
</div>
<?php echo $footer; ?>