<h1>{{ $title }}</h1>
<p>Hello, {{ $user['name'] }}! You have {{ $user['messages'] }} new messages.</p>
<nav>@foreach ($menu as $item)<a class="nav{{ $item['url'] === $current ? ' active' : '' }}" href="{{ $item['url'] }}">{{ $item['label'] }}</a>@endforeach</nav>
