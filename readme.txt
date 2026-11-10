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

Creator memberships and paid content with frontend accounts, public profiles, private following feeds, wallets and content workspaces.

== Description ==

= Optional one-time site memberships with WooCommerce =

Sell fixed-term fan site memberships through native WooCommerce checkout, with explicit rules for posts, pages and native downloads. Review the product, price and duration before enabling sales. Both creator models are supported; dedicated VOD/Gallery rules and recurring billing are separate from this first adapter.

Fans see checkout terms, current access status, the original end date and their own order link. Purchases have independent terms, without automatic renewal or stacking. Native order status, ownership, expiry and refunds control each source. Pausing sales retains valid issued terms. Existing purchases, wallets, creator subscriptions, publishing approval and roles remain independent. Qualify your selected merchant gateway; offline classic/Blocks checkout is tested without real charges.

= Separate fan and creator signup, with reviewed setup =

Use the Creator setup steps to choose a single-creator or multi-creator model, then preview dedicated fan registration and creator application pages, or keep an existing account system. Each signup page has its own introduction, editable by the administrator with a reset-to-default choice. Single-creator setup offers fan signup; the creator and all administrator/moderator accounts are managed in the backend. Existing assigned pages are retained.

The readiness step compares the selected creator role with current seller/upload configuration and links the relevant plugin settings. It explains native registration, page, cache, mail and hosting checks without changing permissions. The membership review step provides a bounded, read-only inventory of native site membership definitions and creator tiers before any proposed billing migration. It creates no new paid grant, charge, automatic renewal or role change.

= Frontend accounts, creator profiles and following =

Help fans and creators find their next step with optional frontend sign-in, registration and password-recovery pages. Enable them separately under MicroPayments > Accounts and creators, or leave them disabled when another account system is in use. WordPress authentication, password storage and reset links remain native. Successful sign-in returns to a safe local content destination or the configured fan, creator, moderator or administrator dashboard.

Fans and creators share one WordPress account. Optional creator applications default to a low-privilege fan role while staff review the native user profile. Approval adds only the configured role; content moderation, future-publishing trust and purchases remain separate. Fan-only registration retains existing creators. Native registration must be enabled, and network sites keep native signup/activation.

Choose roles eligible for public creator profiles independently of selling and publishing permissions. Existing seller-role eligibility remains the default until an administrator selects a different policy. Opted-in profiles include an introduction, biography, creative focus, public website, approved promotional cover, section links, native content, collections and current membership offers. Single-creator sites retain their basic catalog when profile presentation is disabled.

On multi-creator sites, enable Follow creator buttons and a private Following feed. Fans can follow up to 500 public creators, browse their recent published content, and manage follows in groups of twenty. Hidden or ineligible creators are omitted from content results. Following is free: it never purchases a subscription, grants full-content access or subscribes anyone to email notifications. Each item retains its current native audience and price checks.

Optional Google reCAPTCHA v3 protects these guest account forms when explicitly configured. Google is loaded only after a visitor agrees to verification and submits the form. The server verifies the response action, hostname, age and score; unavailable verification fails closed. This does not protect other plugins' forms or replace site-wide authentication protections.

= Destination checks before saving =

With the current Media Capture plugin, Before saving shows the enabled download formats and an explicit Check destination action. Correct unmet destination settings and retry the same retained source before its first native handoff. Native media checks, review, prices and access still apply; an earlier uncertain handoff requires recovery rather than another automatic creation.

= Creator publishing and returning fans =

* Creator storefronts and creator-owned series connect videos, pictures and downloads in one library while each item keeps its native access rules.
* Optional full-audio listening and separate audio/video resume preferences help returning fans continue their content. Public samples remain independently approved.
* Shared creator publishing supports explicit site approval modes, individual approval and revocation, background private-media preparation, native privacy exports and metadata minimization.


Build a digital content storefront for one creator or a community of creators. MicroPayments - Fans Paysite brings together creator subscriptions, paid posts and downloads, site memberships, wallet credits, and frontend content management.

Use Styled tiles, Cards, List, Creator feed and Justified presentations for public catalogs and signed-in workspaces. Included with subscriptions shows supported content currently included by the signed-in buyer's MicroPayments creator subscriptions, separately from purchase records and completed orders. One creator and multiple creators use the same features. The plugin works with other WordPress themes; FansPaysite is an optional companion theme.

= Quick setup and shared media creation =

Creator setup previews single-/multi-creator presentation, pages and listing settings. Review-first and Fast testing presets fill the form; Preview then Save applies reviewed settings while retaining existing pages, roles, wallets and payment configuration.

The optional Media Capture integration combines uploads with video, audio, webcam photos and screenshots. Enabled destinations use Video Share VOD for video, Picture Gallery for images and MicroPayments for audio downloads, subject to native creator permissions. Documents keep their upload form; each content plugin also works independently.

Recorded audio defaults to a draft, retaining its owner attachment and separate managed copy. Direct publishing requires an administrator’s selected policy and the creator’s native permission. Retries check the retained destination/item rather than automatically publishing duplicates. Prices, access and public-sample approval remain explicit native-editor choices.

= Included catalog and workspace options =

