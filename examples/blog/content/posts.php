<?php

/*
 * Demo content. In a real site this would come from a database; phpxe doesn't care where data comes from.
 * "body" is trusted HTML written by the authors, so the blog wraps it in an HtmlVariable.
 */
return [
    [
        'slug' => 'introducing-phpxe',
        'title' => 'Introducing phpxe',
        'date' => '2026-11-28',
        'author' => 'ada',
        'tags' => ['phpxe', 'announcements'],
        'featured' => true,
        'excerpt' => 'Jetson grew up. Meet phpxe: HTML templates and components compiled ahead of time into assemblies that PHP runs straight through.',
        'body' => <<<'HTML'
<p>phpxe (short for <em>PHP Executable</em>) is the next chapter of Jetson. The idea hasn't changed: a template engine
should not spend every request figuring out the same markup. phpxe parses and compiles your pages <strong>once</strong>,
at build time, into an <em>assembly</em>: a flat list of instructions.</p>
<p>At request time the runtime does three things: load the assembly, set your variables, and run the instructions in
order. There is no template parsing on the server. In fact the compiler doesn't even have to be installed there.</p>
<h2>Three small libraries</h2>
<ul>
  <li><strong>Parser</strong>: reads markup into plain data.</li>
  <li><strong>Compiler</strong>: turns that data into assemblies.</li>
  <li><strong>Assembly</strong>: the runtime, and the only part you deploy.</li>
</ul>
<p>This blog is itself built with phpxe. Every box on this page is a component.</p>
HTML,
        'comments' => [
            ['name' => 'Sam', 'date' => '2026-11-28', 'text' => 'Deploying only the runtime is such a nice idea.'],
            ['name' => 'Priya', 'date' => '2026-11-29', 'text' => 'Is there a way to recompile automatically while developing?'],
        ],
    ],
    [
        'slug' => 'components-all-the-way-down',
        'title' => 'Components all the way down',
        'date' => '2026-11-21',
        'author' => 'mira',
        'tags' => ['components', 'html'],
        'featured' => false,
        'excerpt' => 'A component in phpxe is just an HTML file. Its attributes become variables, and its children go wherever you put <children />.',
        'body' => <<<'HTML'
<p>The simplest phpxe component is an HTML file in your <code>components</code> folder. The file name is the tag name,
so <code>post-card.html</code> becomes <code>&lt;post-card&gt;</code>.</p>
<p>Attributes you pass become variables inside the template. Content between the tags is rendered wherever the template
says <code>&lt;children /&gt;</code>, and named <code>&lt;slot&gt;</code>s let a layout take several pieces at once.</p>
<p>Scoping is lexical: a component sees its own attributes and the site-wide globals, never the loop variables of the
page that used it. That keeps components predictable no matter where you drop them.</p>
HTML,
        'comments' => [
            ['name' => 'Leo', 'date' => '2026-11-22', 'text' => 'Named slots for layouts are exactly what I wanted.'],
        ],
    ],
    [
        'slug' => 'conditionals-and-loops',
        'title' => 'Conditionals and loops without the noise',
        'date' => '2026-11-14',
        'author' => 'mira',
        'tags' => ['syntax', 'html'],
        'featured' => false,
        'excerpt' => '<if>, <elseif />, <else /> and <foreach> read like HTML, compare values, and handle empty lists for you.',
        'body' => <<<'HTML'
<p>phpxe's control flow is made of elements, so templates stay readable HTML. An <code>&lt;if&gt;</code> can compare with
<code>eq</code>, <code>gt</code>, <code>gte</code>, <code>lt</code> and <code>lte</code>, chain with
<code>&lt;elseif /&gt;</code> and fall back with <code>&lt;else /&gt;</code>.</p>
<p><code>&lt;foreach&gt;</code> loops over arrays, objects and generators. Put an <code>&lt;else /&gt;</code> inside it
and you get an empty state for free. The tag list and the "no comments yet" message on this site both work that way.</p>
HTML,
        'comments' => [],
    ],
    [
        'slug' => 'escaping-by-default',
        'title' => 'Escaping by default',
        'date' => '2026-11-07',
        'author' => 'ada',
        'tags' => ['security', 'syntax'],
        'featured' => false,
        'excerpt' => 'Every value phpxe prints is HTML-escaped unless you explicitly mark it as trusted. Here is why that matters.',
        'body' => <<<'HTML'
<p>Jetson printed variables exactly as given. That is fine until somebody's display name is
<code>&lt;script&gt;</code>. phpxe escapes every value it outputs, in text and in attributes.</p>
<p>When you do have trusted markup, like the body of this post, wrap it in an <code>HtmlVariable</code>. The decision is
explicit, visible in code review, and made once in PHP rather than scattered through templates.</p>
HTML,
        'comments' => [
            ['name' => '<b>Mallory</b>', 'date' => '2026-11-08', 'text' => 'Nice try: <script>alert("hi")</script> shows up as text.'],
        ],
    ],
    [
        'slug' => 'deploying-only-the-runtime',
        'title' => 'Deploying only the runtime',
        'date' => '2026-10-30',
        'author' => 'ada',
        'tags' => ['deployment', 'phpxe'],
        'featured' => false,
        'excerpt' => 'Compile on your machine, deploy with composer install --no-dev, and production can run assemblies but never compile them.',
        'body' => <<<'HTML'
<p>A phpxe site lists <code>phpxe-assembly</code> as a dependency and <code>phpxe-compiler</code> as a dev dependency.
Build locally, then run <code>composer install --no-dev</code> on the server. The compiler and parser never ship.</p>
<p>Export with <code>--format=php</code> and opcache keeps every assembly in shared memory. Loading a page becomes a
memory lookup.</p>
HTML,
        'comments' => [],
    ],
    [
        'slug' => 'a-component-with-a-class',
        'title' => 'When a component needs PHP',
        'date' => '2026-10-18',
        'author' => 'mira',
        'tags' => ['components', 'php'],
        'featured' => false,
        'excerpt' => 'Some components need logic. phpxe splits them into a runtime half and a compile-time half so production stays lean.',
        'body' => <<<'HTML'
<p>The date and reading time above each post come from <code>&lt;post-meta&gt;</code>, a component backed by a PHP
class. Its runtime half formats the date and counts words; its compile-time half only says where the template is.</p>
<p>The compiled site references the runtime class alone, so the compile-time half can stay on your machine.</p>
HTML,
        'comments' => [],
    ],
    [
        'slug' => 'hello-world',
        'title' => 'Hello, world',
        'date' => '2025-12-24',
        'author' => 'ada',
        'tags' => ['announcements'],
        'featured' => false,
        'excerpt' => 'The very first post on this blog, from back when phpxe was still called Jetson.',
        'body' => <<<'HTML'
<p>Every blog needs a first post. This one exists mostly so the archive has more than one year in it.</p>
HTML,
        'comments' => [],
    ],
];
