=== Routchat – AI WooCommerce Chatbot ===
Contributors: routchat
Tags: chatbot, woocommerce, ai, n8n, customer-support
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Routchat is a standalone WordPress chatbot plugin with persistent conversations, WooCommerce product lookup and an optional n8n webhook integration.

== Installation ==
1. Upload the routchat folder as a ZIP from Plugins > Add New > Upload Plugin.
2. Activate Routchat.
3. Open Routchat > Settings and configure the HTTPS n8n webhook URL.
4. Add the [routchat] shortcode to a page or widget area.

== n8n webhook contract ==
Routchat sends a JSON POST request with source, conversation_id, user_id, message, history, products (when enabled), and site. It also sends the shared secret in the X-Routchat-Secret header.

Expected response: JSON with a non-empty reply field. output, text, or data.reply are also accepted.

== REST API ==
POST /wp-json/routchat/v1/session
POST /wp-json/routchat/v1/conversation
GET  /wp-json/routchat/v1/messages?conversation_id=ID
POST /wp-json/routchat/v1/message
GET  /wp-json/routchat/v1/products?q=term
GET  /wp-json/routchat/v1/health

Session token must be sent using X-Routchat-Session.

== Important ==
- WooCommerce is optional; product lookup is disabled when WooCommerce is unavailable.
- AI replies require a configured HTTPS n8n webhook.
- This is an initial reconstructed release. Test it on staging and review privacy, security, retention and webhook behavior before production use.
