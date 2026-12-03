<?php
require_once __DIR__ . '/_auth.php'; require_once __DIR__ . '/../includes/crud.php';
crud_run(['perm' => 'pages', 'table' => 'pages', 'title' => 'Pages & Policies', 'singular' => 'page', 'card_view' => true, 'label' => 'title', 'order' => 'title', 'search' => ['title', 'slug'],
  'columns' => ['title' => 'Title', 'slug' => 'Address', 'status' => 'Status'],
  'validate' => function (&$d, $id) { global $pdo; $d['slug'] = slugify((string)$d['slug']); $c = $pdo->prepare('SELECT 1 FROM pages WHERE slug=? AND id<>?'); $c->execute([$d['slug'], $id]); return $c->fetch() ? 'That page address is already used.' : null; },
  'can_delete' => fn($r) => in_array($r['slug'], ['privacy-policy', 'terms-and-conditions', 'return-exchange-policy'], true) ? 'Core policy pages cannot be deleted - edit them instead.' : true,
  'fields' => [
    'title' => ['label' => 'Page title', 'required' => true],
    'slug' => ['label' => 'Page address (slug)', 'required' => true, 'help' => 'Policies use fixed addresses. New pages open at page.php?slug=your-slug'],
    'content' => ['label' => 'Content (HTML allowed: <p>, <h2>, <ul>…)', 'type' => 'richtext', 'col' => 12, 'help' => 'Only use business-approved wording.'],
    'meta_description' => ['label' => 'Meta description (SEO)', 'col' => 8],
    'status' => ['label' => 'Status', 'type' => 'select', 'col' => 4, 'options' => ['published' => 'Published', 'draft' => 'Draft']],
  ]]);
