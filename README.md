# VonSEO for MyBB 1.8

VonSEO is a server-rendered SEO subsystem for MyBB, adapted from the URL ownership and crawler-safety concepts used in VonCMS SEO and informed by proven MyBB SEO plugin patterns.

Stable version: **1.2.0**. This release adds monitoring tools: **Ignore** for 404 paths you do not intend to fix, a **Failed** state that keeps IndexNow URLs which reached the retry limit (instead of deleting them) so they can be retried, a keyword redirect fallback for themes or plugins that print a thread or forum page early, and a Default Social Image row in the Overview health table. Schema 7 adds two columns; deactivate and reactivate VonSEO once after updating. It retains 1.1.8's sitemap additions (an optional member profile sitemap, an **Additional Sitemap Pages** list and archive announcement canonicals), 1.1.7's crawler fixes (a temporary 503 status while the board is closed, archive canonicals, the ACP warning for old `sitemap.xml`/`robots.txt` files, and Unicode slugs on PHP 7 without mbstring), 1.1.6's keyword URL improvements (optional ASCII slugs, slugs of up to 100 characters, split-word fixes and keyword links on every front-end page), 1.1.5's optional 404 log retention and IndexNow Queue "Last sent" column, 1.1.4's fixes (ACP confirmation pages no longer run the action when **No** is clicked, Site Details and SEO overrides keep exactly what was typed, and the HTML scanner follows the HTML5 tokenizer), and 1.1.3's IndexNow Queue tab, Site Details hardening, full titles and thread-ID sitemap pages, and the forum/thread SEO controls introduced in 1.1.0. Test upgrades on staging before production use. Keyword URLs remain opt-in and off by default. No search-ranking or indexing result is guaranteed.

VonSEO is licensed under **LGPL-3.0-only**. See `NOTICE.txt` and `LICENSE.txt`.

## Requirements

- MyBB 1.8.x
- PHP 7.1 or newer for plugin syntax. The 1.1.0 Ubuntu CI run covered plugin lint/self-contained tests on PHP 7.1–8.5. Version 1.2.0 is checked locally on PHP 7.1–8.6 with the self-contained regressions, on MySQL 8.4 (PHP 7.4–8.6) and MariaDB 10.11 (PHP 7.1–8.6) with the SQL and native MyBB lifecycle checks (including the schema 7 upgrade), and on an installed local board (PHP 8.6 web, restricted-account and guest smokes, plus live checks of 404 Ignore, IndexNow Failed URLs and the keyword redirect fallback). MySQL 8.4 was exercised with PHP 7.4–8.6 only. PHP 7.1 could not authenticate with MySQL 8's default `caching_sha2_password` ("authentication method unknown to the client"), and PHP 7.2–7.3 were not tested against MySQL 8. With PHP older than 7.4, use MariaDB or a MySQL account using `mysql_native_password` (MySQL 8.4 must have that plugin enabled). These checks are not full installed MyBB HTTP tests on every runtime. MyBB's own PHP minimum is broader than this plugin's.
- MySQL or MariaDB. VonSEO uses MySQL-family upserts plus advisory locking for bounded 404 logging and its durable IndexNow queue.
- No MyBB core edits
- Core metadata and native crawler endpoints are web-server independent. Optional Apache-style and Nginx rewrite examples are supplied in `extras/`; merge the matching example into your existing server configuration and test it on staging.

## Package structure

```text
admin/
└── modules/
    └── config/
        └── vonseo.php

inc/
├── plugins/
│   ├── vonseo.php
│   └── vonseo/
│       ├── AdminImport.php
│       ├── AdminList.php
│       ├── AdminRedirects.php
│       ├── AdminSEO.php
│       ├── Core.php
│       ├── Context.php
│       ├── Errors.php
│       ├── Html.php
│       ├── IndexNow.php
│       ├── Keyword.php
│       ├── Meta.php
│       ├── Overrides.php
│       ├── Redirects.php
│       ├── Robots.php
│       ├── Schema.php
│       ├── Sitemap.php
│       ├── Social.php
│       ├── State.php
│       ├── Url.php
│       └── Utils.php
├── tasks/
│   └── vonseo_indexnow.php
└── languages/
    └── english/
        ├── vonseo.lang.php
        └── admin/
            └── vonseo.lang.php

extras/
├── htaccess-vonseo.txt
├── htaccess-vonseo-host-root.txt
├── nginx-vonseo.conf
└── nginx-vonseo-subfolder.conf
```

## Install

1. Extract the package.
2. Upload only the package's `admin/` and `inc/` folders to the **root of your MyBB installation**. If your Admin CP directory has been renamed, upload `admin/modules/config/vonseo.php` into that directory's `modules/config/`, not a new `admin/` directory. Keep `extras/` outside the public forum; merge the optional rewrite snippet manually only if needed.
3. Confirm `inc/plugins/vonseo.php` exists.
4. Admin CP → Configuration → Plugins.
5. Install & Activate **VonSEO for MyBB**.
6. Admin CP → Configuration → **VonSEO** for the overview, **How to use** guide, redirects, the 404 monitor and the IndexNow queue.
7. Admin CP → Configuration → Settings → **VonSEO** for engine settings.

Uninstalling through MyBB removes VonSEO's settings, SEO override/redirect/404/IndexNow tables, queue task and task logs; deactivation keeps that data. Uninstall does not delete uploaded plugin files or server rewrite rules. Back up rules and overrides before uninstalling if you may need them again.

## Quick start

The default installation enables the SEO engine, sitemap, robots output, redirect engine, real 404 responses, privacy-aware 404 monitoring and IndexNow. Keyword URLs and member-profile indexing remain off by default.

