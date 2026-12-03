<?php
require_once __DIR__ . '/_auth.php'; require_once __DIR__ . '/../includes/crud.php';
crud_run(['perm' => 'faqs', 'table' => 'faqs', 'title' => 'FAQs', 'singular' => 'FAQ', 'label' => 'question', 'order' => 'display_order, id', 'search' => ['question', 'answer'],
  'columns' => ['question' => 'Question', 'display_order' => 'Order', 'status' => 'Status'],
  'fields' => [
    'question' => ['label' => 'Question', 'required' => true, 'col' => 12],
    'answer' => ['label' => 'Answer', 'type' => 'textarea', 'required' => true, 'col' => 12],
    'display_order' => ['label' => 'Display order', 'type' => 'number', 'default' => 0],
    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['published' => 'Published', 'draft' => 'Draft']],
  ]]);
