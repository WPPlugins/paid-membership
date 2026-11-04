=== MicroPayments - Fans Paysite: Paid Creator Subscriptions, Digital Assets, Wallet ===
Contributors: videowhisper
Author: VideoWhisper.com
Author URI: https://videowhisper.com
Plugin Name: MicroPayments - Fans Paysite: Paid Creator Subscriptions, Digital Assets, Wallet
Plugin URI: https://fanspaysite.com
Donate link: https://consult.videowhisper.com
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Tags: membership, paywall, subscriptions, creator monetization, digital downloads
Requires at least: 6.9
Requires PHP: 8.2
Tested up to: 7.1
Stable tag: trunk

Sell digital content and creator subscriptions with site wallets, searchable catalogs, and buyer and creator workspaces.

== Description ==

Build a digital content storefront for one creator or a community of creators. MicroPayments - Fans Paysite brings together creator subscriptions, paid posts and downloads, site memberships, wallet credits, and frontend content management.

Version 4.0 adds included, opt-in Cards, List and Feed presentations for your public catalog and signed-in workspaces. Visitors can browse videos, pictures, documents and other configured content types; buyers can review their purchase records; creators can manage their own assets. The plugin works with other WordPress themes. FansPaysite is an optional companion theme, not a requirement.

= Included catalog and workspace options =

* Public storefront: server-rendered content listings with title, featured preview, creator, media type, video duration, rating summary when available, and current offer information.
* Cards, List and Feed layouts alongside the existing Styled tiles layout. Feed is a one-column presentation of your selected content and ordering; it does not add follows or a recommendation algorithm.
* Searchable, shareable GET filters and ordinary pagination that work without JavaScript. Optional AJAX enhancement supports browser Back/Forward and independent listings on the same page.
* Single-creator catalogs through author_id, or an aggregated catalog for multiple creators, using the same renderer and permission model.
* Buyer workspace: existing content purchase records, including expired/unavailable entries, with the buyer's completed WooCommerce orders in a separate section when WooCommerce is available.
* Creator studio: the signed-in creator's configured content types, publication-status filters, item Edit links, and links to existing bulk management, announcements, upload and subscription pages.
* Responsive controls, keyboard navigation, logical spacing for RTL, and light/dark presentation. Existing installations keep their selected layouts until an administrator changes them.

Catalog summaries are discovery information, not permission to consume the underlying content. Item pages and the configured access/payment provider continue to determine current access. Buyer purchase history is not a complete library of everything included in a subscription.

= Monetization and creator tools =

* Offer access to individual content items, creator subscription tiers, or site membership roles.
* Configure creator tiers with their own label, description, price and duration. Where configured, a content item can have both subscription access and a separate item price.
* Use the plugin's internal credit wallet, or optional TeraWallet/WooWallet and myCRED integrations.
* Configure WooCommerce products for content access or credit packages, or use supported myCRED Sell Content workflows.
* Offer author donations, goals and crowdfunding displays using the configured wallet.
* Configure creator/coauthor earnings ratios and moderator access within the existing content workflows.
* Manage downloadable files, permitted upload extensions, configured uploader/publisher roles and frontend content editing.
* Optionally connect the existing BuddyPress/BuddyBoss or PeepSo activity workflows. A social plugin is not needed for catalog or workspace browsing.

An internal wallet lets several site transactions use a previously funded balance. Actual processor fees, settlement costs and eligibility depend on your provider and configuration; this plugin does not guarantee fee savings or support every payment gateway.

= Choose your payment and media integrations =

The included internal wallet and content-management features can be used without a separate commerce plugin. Taking external payments or using another wallet requires the corresponding configured integration:

* [WooCommerce](https://wordpress.org/plugins/woocommerce/): required for WooCommerce product checkout, credit-package products and completed-order history. Install and configure the payment gateway extensions appropriate to your merchant account.
* [TeraWallet/WooWallet](https://wordpress.org/plugins/woo-wallet/): optional wallet integration requiring its own plugin and WooCommerce setup.
* [myCRED](https://wordpress.org/plugins/mycred/): optional points/wallet integration. Credit purchases require its applicable buyCRED/payment-gateway setup; selling content through myCRED requires the Sell Content module and its own access configuration.
* Video Share VOD: optional video upload, conversion and playback integration. Its media-hosting/FFmpeg requirements are separate from this plugin.
* Picture Gallery: optional image upload/gallery integration.
* Paid Videochat and Broadcast Live Video: optional live content integrations with their own streaming requirements.
* Rate Star Review: optional content rating summaries and rating-based catalog sorting.

WooCommerce product sales follow WooCommerce checkout/order behavior; they do not automatically credit the content creator's token wallet. Multi-creator settlement or external payouts need a separately configured, supported workflow. Site credit renewals and creator subscription settings are not a promise of recurring card billing or payment-provider approval.

Check the chosen wallet, commerce extension and payment processor's current supported countries, content categories, marketplace rules and merchant approval requirements. A working integration or content-agnostic plugin does not make every deployment eligible for every processor. This readme does not claim compatibility with every gateway or WooCommerce order-storage configuration.

= Multisite commerce and retained legacy data =

A regular single WordPress site keeps its existing wallet and purchase data model. One creator and multiple creators use the same catalog, access and commerce features.

On WordPress multisite, MicroPayments internal balances, memberships, purchases, creator plans and subscriptions are scoped to each subsite. Shared WordPress user accounts are retained. Historical network commerce records without a reliable site assignment are preserved but unavailable until a network administrator reviews and adopts them for a specific site. A balance or grant is not automatically copied to every subsite, and this review does not automatically change user roles.

A recognized native site-local myCRED account can be used in its site context. Confirmed network-shared myCRED and TeraWallet accounts require network-administrator approval for the specific site, provider account and credit/currency unit. Unknown or unavailable provider configurations remain unavailable. Approval allows the reviewed provider account to be used by that site; it does not split or isolate the external provider's own shared ledger. Changed account/unit settings require a new review.

The native Network Admin legacy-review workflow requires network-active MicroPayments. Network administrators can preview the retained source, target site and proposed changes before adopting legacy records. Review provenance, ownership, access terms and credit units first; leave ambiguous records retained for further review.

= Languages =

This package is English-first. Spanish is retained separately as an incomplete review draft and is not bundled with the runtime plugin.

Where supplied, bundled translations may be generated or reviewed by AI agents. They are provided as a starting point and should be reviewed for your site before use, especially billing, access and consent wording. Translation coverage and terminology may need adjustment for your setup.

Existing WordPress community language packs and custom site translations are not removed or disabled, so some installations may continue to display translated or mixed-language text.

= Optional credits and theme support =

Public VideoWhisper credits are optional and disabled by default on a fresh installation. Existing explicitly saved credit-display choices are retained. A public credit link is not required to use the plugin.

Modern views include their own styles and work without FansPaysite. When that theme is active, version 2.7.10 supplies matching palette tokens and corrected additive RTL styling. Selecting a plugin layout does not change your global theme menus, page templates or archive layout.

= External services and privacy =

Google reCAPTCHA is optional and is configured with the site's reCAPTCHA keys for the guest content-upload form. When enabled and that form is rendered, the visitor's browser loads Google's reCAPTCHA JavaScript from https://www.google.com/recaptcha/api.js . Google receives the browser connection information, including IP address, and processes browser/device and interaction information under its policies to assess abuse. When the visitor submits the form, this plugin sends the generated response token and the site's verification secret to Google's verification service at https://www.google.com/recaptcha/api/siteverify . The upload's content file, title, description and email fields are not included in that verification request. With no reCAPTCHA site key configured, the guest form does not load this Google integration.

Service information: https://developers.google.com/recaptcha/ . Privacy policy: https://policies.google.com/privacy . Terms: https://policies.google.com/terms . Site owners should explain this optional service in their own privacy/consent notices before enabling it.

Optional payment/wallet extensions communicate with the processors the administrator configures when their checkout, funding or billing features are used. Those extensions control the payment-data requests; review their documentation and privacy/terms for the actual provider. MicroPayments stores site content, user, wallet, subscription, purchase and transaction records in WordPress; third-party extensions may retain additional records.

No VideoWhisper hosting account is required for the included catalog and workspace features. Media storage and streaming services are separate choices. Application paywalls and preview cards do not make an ordinary public media URL private; private media needs independently protected delivery at its storage/streaming origin.

= Third-party assets and source =

The bundled Fomantic UI 2.8.8 JavaScript/CSS is MIT-licensed. Human-readable source and build tools are available in the [tagged upstream repository](https://github.com/fomantic/Fomantic-UI/tree/2.8.8). The plugin removes its Google Fonts import and conditional Twemoji CDN image requests; typography uses available fallback fonts, and custom content can use native Unicode emoji text. Exact patch instructions, source links and hashes are included in `interface/semantic/README.txt` and `asset-provenance.json`.

Existing icon fonts are retained from the [Semantic UI 2.3.3 distribution](https://github.com/Semantic-Org/Semantic-UI/tree/2.3.3/dist/themes/default/assets/fonts), with Font Awesome copyright notices and the SIL Open Font License 1.1 included alongside the font files. The UI code's MIT license does not replace the font license. The bundled jQuery UI theme retains its MIT notice; the Plupload UI widget retains its GPL notice and its readable JavaScript source.

== Installation ==

1. Install and activate MicroPayments on WordPress 6.9 or newer with PHP 8.2 or newer. Prefer a currently supported newer PHP hosting branch where available.
2. Open MicroPayments settings. Configure the allowed creator, buyer and moderator roles, content types, wallet and monetization options for your site.
3. If you will accept external payments, install/configure the required WooCommerce, TeraWallet or myCRED components and verify merchant eligibility before using real payments.
4. Use Setup Pages to review/create the frontend pages you need, or add the documented shortcodes to existing pages. Review visibility, ownership and the destination of each page before making it available to users.
5. Under MicroPayments > Listings, choose the public catalog layout and buyer/creator workspace layout independently. Styled tiles and Classic workspaces remain available; a shortcode can override its page's layout.
6. Add public preview images and sample content. Check a visitor, an unentitled member, a buyer and a creator before opening the site for purchases.
7. Configure guest submissions/reCAPTCHA and the site's terms/privacy notices only if you intend to offer guest content upload. Public credits can be enabled or disabled in settings.
8. On multisite, network-activate MicroPayments before using Network Admin > Settings > Legacy commerce. Activation only on a subsite does not provide this Network Admin workflow; the plugin never activates itself automatically. Ask a network administrator to review retained records there. Verify the target site, ownership/access terms and credit units before adopting records. Do not distribute one historical balance or grant to multiple sites.
9. For a confirmed shared myCRED or TeraWallet account, use MicroPayments > Shared wallets on the relevant site as a network administrator. Review the provider account and units before approval. Unknown configurations remain unavailable; verify the intended site and provider before real transactions.

== Frequently Asked Questions ==

= Which shortcodes should I start with? =

Public content discovery:

* `[videowhisper_content_list id="store" layout="grid" perpage="12" perrow="3"]` - aggregate configured content types and creators.
* `[videowhisper_content_list id="creator-42" layout="feed" author_id="42" menu="0" tabs="0"]` - one creator's catalog; replace 42 with an existing creator ID.

Signed-in workspaces:

* `[videowhisper_content layout="list"]` - the current buyer's purchase history.
* `[videowhisper_content_seller layout="feed"]` - the current creator's asset studio.
* `[videowhisper_content_edit]` - existing frontend item editing workflow for permitted content owners.

Wallets, subscriptions and memberships:

* `[videowhisper_my_wallet]` - configured wallet and funding options.
* `[videowhisper_wallet]` - compact configured wallet display.
* `[videowhisper_client_subscribe]` - author subscription options.
* `[videowhisper_client_subscriptions]` - the current buyer's subscription records/settings.
* `[videowhisper_provider_subscriptions]` - creator subscription setup.
* `[videowhisper_membership_buy]` - site membership packages.

Content and file tools:

* `[videowhisper_content_upload]` - permitted-user content upload with available media integrations.
* `[videowhisper_content_upload_guest]` - optional guest submission form; configure its owner, terms and submission policy first.
* `[videowhisper_downloads]`, `[videowhisper_download]`, `[videowhisper_download_preview]` - downloadable-file listing, item and preview tools when Downloads are enabled.
* `[videowhisper_download_upload]`, `[videowhisper_download_import]` - permitted file upload/import workflows.
* `[videowhisper_creator_stats]` - creator statistics.
* `[videowhisper_donate]`, `[videowhisper_donate_progress]` - configured donations and goal/progress displays.

Use a unique `id` for each catalog on a page to keep shared links stable. Layout values are `grid`, `list`, `feed` and `legacy`. Public catalog filters include creator, configured content type, category, tags, title and configured access/offer categories. The `refresh="30"` option enables periodic refresh; static catalogs do not poll by default.

= Does Feed include follows or recommendations? =

No. Feed is a one-column layout honoring the selected catalog and ordering. It does not create a social network, personalized recommendations, follows or an independent chronological-post service.

= Does My purchases show everything included in a subscription? =

No. It shows recorded content purchases and, separately, completed orders for the current WooCommerce customer. Expired or unavailable records remain visible without exposing a newly private title/poster. Open an item or the existing subscription pages to determine current access. Subscription-included content enumeration is not part of this workspace.

= Can creators keep using bulk management and announcements? =

Yes. The studio links to the original Classic workflow for existing bulk/pricing/announcement operations. These actions retain their own permissions and checks. Configured upload, recording and subscription pages remain linked when available. A modern layout does not change ownership or grant another user's management access.

= Do I need FansPaysite, BuddyPress or managed hosting? =

No. They are optional integrations/services. The public catalog and included workspaces run with other WordPress themes. Specific media conversion/live-streaming integrations and external payment features have their own requirements.

= Where can I get setup help? =

See https://fanspaysite.com/ for solution information or https://consult.videowhisper.com/ for support and optional installation/hosting services.

= Where do I report security bugs? =

Please report security bugs through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/vdp/9e5fb85a-cde8-4954-a171-66ffb8332647). Patchstack assists with verification, CVE assignment and developer notification.

= How do single-creator, multi-creator and multisite sites differ? =

Single-creator and multi-creator catalogs both run within one WordPress site and use the same features. Multisite adds a separate site boundary: MicroPayments scopes internal balances and commerce records to each subsite, retains ambiguous historical network records for explicit review, and requires per-site approval before using a confirmed shared external wallet. An approved shared provider account still follows that provider's own ledger model. Cold-subsite activation alone does not establish correct financial separation; use the documented site context, legacy review and provider approvals.

= What happens to historical multisite balances and purchases? =

The original records are retained. They are not used as an automatic fallback for an unrelated subsite. A network administrator must review the source, target site, user/content ownership, access terms and credit unit before adopting supported records. Ambiguous records stay held. The workflow does not globally clone balances, delete the retained source or automatically change roles. Existing single-site balances and purchases are unchanged.

= Are Spanish translations included? =

Not in this English-first package. The Spanish PO/MO files are preserved separately as an unreviewed draft for a future localization release. Existing community language packs and custom translations are unaffected; the plugin does not force the site's language to English.

== Screenshots ==

1. Public Cards catalog with creator identity, featured previews and current offers, shown with the optional FansPaysite theme and synthetic demo content.
2. Single-creator Feed presentation for videos, pictures and documents.
3. Buyer workspace with purchase records and separate completed-order navigation.
4. Mobile creator workspace with publication filters, responsive cards and Edit actions.
5. Creator studio showing the signed-in creator’s published and draft content.
6. Network administrator previews a retained legacy record, target site and concrete changes before reviewed adoption.
7. Shared wallet review displays the site, detected provider account and credit/currency units before network-administrator approval.

== Changelog ==

= 4.0.0 =
* Add included, opt-in Cards, List and Feed layouts for public catalogs and buyer/creator workspaces, alongside Styled tiles and Classic management.
* Render catalogs on the server with shareable filters, ordinary pagination and optional AJAX/browser-history enhancement. Keep automatic refresh opt-in.
* Support one creator or multiple creators with the same catalog and ownership model; show creator identity, the established featured-preview URL, media metadata, rating summaries and current offers.
* Separate buyer content purchase records from completed WooCommerce orders. Retain expired/unavailable history without presenting current prices as historical payments or inventing new access grants.
* Add a current-user creator studio with configured types/publication states and links to native editing, upload, subscription and bulk/announcement workflows.
* Keep listing reads separate from purchases, subscription renewals, offer-marker maintenance and content-management mutations. Preserve existing records, page IDs, prices, roles and grants.
* Add responsive light/dark styling, keyboard controls, RTL logical spacing and an optional FansPaysite 2.7.10 token bridge without requiring that theme.
* Default optional public credits off on fresh installs, retaining existing explicit choices. Clarify optional external services, payment-provider dependencies and media-origin limits.
* Make Classic workspace navigation reversible through native Cards, List and Feed links.
* Harden frontend editing, public activity summaries, password/private download previews, CSS output and linked product ownership. Keep approved moderated media changes in the supplying plugin’s review workflow while allowing commerce edits.
* Use unique core media uploads and retain shared image files when removing images from an item.
* Require confirmed wallet debits before grants or recipient credits; correct coauthor recipients, coordinate internal balance writes and record failed settlement legs for manual reconciliation. Purchase and subscription changes require POST.
* Check timed subscription grants at access time and process every creator’s renewal/termination independently.
* Add per-subsite internal commerce data on multisite while leaving existing single-site data keys and purchases unchanged.
* Retain ambiguous legacy network records for explicit network-administrator preview/adoption; do not clone balances across sites or automatically change roles.
* Recognize native site-local myCRED and require site/account/unit approval for confirmed shared myCRED/TeraWallet configurations; keep unknown providers unavailable.
* Ship English-first and preserve the Spanish PO/MO as a separate review draft; leave community language packs and custom translations untouched.
* Remove bundled remote font/emoji requests and refresh asset cache versions so browsers request the reviewed local styles.
* Require WordPress 6.9 and PHP 8.2 or newer.

= 3.2.14 =
* Security: protect restricted content and excerpts in REST responses, feeds and listings.

= 3.2.13 =
* Security: require a nonce-protected POST form for administrator membership removal.

= 3.2.12 =
* Security: require a nonce and administrator capability to delete a membership from the admin users list; only update or delete the linked WooCommerce product when it is a product post.

= 3.2.11 =
* Avoid uploader warnings and asset/activity links when the optional seller page has not been configured.
* Security: isolate staged uploads by authenticated uploader and enforce the configured seller/upload policy on the upload endpoint.

= 3.2.10 =
* Hardened server-side donation amount validation.

= 3.2.7 =
* Moved screenshots to SVN assets and updated WordPress.org support metadata.
* The generated Add Recording page now uses the selected VideoWhisper recorder
  app, so the bundled Free recorder is used by default and the legacy app stays
  available from recorder settings.

= 3.1 =
* Creator stats with subscriptions and earnings
* Code improvements

= 2.9 = 
* Guest upload shortcode [videowhisper_content_upload_guest] with reCaptcha, email notification, visitor support

= 2.8 =
* Content listing tabs
* Contet type tabs: All, Video, Picture
* Access filter tabs: All, Subscription, Paid, Premium, Free

= 2.7 =
* Coauthors: asset owner can add coauthors to share earnings, with custom percents for each, from asset edit page
* List author and coauthors on content page (for set post types) with links to their BP or WP pages
* Coauthors can access their content (similar to moderators)
* Add/remove featured image when editing content (post)

= 2.6 =
* Hide comments with paid content (option)
* Limit comments per user (per post), except author

= 2.5 =
* Separately customizable author earning ratio for donations, content sales, subscriptions
* Minimum/maximum limits for subscription cost (that authors define)
* Moderator roles can access content without paying

= 2.4 =
* BuddyPress/BuddyBoss user tabs with author content
* BuddyPress/BuddyBoss user tabs with author subscriptions
* My Subscriptions page, shortcode for client to list and manage subscriptions

= 2.3 = 
* Author Subscription
* Translation POT file
* Integrate HTML5 recording
* Integrate posting to BuddyPress/BuddyBoss/PeepSo with asset mentions
* Micropayments paid content handler with custom access price and duration (hours), in addition to WooCommerce products and MyCred Sell Content

= 2.2 = 
* Donation goals
* Crowdfunding

= 2.1 =
* Content Upload page integrates Plupload to handle uploads as Documents (Downloads), Videos, Pictures
* Quickly post to PeepSo activity stream

= 1.9 =
* Paid content list aggregating multiple post types

= 1.8 =
* Content dashboard for sellers and buyers

= 1.7 =
* WooCommerce paid content integration

= 1.6 =
* Downloads manager
* Publishers can upload files
* Files access can be restricted by membership
* Pay per download

= 1.5 =
* TeraWallet/WooWallet integration (with WooCommerce billing options)
* Multi wallet support (MyCred + WooWallet)
* Wallet user page with shortcode [videowhisper_my_wallet]
* Semantic UI frontend interface integration

= 1.4 =
* Control access to content by membership / role, from backend contend editor
* Delete membership for user
* Protect administrator accounts from changing role with membership

= 1.3 =
* Edit content on a custom page /edit-content/?editID=[post id]
* Set paid content with mycred plugin
* Automatically detected and integrated for VideoShareVOD videos
* Only owner and administrator can edit

= 1.2 =
* Improvements

= 1.1 =
* Original release

== Upgrade Notice ==

= 4.0.0 =
Requires WordPress 6.9/PHP 8.2. Multisite: network-activate; retained legacy funds/access stay held until reviewed adoption, and shared wallets need per-site account/unit approval. Data is retained; single-site data is unchanged. English-first.

= 3.2.11 =
Security update for uploader isolation. Upload any unfinished legacy staged files again.
