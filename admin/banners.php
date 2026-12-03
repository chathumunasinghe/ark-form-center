<?php
require_once __DIR__ . '/_auth.php'; require_once __DIR__ . '/../includes/crud.php';
crud_run(['perm' => 'banners', 'table' => 'banners', 'title' => 'Homepage Banners', 'singular' => 'banner', 'label' => 'title', 'image_dir' => 'banners',
  'order' => 'display_order, id', 'search' => ['title'],
  'columns' => ['image_path' => 'Image', 'title' => 'Headline', 'button_text' => 'Button', 'display_order' => 'Order', 'status' => 'Status'],
  'fields' => [
    'title' => ['label' => 'Headline', 'required' => true, 'col' => 12, 'help' => 'Put words in {curly braces} to highlight them in orange, e.g. Everything You Need for {Work & Study}'],
    'subtitle' => ['label' => 'Short introduction', 'type' => 'textarea', 'col' => 12],
    'button_text' => ['label' => 'Button text'], 'button_link' => ['label' => 'Button link', 'help' => 'e.g. products.php or https://…'],
    'image_path' => ['label' => 'Banner image (portrait works best)', 'type' => 'image'],
    'display_order' => ['label' => 'Display order', 'type' => 'number', 'default' => 0],
    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['active' => 'Active', 'inactive' => 'Inactive']],
  ]]);
