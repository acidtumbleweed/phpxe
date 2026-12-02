<!DOCTYPE html><html><head><title>{{ $title }} | {{ $siteName }}</title></head><body>
<nav>@foreach ($menu as $item)<a class="nav{{ $item['url'] === $current ? ' active' : '' }}" href="{{ $item['url'] }}">{{ $item['label'] }}</a>@endforeach</nav>
<main>@yield('content')</main>
<aside><h3>Recent</h3><ul>@foreach ($recent as $p)<li><a href="/post/{{ $p['slug'] }}">{{ $p['title'] }}</a></li>@endforeach</ul></aside>
<footer>© {{ $year }} {{ $siteName }}</footer></body></html>
