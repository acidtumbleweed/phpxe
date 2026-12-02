<h1>{$title}</h1>
<p>Hello, {$user.name}! You have {$user.messages} new messages.</p>
<nav>{foreach $menu as $item}<a class="nav{if $item.url === $current} active{/if}" href="{$item.url}">{$item.label}</a>{/foreach}</nav>