* Public storefront: server-rendered content listings with title, featured preview, creator, media type, video duration, rating summary when available, and current offer information.
* Styled tiles (the default), Cards, List, Creator feed and Justified layouts with compact Fomantic layout buttons and an optional frontend selector. Set separate public-catalog and workspace defaults in Listings settings. Feed is a one-column presentation; the separate optional Following feed selects the signed-in fan's followed creators. No behavioral recommendation algorithm is added.
* Justified rows preserve portrait/landscape picture and video proportions; documents and other content use a consistent preview shape.
* Optional muted video previews on pointer hover use Video Share VOD's separately approved public promotional clips. Full videos and private sources are never substituted. No clip is loaded before hover; reduced-motion and data-saving preferences are respected.
* Independently show stars, likes, or both with the current Rate Star Review plugin. Older providers retain available star summaries. Likes follow the provider's category and post-type configuration.
* Searchable, shareable GET filters and ordinary pagination that work without JavaScript. Optional AJAX enhancement supports browser Back/Forward and independent listings on the same page.
* Single-creator catalogs through author_id, or an aggregated catalog for multiple creators, using the same renderer and permission model.
* Buyer workspace: recorded content purchases, including expired/unavailable entries, and completed WooCommerce orders when available. A separate Included with subscriptions view shows supported content currently allowed by the buyer's MicroPayments creator subscriptions and the content provider.
* Optional public library previews: an authorized creator or editor can explicitly publish a small preview from an independent promotional featured image. Unapproved or unavailable previews use a placeholder; the library never falls back to the protected content original.
* Creator studio: the signed-in creator's configured content types, publication-status filters, item Edit links, and links to existing bulk management, announcements, upload and subscription pages.
* Compact category/order dropdowns, search controls and content-type buttons, keyboard navigation, logical spacing for RTL, and light/dark presentation. Existing installations keep their selected layouts until an administrator changes them.

Catalog summaries are discovery information, not permission to consume the underlying content. My purchases retains purchase history. Included with subscriptions checks current creator-subscription access separately. Neither a listing nor a purchase record guarantees permanent access or private media delivery; the item page and its content provider still enforce access.

= Monetization and creator tools =

* Creator site setup: choose Single creator or Multiple creators, feature an existing enabled creator, select the home catalog emphasis/layout, and preview missing pages before applying. Existing pages, site menus, permissions and payment settings remain configured. Resume a preview or undo the latest setup; later settings edits are protected and original content is retained.
* Audio-aware downloads: verified local audio can show duration, format and size in catalogs and item pages. Refresh existing downloads from their audio settings; catalog reads do not analyze the full file.
* Approved public audio samples: select a separate audio attachment up to 60 seconds and 8 MiB, then explicitly approve publication. Native click-to-play controls use preload="none"; playing another sample pauses the first. Samples never substitute the paid original. Turning approval off stops new listing use; shared or cached copies may remain public.
* Recorded audio drafts: review an eligible accepted recording from your recorder page, creator studio or Media Library, then explicitly create an unpublished, unpriced download draft. The original is retained and repeated creation requests resume the same draft. Existing comment, activity or post-associated recordings keep their original workflow.
* Recorded draft recovery: administrators can review retained attempts under MicroPayments > Draft recovery. When exactly one existing draft, its creator, accepted recording and separate audio copy can be verified, preview and explicitly reconnect its receipt. Recovery creates no content or copies, changes no offers or access, and removes no media. Missing, changed, published, trashed or ambiguous drafts remain retained for manual review.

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
* Rate Star Review: optional star summaries, likes counters/buttons and rating-based catalog sorting. Stars and likes have separate listing switches; paid voting stays an explicit action on the item page.

WooCommerce product sales follow WooCommerce checkout/order behavior; they do not automatically credit the content creator's token wallet. Multi-creator settlement or external payouts need a separately configured, supported workflow. Site credit renewals and creator subscription settings are not a promise of recurring card billing or payment-provider approval.

Check the chosen wallet, commerce extension and payment processor's current supported countries, content categories, marketplace rules and merchant approval requirements. A working integration or content-agnostic plugin does not make every deployment eligible for every processor. This readme does not claim compatibility with every gateway or WooCommerce order-storage configuration.

= External services and privacy =

Google reCAPTCHA is optional and is configured with the site's reCAPTCHA keys for the guest content-upload form. When enabled and that form is rendered, the visitor's browser loads Google's reCAPTCHA JavaScript from https://www.google.com/recaptcha/api.js . Google receives the browser connection information, including IP address, and processes browser/device and interaction information under its policies to assess abuse. When the visitor submits the form, this plugin sends the generated response token and the site's verification secret to Google's verification service at https://www.google.com/recaptcha/api/siteverify . The upload's content file, title, description and email fields are not included in that verification request. With no reCAPTCHA site key configured, the guest form does not load this Google integration.

Service information: https://developers.google.com/recaptcha/ . Privacy policy: https://policies.google.com/privacy . Terms: https://policies.google.com/terms . Site owners should explain this optional service in their own privacy/consent notices before enabling it.

Frontend account forms have their own disabled-by-default reCAPTCHA switch and keys under Accounts and creators. When enabled, the visitor explicitly checks the Google verification notice and submits before this integration loads Google. Verification sends the response token and server-held secret to the same fixed service; account passwords, email fields and profile text are not included in that verification request. The browser still sends connection and interaction information to Google. Configure keys for the site's hostname and review current Google service terms/limits. The plugin does not create a Google account automatically.

Frontend forms use an essential, short-lived HttpOnly guest-session cookie to bind security nonces; native WordPress cookies maintain authenticated sessions. Temporary request limits use site-salted hashes and expire after fifteen minutes rather than storing raw addresses in plugin records. Creator applications retain a minimal current status/request/review timestamp. Public profile fields and private follows are scoped to the current WordPress site. Native privacy export/erasure includes these profile, application and follow records; erasure removes that presentation/community data without deleting original media, accounts, native roles, purchases, subscriptions or wallets. Deactivation retains data. WordPress controls password storage, account deletion and shared network users.

