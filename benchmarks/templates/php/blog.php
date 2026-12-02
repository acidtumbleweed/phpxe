<?php namespace Bench\Plain; ?><?php ob_start(); ?>
<h1><?= e($title) ?></h1>
<?php foreach ($posts as $post) render(__DIR__ . '/card.php', ['post' => $post]); ?>
<?php render(__DIR__ . '/layout.php', ['content' => ob_get_clean()] + get_defined_vars()); ?>
