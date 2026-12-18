=== AI Search for WooCommerce — Semantic & Live Search ===
Contributors: samuelsilvapt
Tags: search, woocommerce, semantic search, ai search, livesearch
Requires at least: 6.0
Tested up to: 7.1
Stable tag: 1.51.0
Requires PHP: 8.0
License: GPLv2
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Replaces broken WooCommerce and WordPress search with AI that understands meaning — even "shoes under $60". Live search included. Free tier.

== Description ==

**AI Search replaces WordPress and WooCommerce default search with AI that understands meaning, not just words.** When shoppers search for "summer wedding dress", "cozy winter sweater" or "outfit for a first date", they find your products — even when none of those exact words appear in the title. Same store, same theme, same checkout. Nothing new for visitors to learn, nothing to configure to go live.

**Same queries with AI Search, products found:**

* ✅ "summer wedding guest dress" → Light midi wraps, pastel jumpsuits, formal linen sets
* ✅ "warm cotton sweater for winter" → Merino pullovers, cable knits, cashmere blends
* ✅ "outfit for a first date" → Blazers, tailored dresses, leather boots
* ✅ "cozy loungewear for weekends" → Oversized hoodies, joggers, cotton sweatpants
* ✅ "wireless headphones for running" → Sweat-resistant earbuds, sport-fit models
* ✅ "running shoes under $50" → The budget is understood too: only shoes actually priced under $50

Not just WooCommerce. AI Search works on any WordPress site: blog posts, pages, documentation, directories, any public custom post type. Wherever visitors search, semantic matching finds what they meant.