Optional payment/wallet extensions communicate with the processors the administrator configures when their checkout, funding or billing features are used. Those extensions control the payment-data requests; review their documentation and privacy/terms for the actual provider. MicroPayments stores site content, user, wallet, subscription, purchase and transaction records in WordPress; third-party extensions may retain additional records.

No VideoWhisper hosting account is required for the included catalog and workspace features. Media storage and streaming services are separate choices. Application paywalls and preview cards do not make an ordinary public media URL private; private media needs independently protected delivery at its storage/streaming origin.

== Installation ==

For optional account pages, open MicroPayments > Accounts and creators. Review the toggles, low-privilege roles and after-login destinations. Create the missing account/feed pages or assign existing published pages. Enabling frontend registration does not change WordPress's registration setting. Keep the account toggles off when a community or membership plugin owns that workflow.

Account shortcodes: `[videowhisper_login]`, `[videowhisper_register_fan]`, `[videowhisper_register_creator]`, `[videowhisper_recover]`, `[videowhisper_account]`. The existing `[videowhisper_register]` becomes a chooser when dedicated pages are assigned and retains its legacy form otherwise. Password recovery requests a native email reset link; password selection/reset remains on WordPress's native screen. On a network installation, registration links to native network signup rather than creating another identity system.

Community shortcodes: `[videowhisper_follow_creator creator="123"]` and `[videowhisper_following_feed]`. Follow controls also appear on opted-in creator profiles and directory cards when multi-creator following is enabled. Configure the creator home first; following is omitted in single-creator mode.

1. Install and activate MicroPayments on WordPress 6.9 or newer with PHP 8.2 or newer. Prefer a currently supported newer PHP hosting branch where available.
2. Open MicroPayments > Creator setup. Choose the creator mode and presentation, preview changes, then apply the reviewed setup or skip it. Configure the allowed creator, buyer and moderator roles, content types, wallet and monetization options for your site.
3. If you will accept external payments, install/configure the required WooCommerce, TeraWallet or myCRED components and verify merchant eligibility before using real payments.
4. Use Setup Pages to review/create the frontend pages you need, or add the documented shortcodes to existing pages. Review visibility, ownership and the destination of each page before making it available to users.
5. Under MicroPayments > Listings, choose the public catalog layout and buyer/creator workspace layout independently. Styled tiles and Classic workspaces remain available; a shortcode can override its page's layout.
6. Add sample content and independent promotional featured images. The native editor's Public preview box and the existing frontend content editor can approve a small public copy for subscription-library cards. Review the public-preview notice before saving. Check a visitor, an unentitled member, a buyer and a creator before opening the site for purchases.
7. Configure guest submissions/reCAPTCHA and the site's terms/privacy notices only if you intend to offer guest content upload. Public credits can be enabled or disabled in settings.
8. On multisite, network-activate MicroPayments before using Network Admin > Settings > Legacy commerce. Activation only on a subsite does not provide this Network Admin workflow; the plugin never activates itself automatically. Ask a network administrator to review retained records there. Verify the target site, ownership/access terms and credit units before adopting records. Do not distribute one historical balance or grant to multiple sites.
9. For a confirmed shared myCRED or TeraWallet account, use MicroPayments > Shared wallets on the relevant site as a network administrator. Review the provider account and units before approval. Unknown configurations remain unavailable; verify the intended site and provider before real transactions.
10. Sign in as a test buyer in a modern workspace and open Included with subscriptions. Check an allowed item, an expired subscription and an item declined by its media provider. Purchase history and completed orders remain separate. Verify the hosting/provider requirements below, native navigation without JavaScript and that private workspace responses are not cached publicly.

== Frequently Asked Questions ==

= Can I customize purchase terms and help fans find their plans? =

Open **MicroPayments > Purchase terms** for brief plain-text wording, expandable details and a public complete-terms page. A separate purchase page is optional; otherwise the selected site terms, existing WooCommerce terms or existing public terms page is used. Actual offer price, duration and renewal facts stay visible. The disclosure appears on site-plan offers, native wallet/creator-membership confirmations, Woo product pages and classic/Blocks checkout. Native checkout acceptance and existing purchase/access records remain unchanged.

Signed-in account and buyer workspaces include separate expandable site-plan discovery and private membership history. Current access is identified before another purchase; the original source expiry remains visible. Creator subscriptions and item purchases keep their separate views. No account page, global role or billing migration is created automatically.



= Full audio and private playback memory =

In MicroPayments settings, open Downloads and enable the optional full-audio player. Existing verified local audio downloads can then play for signed-in users whose current native purchase, membership, collection and paid-channel checks allow access. Full audio uses an access-checked endpoint; separately approved promotional samples remain public.

Each fan chooses video memory and audio memory separately. Both default off. A prior video-memory choice does not enable audio history. Continue playing links to native item pages; Resume seeks only after the fan presses it and does not autoplay. Clear/reset and WordPress personal-data export/erasure cover private reader state while retaining purchases and other sites' records.

The endpoint supports local files up to the existing audio metadata limit, GET/HEAD and single byte ranges. External storage/player adapters, queues and DRM are not included. Existing files are not relocated: configure private origins on your host before treating an original URL as private. An already public source URL or previously downloaded bytes cannot be revoked by this feature. Detected source changes invalidate old player URLs and positions; refresh audio metadata after replacing a file.

= Private audio and video workflow =

Use Add media, Review and Save in the optional shared creator workspace. Video and audio can use private originals when hosting is configured; photos and screenshots retain the native image workflow with an explicit standard-storage choice. Choose a title and content type, preview your accepted audio/video, save for native review, then set the price and audience in the destination editor. Review mode remains the default. Direct publishing still requires existing native permissions and a playback-ready source.

