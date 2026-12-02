<?php namespace Bench\Plain; ?><!DOCTYPE html><html><head><title><?= e($title) ?> | <?= e($siteName) ?></title></head><body>
<nav><?php foreach ($menu as $item): ?><a class="nav<?= $item['url'] === $current ? ' active' : '' ?>" href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a><?php endforeach ?></nav>
<main><?= $content ?></main>
<aside><h3>Recent</h3><ul><?php foreach ($recent as $p): ?><li><a href="/post/<?= e($p['slug']) ?>"><?= e($p['title']) ?></a></li><?php endforeach ?></ul></aside>
<footer>© <?= e($year) ?> <?= e($siteName) ?></footer></body></html>
