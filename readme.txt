=== MicroPayments - Paid Author Subscriptions, Content, Downloads, Membership ===
Contributors: videowhisper, VideoWhisper.com
Author: VideoWhisper.com
Author URI: https://videowhisper.com
Plugin Name: MicroPayments - Paid Membership, Content, Downloads
Plugin URI: https://ppvscript.com/micropayments/
Donate link: https://videowhisper.com/?p=Invest
Tags: WooCommerce, mycred, BuddyPress, BuddyBoss, videowhisper, terawallet, tokens, credits, subscription, paypal, zombaio, bitcoin, sell post, pay per view
Requires at least: 2.7
Tested up to: 5.8
Stable tag: 2.3.19

Micropayments enable users to do low value transactions from site wallet, without using a billing site each time and friction/fees involved with that. Setup paid membership (roles), custom content, downloads. Use tokens from MyCred and TeraWallet for WooCommerce. 

== Description ==

= Key Features =
* Wallet Tokens/Credits: Support for TeraWallet (for WooCommerce) and MyCred plugins as currency.
Tokens for micropayments can be purchased using multiple payment gateways like Paypal, Stripe, Skrill (Moneybookers) NETbilling, CCBill, BitPay (bitcoin) or earned with site activities, depending on setup.
* Authors can sell subscriptions to their content: users can subscribe to authors for a recurring fee (per author) for access to their content
* Webmaster can manage access to content (including pages, posts, customizable post types) by membership/role.
* Authors/webmasters cans sell access to digital content (posts, custom posts as videos, pictures, documents, chat rooms)
* Webmaster can Sell Site Membership: Users can obtain site roles (membership) by purchase or subscription.
* Edit content page in frontend for authors to be able to manage individual post items (integrates automatically with VideoShareVOD videos, Picture Gallery pictures, PaidVideochat webcam rooms).
* 3 paid content options: internal handler, WooCommerce product, MyCred Sell Content 
* WooCommerce content product: setup WC products that need to be purchased for access to post contents (for using with cart)
* BuddyPress / BuddyBoss activity updates for new products, subscriptions, donations
* My Content purchase list shortcode and page, showing all purchased products; products include button to access content
* Multi wallet support (MyCred + TeraWallet WooCommerce)
* Custom token packages as WooCommerce products
* Wallet user page with shortcode [videowhisper_my_wallet]
* Membership upgrade page with shortcode [videowhisper_membership_buy]
* Downloads management: Digital media downloads
* Donations

= Author Subscriptions = 
* Authors can setup multiple subscription tiers (limited by webmaster settings), with custom label, description, duration (monthly, yearly, one time payment)
* Authors can assign their content to subscription tiers
* Clients can subscribe to author subscriptions, for access to their content
* Optionally, each item accessible by subscription can also be provided for a price per item, for users that don't want to subscribe
* BuddyPress/BuddyBoss activity updates when users subscribe to authors
* [Fans Paysite](https://fanspaysite.com/ "Fans Paysite Solution") - Turnkey Fans Monetization Business Platform

= Donations, Goals, CrowdFunding =
* enable donations for any content page
* configure donation goals and/or crowdfunding
* goals show progress bar and goal details on content page
* crowfunding shows funders and their contributions including percents
* donation button with wallet
* donation dialog with customizable slider, AJAX (user does not leave content page to make donation)

= Content: Posts as Digital Products =
* Content page aggregates the digital content (post types) available for sale.
* Content types is configurable from MicroPayments settings, as custom posts types available for sale: videos, pictures, downloads, webcam rooms.
* My Assets page enables providers to manage their content and set prices.
* My Content page enables clients to access content they previously purchases.
* Content Upload page enables providers to upload videos, pictures and documents from a single form (integrates Downloads, Video Share VOD](https://wordpress.org/plugins/video-share-vod/  "Video Share / Video On Demand Script"), [Picture Gallery](https://wordpress.org/plugins/picture-gallery/  "Picture Gallery – Frontend Image Uploads, AJAX Photo List") )
* Content (custom posts) configured with price, can be sold with the WooCommerce integration as products and clients have to purchase the associated product to get access to that content.
* Custom activity updates to BuddyPress/BuddyBoss/PeepSo with multiple asset mentions, including thumbnails

= Downloads: Downloadable File Management = 
* Enable file uploads from backend and frontend (with publisher access list)
* Restrict access by membership roles
* Sell downloads per item (as WooCommerce products or MyCred Sell Content addon)
* Restrict allowed extensions (server side)
* Obfuscated file name on server to prevent naming exploits

= Recommended for use with these solutions =
* [Paid VideoChat](https://paidvideochat.com/ "Paid VideoChat Script") - Pay Per Minute Videochat site solution.
* [Video Share VOD](https://wordpress.org/plugins/video-share-vod/  "Video Share / Video On Demand Script") - Video Share / Video On Demand site solution.
* [Broadcast Live Video](https://broadcastlivevideo.com/ "Broadcast Live Video Camera Script") - Broadcast Live Video Channels site solution.
* [Picture Gallery](https://wordpress.org/plugins/picture-gallery/  "Picture Gallery – Frontend Image Uploads, AJAX Photo List") - Picture Gallery – Frontend Image Uploads, AJAX Photo List.

= Benefits of using tokens include: =
* less transaction fees (clients fund their account once for multiple purchases)
* cost control (clients can have added peace of mind and sensation of control for the fixed amount they pay),
* payment in advance (clients prepay for future services) ,
* increased sales (once the have the tokens they will put them to use faster than real money)


If you find this plugin idea useful or interesting, leave a review to help us drive more resources into further development and improvements.


== Installation ==
* Install and activate plugin
* Setup membership packages from Paid Membership - Settings - Membership Levels
* Go to Paid Membership - Settings - Billing section and make sure mycred is installed, active and configured
* Use [videowhisper_membership_buy] shortcode to list packages in frontend to users
* Use [videowhisper_my_wallet] shortcode to show wallet with buy credits options

If you find this plugin idea useful or interesting, leave a review to help us drive more resources into further development and improvements.

== Screenshots ==
1. Wallets: MyCred, TeraWallet (WooCommerce)
2. Setup paid content (post/page) as WooCommerce product.
3. WooCommerce product for paid content.
4. Control access to content by membership/role.
5. Users can purchase membership with credits.
6. Edit, Wallet, Donate to Author for selected content types.
7. Donate to Author dialog: select amount.
8. Setup donation goals, crowdfunding
9. Donation goal, crowdfunding on content page
10. Digital asset management
11. Upload content with Plupload

== Documentation ==
[MicroPayments Plugin](https://ppvscript.com/micropayments/ "MicroPayments Plugin")

If you find this plugin idea useful or interesting, leave a review to help us drive more resources into further development and improvements.

== Demo ==
* See WordPress integration (after login):
https://videochat-scripts.com/buy-membership/


== Extra ==
More information, the latest updates, other plugins and non-WordPress editions can be found at https://videowhisper.com/ .


== Changelog ==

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