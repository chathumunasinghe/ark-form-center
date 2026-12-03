<?php
require_once __DIR__ . '/_auth.php'; require_once __DIR__ . '/../includes/crud.php';
crud_run(['perm' => 'levels', 'table' => 'education_levels', 'title' => 'Student Levels', 'singular' => 'level', 'label' => 'name', 'order' => 'display_order, name', 'search' => ['name'], 'slug' => ['field' => 'slug', 'from' => 'name'],
  'columns' => ['name' => 'Level', 'age_hint' => 'Classes', 'display_order' => 'Order', 'status' => 'Status'],
  'fields' => [
    'name' => ['label' => 'Level name', 'required' => true], 'age_hint' => ['label' => 'Classes / age hint', 'help' => 'e.g. Primary classes'],
    'description' => ['label' => 'Short description', 'type' => 'textarea', 'col' => 12],
    'icon' => ['label' => 'Icon class', 'default' => 'bi-mortarboard', 'help' => 'Any Bootstrap Icons class'],
    'display_order' => ['label' => 'Display order', 'type' => 'number', 'default' => 0],
    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['active' => 'Active', 'inactive' => 'Inactive']],
  ]]);
