=== MEG Product Articles for WooCommerce ===
Contributors: megventure
Tags: related posts, related products, woocommerce, product content, internal linking
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show your posts on the related product and category pages, and the products a post mentions under the post.

== Description ==

You keep writing ordinary WordPress posts. The plugin connects them to your products. It adds no post type and no database table.

* Link posts to products in the post editor (search by name or SKU), or add articles from the product edit screen. Both edit the same link.
* Products that a post shows with the WooCommerce blocks Product, Featured Product, Hand-picked Products or a hand-picked Product Collection, or with the shortcodes [add_to_cart], [product], [products ids/skus] and [product_page], are linked when the post is saved.
* "Scan existing posts" does the same for the posts you wrote earlier.
* Related articles on the product page: in a product tab, in a section below the product, or only where you place the block or shortcode. Nothing is shown when there is no article.
* Related articles on product category pages: posts linked to products of that category and its subcategories, plus the post categories you choose on the product category screen.
* Products mentioned: the linked products at the end of each post, drawn with WooCommerce's product card, so prices and buttons follow your shop and your theme.
* When no known SEO plugin is active, posts with linked products get Article structured data that lists them (names and addresses, no prices).
* Blocks "MEG Related articles" and "MEG Products mentioned"; shortcodes [megv_product_articles product="" category="" heading="" count=""] and [megv_article_products post="" heading="" limit=""].

Settings: WooCommerce > Settings > Products > Product articles.

Made by [MEG Venture](https://megventure.com).

= Limits =

* Posts written before the plugin was activated are linked after "Scan existing posts", or when they are saved again.
* A post holds at most 48 products; the product edit screen lists at most 50 linked posts.
* On product category pages the articles appear on the first page only.
* On a multisite network, deleting the plugin removes data only from the site where the deletion runs.
* No structured data is added while Yoast SEO or Rank Math is active (both tested). The plugin also looks for All in One SEO, SEOPress, The SEO Framework and Slim SEO (not tested). With another SEO tool, or a theme that already describes articles, switch "Structured data" off.

= What it does not do =

Post layouts, archives, reading time, the author box, comments, feeds and sitemaps come from WordPress and your theme. A product card inside a text is the WooCommerce Product block.

== Installation ==

1. Install and activate WooCommerce.
2. Install and activate this plugin.
3. Open WooCommerce > Settings > Products > Product articles and, if you already have posts, press "Scan existing posts".
4. Edit a post and pick its products under "Linked products".

== Frequently Asked Questions ==

= Does it create a second blog? =

No. It uses your WordPress posts.

= My old posts show no products =

Press "Scan existing posts" in the settings, or pick the products in the post editor.

= Why is a product missing under a post? =

Only published products that are visible in the shop are shown. Draft, private and hidden products are left out, and so are out-of-stock products when your shop hides them.

= Which posts are listed on product pages? =

Published posts without a password.

= Does it change prices or the checkout? =

No.

= Does it send data anywhere? =

No. It stores which products a post is linked to. It stores no personal data, sets no cookies and makes no requests to other servers.

= What happens to the links when I delete the plugin? =

They are kept, unless you tick "Delete the settings and all product links" in the settings first.

== Screenshots ==

1. Picking the products of a post in the post editor.
2. Related articles on a product page.
3. The mentioned products under a post.
4. Related articles on a product category page.
5. Settings, with the scan of existing posts.

== Changelog ==

= 1.0.0 =
* First release.
