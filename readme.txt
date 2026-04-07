=== WP LLM File ===
Contributors: wp-llm-file
Tags: llm, ai, sitemap, metadata, seo
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Expose /llms.txt and multilingual language endpoints for AI/LLM agents with structured site context.

== Description ==

WP LLM File creates a machine-readable `llms.txt` endpoint for language models.

Features:

* `/llms.txt` endpoint with plain text output.
* Canonical `/llms.txt` uses standard markdown sections for LLM discovery.
* Additional language endpoints (example: `/llms-de.txt`, `/llms-fr.txt`).
* Supports widely used world languages for endpoint labels.
* Includes site metadata, optional posts/pages, and generated timestamp.
* Settings page in **Settings > LLM File**.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/wp-llm-file`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Save permalinks once at **Settings > Permalinks**.
4. Access `/llms.txt` or `/llms-{lang}.txt`.

== Frequently Asked Questions ==

= Does this expose private content? =

No. It only includes published posts/pages.

= How do I switch language? =

Use `/llms-{lang}.txt` or query parameter `?lang=xx`.

== Changelog ==

= 1.1.0 =
* Added multilingual endpoints for widely used languages.
* Improved plugin metadata and WordPress.org readiness.
* Added WordPress.org readme format.

= 1.0.0 =
* Initial release.
