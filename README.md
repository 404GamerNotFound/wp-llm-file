# WP LLM File

WordPress plugin that exposes multilingual `llms.txt` endpoints for AI/LLM crawlers.

## Features

- Provides `https://your-site.tld/llms.txt`.
- Provides language endpoints like `https://your-site.tld/llms-de.txt`.
- Uses a canonical standard markdown structure on `/llms.txt` (links, content sections, metadata).
- Supports widely used languages for endpoint labels.
- Includes site metadata (URL, description, language, timezone).
- Optionally lists latest published pages and posts.
- Includes a settings page under **Settings → LLM File**.

## Installation

1. Copy this folder into `wp-content/plugins/wp-llm-file`.
2. Activate **WP LLM File** in WordPress admin.
3. Visit **Settings → Permalinks** once to refresh rewrite rules.
4. Open `/llms.txt` or `/llms-{lang}.txt`.

## Configuration

Go to **Settings → LLM File** and configure:

- Intro text
- Include pages on/off
- Include posts on/off
- Max entries per content type
- Default language

## Notes

The plugin returns plain text (`text/plain`) and is intended as a lightweight machine-readable summary for language models.
