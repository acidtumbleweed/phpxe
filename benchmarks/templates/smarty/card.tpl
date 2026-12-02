<article class="card{if $post.featured} featured{/if}"><h2><a href="/post/{$post.slug}">{$post.title}</a></h2>
<p class="meta">By {$post.author} on {$post.date}</p>{if $post.featured}<span class="badge">Featured</span>{/if}
<p>{$post.excerpt}</p><ul class="tags">{foreach $post.tags as $tag}<li>#{$tag}</li>{/foreach}</ul></article>
