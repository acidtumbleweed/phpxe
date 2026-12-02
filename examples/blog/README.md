# phpxe example blog

A complete blog built from phpxe components: a layout with named slots, a header with an active nav link, post
cards, tags, pagination, an archive grouped by year, search, author pages, comments and a 404 page.

```
pages/                 one template per page type; compiled to build/<name>.php
  index.html             home: hero slot, paginated post list, sidebar
  post.html              a post: meta, body, author card, related posts, comments
  tag.html, author.html, archive.html, search.html, about.html, 404.html
components/            one file per component; the file name is the tag
  site-layout.html       <html> shell; slots "head" and "hero"; optional sidebar
  site-header.html       brand + nav, highlights the active section
  site-footer.html
  blog-sidebar.html      search, about, recent posts and tags, built from <sidebar-widget>s
  sidebar-widget.html    titled box with <children />
  post-list.html         <foreach> of <post-card>s with an <empty-state> fallback
  post-card.html         title, <post-meta>, excerpt, <tag-list>, <ui-button>
  post-meta.html         author, date, reading time (backed by a PHP class, see src/)
  tag-list.html          tags, optionally with counts
  pagination.html        newer / numbered pages / older
  author-card.html, comment-list.html, search-form.html
  ui-button.html         <a> or <button>; passes extra attributes through with {...rest}
  alert.html, empty-state.html
src/
  Blog.php                       the data: posts, tags, archive, search, pagination
  Components/PostMeta.php        class behind <post-meta> (formats the date, computes reading time);
                                 phpxe.json pairs it with components/post-meta.html
content/               the demo posts and authors (plain PHP arrays)
public/
  index.php            front controller: route, load data, set variables, render
  assets/site.css
  .htaccess            pretty URLs when mod_rewrite is available
phpxe.json             compiler configuration
```

**What runs in production:** `public/`, `src/`, `content/`, `build/`, and `vendor/` from `composer install --no-dev`
(just `phpxe-assembly`). `pages/`, `components/` and `phpxe.json` are compile-time only.

`public/index.php` is the only PHP that touches a request. It picks the page, loads the data and calls `Set()`; the
templates decide everything else.

## Run it locally

Requires PHP 8.2+ and Composer.

```bash
cd examples/blog
composer install
composer build
composer serve
```

Then open http://localhost:8000. After editing anything in `pages/` or `components/`, run `composer build` again.

---

## Run it on your server at `/var/www/html/phpxe`

These steps assume a Debian/Ubuntu server where Apache serves `/var/www/html` (the default). An nginx variant is at
the end.

### 1. Install the requirements

```bash
sudo apt update
sudo apt install -y git unzip php-cli libapache2-mod-php
php -v
```

`php -v` must report 8.2 or newer (Ubuntu 24.04 and Debian 12 ship 8.3 and 8.2). Ubuntu 22.04 ships 8.1, which is too
old; install a newer PHP from the `ondrej/php` PPA first.

Install Composer if you don't have it:

```bash
cd /tmp
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
sudo php composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm composer-setup.php
composer --version
```

Turn on pretty URLs (optional: without this the blog still works, with `index.php` in its links):

```bash
sudo a2enmod rewrite
```

Then allow `.htaccess` files under `/var/www/html` by changing `AllowOverride None` to `AllowOverride All` in the
`<Directory /var/www/>` block of `/etc/apache2/apache2.conf`:

```bash
sudo nano /etc/apache2/apache2.conf
```

```bash
sudo systemctl restart apache2
```

### 2. Clone the repository

The repository is private, so the server needs permission to read it. The simplest way is the GitHub CLI:

```bash
sudo apt install -y gh
gh auth login
```

Or create a personal access token with read access to `acidtumbleweed/phpxe` and use it as the password when Git asks.

Give your user ownership of the folder, then clone into it (as your normal user, so Git can use your GitHub login):

```bash
sudo mkdir -p /var/www/html/phpxe
sudo chown "$USER": /var/www/html/phpxe
gh repo clone acidtumbleweed/phpxe /var/www/html/phpxe
```

### 3. Install and build the blog

```bash
cd /var/www/html/phpxe/examples/blog
composer install
composer build
```

`composer build` prints the 24 assemblies it compiled into `build/`.

### 4. Open it

Browse to:

```
http://YOUR-SERVER/phpxe/examples/blog/public/
```

With pretty URLs, post links look like `/phpxe/examples/blog/public/post/introducing-phpxe`; without them they look like
`/phpxe/examples/blog/public/index.php/post/introducing-phpxe`. Both work. View the page source and the last line
shows how long the render took:

```html
<!-- phpxe: rendered assembly 'post' in 1.53 ms -->
```

### Updating

```bash
cd /var/www/html/phpxe
git pull
cd examples/blog
composer install
composer build
```

### A note on security

Cloning a whole repository into the web root also publishes everything in it, including `.git/`, `vendor/` and the
source. That's fine for trying the demo on a private server, but for anything public, block the repository and expose
only the blog's `public/` folder:

```bash
sudo tee /etc/apache2/conf-available/phpxe.conf > /dev/null <<'EOF'
<Directory /var/www/html/phpxe>
    Require all denied
</Directory>
<Directory /var/www/html/phpxe/examples/blog/public>
    Require all granted
</Directory>
EOF
sudo a2enconf phpxe
sudo systemctl reload apache2
```

For a real site, point a virtual host's `DocumentRoot` at `examples/blog/public` (or your own site's `public/`) and
deploy with `composer install --no-dev` so the compiler isn't installed at all.

### nginx instead of Apache

With PHP-FPM installed (`sudo apt install -y php-fpm`), add this inside your `server { }` block, adjusting the socket
path to your PHP version. Then set `PHPXE_REWRITE` so the blog generates pretty URLs:

```nginx
location /phpxe/ {
    deny all;
}

location /phpxe/examples/blog/public/ {
    allow all;
    try_files $uri /phpxe/examples/blog/public/index.php$is_args$args;

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_param PHPXE_REWRITE 1;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
}
```

```bash
sudo nginx -t
sudo systemctl reload nginx
```

## Troubleshooting

| You see | Fix |
|---|---|
| "The blog has not been built yet" | Run `composer install && composer build` in `examples/blog`. |
| The PHP source instead of a page | PHP isn't enabled in the web server: `sudo apt install libapache2-mod-php` and restart Apache. |
| 404 on post links ending in `/post/...` | Pretty URLs aren't active. Enable `mod_rewrite` and `AllowOverride All` (step 1), or use the `index.php/...` links. |
| "Something went wrong" with a message | A template error; the message names the variable or index, e.g. `Undefined index {post[author][slug]}`. |
| A parse error mentioning `?->` or `readonly` | PHP is older than 8.2. |
