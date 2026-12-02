{extends file="layout.tpl"}
{block name=content}
<h1>{$title}</h1>
{foreach $posts as $post}{include file="card.tpl" post=$post}{/foreach}
{/block}