**Try it live before installing:** [wp-search.ai/demos](https://wp-search.ai/demos/?utm_source=wordpress.org&utm_medium=readme) runs this exact plugin on three sample stores. Type your own search, or a SKU, and see the traditional results next to the AI results, side by side:

* [Clothing store](https://wp-search.ai/demos/clothing/?utm_source=wordpress.org&utm_medium=readme) - users describe an occasion, not a product name
* [Bookstore](https://wp-search.ai/demos/bookstore/?utm_source=wordpress.org&utm_medium=readme) - readers remember the theme, never the exact title
* [Electronics](https://wp-search.ai/demos/electronics/?utm_source=wordpress.org&utm_medium=readme) - model codes and specs, where exact SKU matching has to win
* [Live search dropdown](https://wp-search.ai/demos/live-search/?utm_source=wordpress.org&utm_medium=readme) - type in the box and watch results appear before you finish


### How Results Are Ordered

AI Search **never replaces the results your search already finds. It adds to them.** Every search runs in three steps, in this order:

1. **Exact matches**: a query that matches a product SKU or an exact product title is always the first result.
2. **Traditional keyword results**: everything WordPress and WooCommerce search would normally find (products literally containing your search words) comes next, ranked by keyword relevance instead of publish date.
3. **AI results**: only *below* those. Semantic matches are added: products that mean the same thing even when they use different words.

So if a user searches for something that literally exists on your site, they see exactly what they would see without the plugin, just better ordered. The AI layer only ever *extends* the results with products the traditional search missed. Installing AI Search will not change or hide the results your customers already find today.

### Type Filters in Plain Language

The query itself can carry filters — no filter sidebar needed:

* "running shoes **under $50**" → only results actually priced under $50
* "headphones **between 150 and 200 euros**" → only that price band
* "**cheapest** wireless headphones" → sorted by price, lowest first
* "winter coats **on sale**" → discounted products only
* "office chair **in stock**" → available products only

Works in six languages (English, Portuguese, Spanish, French, German, Italian), on every plan, including Free. And it is deliberately conservative: a bare number is never treated as a price — "size 42", "iPhone 15" and "Under Armour" behave exactly as before — and a filter can narrow results but never empty them. When nothing survives the budget, shoppers see the closest matches instead of a dead end.

### Search As You Type

Two optional blocks bring live results to your site, without sending your visitors to a results page first:

* **AI Search Box**: a search field that shows results in a dropdown as the user types: thumbnail, product title and price on a single row.
* **AI Search Button**: a search icon for your header or menu that opens a full-screen search overlay.

Both are **Gutenberg blocks**. Open any page, template or header in the editor, click the + button, search for "AI Search", and place the one you want - there is nothing to configure to get started.

They follow the same ordering rule as the results page: keyword and SKU matches appear instantly on every keystroke, and AI suggestions are added underneath when typing pauses.

**[Try the live search demo](https://wp-search.ai/demos/live-search/?utm_source=wordpress.org&utm_medium=readme)** - three real catalogues, type anything you like.

**This keeps your quota intact.** Keystrokes cost nothing, only the pause triggers a single AI lookup. A ten-character search runs one AI request, not ten.

Both blocks read your theme's own colours, fonts and corner radius, so they look like part of your site rather than something bolted on, on light and dark themes alike. They are fully keyboard and screen-reader accessible. And they are entirely optional: place one where you want it, or place none and nothing about your site changes.

### Key Features

- **Search As You Type**: Optional search box and search button blocks with a live results dropdown, keyword matches instantly, AI suggestions on pause.
- **WooCommerce Product Search**: Full product catalog indexing, titles, short and long descriptions, SKUs, categories, tags, and product attributes (size, color, material, etc.). Pre-configured defaults so you can go live in minutes.
- **Understands Meaning, Not Just Keywords**: Semantic search means "cozy winter sweater" matches your "merino wool pullover". Long-tail and descriptive queries stop returning empty pages.
- **Plain-Language Filters**: "under $50", "between 30 and 80 euros", "on sale", "in stock", "cheapest" typed right in the search box are understood and applied as filters - in six languages, on every plan.
- **Traditional Results Are Never Lost**: Keyword matches always rank above AI suggestions. The AI extends your search results. It never replaces them.
- **Cross-Lingual & Multilingual**: Works with 100+ languages, Portuguese, Spanish, French, German, Greek, Arabic, Chinese, Japanese, and more. International stores get consistent search quality across every language, and an English query can still match content in other languages.
- **SKU & Attribute Matching**: Customers can search by SKU fragments, attribute values, or technical specs and still find the right product.
- **Smart Fallback System**: 4-tier fallback ensures users never hit a zero-result page, if AI search finds nothing, standard WordPress search takes over automatically.
- **No External Account Needed**: Our free service covers up to 10,000 products per site, out of the box.
- **Advanced: Use Your Own Provider Key**: Power users can bring their own provider key for unlimited indexing.
- **One-Click Indexing**: Index your entire existing catalog in one click, filtered by post type or category.
- **Quota Management**: Real-time monitoring of AI service usage and limits (v1.14.0+).
- **Works Beyond Products Too**: Same intelligent search for blog posts, pages, and any public custom post type.
- **ACF Compatible**: Index Advanced Custom Fields data for deeper product metadata search.
- **Tunable Similarity Threshold**: Fine-tune how strict or broad search results are, per store.
- **Intelligent Caching**: Fast results with automatic local caching.

### AI Search Works With Any WooCommerce Store

* **Fashion & apparel**: "something flowy for a summer wedding" finds dresses; attribute-aware queries like "cotton breathable large" match by size and material
* **Beauty & skincare**: "my skin looks tired" finds night creams and recovery oils; "gift for sensitive skin" finds hypoallergenic sets
* **Electronics**: "wireless headphones for running" finds sweat-resistant earbuds; exact SKUs like `WOO-HOOD-24` are always pinned first, no guessing
* **Home & garden**: "cozy living room" finds rugs, lamps, throw pillows; "durable outdoor" finds weather-resistant furniture
* **Food & beverage**: "healthy snacks for kids" finds low-sugar options across your catalogue
* **Books & media**: readers remember themes, plots and moods, rarely exact titles: "coming-of-age novel set in Japan" finds what keyword search never would
* **B2B & wholesale**: semantic queries like "cotton shirts bulk order" work the same way; your existing WooCommerce pricing rules and role-based visibility still apply
* **Knowledge bases & directories**: long-tail help queries stop hitting empty pages; "how to reduce hosting costs" finds "cutting your server bill in half"

### Works With The Plugins Your Store Already Uses

* **WooCommerce**: products, variations, virtual products, categories, tags, brand taxonomy, product attributes (size, color, material, etc.)
* **ACF (Free and Pro)**: text, textarea, WYSIWYG, repeaters, and group fields; opt-in via the Custom Fields tab
* **Meta Box, Pods, JetEngine**: text fields exposed through standard WordPress meta APIs are picked up automatically; more via the `ai_search_embedding_content` filter
* **WPML and Polylang**: content is indexed separately per language, so a Portuguese query finds Portuguese products, not the English original
* **Page builders**: Gutenberg native. Elementor, Divi, Beaver Builder and Bricks content is indexed wherever it lands in `post_content`
* **Any WordPress theme**: the plugin extends your existing search template; no theme changes needed

### How It Works

1. Each product in your WooCommerce catalog is converted into a "meaning fingerprint" that captures its title, description, SKU, categories, tags, and attributes.
2. When a user searches, the plugin first pins exact SKU/title matches, then lists every traditional keyword match (what your search finds today), ranked by relevance.
3. The query then gets its own meaning fingerprint, which is compared against every product's.
4. The closest meaning matches are appended below the traditional results, extra products the keyword search missed, never replacements for it.
5. If nothing at all is found, a multi-tier fallback kicks in so users never hit an empty results page.

Indexing happens automatically when you publish or update products, no manual work after setup.

### Learn More

Visit our website for documentation, demos, and examples:
**https://wp-search.ai/?utm_source=wordpress.org&utm_medium=readme**

Browse technical documentation, see live demos of the plugin in action, and learn best practices for AI-powered search.

== Installation ==

1. Install and activate the plugin through the 'Plugins' menu in WordPress.
2. The setup wizard launches automatically. If you have WooCommerce active, it will detect your store and pre-select the most useful product fields (short description, categories, attributes, SKU).
3. Run **Bulk Indexing** from **AI Search > Indexing** to index your existing product catalog (or posts/pages).
4. That's it, new and updated products get indexed automatically from this point on.


## Usage

- Your existing WooCommerce search form (and the default WordPress search) are automatically upgraded, no theme or template changes required.
- Manage settings, switch providers, and monitor quota via the **AI Search** menu in your WordPress admin.


== Frequently Asked Questions ==

### Where does my content go? Is this GDPR compliant?

AI Search sends your *public catalog content* — product titles, descriptions and the fields you choose to index — to the embedding service (ours by default, or OpenAI if you bring your own key) to compute search vectors. Those vectors are stored in your own WordPress database. Customer data, order data and visitor personal data are never sent anywhere. When a visitor searches, the query text is processed to compute its vector but is not stored by the service. The optional search log (Insights tab) lives in your own database and records no IP addresses, user IDs or session data, by design. The free service keeps only your site URL, its access token and usage counters. On paid plans with Fast Search, a copy of the same public catalog content is held in the hosted index to rank results; it contains nothing your product pages don't already show to everyone, and deleting a product removes it from the index automatically.

### Is it really free? What happens when I hit the limit?

The free plan is free forever — no account to create, no credit card, no trial clock. It includes 10,000 indexed items per site (each product, page or category term counts as one). If you reach the cap, your search never breaks: exact-match and keyword results are unaffected, repeated AI searches keep serving from cache, and the plugin simply pauses new AI lookups and new-content indexing until the quota resets or you upgrade. There is no card on file, so there is nothing to surprise-bill.

### Do I need an OpenAI key or an account to use this?

No. Install, click **Sync content**, done — the plugin connects to our free embedding service silently, with no signup form and no API key to paste. If you prefer to run on your own OpenAI account, the **Advanced** tab accepts your key and lets you pick the embedding model; everything else works the same.

### Will this slow down my website?

No. Indexing runs in the background when content is published — never during a page load or a search. At search time the heavy work is already pre-computed: the plugin compares stored vectors, and on paid plans the ranking runs on our cloud index and returns in under 30 ms regardless of catalogue size. Nothing is added to your frontend unless you place a search block.

### What happens if the AI service is down — or finds nothing?

Your search never breaks. Exact SKU/title matches and WordPress' own keyword results are produced locally and always shown; the AI layer only *adds* results below them. If the service is unreachable the plugin quietly skips the semantic step, and if the AI genuinely finds nothing extra, a 4-tier fallback still guarantees visitors get results.

### What happens if I deactivate or uninstall?

Deactivating returns your site to exactly the search it had before, instantly — nothing to rebuild, nothing left running. Uninstalling removes the plugin's settings and its local search log table. Indexed vectors are deliberately left in place so an accidental uninstall doesn't cost you the index (and the quota to rebuild it); if you want them gone, clear them from the **Tools** tab before uninstalling. The free service stores only your site URL and usage counters; if you used Fast Search on a paid plan and want the hosted index purged as well, contact support and we remove it.

### Will installing AI Search change the results my visitors already get?
No. Results your search already finds are kept and shown first: exact SKU/title matches, then every traditional keyword match (ranked by relevance instead of date). AI results are only *added below* them: extra content the keyword search missed. If a user searches for something that literally exists on your site, they will still find it, in the same or a better position.

### Will it work with my theme, Elementor, Divi or another page builder?

Yes. The results-page layer works at the query level, not the template level: whatever renders your search results today — your theme, Elementor, Divi, a shop page template — keeps rendering them, just with better results in the list. Any search form that submits to the standard WordPress search picks up the AI layer automatically, including the search widgets most builders and themes ship. The optional live-search blocks inherit your theme's colours and typography rather than imposing their own.

### Does it work with WPML, Polylang or a store that isn't in English?

Yes. The embedding models are multilingual, so the plugin works in any language with no configuration — and matching is *cross-lingual*: a query in one language can find a product described in another, something keyword search cannot do at all. With WPML or Polylang, each translation is its own post with its own vector, so results naturally stay in the language being searched.

### Does it work without WooCommerce — on a blog or a regular site?

Yes. WooCommerce is the primary use case but entirely optional: AI Search indexes posts, pages and any public custom post type, and you choose which types are searchable during setup. Documentation sites, blogs and directories get the same semantic layer stores do.

### Is there a live demo?
Yes - four. [wp-search.ai/demos](https://wp-search.ai/demos/?utm_source=wordpress.org&utm_medium=readme) runs the real plugin on a clothing store, a bookstore and an electronics store, each with its own catalogue. Type any query - your own words, an exact product name, or a SKU - and the page shows traditional search results and AI Search results side by side, each result labeled by tier. You can also drag the similarity threshold and watch the AI results change live.

There is also a [live search demo](https://wp-search.ai/demos/live-search/?utm_source=wordpress.org&utm_medium=readme) for the dropdown: type into any of the three boxes and watch keyword matches appear as you type, with the AI suggestions joining when you pause. Nothing on any of these pages is staged.

### How do I replace my theme's search bar with live search?
The plugin ships two blocks. Edit any page, template or header in the block editor, click the + button and search for "AI Search". Pick **AI Search Box** for a search field with a dropdown, or **AI Search Button** for a search icon that opens a full-screen overlay - the button works well in a site header: open your header template, remove the existing search form, drop the block in its place. There is nothing to configure to get started, though you can turn thumbnails, prices and the result count on or off in the block sidebar. [See both in action](https://wp-search.ai/demos/live-search/?utm_source=wordpress.org&utm_medium=readme).

### Do the search blocks use up my quota?
Barely. Every keystroke runs a keyword and SKU search, which costs nothing. Only when the user stops typing does the plugin make a single AI lookup. So a ten-character search costs one AI request, not ten - and repeated searches are served from a five-minute cache, costing nothing.

### Do I have to use the blocks?
No. They are entirely optional. If you place no block, your site is untouched, no extra scripts load, and the plugin works exactly as it did before - improving the results page users reach after pressing Enter.

### Will the search blocks match my theme?
Yes. They read your theme's own colour palette, typography and corner radius settings rather than shipping a fixed design, so they look native on light and dark themes alike. If you use a block theme, you can also adjust spacing and alignment from the block editor as usual.

### How does category and tag matching work?
On top of indexing each product, AI Search also indexes every category, tag, and WooCommerce attribute term. At search time, each product gets a small boost from its best-matching term. The practical effect: a user searching "trainers" surfaces products tagged "Sneakers" even when no product description contains the word "trainers". You can manage this on the **Term Embeddings** tab (opt out of specific taxonomies, bulk-index existing terms) and tune the boost strength via the slider on **Search Configuration**.

**Cost note**: each unique category or tag counts as one indexed item against your quota. A typical WooCommerce store has 50-500 unique terms, so the one-time cost is small. If you have an unusually large taxonomy (e.g., thousands of free-text tags), you can disable that specific taxonomy on the tab.

### Does this work with WooCommerce products?
Yes, WooCommerce is the primary use case. The plugin indexes product titles, short and long descriptions, SKUs, categories, tags, and product attributes. When you activate the plugin on a store with WooCommerce, the setup wizard automatically prioritizes products and pre-selects the most useful product fields.

### Can shoppers type things like "shoes under $60" or "cheapest headphones"?
Yes. The query is parsed before searching: price bounds ("under $60", "between 30 and 80 euros"), sorting wishes ("cheapest", "best rated", "newest") and flags ("on sale", "in stock") are understood in English, Portuguese, Spanish, French, German and Italian, applied as filters, and the remaining words do the semantic matching. It is deliberately conservative: a bare number is never read as a price — "size 42 shoes" and "iPhone 15 case" behave exactly as before — and a filter can never empty your results; when nothing fits the budget, shoppers see the closest matches instead of a blank page. Developers can adjust or veto the parsed intent via the `ai_search_query_intent` filter.

### Can shoppers search by SKU?
Yes, and an exact or prefix SKU match is always returned first, regardless of the AI score. Random-looking codes like `B08M5XDKFG` carry no meaning for an AI model, so before the semantic step the plugin checks the query against product SKUs (including variation SKUs, which resolve to their parent product) and against exact product titles. Matches are pinned to the top with a green "Exact Match" badge for editors. Partial SKUs work when the query is a single token of 4+ characters (`WOO-HOOD` finds `WOO-HOODIE`, `WOO-HOODIE-LOGO`, …). SKUs are part of the indexed content too, so mixed queries ("black shoes SKU-2024") still work.

### Does it work with WooCommerce product attributes?
Yes. Attributes like size, color, material, and any custom attributes you configure are indexed as part of the product's searchable content. Shoppers can search by attribute values ("large cotton") and the plugin will match products with those attributes.

### Does it index product variations?
The plugin indexes the parent product (including its attributes and description). Individual variation-level descriptions aren't separately indexed, but since attributes like size and color are included in the parent, searches for variation-specific terms still surface the right product.

### When are products indexed?
Automatically, when you publish a post, page, or custom post type — on every plan, with no sync schedule to wait for. You can also reindex individual items from the post editor, or bulk-reindex the whole catalog from the Indexing tab.

### Can I index custom fields (ACF, meta boxes)?
Yes! You can configure custom post meta fields to be included in the search index. This is perfect for ACF fields, custom taxonomies, and other metadata.

### What if the AI shows weird or irrelevant results?
Two dials fix almost every case. The **similarity threshold** (Search Configuration, 10%-100%, default 30%) controls how closely a result must match before it is shown — raise it and loose matches disappear, lower it for broader discovery. The **term boost** slider controls how much categories and tags influence ranking. And because AI results are only ever appended below your keyword results, a strange AI match can never displace a correct one. Editors see a tier badge on every result, so you can tell exactly which layer produced what.

### Can I see what my visitors are searching for?
Yes — the **Insights** tab shows top searches, recent searches labeled by tier, and a "searches that returned nothing" report: the clearest list of what your catalogue is missing. A weekly email digest and a wp-admin dashboard widget summarize the same numbers. Logging stores no IP addresses or user data, and can be turned off.

### What's the difference between the free and paid plans?
Free includes the full engine: semantic search, SKU/exact matching, the live-search blocks, Insights, and 10,000 indexed items. Paid plans (Standard and Pro) add **Fast Search** — ranking runs on our cloud index in under 30 ms regardless of catalogue size — plus an upgraded embedding model that is noticeably better on multilingual and descriptive queries, higher monthly quotas, and priority support from inside wp-admin. See [pricing](https://wp-search.ai/pricing/?utm_source=wordpress.org&utm_medium=readme).

### Can I run AI Search alongside Relevanssi, SearchWP or FiboSearch?
Yes — and that's the recommended way to evaluate it. There is no migration: install AI Search next to your current plugin and the results it already produces keep appearing exactly as before, with AI matches added below. Keyword-quality plugins (Relevanssi, SearchWP) rank keyword matches better; AI Search adds what they structurally can't — matches that share *zero* keywords with the query ("cozy winter sweater" finds "merino wool pullover"). If you're happy with FiboSearch's dropdown, keep it: the results page still picks up the semantic layer. And if you already run Elasticsearch or Algolia with a dedicated search team, AI Search is probably not for you. Test in parallel for a week; deactivate whichever loses.

### Can developers customize behavior via PHP hooks?
Yes. As of v1.25.0, AI Search exposes the following filters for developers:

* `ai_search_embedding_content`: Modify the text sent to the AI provider when generating embeddings. Useful for injecting taxonomy names, stripping boilerplate, or normalizing terminology.
* `ai_search_should_generate_embedding`: Return false to skip embedding generation for specific posts. Useful for excluding drafts in certain categories or low-content posts.
* `ai_search_query_before_embedding`: Rewrite the user's search query before it's embedded. Useful for synonym expansion, spell correction, or locale-specific normalization.
* `ai_search_similarity_threshold`: Override the similarity threshold per-query or per-post-type. Useful for stricter matching on products vs. looser on blog content.
* `ai_search_results`: Re-rank or filter the final search results. Useful for boosting in-stock products, hiding restricted content, or injecting pinned results.
* `ai_search_term_embedding_content`: *(v1.26.0)* Customize the text fed to the AI provider when embedding a taxonomy term. Useful for injecting parent-term names, synonym hints, or stripping boilerplate from term descriptions.
* `ai_search_exact_matches`: *(v1.27.0)* Add or remove post IDs pinned to the top of results as exact lexical matches (SKU / title) before AI ranking. Useful for EAN/GTIN, supplier references, or brand codes.

Plus the existing `ai_search_searchable_post_types` filter. Code examples are included in the inline PHPDoc above each filter in the plugin source.

== Screenshots ==

1. Your existing results stay on top, AI adds more below - each result labeled by how it was found
2. The AI finds what keyword search misses - users describe what they want in their own words
3. Live Search block - results appear in a dropdown with thumbnail, title and price as the user types
4. Search settings - tune how strict or broad the AI matching should be
5. WooCommerce panel - see how many products are indexed, how many have SKUs, and what still needs attention
6. Simple setup - one click, everything indexed. Auto-detects your content types, custom fields and product taxonomies

== External Service ==

This plugin connects with:

- OpenAI Embeddings API: https://platform.openai.com/docs/guides/embeddings
- Custom Node.js Embedding Service

Please read more here:
https://platform.openai.com/docs/guides/embeddings

== Changelog ==

= 1.51.0 =
- **New**: Plain-language filters in the search query. "running shoes under $50", "headphones between 150 and 200 euros", "cheapest wireless headphones", "winter coats on sale", "office chair in stock" - price bounds, sorting wishes and sale/stock flags are understood in six languages (English, Portuguese, Spanish, French, German, Italian), applied as filters, and stripped before the semantic matching so they stop polluting the AI ranking. Works on every plan, including Free.
- **Safety by design**: a bare number is never treated as a price ("size 42", "iPhone 15" and "Under Armour" are untouched), and a filter can narrow results but never empty them - when nothing survives the budget, the unfiltered results are shown instead of a dead end.
- **Developers**: new `ai_search_query_intent` filter to adjust or veto the parsed intent per query; kill switch via the `ai_search_query_intent_enabled` option.

= 1.50.1 =
- **Translations**: the Paid support page is now translated in all 11 bundled languages. The German, Italian, Brazilian Portuguese, Japanese and Dutch catalogs were also completed with the Fast Search and index-migration strings they were missing.
- **Rewritten FAQ**: the readme FAQ now leads with the questions store owners actually ask before installing - where your content goes (GDPR), what the free plan includes and what happens at the limit, what deactivating/uninstalling leaves behind, page builder and WPML/Polylang compatibility - instead of opening with plugin comparisons.

= 1.50.0 =
- **New**: "Paid support" page under AI Search. Standard and Pro sites can open a priority support ticket straight from wp-admin: pick a topic, describe the problem, and we reply by email (usually within one business day). The ticket can include an optional, non-personal diagnostics block (plugin, WordPress, PHP and WooCommerce versions, theme, locale) so the first reply can be an answer instead of a question. If sending fails, what you typed is kept.
- **New**: On the Free plan the Paid support page shows what is included, with links to upgrade or to ask in the community forum; the form stays disabled.

= 1.49.0 =
- **New**: Weekly insights email summary. Every Monday the admin email receives a one-page recap of the last seven days (searches, AI rescues, zero-results) with the top queries in each category. Can be turned off from the Insights tab, and a test-send button lets you preview the real thing before enabling.
- **New**: AI Search dashboard widget on wp-admin's home screen. Mini three-tile summary (searches / rescued / zero results) plus the top three searches and top three no-results from the last week. Visible to anyone with edit_posts (editors / shop managers); each user can hide it via Screen Options.
- **New**: No-results content gap report. Searches that returned nothing are now recorded alongside AI rescues, and a new "Searches that returned nothing" panel on the Insights tab surfaces the queries that repeat most - the clearest signal of what your catalogue is missing.
- **Improved**: Native in-plugin Upgrade page. The wp-admin → Upgrade entry no longer loads an iframe to the public pricing site. Two plan cards render inline (styled to match wp-search.ai), with "Start 14-day free trial" buttons that hand off straight to Stripe Checkout. Checkout now starts with the admin email prefilled and carries `origin=wp_admin`, site URL, site UUID and plugin version in its metadata, so abandoned-cart recovery emails from Stripe land in the right inbox and support can trace a checkout back to its install.
- **Cleanup**: Sidebar submenu renamed from "Support Forum" to "Ask for help! Support"; the "Contact the Author" submenu item was removed (support belongs in one place).

= 1.48.4 =
- **Fix**: sites whose initial registration with the AI Search Service was blocked by an outbound firewall, a security plugin or a transient network timeout are now recovered automatically. The plugin reattempts the registration in the background on the next three `admin_init` hits (spaced 15 minutes apart), so a merchant whose activation call was swallowed by Wordfence or a cold DNS no longer silently stays unconnected. After three failures a persistent notice on the plugin's own admin screens prompts a manual reconnect.
- **Fix**: installs that happened to share the same `get_site_url()` as another install (two developers running on `http://localhost:10008`, a staging/production URL collision, a misconfigured multisite) were silently collapsed onto the same service record — same API token, same quota counters, same Fast Search cloud index. Each install now generates a per-install UUID on activation and sends it as `X-Site-UUID` on every service call. The service treats `(origin, site_uuid)` as the composite identity, so colliding installs each get their own isolated record, token and cloud index. Legacy installs (any version before 1.48.4) keep working exactly as before.

= 1.48.3 =
- **Fix**: Fast Search now engages on the frontend search path for Standard and Pro merchants. A guard that resolved the plan via the quota manager class was skipping the semantic cloud path on every frontend request because the class was only loaded in wp-admin, silently falling back to the local cosine loop. Load the quota manager universally so the plan gate resolves correctly everywhere a search runs.
- **Fix**: nested fallback queries no longer re-enter the tier pipeline. When all three tiers returned nothing above the threshold, the enhanced fallback fired `get_posts({'s' => ...})` which triggered another full semantic pass that often emptied again, looping until the request timed out. Inner queries now carry an `ai_search_skip` flag that short-circuits the filter on re-entry.

= 1.48.2 =
- Copy tweaks on upgrade and trial callouts to reflect the current 14-day free trial on annual plans.

**Older releases:** every version going back to 1.0 is on the full changelog at [wp-search.ai/changelog/](https://wp-search.ai/changelog/).
