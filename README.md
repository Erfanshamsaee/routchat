# Routchat

Routchat is a standalone WordPress chatbot plugin designed for WooCommerce stores.

## Features
- Guest and logged-in visitor sessions
- Persistent conversations and message history
- WordPress REST API
- WooCommerce product search and product cards
- Optional n8n webhook for AI responses
- Admin dashboard for conversation history and manual conversation deletion
- Optional automatic data retention cleanup (disabled by default)
- Persian RTL chat interface
- No external SaaS dependency

## Install
Upload the plugin ZIP from **Plugins → Add New → Upload Plugin**, activate it, configure **Routchat → Settings**, then add the `[routchat]` shortcode to a page.

## n8n integration
Configure an HTTPS webhook URL in the plugin settings. The plugin sends `X-Routchat-Secret` and a JSON payload containing the current message, recent history and (optionally) matching products.

The webhook should return JSON such as:

```json
{ "reply": "سلام! چطور می‌توانم کمک کنم؟" }
```

## REST endpoints
See `readme.txt` for endpoint and payload details.

## Data retention and deletion

By default, conversations are retained until an administrator deletes them. An administrator can delete a conversation from **Routchat → Dashboard**. Setting **Retention days** to a positive number enables daily cleanup of conversations inactive beyond that age. A value of `0` disables automatic cleanup.

## Current release scope
This is a reconstructed 1.0.0 baseline based on the previously agreed project requirements. It is not a recovery of the unavailable original source tree. Review and test on a staging WordPress site before production deployment.