Private storage requires VIDEOWHISPER_PRIVATE_MEDIA_ROOT to name a readable, writable folder outside every public web root. The plugin rejects known public roots and keeps separate site/creator folders. Hosting must also ensure that no web-server alias exposes that folder. Permit WebM in native Downloads file extensions and WordPress upload settings before recording audio. WebM is included for new MicroPayments installations; existing extension restrictions are retained. For recorder WebM, configure VIDEOWHISPER_FFMPEG_BINARY and VIDEOWHISPER_FFPROBE_BINARY as trusted local executables. A stream-copy remux supplies duration/seek metadata without transcoding. Missing preparation tools retain the original privately and block handoff until it can be prepared and reviewed.

Creators and authorized staff can preview private drafts using native read/edit permissions; this does not allow staff to claim another creator’s original. Draft review is excluded from playback history. Private delivery supports qualified local progressive media using current native item access on each GET/HEAD or byte-range request. Public samples and posters require their own separate, approved files. Existing public originals are not moved, removed or made private by enabling this feature. Private HLS, CDN/remote delivery, older-source migration and universal browser/codec support are not included. Files already received cannot be recalled.



= What happens to media workflow data in a privacy request? =

Use WordPress Tools > Export Personal Data or Erase Personal Data. Exports include your site-local job and approval details without server paths, credentials, source tokens or other people’s content. Erasure minimizes redundant workflow titles/descriptions and actor references, revokes individual future-publishing approval and stops pending work. Minimal ownership/source references and necessary public-approval evidence remain. Physical originals, prepared media, native posts, prices, purchases and access grants are retained for separate native ownership and retention review.

Settings > Media workflow links to these tools and the privacy policy guide. Workflow details are kept by default. Administrators can review and enable minimization of finished-job details after 30, 90 or 365 days. Active jobs are excluded. A retained job cannot retry or recreate a publication; use its native item or retained original for further review.

= What does private media hosting require? =

The host must configure VIDEOWHISPER_PRIVATE_MEDIA_ROOT outside all public web roots and aliases. WebM preparation and video promotional generation require host-configured local FFmpeg and FFprobe executables. Durable jobs need WordPress cron or a hosting scheduler; the settings show an action notice when automatic WordPress cron is disabled. Server quotas, current creator permissions and native content access still apply. Existing public originals are not migrated by enabling private storage. Browser codec support varies; a native download remains available where appropriate.


= How do media approval and background preparation work? =

Open Settings > Media workflow to review approval modes. Existing plugin review settings remain effective until an administrator explicitly saves a shared mode. Recommended selected roles are administrators and editors. An administrator with user-management permission can approve a creator's future publishing and revoke that approval from the user's profile. Existing drafts are not automatically published. Native capabilities, seller/upload lists and content access rules still apply.

Private video/audio intake through the optional shared creator workspace is saved as a durable job. WordPress cron runs preparation; configure a hosting cron when automatic WordPress cron is disabled. Results and errors survive navigation. Check Preparation in the workspace, the native editor or Settings > Media workflow before retrying. Originals are retained. Interrupted native creation or public-copy approval may require manual review rather than repeated creation.


= What does Creator setup change? =

The wizard previews a separate creator home, its featured creator/content emphasis/layout and any missing shortcode pages before saving. Existing pages are reused without rewriting their content. It does not select your global homepage, install a theme, edit menus, grant seller privileges or configure payment providers. Follow the linked settings and offer-editing prerequisites before inviting buyers. You can skip or resume the preview. Undo restores only the latest setup fields; later edits block replacement. Created pages are retained, with unchanged pages returned to draft where they are not already assigned as a homepage, privacy page or menu item. When custom block navigation exists, published setup pages are conservatively retained.

= How do I add an audio sample? =

Open the download's native editor or frontend content editor. Save to refresh verified duration, format and size. Upload a separate promotional audio file to Media Library, enter its attachment ID under Audio download and sample, and explicitly approve its public use. The limit is 60 seconds and 8 MiB. Samples use deliberate click-to-play controls; full paid files are not used as a fallback. Shared or cached public samples cannot be recalled by changing approval. Full-source inspection supports compatible MP3, M4A, OGG/Opus, WAV, FLAC and audio-only WebM files up to 512 MiB; browser playback depends on the encoded format. No conversion, listening queue or private podcast feed is added.

= How does recorded audio become a download? =

With a supported VideoWhisper recorder active, accept an audio capture and open Recorded audio drafts from your creator studio, recording page or eligible Media Library row. Review the title, description and original-file notice, then confirm creation. The bridge copies an eligible owned recording into a new unpublished download, retains the recorder original and reuses its receipt on retry. It requires existing seller, native creation and download-sharing permissions and an enabled file extension. The bridge supports a local download store under this site's uploads and recordings up to 100 MiB. Existing recording pages are not rewritten; add [videowhisper_recorder_drafts] below the recorder shortcode if needed.

Recordings already associated with comments, activity or posts stay in their original workflow. Interrupted attempts and missing/trashed drafts retain receipts for administrator review instead of silently creating replacements. A paid draft does not make an already-public recorder original private.

= Which shortcodes should I start with? =

Public content discovery:

* `[videowhisper_content_list id="store" layout="grid" perpage="12" perrow="3"]` - aggregate configured content types and creators.
* `[videowhisper_content_list id="creator-42" layout="feed" author_id="42" menu="0" tabs="0"]` - one creator's catalog; replace 42 with an existing creator ID.

Signed-in workspaces:

* `[videowhisper_content layout="list"]` - the current buyer's purchase history; use source="subscriptions" for the separate Included with subscriptions view.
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

= How do purchases and subscription-included content differ? =

