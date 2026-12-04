=== EmbedSocial: AI Builder for Reviews and Social Media Widgets ===
Contributors: embedsocial
Tags: ai widget, google reviews, reviews widget, social media feed, instagram feed
Requires at least: 5.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build review and social feed widgets with AI, then show them on WordPress with one shortcode. They update on their own as new content arrives.

== Description ==

EmbedSocial puts real customer voices on your website. Describe the widget you want in one prompt, connect your review profiles and social accounts, and paste one shortcode into any page. New reviews and posts then appear on your site automatically.

EmbedSocial is a [social media aggregator](https://embedsocial.com/social-media-aggregator/?utm_source=wporg&utm_medium=readme&utm_campaign=intro): it collects your reviews, posts and videos from every network in one account, where you moderate them and turn them into widgets. This plugin is the [WordPress connector](https://embedsocial.com/integrations/wordpress/?utm_source=wporg&utm_medium=readme&utm_campaign=intro) that displays those widgets on your site.

**Quick links:** [Website](https://embedsocial.com/?utm_source=wporg&utm_medium=readme&utm_campaign=links) | [Widgets](https://embedsocial.com/widgets/?utm_source=wporg&utm_medium=readme&utm_campaign=links) | [Live widget demos](https://embedsocial.com/templates/?utm_source=wporg&utm_medium=readme&utm_campaign=links) | [Help center](https://embedsocial.com/docs/?utm_source=wporg&utm_medium=readme&utm_campaign=links) | [Pricing](https://embedsocial.com/pricing/?utm_source=wporg&utm_medium=readme&utm_campaign=links)

= Key features =

* **AI widget builder.** Turn a single prompt into a fully designed widget. Use any prompt or image to describe the look you want, and get a carousel, slider, gallery, testimonial or shoppable layout in seconds.
* **AI editor.** Refine the design with AI, then fine tune every setting yourself: layout, colors, fonts, spacing, header and custom CSS.
* **Template library.** Start from a ready-made template for reviews, social feeds, social walls, badges and shoppable galleries.
* **Reviews widgets.** Show reviews from Google, Facebook, Yelp and Trustpilot, alone or combined in one widget, with rating filters, review photos and a rating badge.
* **Social media feeds.** Display posts, Reels, Stories and videos from Instagram, Facebook, TikTok, YouTube, LinkedIn, X (Twitter) and Vimeo, or mix them into one social wall.
* **Hashtag and mention feeds.** Bring in the content your customers create about your brand.
* **Shoppable links.** Tag products on posts and reviews, add buy buttons and send visitors straight to the product page.
* **Moderation.** Approve or hide any post or review, and filter by keyword, rating or date so every widget stays on brand.
* **Widget analytics.** See views and clicks for every widget and find out which posts and reviews drive engagement.
* **Automatic sync.** New content appears on your site without manual updates.
* **Review collection.** Add a "Leave a review" button and web forms to gather new reviews.
* **Official APIs.** Every source connects through the platform's official API, with no scraping.
* **Unlimited widgets.** Create as many widgets as you need and embed them on all your websites.
* **Built for agencies.** Manage client workspaces and widgets from one dashboard.
* **Works with any theme and builder.** Use the shortcode in the block editor, Elementor, Divi or any builder that accepts shortcodes.

Loved by 400,000+ brands. Every paid plan starts with a 7-day free trial. [Compare plans](https://embedsocial.com/pricing/?utm_source=wporg&utm_medium=readme&utm_campaign=plans).

= See it live =

* [Google reviews slider](https://embedsocial.com/templates/google-reviews-slider/?utm_source=wporg&utm_medium=readme&utm_campaign=demo)
* [Floating reviews badge](https://embedsocial.com/templates/floating-google-reviews-badge/?utm_source=wporg&utm_medium=readme&utm_campaign=demo)
* [Social wall](https://embedsocial.com/templates/social-wall-widget/?utm_source=wporg&utm_medium=readme&utm_campaign=demo)
* [Masonry feed](https://embedsocial.com/templates/instagram-feed-masonry-widget/?utm_source=wporg&utm_medium=readme&utm_campaign=demo)
* [TikTok video slider](https://embedsocial.com/templates/tiktok-slider-widget/?utm_source=wporg&utm_medium=readme&utm_campaign=demo)
* [Shoppable grid](https://embedsocial.com/templates/shoppable-grid/?utm_source=wporg&utm_medium=readme&utm_campaign=demo)

For a step by step setup, read our guide to [showing Google reviews on WordPress](https://embedsocial.com/google-reviews-widget/wordpress/?utm_source=wporg&utm_medium=readme&utm_campaign=learn).

= Shortcodes =

Each widget in your EmbedSocial account comes with its own shortcode, for example `[embedsocial_reviews id="YOUR_WIDGET_ID"]` or `[embedsocial_feed id="YOUR_WIDGET_ID"]`. Copy it from the widget editor and paste it into any page, post or widget area. Older shortcodes keep working.

= AI readable content =

AI agents and crawlers that don't run JavaScript can't read a widget. Under **Settings > EmbedSocial** you can switch on a plain text version of the widgets placed with `[embedsocial_hashtag id="YOUR_WIDGET_ID"]`. The plugin prints it inside the widget's HTML, hidden from visitors. It is off by default. You can also switch it on for a single widget by adding `fragment="yes"` to its shortcode (the EmbedSocial editor has a checkbox for this), or leave one widget out with `fragment="no"`. Requires WordPress 6.2 or newer.

== External services ==

This plugin connects to EmbedSocial (embedsocial.com) to display the widgets you create in your EmbedSocial account. Nothing is contacted on activation or in the dashboard. A connection happens only when a visitor opens a page that contains an EmbedSocial shortcode, except for the optional AI readable content described below.

* **What loads:** the widget script from `https://embedsocial.com/embedscript/` and the widget content, plus badge images and iframes from `https://embedsocial.com/api/` when a badge shortcode is used.
* **What is sent:** the widget ID, plus what any browser sends when loading a file (IP address, user agent and the page address). The plugin stores no visitor data in WordPress.

**AI readable content (optional, off by default).** If you switch it on under Settings > EmbedSocial, or add `fragment="yes"` to a shortcode, your site's server requests the text version of each `[embedsocial_hashtag]` widget from `https://embedsocial.com/api/widgets/{widget ID}/fragment` and stores it in your WordPress database. The stored copy is refreshed when it is more than 5 minutes old, is kept for up to 7 days, and stays in use while EmbedSocial can't be reached. The request happens when a visitor opens a page that contains the shortcode, or from WP-Cron when a stored copy is refreshed. The stored text is the public content of your widget (for example reviewer names and review text).

* **What is sent:** the widget ID, your server's IP address and the user agent `EmbedSocialWordPressPlugin`. No visitor data is sent.

[Terms of Service](https://embedsocial.com/terms-of-service/) | [Privacy Policy](https://embedsocial.com/privacy-policy/)

== Installation ==

1. In your WordPress dashboard, go to **Plugins > Add New Plugin**.
2. Search for "EmbedSocial", then click **Install Now** and **Activate**.
3. Sign in to your [EmbedSocial account](https://embedsocial.com/integrations/wordpress/?utm_source=wporg&utm_medium=readme&utm_campaign=install) or start a 7-day free trial.
4. Connect your review profiles or social accounts, then create a widget.
5. Copy the widget's shortcode and paste it into a Shortcode block, a page builder module or a widget area.
6. Publish the page. Your widget appears and keeps itself up to date.

To install manually, upload the plugin folder to `/wp-content/plugins/` and activate it from the **Plugins** screen.

== Frequently Asked Questions ==

= Do I need an EmbedSocial account? =

Yes. You create and manage widgets in your EmbedSocial account, and the plugin displays them on WordPress. Every paid plan starts with a 7-day free trial.

= How do I add Google reviews to WordPress? =

Connect your Google Business Profile in EmbedSocial, create a reviews widget and paste its shortcode into any page. New reviews then appear automatically. The [step by step guide](https://embedsocial.com/google-reviews-widget/wordpress/?utm_source=wporg&utm_medium=readme&utm_campaign=faq) walks through every screen.

= How do I embed a social media feed? =

Connect the account or hashtag you want to show, pick a layout and paste the shortcode. You can combine several networks into one social wall. See the [WordPress integration guide](https://embedsocial.com/integrations/wordpress/?utm_source=wporg&utm_medium=readme&utm_campaign=faq).

= Can I combine reviews from different sources in one widget? =

Yes. One widget can show reviews from Google, Facebook, Yelp, Trustpilot and reviews you collect with EmbedSocial forms.

= Does it work with my theme and page builder? =

Yes. Widgets work with any theme, and the shortcode works in the block editor, Elementor, Divi and other builders that accept shortcodes.

= Can I design a widget with AI? =

Yes. Describe the widget in a prompt or upload an image of a design you like, and the [EmbedSocial widget builder](https://embedsocial.com/widgets/?utm_source=wporg&utm_medium=readme&utm_campaign=faq) creates it with AI. You can then adjust every detail in the editor.

= Will the widgets slow down my site? =

Widget scripts load in the page footer, and the reviews widget supports `lazyload="yes"` so it loads only when a visitor scrolls to it.

= Does the plugin contact external servers? =

Only when a visitor opens a page that contains an EmbedSocial shortcode. If you switch on AI readable content, your server also refreshes the stored widget text in the background. Nothing is contacted on activation. The External services section above explains what is loaded and what data is sent.

= Can AI agents and crawlers read my widgets? =

Not by default, because widgets are drawn with JavaScript. Tick the checkbox in the **AI readable content** section under **Settings > EmbedSocial** and the plugin adds a hidden plain text version of each `[embedsocial_hashtag]` widget (up to 20 items) to the page.

= Where can I find help? =

Visit the [EmbedSocial help center](https://embedsocial.com/docs/?utm_source=wporg&utm_medium=readme&utm_campaign=faq) or contact our support team from inside your EmbedSocial account.

= Is EmbedSocial affiliated with the platforms it connects to? =

No. Google is a trademark of Google LLC. Instagram and Facebook are trademarks of Meta Platforms, Inc. TikTok, YouTube, LinkedIn, X, Yelp, Trustpilot and Vimeo are trademarks of their respective owners. EmbedSocial is an independent product and is not endorsed by or affiliated with these companies. Platform names are used only to describe which sources the plugin can display.

== Screenshots ==

1. Describe your widget in a prompt and the AI builder creates it.
2. Refine the design with AI in the editor and see changes live.
3. Tag products on any post and add buy buttons.
4. Visitors shop tagged products straight from your posts.
5. Widget analytics with visits, post clicks, link clicks and click-through rate.
6. Create unlimited widgets and manage them in one dashboard.

== Changelog ==

= 1.4.0 =
* New optional setting, Settings > EmbedSocial > AI readable content: prints a hidden text version of `[embedsocial_hashtag]` widgets for AI agents and crawlers. Off by default.

= 1.3.0 =
* Renamed the plugin to "EmbedSocial: AI Builder for Reviews and Social Media Widgets".
* Added the minimum PHP version (7.4) to the plugin header and readme.
* Documented the external services the plugin uses, with links to the terms and privacy policy.
* Synced the plugin version and the readme stable tag.
* New banner and screenshots.

= 1.1 =
* Added albums, Stories and reviews widgets.

== Upgrade Notice ==

= 1.4.0 =
Adds an optional, off by default setting that makes widget content readable for AI agents. Nothing changes unless you switch it on.

= 1.3.0 =
New plugin name, documented shortcodes and external services. No changes to your existing widgets or shortcodes.
