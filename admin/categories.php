<?php
require_once __DIR__ . '/_auth.php'; require_once __DIR__ . '/../includes/crud.php';
crud_run(['perm' => 'categories', 'table' => 'categories', 'title' => 'Categories', 'singular' => 'category', 'label' => 'name', 'image_dir' => 'categories',
  'order' => 'display_order, name', 'search' => ['name'], 'slug' => ['field' => 'slug', 'from' => 'name'],
  'columns' => ['image_path' => 'Image', 'name' => 'Name', 'display_order' => 'Order', 'status' => 'Status'],
  'fields' => [
    'name' => ['label' => 'Category name', 'required' => true],
    'icon' => ['label' => 'Icon class', 'default' => 'bi-grid', 'help' => 'Any Bootstrap Icons class, e.g. bi-pencil'],
    'description' => ['label' => 'Description', 'type' => 'textarea', 'col' => 12],
    'image_path' => ['label' => 'Category image', 'type' => 'image'],
    'display_order' => ['label' => 'Display order', 'type' => 'number', 'default' => 0],
    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['active' => 'Active', 'inactive' => 'Inactive']],
  ]]);
