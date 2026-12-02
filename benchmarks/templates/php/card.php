<?php namespace Bench\Plain; ?><article class="card<?= $post['featured'] ? ' featured' : '' ?>"><h2><a href="/post/<?= e($post['slug']) ?>"><?= e($post['title']) ?></a></h2>
<p class="meta">By <?= e($post['author']) ?> on <?= e($post['date']) ?></p><?php if ($post['featured']): ?><span class="badge">Featured</span><?php endif ?>
<p><?= e($post['excerpt']) ?></p><ul class="tags"><?php foreach ($post['tags'] as $tag): ?><li>#<?= e($tag) ?></li><?php endforeach ?></ul></article>
