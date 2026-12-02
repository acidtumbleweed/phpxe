<!DOCTYPE html><html><head><title>{$title} | {$siteName}</title></head><body>
<nav>{foreach $menu as $item}<a class="nav{if $item.url === $current} active{/if}" href="{$item.url}">{$item.label}</a>{/foreach}</nav>
<main>{block name=content}{/block}</main>
<aside><h3>Recent</h3><ul>{foreach $recent as $p}<li><a href="/post/{$p.slug}">{$p.title}</a></li>{/foreach}</ul></aside>
<footer>© {$year} {$siteName}</footer></body></html>