1. Open Admin CP → Configuration → **VonSEO**. Confirm the database schema is current and review **Needs attention** messages. The separate host-root robots reminder is informational, not a detected error; verify the actual host-root URL as described below.
2. Complete **Site Details**. Board Name, Board URL, Homepage Name and Homepage URL update MyBB's original settings; SEO Description is the only VonSEO-specific identity field. If validation fails, all errors appear together and your draft stays in the form; nothing is saved until the whole form is valid.
3. Open one public thread while logged out. View the raw page source and confirm there is one canonical link, one description, social metadata and one VonSEO JSON-LD block.
4. Open `misc.php?action=vonseo_sitemap` and `misc.php?action=vonseo_robots`. The sitemap should contain only guest-visible content.
5. Keep keyword URLs off unless you want them. Basic metadata, schema, sitemap, redirects, 404 handling and IndexNow do not require keyword URLs.
6. Configure the host-root `/robots.txt` separately when MyBB is installed in a subfolder. Follow [Case B: MyBB in a subfolder](#case-b-mybb-in-a-subfolder). A rule inside `/forum/.htaccess` cannot serve `/robots.txt` at the domain root.

Recommended starting policy:

- keep **Own SEO Meta Tags** on unless a tested theme or plugin must own those tags;
- leave member-profile indexing off unless public profiles contain useful, non-sensitive content;
- leave external redirect targets off unless they are genuinely required;
- leave legacy SearchAction schema off;
- test AI crawler choices against your site's publishing policy;
- enable keyword URLs only after the direct-route test described below passes.

## SEO Controls and previews (1.1.0)

Open ACP > Configuration > VonSEO > **SEO Controls**. Administrators need both VonSEO module access and the separate **Can manage VonSEO forum/thread SEO overrides and previews?** permission. Redirect/404 access alone does not grant this permission.

1. Select Thread or Forum, enter its numeric ID, and click Inspect. Only ordinary guest-visible forums and approved public threads are supported. The optional Page value follows stock guest pagination, including permitted deletion notices and a forum's default date cutoff. Out-of-range pages return to page 1 with a warning. Custom pagination plugins still need a real guest-page check.
2. Optionally enter an SEO title, description or social image URL. Blank fields keep automatic values. The native subject/forum name, canonical URL and keyword slug are unchanged; paginated titles retain Page X.
3. Choose existing indexing policy or Noindex. A forum noindex policy includes its directly contained threads, not its subforums. A thread cannot bypass its forum policy or MyBB guest restrictions. Noindex is not access control: public content remains accessible to visitors.
4. Click Preview without saving to inspect a validated draft, then Save overrides if appropriate. Reset this entity restores automatic fields and its inherited policy, not a containing forum's policy.

The Inspector is a configuration snapshot, not a live crawl, Google result or indexing report. It shows whether the master engine is on. When the engine is off, metadata and robots values are explicitly labelled inactive candidates, including any noindex override; VonSEO does not enforce them until enabled. ACP does not run a guest first-post renderer: without a custom thread description, it shows the global fallback with a warning. Check the actual page logged out to verify its guest-rendered first-post description. Search/social cards are illustrative; engines may choose different text. Missing optional images are not code errors. Invalid configured images produce feedback; the server never fetches arbitrary image URLs. A preview image is loaded by your browser.

Noindex entities are omitted from their forum/thread sitemap entries and eligible IndexNow submissions. Previously public thread URLs can be queued for removal/recrawl using known public history. Acknowledged removal jobs leave that history intact so a concurrent restoration cannot lose its URL/cooldown; history alone never grants indexing eligibility. Uninstall removes the history table. Forum policy changes reconcile at most 25 threads per worker invocation, so IndexNow follow-up is asynchronous. Noindex does not immediately remove a search result and does not change announcement/calendar policy.

MyBB's Guest access restrictions take precedence over SEO settings. IndexNow pauses when the board requires login, Guest cannot view the board, or the board is closed without Guest permission to view it. In those states public links fall back to MyBB's native URLs and the sitemap lists no threads, because nothing is guest-visible; keyword URLs return when Guest access does. While **Board Closed** is on, visitors whose group cannot view a closed board (including crawlers) get `503 Service Unavailable` with `Retry-After: 3600` and no `noindex` (since 1.1.7), so search engines treat the closure as temporary maintenance; MyBB itself would answer with 200. Close the board only as long as needed. With force-login, guests get `403` and `noindex`. Current and historical removal queue entries are retained without spending retries until Guest access returns. Calendar/event sitemap entries additionally require the calendar feature, global Guest calendar access and the calendar-specific permission; a specific grant cannot bypass a global denial. These checks do not reverse URL disclosures that happened before the patch.

Upgrade from 1.0.8 or a 1.1.0 beta: back up your files/database, replace all package `admin/` and `inc/` files, then deactivate/reactivate without uninstalling to run the idempotent schema migrations (schema 7 since 1.2.0). Settings, redirects and existing queue data are retained. Deactivation also retains overrides. For rollback, retain the new table but restore the entire 1.0.8 file set: older code ignores overrides, so SEO noindex/metadata overrides stop applying until the new code returns. SEO noindex is not privacy protection; use MyBB permissions to restrict access. Uninstall permanently removes the override table.

### Updating an existing 1.1.x installation to 1.2.0

1. Back up the forum files/database and any customized plugin files.
2. Replace the package's `admin/` and `inc/` files in the MyBB installation directory. If ACP is renamed, use its actual directory. Do not upload `extras/` or replace an existing `.htaccess` with an example file.
3. Never uninstall to update. Keep the plugin installed with its existing settings, queue, overrides and server rules.
4. Deactivate and reactivate VonSEO once (never uninstall). This runs the schema 7 upgrade, which adds an `ignored` column to the 404 log and a `dead_at` column to the IndexNow queue (both with an index; existing rows keep their meaning), and adds the **Additional Sitemap Pages** setting (1.1.8) if you skipped 1.1.8, and, coming from 1.1.5 or older, the **ASCII Keyword Slugs** setting (1.1.6) and, coming from 1.1.4 or older, the **404 Log Retention (Days)** setting and the **VonSEO Background Tasks** task name (1.1.5). Existing settings, redirects, 404 entries, queue and overrides are kept. This also removes sitemap cache rows left by 1.1.2/1.1.3. Until you do, the Overview reports schema 6 of 7, the new settings stay off, 404 Ignore and the IndexNow Failed state are not offered, and URLs that reach the IndexNow retry limit are still deleted as in 1.1.x; everything else works. Activation always enables the `vonseo_indexnow` task, so if you had disabled it in Task Manager on purpose, disable it again afterwards.
5. Reload ACP and confirm version 1.2.0. The Overview health table should show **Database schema** 7 / 7. Check the Overview for a **Crawler files may override VonSEO** warning (see [Old crawler files](#old-crawler-files-that-can-override-vonseo)), then Site Details, SEO Controls, the 404 Monitor, the IndexNow Queue tab and representative public pages. With keyword URLs on, also open Who's Online and a member's "Find all threads" search and confirm their thread links use keyword URLs (keyword searches keep native links because MyBB adds a highlight parameter). Invalid form drafts exist only in that response; navigating away discards them without saving.
6. Coming from 1.1.2: open the sitemap index once. Thread sitemap pages are fixed thread-ID ranges since 1.1.3, so their page numbers may skip values; keep submitting the index URL, not individual `type=threads` page URLs.

1.2.0 adds the schema 7 columns and no setting, and changes no URL or slug. The 404 Monitor and the Overview's missing-path counts leave out paths you mark as ignored; the IndexNow queue depth leaves out Failed URLs, which are removed 30 days after they failed. A board whose theme or another plugin prints a thread or forum page before MyBB's `showthread_start`/`forumdisplay_end` hooks now gets the same keyword redirect as other boards (only with keyword URLs on).

1.1.8 added one setting and no schema migration, and changed no URL or slug. With **Index Member Profiles** on (off by default), the sitemap gains member profile pages and profiles of banned or not-yet-activated accounts become `noindex`; the Additional Sitemap Pages list is empty until you fill it. Archive announcement pages gain a canonical header.

When upgrading from 1.1.6 or older, 1.1.7 adds no settings or schema migration and retains saved settings and plugin data. Most keyword URLs are unchanged, with one compatibility exception: on PHP 7 servers without mbstring where locale-dependent lowercasing corrupted UTF-8, the fix restores non-ASCII letters in keyword slugs. With keyword URLs enabled, affected slugs and their canonical URLs change; old keyword links redirect (`301`) to the corrected ones. The 100-character/1,000-byte slug limits and the ASCII setting remain unchanged. No server rewrite-rule change is needed.

1.1.7 also changes the HTTP status while the board is closed (503 instead of 200), adds a canonical header to archive pages, and only reads crawler files for the ACP warning. Those status and diagnostic changes do not depend on keyword URLs being enabled.

When upgrading from 1.1.5 or older with keyword URLs on, 1.1.6 also changes the slug of titles whose slug was cut at 60 characters (now up to 100) and of titles affected by its slug fixes (Turkish "İ", separately typed accents, combining marks in Indic, Thai, Khmer, Arabic and Hebrew text, emoji selectors). Old keyword links redirect (`301`) to the new slug; with keyword URLs off, these URL changes do not apply. 1.1.6 does not change sitemap eligibility or IndexNow delivery, and no release since 1.1.5 removes saved data unless you turn on 404 retention (off, 0 days, by default).

Since 1.1.4, **No** on ACP confirmation pages returns without acting. SEO title/description overrides and the Site Details SEO Description are stored exactly as typed and filtered once when output; existing values render as before. Since 1.1.3, titles and social/schema names keep `[TAG]` prefixes and URLs, Site Details rejects new `<`, `>`, `"` and backtick characters in the Board/Homepage name and URL fields, changing the Board or Homepage URL needs MyBB's Settings permission, and the custom 404 message is plain text. Do not edit working rewrite rules just because the version changed.

To roll back from 1.2.0 to a 1.1.x release, restore its complete `admin/` and `inc/` file set; do not uninstall. 1.1.x code runs on the schema 7 tables, but its Overview keeps showing a harmless "schema 7 of 6" upgrade notice that re-activating does not clear. Ignore flags on 404 paths are not used (ignored paths are listed again), and Failed IndexNow URLs are queued again: they are sent on the next IndexNow run and, if that attempt fails, removed as before. To roll back to 1.1.6, 1.1.5, 1.1.4, 1.1.3, 1.1.2 or 1.1.0, restore its complete `admin/` and `inc/` file set; saved data remains compatible. Restoring 1.1.6 also restores its locale-dependent slug fallback on affected PHP 7 servers without mbstring, so test those URLs and redirects before rolling back. Older code ignores settings it does not know: 1.1.4 and older run no 404 cleanup, and 1.1.5 and older ignore ASCII Keyword Slugs and use 60-character slugs again (keyword links redirect to those slugs). Set new settings to 0/off first so the rows left in the VonSEO group do not suggest otherwise.

### Old crawler files that can override VonSEO

A real `sitemap.xml` in the MyBB folder, or a real `robots.txt` where crawlers look for it (the MyBB folder for a board at the host root, the web document root for a board in a subfolder), can be served instead of VonSEO's output. Whether it is depends on your server rules: VonSEO's own aliases in `extras/` rewrite `/sitemap.xml` and `/robots.txt` even when such a file exists, but without them, or with rules that only rewrite missing files, the web server sends the file. This often happens after switching from another SEO plugin or a sitemap generator. Since 1.1.7 the ACP Overview warns when it finds such a file and asks you to open the URL to check which one is served; it only reads files and changes nothing. A host-root `sitemap.xml` of a board in a subfolder belongs to the parent site and is not reported.

- **Old `sitemap.xml`:** back it up outside the public folder, then rename or remove it and open the board's `/sitemap.xml`. It should show VonSEO's sitemap index. If it returns 404, add the sitemap alias from `extras/`, or submit `misc.php?action=vonseo_sitemap` to search engines directly. Then resubmit the sitemap in Google Search Console and Bing Webmaster Tools.
- **Existing `robots.txt`:** it may stay if it suits your site. Check that no `User-agent: *` rule blocks VonSEO's endpoints (crawlers with their own `User-agent` group follow that group instead). `Disallow: /misc.php` blocks both the sitemap (`misc.php?action=vonseo_sitemap`) and the IndexNow key; remove it, or add `Allow: /misc.php?action=vonseo_` (with your board path) to the same `User-agent: *` group. Also add a `Sitemap:` line pointing to your sitemap. For a board at the host root you can instead back it up, rename it and copy the rules you still need into VonSEO's **Robots Rules** setting, so VonSEO serves `/robots.txt`. A parent site's `robots.txt` stays its owner's file: merge the forum's lines into it (Case B below).
- URLs from an old sitemap that now return 404 (for example another plugin's `Thread-title` URLs) lose their search traffic. Map them to the current pages with Redirect Manager CSV redirects.

## Apache setup: using the `extras` files

The `.txt` files in `extras/` are instructions and optional rewrite snippets, not complete replacements for your existing `.htaccess`. Uploading the `extras/` directory, or renaming `htaccess-vonseo.txt` to `.htaccess`, does not perform a safe installation. Open the matching example and merge only the blocks you need. VonSEO never writes server configuration automatically.

Choose the location first:

| MyBB address | MyBB `.htaccess` location | Host-root robots setup |
| --- | --- | --- |
| `https://example.com/` | Web-document root, beside MyBB's `index.php` | The robots alias in this same file serves `/robots.txt`. |
| `https://example.com/forum/` | `forum/.htaccess`, beside MyBB's `index.php` | A separate site-owner step is needed at `/robots.txt`. |
| `https://forum.example.com/` | The subdomain's own document root | Treat this as a root installation for `forum.example.com`, not as `/forum/` on the parent domain. |

`public_html` is a common hosting document-root name used in the examples below. Your host may use a different directory; use the directory mapped to the actual domain. These examples assume a normal document-root deployment, not an Apache `Alias` mapping.

### Before editing

1. Confirm Apache handles the requests and has `mod_rewrite` enabled. Nginx does not read `.htaccess`; use [the Nginx examples](#using-the-nginx-examples) instead. For LiteSpeed, ask your host to confirm Apache-style rewrite loading is supported and enabled.
2. The host must permit rewrite directives in `.htaccess`, for example through `AllowOverride FileInfo` or an equivalent allowlist in its server configuration. Do not put `AllowOverride` inside `.htaccess`. See the [Apache documentation](https://httpd.apache.org/docs/2.4/howto/htaccess.html).
3. Locate MyBB's active `.htaccess`, beside `index.php`, `showthread.php` and `forumdisplay.php`. Enable hidden-file display in your file manager/FTP client if necessary. If no `.htaccess` exists but MyBB's `htaccess.txt` is present, copy or rename that MyBB file to `.htaccess` first. Do not replace an existing `.htaccess`.
4. Download backups of every `.htaccess` and any existing host-root `robots.txt` you will edit. Keep backups outside the public web directory.
5. Preserve MyBB's native `.html` rewrites, PHP/security directives and other applications' rules. Reuse the existing `RewriteEngine On` section. Put VonSEO aliases and keyword rules before any generic catch-all rule; the optional VonSEO fallback goes last.

### Case A: MyBB at the domain root

For `https://example.com/`, both the forum and host document root are the same directory:

```text
public_html/
├── .htaccess
├── index.php
├── showthread.php
└── inc/
```

1. Open `extras/htaccess-vonseo.txt` locally.
2. Copy **Block A: Clean crawler endpoints** into `public_html/.htaccess`, inside its rewrite section and before a catch-all rule. If `/robots.txt` already has a file/application owner, omit Block A's robots rule and preserve that owner as described in Case B.
3. Copy **Block B** only if you want keyword thread/forum URLs. **Block C** is a separate optional custom-path router; basic metadata, sitemap and robots output do not need it.
4. Save and test `https://example.com/sitemap.xml` and `https://example.com/robots.txt` as a guest.

Do not use `htaccess-vonseo-host-root.txt` for this case: its `/forum/` mapping is only for a subfolder board. If an existing file or application already owns `/robots.txt`, use the existing-robots procedure in Case B instead of adding a competing robots rewrite.

### Case B: MyBB in a subfolder

For `https://example.com/forum/`, there are two different configuration locations:

```text
public_html/
├── .htaccess          # Optional host-root robots mapping only
└── forum/
    ├── .htaccess      # MyBB and VonSEO forum routes
    ├── index.php
    ├── showthread.php
    └── inc/
```

**Step 1: configure the forum directory.** Merge the required blocks from `extras/htaccess-vonseo.txt` into `public_html/forum/.htaccess`, exactly as in Case A. Do not add `forum/` to the rule patterns or destinations in this file: they are relative to the directory containing `.htaccess`.

This creates `https://example.com/forum/sitemap.xml` and `https://example.com/forum/robots.txt`. It does **not** create `https://example.com/robots.txt`, which is the location requested by crawlers. See [Google's robots.txt location requirements](https://developers.google.com/crawling/docs/robots-txt/robots-txt-spec).

**Step 2: configure the host root.** Choose one of these approaches with the site owner:

- **No existing robots owner:** use `extras/htaccess-vonseo-host-root.txt`. Its rule belongs in `public_html/.htaccess`, not `public_html/forum/.htaccess`. Replace `forum/` in the destination with your actual board directory, for example `community/` or `community/board/`. If a rewrite section already exists, insert just the rule after its `RewriteEngine On` and before the parent site's catch-all. If no root `.htaccess` exists, the minimal block below can be used to create one:

```apache
# Web-document-root .htaccess, not forum/.htaccess
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^robots\.txt$ forum/misc.php?action=vonseo_robots [L]
</IfModule>
```

- **An existing robots file or another CMS owns `/robots.txt`:** keep that owner. Review the text from `/forum/misc.php?action=vonseo_robots`, merge the forum's directives into the appropriate existing user-agent groups, and add the forum sitemap line. Preserve the parent site's rules; do not overwrite its file or add a competing rewrite. If you maintain a static merged file, review it again whenever VonSEO's robots settings change.
- **No access to the host root:** ask the host/site owner to apply the mapping or merge the crawler directives. The native sitemap URL still works, but putting robots text only inside `/forum/` does not solve host-root discovery.

With the first approach, `/robots.txt` serves the current dynamic VonSEO rules internally; visitors do not need to follow a redirect to `/forum/robots.txt`. The mapping only matches `/robots.txt` and does not route other parent-site URLs to MyBB.

### Block A: Clean crawler endpoints

These rules provide aliases for `misc.php?action=vonseo_sitemap` and `misc.php?action=vonseo_robots`. The native endpoints work without these aliases. Use the entire sitemap block, including its conditions, so supported child selectors such as `sitemap.xml?type=threads&page=1` keep working and unrelated query parameters cannot replace the internal action.

Both sitemap and robots modules must be enabled. A robots alias in the forum directory alone is not sufficient for a subfolder installation; complete Case B's host-root step.

### Block B: Keyword thread and forum URLs

Copy all six keyword rules as one block. Place them before the optional VonSEO fallback router. MyBB's existing thread/forum `.html` rules may remain in place.

Test in this order:

1. Leave **VonSEO keyword URLs** off.
2. Visit a known public `t-ID-topic`, `t-ID-topic--post-PID`, `t-ID-topic--lastpost`, paginated thread and `f-ID-forum` directly.
3. Each valid route should return a temporary redirect to the matching native MyBB URL. A 404 means the rewrite block is not active or is in the wrong file/location.
4. After every direct route works, enable **VonSEO keyword URLs** and repeat the tests. The keyword path should then remain canonical.

The ACP may report how many of the six patterns it finds in the root `.htaccess`, but file detection alone does not prove Apache serves them. Direct HTTP visits are the real test.

To roll back, turn the keyword setting off but keep the six rules while old keyword links may still exist. VonSEO will temporarily redirect those paths back to native MyBB URLs. Before deactivating or uninstalling VonSEO, replace any still-shared keyword paths with tested server redirects.

### Block C: Optional redirect and 404 fallback router

The final generic rule sends unknown pretty paths to `misc.php?action=vonseo_route`, allowing Redirect Manager and the custom 404 handler to process paths that do not map to a real PHP file.

- Place this block last, after MyBB's normal forum/thread rewrites and the six VonSEO keyword rules.
- Keep the supplied existing-file and existing-directory conditions so real assets and directories are not intercepted.
- This block is optional. Database redirects for requests that already reach MyBB can still work without it, but arbitrary extensionless paths need a server route to enter MyBB.

After merging, the structure should be conceptually similar to this:

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    # Block A: VonSEO clean crawler aliases, if wanted
    # Block B: six VonSEO keyword rules, if wanted
    # Existing MyBB native rewrite rules remain here
    # Block C: VonSEO generic fallback router, always last if used
</IfModule>
```

Do not add `/forum/` to the beginning of the rule patterns when `.htaccess` is already inside the `/forum` directory. Apache evaluates those patterns relative to that directory.

### Verify and roll back Apache changes

Open the following URLs without logging in; use a browser's Network panel or your host's HTTP checker to confirm the status:

| Check | Root board | Board in `/forum/` | Expected result |
| --- | --- | --- | --- |
| Sitemap | `/sitemap.xml` | `/forum/sitemap.xml` | HTTP 200, valid XML sitemap index |
| Thread sitemap | First `type=threads` URL listed in the sitemap index | Same, under `/forum/` | HTTP 200, valid XML URL set. Thread pages are fixed thread-ID ranges, so the index may skip numbers such as `page=1` when that range has no public thread; an unlisted page returns 404 |
| Forum robots alias | `/robots.txt` | `/forum/robots.txt` | HTTP 200, plain text, not an HTML error/login page |
| Crawler-standard robots | `/robots.txt` | `/robots.txt` | HTTP 200, appropriate rules for the whole host and the forum sitemap line |

Raw XML and plain text are intentional; these are not normal forum pages. Also open the homepage, a known public thread/forum, calendar, Admin CP and an existing image or JavaScript asset. They must retain their previous behavior. Keep keyword URLs off until the direct-route checks in Block B pass.

The ACP subfolder reminder is informational guidance outside **Needs attention**, not an HTTP probe of `/robots.txt`. Root and subfolder diagnostics both say **Manual check** because neither response has been verified by VonSEO. The reminder may remain visible after successful host-root setup. Verify the actual URL and content; do not keep replacing a working configuration to make it disappear.

If you get HTTP 500, restore the affected `.htaccess` backup and check the Apache error log or ask your host. If a clean alias returns 404 but the native `misc.php?action=...` endpoint works, check the file location, rewrite placement, `mod_rewrite` and the host's override permissions.

To undo crawler aliases, remove only the blocks you added, or restore a backup that retains all still-needed keyword/MyBB routes. If you created a host-root `.htaccess` containing only the robots block, it can be removed; if the file already had other rules, preserve those and remove only the new block. Restore a backed-up static robots file if you chose that approach. Test the parent site and forum again. For keyword rollback, turn the setting off but keep all six keyword rules while shared URLs still exist; do not uninstall VonSEO as a shortcut.

## Using the Nginx examples

Nginx does not read `.htaccess`. These files are snippets for an existing `server {}` block, not complete server configurations:

- `extras/nginx-vonseo.conf`: MyBB installed at the domain root, for example `https://example.com/`.
- `extras/nginx-vonseo-subfolder.conf`: MyBB installed at `/forum/`, for example `https://example.com/forum/`. Replace **every** `/forum/` in the snippet if your directory has a different name.

1. Back up the current Nginx site configuration. Use only the one example matching your installation.
2. Keep the site's existing PHP/FastCGI handler, TLS configuration, access restrictions and native MyBB friendly-URL rules. The examples assume the Nginx `root` points to the web-document root; they are not designed for an `alias` deployment.
3. Copy the clean sitemap/robots locations and all six keyword rewrites into the board's `server {}` block. The keyword rules must run before any existing catch-all rewrite. Their final `?` is intentional: it discards incoming query parameters that could conflict with the route's IDs or action.
4. If you want arbitrary missing paths to reach Redirect Manager and the 404 handler, merge the supplied `try_files` fallback into the existing `location /` or `location /forum/`. Do not define the same location twice. Preserve any application's existing front-controller routing, and keep native MyBB routes ahead of the fallback.
5. Run `nginx -t`. Only after it succeeds, reload Nginx using your host's service controls or `nginx -s reload`. Managed hosting may require the host to apply these changes. Nginx reads server configuration, not `.htaccess`; see the [official configuration/reload guide](https://nginx.org/en/docs/beginners_guide.html).
6. Test native PHP pages and assets, the clean sitemap/robots aliases, thread/post/action/page/forum routes and an unknown path as a guest. Follow the same keyword-off, keyword-on and rollback checks used for Apache above.

The `/forum/` example sends only paths inside that directory to MyBB. It does not take ownership of host-root `/robots.txt`. A separate commented example is provided for the site owner; if another application owns that file, merge the forum's crawler directives into the parent site's file instead.

The ACP chooses guidance from the reported server software. A reverse proxy can obscure the real rewrite server, so that label is guidance, not proof that a route is configured. Direct visits on your deployment remain required.

## Upgrade

1. Back up the MyBB database, server rewrite configuration and a VonSEO redirect CSV export.
2. Upload the new package's `admin/` and `inc/` folders over the existing VonSEO files. Do not uninstall the old version first, because uninstall removes VonSEO data.
3. In Admin CP → Configuration → Plugins, deactivate and reactivate VonSEO. Deactivation preserves data; activation runs the idempotent settings, schema and task repair.
4. Open Configuration → VonSEO and confirm the schema is current, the IndexNow task state is healthy, and saved redirects still appear.
5. Recheck one public thread, sitemap, robots output and any enabled keyword routes as a guest.

If an upgrade is interrupted, keep the files and data in place and reactivate VonSEO again. The migration runner is designed to repair missing fields, indexes, settings and the background task without resetting redirect rules.


## SEO engine

VonSEO currently provides:

- dynamic server-rendered titles/descriptions;
- canonical URLs;
- robots directives;
- Open Graph and Twitter metadata;
- JSON-LD;
- public-only sitemap indexes;
- dynamic robots output;
- guest-permission indexing baseline;
- subfolder-safe canonical URL normalization.

Active public MyBB announcements now use the same canonical, board identity and guest-permission engines as forums and threads. VonSEO captures the text MyBB rendered for a guest, then emits a page description, article social tags, breadcrumb-aware `Article` JSON-LD and a paginated announcement sitemap. Global announcements are eligible while active; forum announcements are excluded when the assigned forum is inactive, password-protected or unavailable to Guest. Future and expired announcements are also excluded. This feature does not create announcement keyword URLs or change MyBB's announcement routes.

Guest-visible MyBB monthly calendars and public events now use MyBB's own calendar/event URL helpers. Monthly calendar pages receive canonical metadata and `CollectionPage` JSON-LD. Public event pages receive a guest-rendered description, `Event` JSON-LD with real start/end data when available, and a calendar breadcrumb. Private, unapproved and guest-denied events are excluded from metadata and the event sitemap. Day, week and calendar utility views remain noindex to avoid duplicate archive surfaces. VonSEO does not fabricate event locations, offers or rich-result eligibility.

Keyword URLs for public forums and threads are available as an opt-in setting. They use stable IDs and flat paths, for example `t-42-sample-topic`, `t-42-sample-topic--post-105#pid105`, `t-42-sample-topic--lastpost` and `f-4-general--p2`; flat paths avoid breaking MyBB's relative links on direct visits. Add the matching Apache-style or Nginx rules from `extras/` and verify direct visits **before** enabling the setting. Canonical, schema, sitemap, IndexNow, ordinary forum/thread navigation, page links, exact `tid + pid` post targets and MyBB's stock `lastpost`, `newpost`, `nextnewest` and `nextoldest` actions use the keyword family on every front-end page MyBB renders, including Index, Forum, Thread, Portal, Who's Online, search results, member profiles, statistics and posting pages (since 1.1.6; earlier versions covered Index, Forum, Thread and Portal only). Results of keyword searches keep native links because MyBB adds a `highlight` parameter. Portal latest-thread, announcement-thread, last-post and forum links are included; the Portal page itself keeps `portal.php` as its canonical. Threads and posts linked from a page are loaded with one batch query each (up to 500 IDs per page). Post-only URLs without a thread ID, display modes, sort/filter links, archive/print variants and protected content keep their native behavior. RSS/Atom/JSON feeds keep native thread links because feed readers use them as item IDs; email notifications, the archive and content inserted by AJAX (for example a quick reply before reloading) also keep native links, which redirect to the keyword URL. Since 1.1.7 each archive thread, forum and index page sends an HTTP `Link: rel="canonical"` header to the full page with the same page number (the keyword URL when keyword URLs are on), or `noindex` when that page is not guest-visible; since 1.1.8 archive announcement pages do the same. Extra query parameters on keyword routes are discarded by the supplied server rules so they cannot override the path's IDs or action. Native and outdated thread/forum URLs are redirected from MyBB's `showthread_start` and `forumdisplay_end` hooks; since 1.2.0, if a theme or another plugin prints the page before those hooks run, VonSEO makes the same redirect decision just before the page is sent, for successful pages only.

The slug keeps up to 100 characters of the title (counted as visible letters, so an accent is never cut from its letter; the encoded slug stays within 1,000 bytes). Letters of every script are kept by default (in lower case), for example `t-42-kâğıt-çiçek` or `t-42-привет-мир`; browsers show them as text and percent-encode them when a link is copied. Enable **ASCII Keyword Slugs** to write accented Latin letters as plain ASCII instead (`t-42-kagit-cicek`, `straße` → `strasse`, `Tiếng Việt` → `tieng-viet`); Arabic, Cyrillic, Greek, CJK, Thai and other scripts stay unchanged. Changing this setting or a title changes the slug, and the old keyword link redirects (`301`) to the new one.

Metadata replacement edits complete tags inside an explicit document head without reserializing the page. Quoted/unquoted attributes and whitespace around `=` are supported. JavaScript, styles, comments, template contents and body markup are preserved; documents with missing or incomplete head boundaries are left unchanged. Keep the normal MyBB head structure in custom themes.

Default Social Image, Organization Logo and profile avatars accept valid HTTP(S) URLs or board-relative paths such as `images/social.png`. Protocol-relative CDN URLs are also supported. URLs containing credentials, control characters, backslashes or unsupported schemes are omitted from output; invalid avatars fall back to the configured social image. The Overview health table shows whether a Default Social Image is set (1.2.0); without one, pages that have no image of their own are shared as text-only previews, which is valid. VonSEO does not fetch these URLs or confirm that an image is reachable, so check valid image links yourself. Blank image settings remain optional.

The Open Graph `article:author` value is a profile URL, not a username. It is emitted only when member-profile indexing is enabled, the author has a positive user ID, is not banned or awaiting activation (since 1.1.8), and MyBB's guest group can view both the board and member profiles. Otherwise it is omitted; visible author names remain in applicable structured data. Thread schema author URLs follow the same permission gate. Missing guest permission data fails closed, without additional database lookups.

### Keyword URL migration and rollback

1. Back up the database, server rewrite configuration, and any redirect CSV. On a staging copy, retain MyBB's own `.html` rules and add the six VonSEO keyword rules **before** the generic fallback rule. Directly visit a known public `t-ID-slug`, `t-ID-slug--post-PID`, `t-ID-slug--lastpost` and `f-ID-slug` while the setting is still off; each should temporarily redirect (`302`) to the matching MyBB URL. If any returns 404, fix rewrite placement before enabling the setting.
2. Enable **VonSEO keyword URLs** in Admin CP → Configuration → Settings → VonSEO. Ordinary public MyBB URL aliases temporarily redirect (`302`, `Cache-Control: no-store`) to the keyword canonical. Previously shared `t-ID-old-slug` / `f-ID-old-slug` URLs permanently redirect (`301`) to the current slug, retaining a valid page number. No VonSEO URL database migration is needed because the numeric ID remains stable across title changes. Missing, unapproved, moved and guest-inaccessible entities are not redirected into public URLs.
3. Check forum index, forum list, thread, pagination, sitemap and canonical output as a guest; also check exact post targets, all four stock thread actions, display/filter modes and post-anchor links. Do not run another plugin's URL or canonical module alongside VonSEO. Existing third-party SEO URL schemes **are not automatically imported**: export or map those old paths, inspect collisions and loops, then import exact redirects with VonSEO's Redirect Manager CSV on staging before switching URL ownership.
4. To roll back, switch the keyword setting off while leaving the matching server rules and VonSEO active. Keyword visits then return a non-cacheable `302` to MyBB's current URL; stock MyBB links/canonicals are restored. If you deactivate/uninstall VonSEO, the rules alone can still serve keyword paths but cannot issue these rollback redirects, so replace them with tested server redirects before removing the plugin. Do not remove the rules while old keyword links may exist.

## Redirect and error engine

The current release includes a database-backed redirect manager with exact source matching:

- `301 Moved Permanently`;
- `302 Found`;
- `307 Temporary Redirect`;
- `308 Permanent Redirect`;
- `410 Gone`.

Safety behavior:

- 301/302 rules do not run on POST requests;
- 307/308 preserve the request method;
- self-redirects and redirect loops are rejected;
- external targets are disabled by default;
- `javascript:`, `data:`, protocol-relative and CR/LF destinations are rejected;
- error and permission pages emit `noindex` and do not inherit private thread/forum schema;
- 404 monitoring stores only an aggregated URL identity, hit count and timestamps; no visitor IP address. Only route-specific public query identifiers are retained; unknown, tracking and secret-bearing fields are discarded. Low-value rows are pruned in bounded batches after the 10,000-row cap is crossed.

### Using Redirect Manager

1. Open Admin CP → Configuration → VonSEO → **Redirects**.
2. Enter an exact board-relative source such as `/old-thread` or `/old?ref=1`. Query-bearing sources match exactly.
3. Enter an internal destination path or an allowed HTTP/HTTPS URL. Leave the destination empty only for `410 Gone`.
4. Choose the response:
   - `301` for a permanent move of normal GET/HEAD pages;
   - `302` for a temporary move;
   - `307` for a temporary method-preserving redirect;
   - `308` for a permanent method-preserving redirect;
   - `410` when the resource was intentionally removed and has no replacement.
5. Save the rule and test the source in a logged-out browser. Use the hit counter to confirm real requests are matching it.

External destinations are rejected unless **Allow External Redirect Targets** is enabled. VonSEO rejects self-redirects, known loops, protocol-relative targets, unsafe schemes and raw control characters. Normalized source paths are limited to 768 UTF-8 characters and resolved destination URLs to 1536 characters, including the origin; invalid UTF-8 and overlong values are rejected, never truncated. On a MyBB utf8/utf8mb3 connection, percent-encode four-byte characters such as emoji: raw forms are rejected because MyBB's escaping would change their identity.

The list shows 50 rules per page. **Search URL** searches both the source and destination as literal text, so characters such as `%` and `_` are not wildcard commands. Combine it with **Response** and **State**, then press **Apply**. Choose **Sort by** and **Order**, or click a sortable table heading on a wide screen. **Reset** removes filters. Page links preserve your search and sorting; the summary totals above remain board-wide rather than filtered totals.

CSV import/export uses this header:

```csv
source_path,target_url,status_code,enabled
/old-thread,/new-thread,301,1
/retired-page,,410,1
```

Imports are limited to 2 MiB and 5,000 data rows. Export before a bulk change. Use overwrite only when an existing exact source should be replaced.

To import:

1. Open **Redirects → Import CSV**, then upload a UTF-8 CSV file or paste its contents. If a file is selected, the pasted text is ignored.
2. Leave **Overwrite Existing** at **No** to keep existing source paths unchanged, or choose **Yes** deliberately to update matching rules.
3. Submit once. VonSEO redirects back to the import screen and shows **Last import result**, with created, updated and skipped counts. Refreshing the resulting page does not run the import again.
4. Review the warning table. Missing columns, invalid sources and rejected rules include a CSV row number and reason; whole-file errors appear as **File / format**. Numbers count parsed CSV records, including the header and blank records, rather than physical text lines. A quoted multiline record counts once.
5. Correct and re-import only rejected records. Row validation is not an all-or-nothing transaction: other valid rules may already have been saved. Existing sources skipped because overwrite is **No** do not produce a warning.

The result displays the first 50 warnings and the total warning count. Long reasons are shortened. It is scoped to the administrator session that submitted the import, shown once, and expires after 15 minutes; it is not permanent import history. Save the information you need before leaving or refreshing the result screen. The report does not retain the full uploaded CSV.

### Using Redirect Inspector

1. Open **Redirects → Inspect redirects**, or press **Inspect** beside a saved rule.
2. Enter a board-relative source such as `/old-thread?ref=1`, or its full URL inside MyBB's configured **Board URL**. On a `/forum/` installation, `/old-thread` means `https://example.com/forum/old-thread`, not the domain-root path. Ordinary query strings match exactly; fragments do not participate in matching. A query consisting only of `0` (for example `/old-thread?0`) is a legacy normalization exception and is flagged for a live check.
3. Choose **GET** for a normal page visit, **HEAD** for a header request, or another listed request method to check the redirect policy. VonSEO skips 301/302 rules for methods other than GET and HEAD; 307/308 preserve the method.
4. Press **Inspect saved rules**. Review the ordered source, response/state and destination rows. **Review rule** opens the saved rule's edit form; inspection itself does not save changes.

The inspector reads at most 12 exact rule lookups. It reports missing rules, disabled rules, 410 responses, method restrictions, unsafe destinations and loops. A chain longer than the lookup budget is reported as **Inspection limit reached**, not assumed to be a loop. If only permanent redirects lead to an apparent chain end, it can suggest reviewing a shorter mapping; this is advice, not automatic flattening.

This is a saved-configuration diagnostic, not an HTTP crawler. It never visits a URL, increments a hit counter or writes to the redirect table. External destinations and same-origin destinations outside the configured forum path stop the trace. Dot segments or encoded path separators also stop inspection because live routing can normalize them differently. Source URLs with these ambiguous paths are rejected. With either SEO or redirects disabled, a warning identifies the result as a configuration preview.

Repeated board prefixes (for example `https://example.com/forum/forum/old-thread`) and queries consisting only of `0` produce **URL normalization needs a live check**. The existing frontend can strip a board prefix more than once or treat `?0` as an empty query, so the inspector does not claim an exact next match or suggest shortening such a chain. The displayed uncertain URL is retained; no frontend routing rule is changed by this diagnostic.

**No matching saved rule** does not mean HTTP 200, public visibility or no redirects elsewhere. Server rewrites, keyword URL migration, other plugins, guest permissions and the live destination response still need staging checks. Confirm those before manually shortening a chain.

### Using the 404 Monitor

The 404 Monitor records final public `404 Not Found` responses as normalized URL identities with aggregate hit counts. It does not store visitor IP addresses. Unknown, tracking and common secret-bearing query fields are discarded.

- Repeated hits increase the same row rather than creating visitor records.
- Use **Create Redirect** when a missing URL has a clear replacement.
- Clear one entry after resolving it, or clear all entries after a controlled test.
- **Ignore** (1.2.0) a path you have reviewed and do not want to fix, for example bot probes such as `/wp-login.php`. Ignored paths are hidden from the default **Open paths** view and the Overview counts, but their hits are still recorded, retention and the 10,000-row cap still apply, and **Clear** still removes them. Use **Show: Ignored paths** to review them and **Unignore** to return a path to the open list. Ignore needs the schema 7 upgrade (deactivate/reactivate once).
- Visiting the custom test endpoint `misc.php?action=vonseo_404` deliberately produces a 404 and can therefore appear in the monitor. That is expected; clear the test entry afterward.
- Disable **404 Monitor** if logging is unwanted while keeping **404 Status Guard** enabled for correct HTTP responses.
- Set **404 Log Retention (Days)** to remove entries not seen for that many days (1.1.5). The value is whole days from 0 to 3650. MyBB versions that support numeric setting limits clamp larger values when saving, and VonSEO treats any larger stored value as 3650. Cleanup runs in the VonSEO background task, checked at most hourly and at most 1,000 rows per run (the next run continues while older entries remain), never on visitor requests. It runs even when IndexNow is disabled, but only while the `vonseo_indexnow` task is enabled in Task Manager. 0, the default, keeps entries until the 10,000-row cap prunes the lowest-value paths; that cap always applies. The 404 Monitor shows the current retention and the last cleanup.

Use **Search URL** to find a missing path, choose hits or first/last-seen sorting, and press **Apply**. Results are paginated in groups of 50 with First/Previous/Next/Last controls. A search with no matches does not mean the log was cleared: press **Reset** to see all entries again. On narrow screens, the sort dropdown remains available when table headings are hidden.

## IndexNow queue

New public threads are queued immediately. Public replies and edits use a five-minute per-thread delivery cooldown, so a burst of activity collapses to the current canonical URL. Moderated replies do not ping until approved. Approve, unapprove, restore, soft-delete and permanent-delete moderation transitions update the queue; safely remembered old public thread URLs can be recrawled after removal without deriving URLs for private forums.

At delivery time, the MyBB task rechecks guest visibility and resolves the current canonical slug. Each queue update has a generation token to protect fresh concurrent work. Missing/invalid configuration and HTTP 400/403/422 retain the queue without consuming retries; HTTP 429 honours `Retry-After`; timeouts and HTTP 5xx use bounded exponential retries. The ACP reports **Ready**, **Config Error**, **Rate Limited** or **Remote Error**, queue depth, last success and the human-readable last error. A protected POST action can replace the IndexNow key; the dynamic verification endpoint immediately serves only the new key, so there is no old key file to delete.

### IndexNow Queue tab (1.1.3)

Admin CP → Configuration → VonSEO → **IndexNow Queue** lists every queued URL with its notification type (updated content or removal notice), thread ID, state (**Due now**, **Waiting to retry** after a failed delivery, **Scheduled** by the reply/edit cooldown, or **Failed**), attempt count and last error. Filter by state, notification type or URL, and sort by next attempt, attempts, last change or URL.

- **Failed** (1.2.0): after 10 failed delivery attempts a URL is kept as Failed instead of being deleted, with its last error, so you can see what was not delivered. The task never sends a Failed URL on its own. New activity on the thread (a reply, edit or moderation change) queues it again with a fresh attempt count. Failed URLs are removed 30 days after they failed, by the background task (at most 1,000 per run, also while IndexNow is disabled, as long as the `vonseo_indexnow` task is enabled). The Overview lists them under **Needs attention** and leaves them out of the queue depth. Before the schema 7 upgrade, such URLs are deleted as in 1.1.x.
- **Retry now** makes one URL due immediately. A waiting URL keeps its attempt count, so the 10-attempt limit still applies; a Failed URL starts again with a fresh count.
- **Retry all failed** (1.2.0) queues every Failed URL again with a fresh attempt count. Use it after fixing the cause.
- **Retry all waiting** clears the retry wait for every URL that failed delivery. Use it after fixing the cause, such as a key or rate-limit problem. Reply/edit cooldowns are not changed.
- **Remove** deletes one queued URL. New activity on that thread can queue it again.
- **Last sent** (1.1.5) shows when the thread's content was last submitted successfully, or **Never**, with the last known public URL when it differs from the queued one. The last known URL is updated whenever the thread is queued, so after a URL change it can already show the new URL; successful removal notices do not change the time. The thread ID opens `showthread.php?tid=N`; a thread that is no longer visible to your account, for example after permanent deletion, will not open.

Each action needs a confirmation POST with MyBB's post key and is recorded in the admin log. Rows are addressed by queue ID and generation, so a newer queue entry for the same thread is never retried or removed by an older page. Retrying does not bypass delivery checks: the task still re-checks that each thread is public and the board is Guest-accessible, and still sends at most 25 URLs per run. The tab uses the base **VonSEO** permission.

The Overview also includes one compact **Site Details** form. Board Name, Board URL, Homepage Name and Homepage URL read and write MyBB's original settings directly; VonSEO does not create duplicate identity settings. Homepage Name/URL provide the Organization publisher identity in JSON-LD, with a safe fallback to Board Name/URL. SEO Description remains VonSEO-specific because core MyBB has no standard description field, but it is edited only in Site Details and does not appear again under Advanced Settings. The homepage SEO title always follows MyBB's Board Name. Email, contact, cookie, address and fax settings are intentionally excluded.

### IndexNow setup

1. Open Configuration → VonSEO. A key is generated during installation and the Overview should report **Ready** when IndexNow is enabled.
2. Open the displayed IndexNow key endpoint and confirm it contains only the current key. This verification key is intentionally public and is not a password or private API credential.
3. Confirm the `vonseo_indexnow` task (titled **VonSEO Background Tasks** since 1.1.5; it also applies 404 retention) is enabled under Tools & Maintenance → Task Manager. New public thread activity is queued; visitor requests do not wait for the remote service.
4. Publish or update a public test thread and allow the scheduled task to run. Check queue depth, last success and the last error in the Overview.
5. If the key is missing or should be replaced, use **Generate new IndexNow key**. The new key immediately replaces the old verification value while preserving queued URLs.

Worker states:

- **Ready**: configuration is valid and no blocking remote condition is recorded;
- **Config Error**: the key or local configuration needs attention; queued URLs are retained;
- **Rate Limited**: the remote service requested a delay; queued URLs are retained and `Retry-After` is honoured;
- **Remote Error**: a timeout or remote failure will use bounded retry handling.

Localhost can verify queue and key behavior but cannot prove public IndexNow delivery. Final verification requires a publicly reachable board.

## Crawler URLs

Without rewrite rules:

- Sitemap: `misc.php?action=vonseo_sitemap`
- Robots: `misc.php?action=vonseo_robots`
- Custom 404: `misc.php?action=vonseo_404`

For Apache, merge `extras/htaccess-vonseo.txt` at the **MyBB installation root**. A subfolder board may additionally use `extras/htaccess-vonseo-host-root.txt` at the **web-document root**, only when no existing robots owner must be preserved. Follow the separate root/subfolder procedures in [Apache setup](#apache-setup-using-the-extras-files); do not upload either example as a replacement for an existing `.htaccess`.

For Nginx, use `extras/nginx-vonseo.conf` or `extras/nginx-vonseo-subfolder.conf` as explained above.

The optional fallback router lets rules such as `/old-page` be handled by VonSEO even when that path does not map to a real MyBB PHP file. Put the VonSEO fallback **after MyBB's normal forum/thread rewrite rules**.

For a board installed below the host root, such as `https://example.com/forum`, the forum-root rule can serve `/forum/robots.txt` but not the crawler-standard host URL `/robots.txt`. The ACP's subfolder reminder remains even when you have configured the host-root route: it does not probe that URL. Custom `Crawl-delay` lines are preserved. AI training/scraper blocking is separate from the optional AI search-crawler toggle.

Submit the sitemap URL that is actually reachable on the public site. With no clean rewrite, submit `https://example.com/forum/misc.php?action=vonseo_sitemap`. With a tested clean route, submit the corresponding `sitemap.xml`. A sitemap helps discovery but does not guarantee indexing.

### What the sitemap lists

The sitemap index links child sitemaps for public forums, threads (fixed thread-ID ranges), announcements, calendars and events. Since 1.1.8 it can also list:

- **Member profiles** (`type=members`), only while **Index Member Profiles** is on and Guests may view profiles. It lists members with at least one post; banned accounts (any group marked as banned) and accounts awaiting activation are never listed, and their profile pages are `noindex`. Pages are fixed user-ID ranges sized by the thread chunk setting, so page numbers may skip values.
- **Additional pages** (`type=pages`) from the **Additional Sitemap Pages** setting: one URL or board path per line, for example `misc.php?action=help` or `pages/rules.html`. Only URLs on the board address (same scheme, host, port and folder, without `.` or `..` path segments) are accepted; `#` starts a comment and at most 1000 pages are listed. The ACP Overview shows how many are listed and which lines were ignored. VonSEO does not fetch these pages, so list only real, public pages.

The index stays within the sitemap protocol's 50,000 entries: fixed entries first, then the newest thread ranges, then the newest member ranges. Since 1.1.8 the `extras/` sitemap aliases also accept `type=members` and `type=pages`; with older alias rules those clean URLs still return the sitemap index, and the index itself always links the `misc.php` URLs.

## Admin CP

`Configuration → VonSEO` provides:

- a short **How to use** guide; advanced settings are optional for most boards;
- a shared MyBB Site Details form plus the VonSEO SEO Description in one place;
- module health/status;
- redirect manager;
- redirect hit counters;
- 404 monitor;
- one-click “Create Redirect” from a recorded 404;
- direct links to crawler endpoints;
- basic `.htaccess` route detection;
- 404 Ignore/Unignore with Open, Ignored and All views;
- an IndexNow Queue tab with per-URL state, attempts and last error, a Failed state for URLs that reached the retry limit, plus protected Retry now, Retry all waiting, Retry all failed and Remove actions;
- database migration and IndexNow queue diagnostics, plus **Needs attention** messages for reported issues and a separate informational host-root robots reminder on subfolder boards;
- protected one-click actions to use MyBB's board identity directly and to replace the IndexNow verification key.

MyBB administrator permissions are split by responsibility. The base **VonSEO** permission opens health, redirects, the 404 monitor and the IndexNow Queue tab. Changing the Site Details names and SEO description, or rotating the IndexNow key, additionally requires **Can change VonSEO Site Details names/description and rotate the IndexNow key?** or MyBB's core settings permission. Changing the **Board URL** or **Homepage URL** always requires MyBB's core Settings permission (1.1.3): the Board URL steers every MyBB link and form, so a narrower account could otherwise redirect the whole board. Without it, both URL fields are read-only and a changed URL is rejected. After upgrading, grant the additional permission only to administrators who should be able to change the board identity and crawler key; super administrators continue to have access automatically.

The custom 404 message (`vonseo_404_message`) is plain text. HTML is shown literally and line breaks are kept.

## Indexing defaults

Indexable by default:

- board homepage;
- public forums;
- public visible threads;
- active global announcements and announcements assigned to guest-visible forums;
- guest-visible monthly calendars and public approved events;
- portal (configurable).

Noindex by default:

- search;
- User CP;
- PM;
- Mod CP;
- login/register/member utility pages;
- print/edit/new reply/new thread utility pages;
- member profiles (configurable);
- private/password/inactive forums;
- non-public threads;
- VonSEO error pages.

## Post-install verification checklist

- [ ] VonSEO Overview reports the current version and schema; reported issues are resolved, and any persistent subfolder robots reminder has been verified against the actual host-root URL.
- [ ] A logged-out public thread returns HTTP 200 and has one canonical, description and JSON-LD block.
- [ ] A private, password-protected or unapproved page is absent from public metadata and the sitemap.
- [ ] A missing public entity returns HTTP 404 with `noindex` rather than HTTP 200.
- [ ] Sitemap XML opens successfully and lists only guest-visible URLs.
- [ ] The crawler-standard host-root `/robots.txt` is reachable, especially when MyBB is installed in a subfolder.
- [ ] Any enabled keyword thread, post, action, pagination and forum route works by direct visit.
- [ ] Redirect rules return the selected status and do not create a chain or loop.
- [ ] IndexNow reports **Ready** if it is enabled; otherwise disable it intentionally.
- [ ] Canonical host and scheme match MyBB's configured Board URL.

## Troubleshooting

### Keyword URL returns 404

- Confirm `RewriteEngine On` and merge all six keyword rules into the MyBB-root `.htaccess`.
- Keep the rules before the optional generic fallback router and do not remove MyBB's normal `.html` rules.
- With keyword URLs off, directly visit a known `t-ID-slug` and `f-ID-slug`. They should temporarily redirect to MyBB's native URLs. Enable the setting only after this works.
- On Nginx, merge the matching root/subfolder snippet and test the configuration before reloading. On LiteSpeed, confirm Apache-style rewrite loading is active. Test direct routes on the actual host in either case.

### Duplicate canonical or social tags

Keep **Own SEO Meta Tags** enabled so VonSEO removes matching theme/plugin tags before inserting its output. If another extension must own these tags, disable the conflicting module and verify raw HTML rather than the browser inspector alone.

### Sitemap or robots endpoint is forbidden

Confirm VonSEO and the matching sitemap or robots setting are enabled. Test the native `misc.php?action=...` endpoint before debugging clean rewrite rules.

### `/forum/robots.txt` works but `/robots.txt` does not

The forum's `.htaccess` does not own the host root. Follow [Case B: MyBB in a subfolder](#case-b-mybb-in-a-subfolder) to merge the dedicated host-root example into the parent `.htaccess`, or preserve and update an existing parent robots file. VonSEO does not perform this step automatically.

### The subfolder robots warning remains after setup

This reminder is based on the configured Board URL, not a live HTTP check. If the host-root `/robots.txt` returns HTTP 200 and contains the appropriate parent/forum rules and sitemap line, the reminder alone does not mean routing is broken.

### Clean sitemap or robots alias returns 404 or 500

Test the native `misc.php?action=...` endpoint first. If it works, a clean-alias 404 points to server routing: check the active `.htaccess` location, missing blocks, catch-all order and host override permissions. For HTTP 500, restore the affected backup and inspect the Apache error log before trying again. Do not uninstall the plugin to repair a server rule.

### IndexNow queue does not empty

Read the Overview state and last error, then open **IndexNow Queue** to see which URLs are waiting and why. Keep the queue intact while fixing a missing key, rate limit or remote failure; after the fix, use **Retry all waiting** (and **Retry all failed** for URLs that reached the retry limit) instead of removing entries. Confirm the MyBB task is enabled and has opportunities to run. Do not repeatedly rotate a valid key to clear a remote error.

### 404 Monitor shows a URL that was opened for testing

The monitor records real final 404 responses, including deliberate visits to the custom 404 endpoint. Clear that row after testing. For recurring noise you do not want to fix, use **Ignore** instead (1.2.0). If only logging is unwanted, disable the monitor rather than the HTTP status guard.

### Canonical URL uses the wrong host or subfolder

Correct MyBB's **Board URL** in Site Details. VonSEO deliberately trusts that configured URL instead of the visitor-controlled `Host` header.

## Design principles

- `bburl` is the trusted canonical origin.
- Canonical, Open Graph, JSON-LD and sitemap share one URL engine.
- Guest permissions determine public indexability.
- Metadata is emitted server-side.
- No core edits.
- No JavaScript dependency for SEO output.
- No `Crawl-delay` is emitted by default.
- The plugin does not promise search rankings.
- Optional `SearchAction` markup is retained for compatibility, but is off by default for new installs. Google's Sitelinks Search Box result was retired in 2024.

## Scope and limitations

Version 1.2.0 combines public-content metadata and schema, optional keyword thread/forum URLs, sitemap/robots endpoints, redirects/404 monitoring with optional retention and Ignore, privacy-aware IndexNow with a reviewable Failed state and ACP forum/thread SEO Controls. Member profiles are listed in the sitemap only while profile indexing is on. It does not include SEO overrides for other entity types or automatic conversion of legacy third-party SEO URL databases. Calendar day/week views intentionally remain noindex. Each site's rewrite stack, theme, other plugins and production crawler behavior still need staging verification.

## Source checks and packaging

From a GitHub source checkout, run `php scripts/check.php` to check the public files for valid UTF-8, byte order marks, literal NUL bytes, unintended output at PHP file boundaries and PHP syntax errors. Use `encoding` or `lint` as an optional argument to run only that part. The checker does not load MyBB, access a database or send network requests.

GitHub Actions runs these source checks on the configured PHP matrix and separately builds the upload ZIP. These jobs do not run the full regression suite or prove installed-forum behavior; verify your own staging deployment using the checklist above.

On Windows with PowerShell, run `./scripts/create_release.ps1 -Version 1.2.0` to build a byte-verified upload ZIP from the explicit release manifest. Old release ZIPs in the project root are removed after verification succeeds. The upload ZIP excludes build tools, internal documents, test fixtures and local backups.
