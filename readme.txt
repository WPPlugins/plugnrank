=== PlugnRank ===
Contributors: hugoc, wendelladriel
Tags: seo, blog, diagnostics, plugnrank
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shows whether your blog is connected to PlugnRank, finds configuration problems and explains how to fix them.

== Description ==

PlugnRank publishes articles to this blog through the WordPress REST API. This plugin checks that everything is ready for that and shows step-by-step instructions to fix whatever is wrong.

The plugin checks:

* that the PlugnRank key is valid and the site is connected in PlugnRank;
* that PlugnRank uses the same address as the blog;
* the last connection validation and the last post published by PlugnRank;
* HTTPS, application passwords and the application password created by PlugnRank;
* that the user PlugnRank publishes with can publish posts and upload images;
* that the REST API responds;
* permalinks, the posts page and search engine visibility;
* that the SEO plugin configured in PlugnRank is active.

Three problems can be fixed with one click: post-name permalinks, the posts page and search engine visibility.

The PlugnRank key is read-only. The plugin never changes anything in PlugnRank.

The plugin interface is currently in Brazilian Portuguese.

== Installation ==

1. Create the site in PlugnRank.
2. Install and activate this plugin in WordPress.
3. In PlugnRank, open the site, go to the "Geral" tab and click "Gerar chave" on the WordPress plugin row.
4. In WordPress, open the PlugnRank menu, paste the key and click "Salvar chave".

== External services ==

This plugin connects to PlugnRank (https://app.plugnrank.com), the external service it works with, to read the connection status of the site. Each request sends the site key saved in the plugin as an authorization header, and identifies itself with the user agent "PlugnRank/<plugin version>". No other WordPress data is sent. As with any web request, PlugnRank's servers can see the IP address of your server. The request is made when an administrator opens the plugin page (at most once every 5 minutes) or clicks "Verificar novamente". Nothing is sent until an administrator saves a key.

Terms of use: https://plugnrank.com/termos
Privacy policy: https://plugnrank.com/privacidade

== Changelog ==

= 0.1.2 =
* Fix: a temporary connection failure is no longer remembered for 5 minutes, and the error detail is shown.
* Fix: no false "user does not exist" error when PlugnRank does not report a username.
* Each automatic fix now always shows its confirmation and success message.

= 0.1.1 =
* Tested with WordPress 7.2.
* Security hardening: block direct access to plugin files, never follow redirects when sending the site key, cap API response size, and harden the fix confirmation dialog.

= 0.1.0 =
* First release.
