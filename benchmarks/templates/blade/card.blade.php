<article class="card{{ $post['featured'] ? ' featured' : '' }}"><h2><a href="/post/{{ $post['slug'] }}">{{ $post['title'] }}</a></h2>
<p class="meta">By {{ $post['author'] }} on {{ $post['date'] }}</p>@if ($post['featured'])<span class="badge">Featured</span>@endif
<p>{{ $post['excerpt'] }}</p><ul class="tags">@foreach ($post['tags'] as $tag)<li>#{{ $tag }}</li>@endforeach</ul></article>