Content purchases shows recorded item purchases, including expired or unavailable records without exposing a newly private title/poster. Completed orders shows the current customer's completed WooCommerce orders. Included with subscriptions is a separate modern-workspace view of supported, published content currently allowed by both the buyer's native MicroPayments creator subscription and the content provider. My subscriptions remains the place to review subscription records and settings. A purchase, site role or external subscription does not automatically add an item to Included with subscriptions.

= What does Included with subscriptions require? =

Use a modern buyer workspace layout: Cards, List or Feed. If Classic is the configured or requested layout, Included with subscriptions automatically uses Cards for that view. Saved defaults and purchase/order views are unchanged. Configure supported content types and native MicroPayments creator subscription tiers. PHP must have OpenSSL enabled with AES-256-GCM support for private navigation links. The site must permit private, uncached workspace requests; JavaScript is optional.

Each media plugin must provide a qualified complete access check. Public Video Share VOD 3.1.9 cannot qualify videos for this view. Its composed check requires version 3.1.10 or later; use its current qualified release and supported provider configuration. Picture Gallery keeps its own access rules and final veto, so an entitlement recognized by MicroPayments may still be declined by Gallery. Missing or unsupported provider checks do not grant access. Ask the site administrator to review configuration when expected items are absent; do not change a buyer's grants merely to fill the listing.

Library cards use an explicitly approved small public preview or a placeholder, plus the item link. They do not expose the private body, original image, player, manifest or download URL. Playback, protected file delivery and external-platform subscription synchronization remain separate features.

= How do I add or stop using a public library preview? =

Choose a separate promotional featured image for the content item. In the native WordPress editor, use Public preview; in the existing frontend content editor, use Show a public preview in subscription libraries. An authorized save creates a separate JPEG up to 480 by 270 pixels. Reads do not generate images. Known VOD, Gallery and download source files, and Gallery-owned source attachments, are refused for this option. Local JPEG, PNG and WebP sources are supported by the preview processor when the server's image editor supports them; the frontend uploader retains its documented upload types. This preview workflow requires local uploads served from the same origin as the WordPress site; external storage or CDN URL rewriting needs a separately qualified adapter. Ask the administrator to check uploads and image-editor support if approval fails.

That generated preview is public to anyone with its link. Turning the option off stops its use in new cards; previously shared or cached copies can remain public. Replacing a featured image requires a new approval. Public catalogs and existing purchase/creator cards retain their established featured-preview behavior and prefer an approved small preview when available. This option does not make a private-media-origin guarantee.

= What happens when many candidates are declined by the provider? =

The library checks a bounded candidate window and offers Continue checking if more work is needed. It does not claim the library has ended just because that window is full. Native Gallery access rules and its final veto still run for every candidate. A narrow cache optimization reuses a proven empty Gallery term inventory; custom or nonempty term queries keep their native behavior. Hosting, plugin filters and the amount of content affect response cost; no universal throughput guarantee is made.

= Why does the subscription view ask me to continue checking? =

The site checks content in groups and applies the current subscription and content-access rules before showing results. Continue checking looks for more matching items; it does not buy or renew anything. A view with no items may still have more items to check. Start again if an old navigation link no longer works.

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

= Third-party assets and source =

