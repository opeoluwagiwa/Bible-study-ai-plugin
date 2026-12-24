# Bible Study AI

A WordPress plugin that answers Bible questions and checks its own citations.

AI models misquote scripture and invent verse numbers with complete confidence. This plugin deals with that in two steps. The model has a tool for looking up the real text before it answers. When it has finished, PHP code looks up every reference in the answer again and compares the quoted words with the real passage. Readers see the result beside the answer: checked, wording differs, or no such verse.

## What it does

- **Questions and answers** with follow-ups, saved studies and a passage column beside each answer.
- **Reading plans** of 3 to 14 days on any topic, with progress ticks. A plan that contains a passage that does not exist is sent back to the model once, then refused.
- **Your own content.** The assistant can search the site's published posts and pages, such as sermons, and link to them.
- **Sharing** through a private link that the owner can switch off.
- **Four translations:** World English Bible, Berean Standard Bible, King James Version and American Standard Version.
- **Cost controls:** an hourly limit per person and a daily limit for the site. Visitors must log in unless you decide otherwise.

## Requirements

- WordPress 7.0 or later and PHP 8.1 or later
- An AI provider connected under **Settings > Connectors**, with a model that supports tool calling and JSON output

The plugin uses the AI Client built into WordPress, so it works with any provider you connect and never handles an API key itself.

## Install

1. Copy this folder to `wp-content/plugins/bible-study-ai` and activate the plugin.
2. Connect a provider under **Settings > Connectors**.
3. Add the **Bible Study** block to a page. The `[bible_study_ai]` shortcode from version 1 still works.

## How an answer is made

```
question ─> Assistant ─> AI Client ─> model
                ^                       │ asks for a passage
                └── Abilities API <─────┘ (at most 6 rounds)
                         │
                         └─> Bible ─> bible.helloao.org, cached for a month

answer ─> CitationChecker ─> Bible ─> verified | misquoted | not found | could not check
```

| File | Job |
| --- | --- |
| `src/Reference.php` | Parses and finds references: `1 Cor 13:4–7`, `First John 4:8`, `Jude 3` |
| `src/CitationChecker.php` | Compares citations and quotations with the real text |
| `src/Bible.php` | Fetches and caches Bible text |
| `src/Assistant.php` | Instructions, tool loop and reading plans |
| `src/Abilities.php` | Registers the two tools as WordPress abilities, so other plugins can use them |
| `src/Rest.php` | REST API for the block |
| `src/Sessions.php` | Database storage and ownership rules |
| `blocks/study/` | The block. Plain JavaScript modules, no build step |

## Limits worth knowing

- The checker confirms that a verse exists and that its words are quoted correctly. It cannot judge whether an interpretation is sound.
- A quotation is matched to the nearest reference in the same paragraph. An unusual sentence can still pair a quote with the wrong verse.
- Answers appear all at once, because the AI Client in WordPress does not stream yet.

## Tests

The unit tests need only PHP and [PHPUnit](https://phpunit.de):

```bash
phpunit
```

The integration tests run the plugin inside a real WordPress with a scripted AI provider, so they need Node.js but no API key:

```bash
npx @wp-playground/cli@3 run-blueprint --wp=7.2 --php=8.3 \
  --mount=.:/wordpress/wp-content/plugins/bible-study-ai \
  --mount=./tests/integration/fake-provider.php:/wordpress/wp-content/mu-plugins/fake-provider.php \
  --mount=./tests/integration/results:/results \
  --blueprint=tests/integration/blueprint.json
cat tests/integration/results/results.txt
```

## Privacy

Questions go to the AI provider the site owner chose. Studies are stored in the site's own database, are covered by the WordPress personal data export and erasure tools, and are removed when a user account is deleted. Studies by visitors who are not logged in are deleted after 30 days without use.

## Licence

GPL-2.0-or-later. Bible text comes from the [Free Use Bible API](https://bible.helloao.org).
