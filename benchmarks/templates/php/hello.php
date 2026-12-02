<?php namespace Bench\Plain; ?><h1><?= e($title) ?></h1>
<p>Hello, <?= e($user['name']) ?>! You have <?= e($user['messages']) ?> new messages.</p>
<nav><?php foreach ($menu as $item): ?><a class="nav<?= $item['url'] === $current ? ' active' : '' ?>" href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a><?php endforeach ?></nav>