The bundled Fomantic UI 2.8.8 JavaScript/CSS is MIT-licensed. Human-readable source and build tools are available in the [tagged upstream repository](https://github.com/fomantic/Fomantic-UI/tree/2.8.8). The plugin removes its Google Fonts import and conditional Twemoji CDN image requests; typography uses available fallback fonts, and custom content can use native Unicode emoji text. Exact patch instructions, source links and hashes are included in `interface/semantic/README.txt` and `asset-provenance.json`.

Existing icon fonts are retained from the [Semantic UI 2.3.3 distribution](https://github.com/Semantic-Org/Semantic-UI/tree/2.3.3/dist/themes/default/assets/fonts), with Font Awesome copyright notices and the SIL Open Font License 1.1 included alongside the font files. The UI code's MIT license does not replace the font license. The bundled jQuery UI theme retains its MIT notice; the Plupload UI widget retains its GPL notice, readable JavaScript source and local text-rendering maintenance notice. Rebuild its matching minified file with the pinned Terser command in that source header.


= Public text translations =

With Agentic Multilingual Translator active and the relevant public text providers enabled, agents with Site Manager access can draft and separately publish translations of supported public fields. Enable drafting/publication in Translator and retain the appropriate Site Manager role, personal and connection permissions. Translating does not publish the original, change commercial access or unlock manual corrections.

Public creator profiles expose only the opted-in short introduction and biography on an unrestricted configured creator home. Authors choose a writing language from the site languages. Private account biographies, covers, offers and purchase details are excluded. The native profile publication choice and owner identity remain authoritative.

= Can I sell one-time site memberships through WooCommerce? =

Yes. Site membership plans are optional and start paused. Create a published virtual simple product with individual sales enabled, then use MicroPayments > Site membership plans to preview its label, product, current price and duration before enabling sales. Add [videowhisper_site_memberships] for offers and [videowhisper_my_memberships] for the signed-in fan's source history. Existing wallet memberships and creator tiers remain separate.

Administrators explicitly select eligible plans in the Site membership access box on a post, page or native download. A selected plan can provide an alternative to existing native paid access; on otherwise free content it restricts the body. No selection changes nothing. With Video Share VOD 3.9.0+ and Picture Gallery 1.11.0+, explicitly select site plans for their configured media types too. Native visibility, password, watch/gallery and paid-channel requirements remain in force. Unknown external paid restrictions are not unlocked by a site plan. Private download/audio delivery keeps its additional native policy and qualified storage requirements. Approved public samples stay separate.

Each captured checkout grants one fixed term from the original paid date. Repurchases are independent and do not stack unused time; there is no automatic renewal. Current authoritative order/item ownership, paid status and refunds are checked locally when access is read. A line refund pauses that source; an unallocated order refund pauses membership sources on that order. Cancelled, failed and unpaid sources grant nothing. Other valid purchases/grants are retained, and no WordPress role or publishing approval is added or removed.

Native classic and Blocks checkout are supported through WooCommerce order APIs. Old/manual orders without a captured pre-payment source are not adopted. The native order action can recheck captured sources after a storage failure. Current-user history is bounded to twenty entries per page and five hundred source records; new membership checkout stops for administrator review at the ceiling without truncating history. Other ordinary WooCommerce purchases are unaffected.

WooCommerce and its gateway extensions own payment credentials, taxes, coupons and transaction/refund execution. The adapter creates no gateway account or external request and does not move wallet balances. Back up the WordPress database, including the durable private membership-signing option and WooCommerce order data; rotating native login/nonce salts does not invalidate captured paid sources. Native privacy export includes access terms; erasure retains paid-access records for review under the commerce retention policy. Pausing/deactivation retains records. Exclude personalized account, plan and protected-content pages from full-page caching.

== Screenshots ==

Screenshots use fictional creators, public demo accounts and synthetic demo media. The optional FansPaysite theme is shown; catalog and workspace features also work with other themes.

1. Public Cards catalog with creator identity, varied promotional previews and current offers.
2. Single-creator Feed presentation for videos, pictures and documents.
3. Buyer workspace with purchase records and separate completed-order navigation.
4. Mobile creator workspace with publication filters, responsive cards and Edit actions.
5. Creator studio showing the signed-in creator’s published and draft content.
6. Network administrator previews a retained legacy record, target site and concrete changes before reviewed adoption.
7. Shared wallet review displays the site, detected provider account and credit/currency units before network-administrator approval.
8. Included with subscriptions keeps current creator-tier content separate from purchase records, with approved public previews.
9. The native Public preview editor control explains consent and creates an independent small promotional image.
10. Justified mixed-content catalog with compact Fomantic controls, star ratings and likes.
11. Content cards in dark mode with optional layout choices.
12. Creator setup previews the selected mode, presentation and missing pages before applying changes.
13. Audio download cards show verified metadata and separately approved click-to-play promotional samples.
14. An accepted recording is explicitly reviewed before creating an unpublished, unpriced download draft.
15. An administrator reviews a retained recorder attempt and its verified existing draft before explicitly reconnecting the receipt.
16. Capture and listing quick setup with reviewed presets, native publication permissions and advanced integration links.
17. Privacy and retention controls link native WordPress data requests and show reviewed, non-destructive workflow retention choices.
18. A creator-owned mixed-media series links native videos, pictures and downloads while retaining each item’s access rules.
19. Guidance below media preparation settings explains publishing approval, privacy, recorder and destination settings.
20. Shared audio creation shows current destination requirements before saving a retained original.
21. An explicitly public creator introduction keeps its writing language, ownership and publication choice when optional translations are enabled.
22. Dedicated fan registration explains the account, paid-access boundaries and native email password setup.
23. A public creator page combines the introduction, creative focus, follow control, section links and current membership offers.
24. The signed-in fan's Following feed shows recent content from selected creators while keeping paid access separate.
25. Accounts and creators settings expose feature toggles, eligible roles and page destinations without changing existing access.
26. Frontend password recovery requests WordPress's native reset email without disclosing whether an account exists.
27. Administrator setup previews dedicated account pages and supports editable, resettable role introductions.
28. Separate creator application introduces publishing tools while retaining account and content review.
29. Read-only account readiness links existing seller, upload, media and verification settings.
30. Optional one-time site membership offer with fixed terms and native product checkout (sandbox example).
31. Administrator reviews the membership term and sales status before applying a plan.
32. Private fan membership history shows current status, the original end date and the fan’s own order link in dark mode.
33. The membership offer adapts to a narrow mobile screen without unrelated demo-site navigation.
34. Fan account offer discovery with customizable brief terms, expanded purchase details and the complete terms link.

= Opt-in creator storefronts =

Creators can publish a site-specific introduction from their studio or **Public profile** screen. Select a published item with an approved, independent public library poster for the cover; withdrawing poster approval also removes it from the storefront. Public profiles show existing membership offers and link to the native subscription confirmation flow. Browsing never processes a purchase or renewal.

Profile preferences are stored in user metadata separately for each WordPress site. Uncheck the public-profile option to hide the profile and remove its directory listing; this retains your saved draft fields and existing content. This feature adds no external service, telemetry or account registration.

The existing creator home supports a pinned single creator or an opt-in creator directory with mixed content. Single-creator sites retain the basic creator name and catalog before profile opt-in. Directory pages examine up to 12 indexed profiles and the latest 8 public candidates per profile; a creator whose recent candidates are all hidden may be omitted. The cover picker includes the latest 50 published items and the retained selection. Existing content, page assignments, wallet balances and access grants are unchanged.

Shortcodes: `[videowhisper_creator_storefront creator="123"]`, `[videowhisper_creators]`, `[videowhisper_creator_storefront_edit]`. The existing `[videowhisper_creator_home]` and navigation shortcodes remain supported. Optional FansPaysite mobile navigation uses a versioned read-only navigation contract; other themes work independently.

= Curated collections and returning readers =

Build creator-owned collections or ordered series from existing videos, pictures, downloads and posts. Open **Series editor** or use `[videowhisper_series_editor]`; storefronts show published collections automatically. Select existing items, move them up/down, choose an already approved public library poster and review publication. Contributors can submit for review; native publishers can approve the container. Each item retains its own publication, purchase, membership and provider checks. No file, product, price or entitlement is duplicated. Existing shared collection tags and URLs are unchanged.

Use `[videowhisper_series id="123"]` to embed an existing series or `[videowhisper_series_directory]` for discovery. A collection holds up to 200 distinct references owned by one creator, with twenty rows per page. Hidden, removed or reassigned items show an anonymous unavailable placeholder. Only explicitly approved independent promotional posters are used. Creator marketplaces and pinned single-creator sites share the same records and interfaces.

Signed-in readers can **Save for later**, including public paid items before purchase. The buyer workspace links **Saved for later** and **Continue watching**, or use `[videowhisper_saved_content]`. Bookmarks never unlock content. Up to 500 bookmarks and 500 playback positions are retained per user/site; pages inspect twelve records and can have gaps when access or media changes.

Playback memory is off until a user explicitly enables it. With the matching Video Share VOD adapter, supported full HTML5 videos can remember position and offer a **Resume at…** button. Seeking requires a click and does not autoplay. Public audio samples, hover previews, embedded/foreign players and ads/Video.js timelines are excluded. Full-audio listening resume is not added by exposing a download. Unknown duration, unavailable providers, changed media identity or expired access suppress resume. Position saves are throttled while playing and also attempted on pause/end; navigation may lose the latest unsaved interval.

Private bookmark/position/preferences records stay in WordPress user metadata scoped to the current site. No browser localStorage history, external tracking or account registration is added. Turning memory off stops recording and suggestions while retaining private positions. Explicit reset/clear actions invalidate older in-flight writes. Native WordPress personal-data export/erasure includes these records for the current site, without altering purchases, wallets or subscriptions. Plugin deactivation retains the data; account deletion follows WordPress's native policy.

== Changelog ==

= 4.15.0 =
* Add explicit Video Share VOD and Picture Gallery site-plan adapters while retaining native media visibility/viewing, independent purchases and originals.
* Add administrator-configurable brief/expanded purchase disclosures and public complete-terms fallback for native and WooCommerce purchases.
* Add fan account/workspace plan discovery and current-access messages; keep native item/tier confirmation available beside site plans.
* Guard retained media-plan bodies, excerpts and REST projections when the membership provider is absent; require compatible provider contracts.


= 4.14.0 =
* Add optional paused-by-default one-time site plans, explicit native Woo product mapping and reviewed setup.
* Capture checkout terms before payment and retain source-owned fixed access without global role changes or historical-order adoption.
* Add explicit post/page/download membership rules, fan source history, local status/refund checks and native privacy/retention handling.
* Preserve independent paid access, original media and separately approved public samples.

= 4.13.0 =
* Add separate fixed-role fan signup and creator application pages with configurable introductions and reset-to-default choices.
* Link creator model, account-page preview/apply/undo, readiness and read-only membership-source review as setup steps.
* Preserve staff backend management, native network signup, existing page content, roles, publishing approvals, commerce and originals.


= 4.12.0 =
* Add optional frontend registration, login, recovery and account pages with session-bound guest nonces, safe local returns and role-aware dashboard destinations.
* Add reviewed creator applications, low-privilege role mapping and separately configurable public-profile eligibility.
* Add public creative-focus/website fields, creator section navigation, shortcode follow buttons, private followed-creators feeds and follow management.
* Add opt-in Google reCAPTCHA v3 with explicit visitor verification consent and server-side action/hostname/age/score checks.
* Include site-scoped follows, profile fields and application records in native privacy export/erasure. Preserve content, originals, wallets and native access.

= 4.11.0 =
* Add optional public creator bio/introduction translations with stored writing-language choices. Registered sources retain opt-in profile visibility, ownership and native publication rules.

= 4.10.0 =
* Check destination requirements before the first save attempt, retain originals when setup needs attention, and retry after correcting settings without re-creating uncertain earlier attempts.

= 4.9.1 =
* Find creator setup, media approval, preparation jobs and related integration settings from the VideoWhisper toolbar; contextual guidance explains workflow ownership.
* Compact filter controls share a responsive row, dropdown menus stay above listing overlays, and decorative icons clarify navigation.

= 4.9.0 =
* Creator storefront layout links, search forms and pagination retain the selected creator route.
* Added native WordPress privacy export/erasure, reviewed retention settings and stopped-job safeguards. Originals, native content and existing purchase/access records are retained.
* Added explicit site approval modes and revocable per-user approval for registered media destinations. Native publishing, seller and audience permissions remain required.
* Added durable private audio preparation status, retry and native draft links through the optional Media Capture integration. Retained originals and separate public samples are preserved.
* Added shared approval settings, reviewed changes before saving and native editor/user-profile controls.

= 4.8.0 =
* Add optional private-origin audio intake and protected native download delivery, with retained originals and separate approved public samples.
* Share Add media, Review and Save with recorder/video destinations, permission-checked previews and explicit storage choices.
* Add private-storage and recorder WebM preparation status to quick setup.


= 4.7.0 =
* Optional access-checked full-audio player for verified native downloads, disabled until a site administrator enables it.
* Session-bound local GET/HEAD delivery and single byte ranges retain current purchase, membership, collection and paid-channel decisions. Existing source records and public samples stay separate.
* Separate default-off audio playback memory, manual resume and mixed Continue playing library; existing video consent does not enable audio history.
* Per-site privacy export/erasure, clear/reset generation checks and source/access revalidation retain native financial records.


= 4.6.0 =
* Add creator-owned curated collections/series over existing content, with ordering, approved covers and native publication review.
* Add private saved-content lists and explicit opt-in full-video playback memory through a versioned VOD adapter.
* Recheck item/provider access and media identity; retain purchases, files and existing collection taxonomy behavior.
* Add bounded private records, stale-writer invalidation and native privacy export/erasure callbacks.


= 4.5.0 =
* Add opt-in, site-scoped creator profiles, approved promotional covers and a bounded creator directory.
* Present existing membership offers with links to native confirmation; retain single/multi-creator catalogs and purchases.
* Add a public-profile studio link and first buyer journey setup checklist.

= 4.4.0 =
* Add a shared Create content workspace with optional Media Capture, Video Share VOD and Picture Gallery destinations, alongside native document uploads.
* Add reviewed quick setup presets and separate review/direct publication settings for new unified-workflow audio. Preserve native creator and publication permissions.
* Retain original media, create draft-first audio copies and resolve existing destinations on retries without changing prices, purchases, subscriptions or access.

= 4.3.1 =
* Added a site-local administrator screen to review retained recorder-to-download draft attempts, with bounded pagination and a selected review before confirmation.
* Added explicit reconciliation of a verified existing draft after an interrupted receipt update. Current object permissions, accepted ownership, matching audio and a fresh preview are required. No replacement draft, copy, publication, price or access grant is created.
* Retain ambiguous attempts and all original/copy files; do not automatically retry or reset them.

= 4.3.0 =
* Added a resumable single-/multi-creator setup wizard with concrete page previews, stale-change protection and non-destructive latest-change undo.
* Added audio metadata and explicitly approved independent click-to-play samples in catalog, workspace and download detail views.
* Added an owner-reviewed accepted-recorder-audio to download-draft workflow, retaining recordings and reusing confirmed draft receipts.
* Preserved existing purchases, subscriptions, balances, seller policies, ownership and media access rules.

= 4.2.0 =
* Add Justified mixed-content rows alongside Styled tiles, Cards, List and Creator feed for public catalogs and modern buyer/creator workspaces.
* Use compact Fomantic layout/type/access buttons, category/order dropdowns, search fields and Edit buttons; reduce Styled tile spacing.
* Add an enabled-by-default frontend layout selector switch, independent stars/likes switches and public video hover-preview switch under Listings.
* Reuse Rate Star Review's server-rendered listing controls and approved Video Share VOD promotional clips, with no private/full-video fallback and no automatic preview download.
* Keep existing purchases, subscription inclusion checks, wallets and content-provider access behavior.

= 4.1.1 =
* Serialize frontend donation and uploader settings as data, validate numeric slider values and reject malformed extension arrays.
* Normalize legacy download-list identifiers consistently, preserve case, safely encode filter links and retain normal search, sorting and pagination.
* Render uploader filenames, renamed titles and error details as text while retaining notification formatting. Refresh the matching readable/minified uploader build.
* Keep existing purchases, subscriptions, balances, creator permissions and modern library behavior unchanged.

= 4.1.0 =
* Add a separate Included with subscriptions source to modern buyer workspaces for native MicroPayments creator-tier entitlements, using the same model for one creator and multiple creators.
* Apply current creator entitlement and complete content-provider checks before filling each library page. Preserve native Gallery decisions and require the qualified composed Video Share VOD authorizer for videos; Video Share VOD 3.1.10 or newer is required for this source; 3.1.9 is unsupported.
* Add bounded, private navigation with an explicit Continue checking state when more candidates need review; retain ordinary links without JavaScript. Document the PHP OpenSSL requirement in setup guidance.
* Add an explicit, authorized public-preview workflow for subscription cards, using small independent derivatives with placeholder fallback and no original/source/srcset fallback. Retain prior featured-preview behavior in existing catalog, purchase and creator views.
* Reuse a proven empty native Gallery relationship cache only for the matching read query; retain complete provider checks, final vetoes and native custom-query fallback.
* Show approved public previews or placeholders without adding player, source or download URLs. Keep purchase/order histories, existing grants, billing and creator-management workflows separate.
* Clarify empty, unfinished and unavailable states with plain recovery messages. Keep the package English-first and the incomplete Spanish draft outside runtime.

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

= 4.9.1 =
Compact filter controls share a responsive row, dropdown menus stay above listing overlays, and decorative icons clarify navigation.

= 4.9.0 =
Shared media approval and durable preparation. Review hosting cron and media approval settings before enabling the new workflows.

= 4.6.0 =
Review collection publication and optional reader controls. Playback memory starts disabled; existing content, purchases and shared collection tags are retained.


= 4.5.0 =
Review the new presentation options. Existing content, permissions and commerce records are retained.

= 4.4.0 =
New shared media creation is review-first. Direct publication requires an explicit administrator setting and native creator permission. Review quick setup before saving; existing content, commerce and access are retained.

= 4.3.1 =
Administrators can review retained recording attempts and reconnect a verified existing draft. Recovery retains media and offers and does not create replacement content or automatically retry interrupted copies.

= 4.3.0 =
Review creator setup before applying. Audio samples require separate public approval; existing purchases, access, settings and recordings are retained. Recorder format allowances and provider setup remain administrator choices.

= 4.2.0 =
Adds compact listing controls, optional Justified rows, approved promotional hover previews and separate stars/likes switches. Review Listings settings to choose your site presentation.

= 4.1.1 =
Security maintenance for frontend settings and legacy listing/uploader output. Existing commerce records and access rules are retained.

= 4.0.0 =
Requires WordPress 6.9/PHP 8.2. Multisite: network-activate; retained legacy funds/access stay held until reviewed adoption, and shared wallets need per-site account/unit approval. Data is retained; single-site data is unchanged. English-first.

= 3.2.11 =
Security update for uploader isolation. Upload any unfinished legacy staged files again.
