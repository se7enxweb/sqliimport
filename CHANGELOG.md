# Changelog of 7x SQLI Import

Every release, newest first, in the form Added / Updated / Fixed / Removed / Renamed. The history of 1.x before 1.3.1
is in [doc/CHANGELOG](doc/CHANGELOG).

## Unreleased

- Fixed: A translation imported in one of the languages beyond the 62 of the language mask is stored as the kernel stores it: the version keeps the main language of the object. With up to 62 languages the same is stored as before.
- Added: On a kernel with user notifications (`expUserNotificationService`, Exponential 6.0.15 and later) the notices of runs that ended are the kernel's: type `sqliimport.run_ended` (`settings/usernotification.ini.append.php`, class `expImportRunEndedType`), shown in the kernel's bell and list; the dashboard, the run page, Mark all as read, purging and `fetch( 'sqliimport', 'notices' )` work on them, and the extension's own bell prints nothing (never two bells). When to notify stays the import's setting; the channels are the kernel's subscription (default: the bell). On an older kernel nothing changes.
- Added: `./console ext:sqliimport:move-notices [--apply]` copies the rows of `sqliimport_notice` into the kernel's notifications once, with their date and read state, sending nothing.

## 2.0.6 (2026-11-19)

- Fixed: The tables of SQLI Import are found on MongoDB, so its pages, the scheduler and the import command no longer say they are missing.

## 2.0.5 (2026-10-29)

- Updated: One copyright notice, Exponential Foundation and 7x.

## 2.0.4 (2026-10-29)

- Updated: The admin stylesheets use the shared admin tokens for weights, durations, radii, table headers and muted text, with the old values as fallbacks where a design has no tokens.

## 2.0.3 (2026-10-28)

- Updated: The esl-ES and fre-FR translations are complete.

## 2.0.2 (2026-10-26)

### Fixed

- A handler without a `<handler>-HandlerSettings` section or without `ClassName` in `sqliimport.ini` is refused with
  `SQLIImportConfigException`, the extension's own exception, instead of `ezcConfigurationNoConfigException` of
  `zetacomponents/configuration`. The extension does not require that component, and the kernel package is dropping
  it: without it the run stopped with "Class not found", an `Error` that `runImport()` does not catch, instead of
  marking the import item as failed and going on with the next one. From ekked's pull request #1.

## 2.0.1

### Fixed

- The declarations PHPStan reads for the kernel types (`tests/phpstan-kernel-stubs.php` in 2.0.0) were a PHP file in
  `tests/`, where the test autoload of Exponential found them: a test run of the installation then loaded a hollow
  `ezcBaseOptions`, `eZPersistentObject`, `expDataTableCatalogue` ... instead of the real classes and stopped with a
  fatal error. They are now `phpstan/kernel.stub`, which no autoload generator reads, and are left out of the
  Composer archive together with `phpstan.neon`.

## 2.0.0 (2026-10-24)

The first stable release of 7x SQLI Import 2. Everything is done in the administration: the six-step import editor,
more than 60 formats in a catalogue (files, feeds and web pages, REST and SaaS APIs, SQL databases including SQL
Server and Oracle, NoSQL databases, other CMS, OPML feed lists, mailboxes and office documents), the dashboard with
charts, the Statistics page, the live run page with dry run, retry and undo, schedules, the webhook / API trigger,
templates and demo imports, the Imports tab, and the entries in Exponential's transfer registry. The pages of 1.x
are folded into the 2.x pages; every 1.x handler, setting and table keeps working. The entries below are the changes
since 2.0.0-alpha.1; that release's own entries follow it.

### Upgrading

- From 1.x or 2.0.0-alpha.1: install 2.0.0 over it, then run `./console ext:expqueue:install-schema` and
  `./console ext:sqliimport:install-schema` (both idempotent: they add the missing tables, columns and indexes and
  drop nothing). On a new installation the same two commands create every table; the installation wizard does not.
- From 1.x: `./console ext:sqliimport:migrate-1x` reports what it would do (handlers, schedules, history, roles);
  `--apply` migrates, `--roles` gives every role with manageimports the 2.x policy manage. See
  [doc/migration-1x.md](doc/migration-1x.md).
- From 2.0.0-alpha.1: there are two policies, sqliimport/manage and sqliimport/run (each with the handler
  limitation); roles made with the functions view, edit, rollback, ai or settings of 2.0.0-alpha.1 grant nothing
  any more and need one of the two.
- The 1.x addresses (items, scheduledlist, addimport ...) redirect to the 2.x pages; their POST forms still work.
- Data tables, named SQL connections, the secret store, the header bell and the transfer registry need Exponential
  6.0.15; on 6.0.14 they are left out.

### Added

- Added: The German administration: translations/ger-DE/translation.ts translates every text of the pages (1772
  texts in 18 contexts), the labels, help texts and choices of the options of every format, handler and transform
  (extension/sqliimport/options), the catalogue's descriptions (extension/sqliimport/catalogue), the messages of the
  option, mapping and schedule checks and the schedule descriptions; translations/untranslated lists every text, and
  tests/unit/TranslationsTest.php checks both against the code, the placeholders and the translator's schema.
- Added: The AI assist through the installation's expai ([doc/ai.md](doc/ai.md)), off unless [AiSettings]
  Enabled=enabled: "Suggest with AI" in the mapping step (a source field, transforms, a confidence and a reason per
  attribute, accepted line by line or all at once into the form), the content class or data table that fits the
  fields (the best three), "Explain" for a failed row and "Summarize" for a finished run. Assistive only: nothing is
  saved without the form's save, and a version with accepted suggestions needs a dry run before the next real run.
- Added: Data minimisation of the AI assist: by default only field names and detected types are sent; sample values
  only with the import's option "Send sample values to the AI" (off by default), masked first (e-mail, phone and
  IBAN-like values). Every request goes through expai's master switch, expai/write and model permissions, data
  policy, limits, budgets, usage log and audit; answers that are not JSON Lines are rejected, suggestions naming an
  unknown attribute, field, class or transform are dropped; answers are kept for the session; audit events
  ai.suggest, ai.accept, ai.explain and ai.summary.

- Added: Download as JSON (an import's More menu and the editor's last step) and Export selected (the dashboard): a
  definitions file sqliimport-import-<identifier>.json, format version 2, with the source and its options (an upload
  by its original name only, an address without user and password), handler, target and mapping location by remote
  ID with the node ID as fallback, section by identifier, mapping with translations, class_from and variants,
  schedules and trigger settings; never an uploaded file, API key, signing salt or secret value, the names of the
  secrets the imports need instead (Manage imports, with the handler limitation).
- Added: Import definitions (sqliimport/transfer): reads such a file (and version 1), refuses a malformed one as a
  whole, shows per import whether it is new or its identifier is taken, the class and parent node it resolves to,
  and the missing classes, attributes, nodes, sections, languages, secrets and named connections, checked with the
  option schemas, the mapper and the schedule rules; per import create new (identifier suffixed), replace or skip;
  created disabled, schedules paused, trigger off without keys; every import audited.
- Added: Templates of imports: Save as template (no source data, no schedules, trigger, run user or notification
  addresses; name and identifier as {{placeholders}}), stored as JSON in var/<site>/storage/sqliimport/templates/, and
  templates shipped by extensions (sqliimport.ini [TemplateSettings] Templates[], share/templates/*.json; two
  shipped: News feed into articles, Articles from a CSV file); New import from a template (sqliimport/templates),
  offered on the catalogue's format cards.
- Added: Copy to … with a name, an identifier and, on request, the schedules (paused); the trigger and its keys are
  never copied. Duplicate stays.
- Added: The target "A data table": the records become rows of a persistent class, written by the kernel's
  expDataTableWriter (Exponential 6.0.15), with column lines and transforms, keys and the modes upsert, insert,
  update and replace; a dry run checks without writing.
- Added: The catalogue's group "Data tables" (import into a table, the module table wizard, content and tables in
  sync), "New data table from its fields" for every import, and the round trip with transfer.datatable.
- Added: The SQL source reads through a named connection of Exponential 6.0.15 (option connection, Setup, Data
  tables, Connections), with the same query check in the connection's dialect and paged reads.
- Added: A secret's value can be typed in the editor (New value, for users with secrets/manage) and is stored in the
  kernel's secret store under the option's name, scope sqliimport; it is never shown again.
- Added: The field source of the "Module table" wizard is registered (datatable.field_source.sqliimport); it implements
  the kernel's interface where the kernel has it.
- Added: The format REST API (rest_api): the records of any JSON API, paged by page number, offset and limit, a cursor
  of the answer, the next address of the answer or the Link header rel="next" (both on the same site only), stopping
  at an empty page, a total or the most pages; authentication by bearer token, basic, an API key in a header or a
  parameter, or OAuth 2.0 client credentials (the token kept for the run), every secret by its name and masked; GET,
  or POST with a JSON body for an endpoint that reads; extra headers only Accept, Accept-Language and X-...; waits on
  429 and 503 after Retry-After, X-RateLimit-Reset or RateLimit-Reset up to [RestApiSourceSettings] MaxWaitSeconds;
  curl when allow_url_fopen is off.
- Added: A webhook / API trigger per import (sqliimport/trigger/<identifier>), off until it is switched on in the
  schedule step of the editor: a signed call (HMAC-SHA256 over method, path, timestamp and body hash, within
  [TriggerSettings] SignatureWindowSeconds, each signature once) or an API key (Authorization: Bearer or X-Api-Key)
  starts a run as the trigger's run user, who needs Run imports or Manage imports; never as anonymous. Answers JSON
  202 with the run id, 401, 403, 404, 409 when a run is active, 413, 415 and 429; no session, no CORS. The signing
  secret and each key are shown once; keys are stored only as a peppered hash, signing secrets are derived from a
  server key outside the database (or named secrets); rotating and revoking in the editor.
- Added: Data in the trigger call: for an import that reads a file and whose trigger allows it, the body (CSV, JSON,
  NDJSON, XML, YAML, spreadsheets, up to [TriggerSettings] MaxBodyMegabytes) becomes the snapshot of that run.
- Added: The status of a triggered run for API key holders (GET sqliimport/trigger/<identifier>/run/<run id>).
- Added: Rate limits per import for started runs, status requests and refused calls, and audit events
  trigger.start, trigger.refused, trigger.limited, trigger.change, trigger.rotate, trigger.key.create and
  trigger.key.revoke (never a secret, key or signature).
- Added: The tables sqliimport_trigger, sqliimport_trigger_key and sqliimport_trigger_call (install-schema creates
  them on MySQL, PostgreSQL, SQLite and Oracle), and the settings [TriggerSettings].

- Added: Files of the run as run:<path> for the transforms image, file and media_object (a document a remote source
  downloaded, a picture taken out of a document), never outside the run's directory.
- Added: The richtext transform keeps the pictures of the run: each becomes an image object, embedded where it was
  (option images: embed or drop, image_parent, image_size).
- Added: A class per record in a mapping (class_from, variants), so folders and documents of one source are imported
  in one run; presets also bring their parent rule (parent_from, parent_prefix).
- Added: Examples of a format declared by another extension, from that extension's share/samples.
- Added: The format Supabase or PostgREST table (supabase): the rows of a table or view through PostgREST, with
  select (embedded resources flattened to dotted fields), filters and order checked before they are sent (only eq,
  neq, gt, gte, lt, lte, like, ilike, is, in, cs and cd, also in and/or/not at any depth; never rpc), paged by Range
  header or limit and offset with the total of Content-Range. GET only; the anon key or a read-only JWT by the name of
  a secret; self-hosted servers in private networks only from [SupabaseSourceSettings] AllowedHosts[].
- Added: The format Baserow table (baserow): the rows of a table or view of baserow.io or a self-hosted Baserow with
  filters, search and order, paged by page and size; link rows as values and IDs, files as addresses, selects and
  collaborators as names. GET only, the database token by the name of a secret; [BaserowSourceSettings].
- Added: The format Salesforce SOQL query (salesforce): a single SELECT (FOR UPDATE, FOR VIEW, FOR REFERENCE, UPDATE
  TRACKING and UPDATE VIEWSTAT refused) through the REST API, also queryAll, paged with nextRecordsUrl; sign-in by the
  JWT bearer flow (RS256 with the private key as a secret) or a refresh token; login and instance addresses only on
  [SalesforceSourceSettings] AllowedDomains[]; relationships and addresses flattened, date-times ISO 8601, decimals as
  text.
- Added: The format HubSpot CRM objects (hubspot): contacts, companies, deals, tickets, products, line items or custom
  objects, listed with properties and associations or searched with checked filter groups and a sort, paged with
  after; the private app token by the name of a secret, 100 requests in 10 seconds and Retry-After; dates in
  milliseconds as ISO 8601.
- Added: The format YouTube Data API (youtube): the videos of a channel (by its ID or @handle, through its uploads
  playlist), of a playlist or of a search (terms, channel, published after and before, order), with their details
  from videos.list in batches of 50: duration in seconds and as H:MM:SS, the largest thumbnail, statistics, tags,
  privacy, watch and privacy-enhanced embed addresses. GET only to www.googleapis.com, the API key by the name of a
  secret in a header, paged with pageToken within [YouTubeSettings] MaxPages and MaxSearchPages (a search costs 100
  quota units per page); Test connection costs 1 unit.
- Added: The format YouTube channel or playlist page (youtube_page), off unless [YouTubeSettings]
  AllowPageScraper=enabled: the videos a youtube.com page lists, read from its ytInitialData without an API key,
  robots.txt obeyed; the catalogue, the editor and the documentation warn that it is against YouTube's Terms of
  Service and may break when the pages change.
- Added: A format can show a warning (notice()) in the catalogue and the editor, and be disabled with a reason
  (availability()) when the site's settings do not allow it.
- Added: The formats Apache Avro (avro) and Apache Arrow or Feather (arrow), read in PHP alone: Avro object container
  files with every type and the logical types (codecs null and deflate, snappy and zstandard with their extensions),
  Arrow IPC files and streams and Feather v2 (struct, list, dictionary columns, decimals, timestamps; LZ4 in PHP,
  Zstandard with its extension); with the examples share/examples/teas.avro and teas.arrow. Parquet stays with the
  DuckDB format.
- Added: Secrets from the kernel's secret store of Exponential 6.0.15 (Setup, Secrets, scope sqliimport) when it is
  there, with sqliimport.ini [SecretSettings] Secrets[] and env: as before; a value in an address is masked too.
- Added: The fields of a new data table guessed from an import's sample (column names, types, lengths, required,
  unique), for the "Module table" wizard of Exponential 6.0.15; registered once the kernel has its interface.
- Added: A bell in the administration's header (admin4 and admin4l, with the header slot of Exponential 6.0.15):
  the user's unread notices of runs that ended, with the count in the button's name, loaded from the new ezjscore
  call sqliimport::notices because the header is cached per user.
- Added: Test connection for every format that can try its connection (a static test()), with what this server and
  the job queue's workers can connect with (a static drivers()) in the editor and the catalogue.
- Added: The import editor (sqliimport/edit): source (upload, address or server file with the options of its type),
  processing (the no-code mapping or a handler with a form made from its options; target and behaviour), mapping
  (class, remote ID pattern or attribute to match, parents, a grid with a line per attribute; Auto-match by name),
  preview (the sample and a dry run of the first records with the changed fields), schedule (with the next runs)
  and review (Save, or Save and run). Every step is saved on its own and every value is checked on the server.
- Added: The live run page: status, progress, counters and new log lines every two seconds while a run goes on.
- Added: The pages Schedules (pause, resume, edit, delete), Catalogue (sources, handlers, transforms) and Settings
  (the settings as they stand, export and import of import definitions as JSON), and a dashboard block with the
  latest runs.
- Added: Edit, Duplicate, Enable or Disable and Delete of an import in the list.
- Added: Spreadsheet sources (XLSX and ODS), read without a library; date(format=excel) for spreadsheet dates.
- Added: The one-line text of a transform chain in the mapping grid: trim | date(format=d.m.Y) | map(table={...}).
- Added: Undo of a run (sqliimport/run, "Undo", and bin/php/undo.php): objects the run created go to the trash,
  objects it updated get the version before the run published again as a new version. An object changed after
  the run is left alone and listed. A run is undone once, within the days set by UndoDays (30, per import too).
- Added: Conflict rules for objects a person changed since the last run: overwrite, skip, fill_empty (only empty
  fields) and merge (only the fields nobody changed), decided by the field values the import wrote.
- Added: The CSV report of a run (one line per record), from the run page and ./console ext:sqliimport:report.
- Added: A catalogue of formats: a format is one source class plus one block in kernelservices.ini (tagged
  sqliimport.source), with a description, a group, example files and a preset mapping that a new import starts
  from. The catalogue shows them as cards by group with New import; the editor groups them the same way.
- Added: OPML feed lists (opml), with ./console ext:sqliimport:opml-feeds to create one RSS import per feed.
- Added: TSV (tsv) and JSON Lines (ndjson) as formats of their own (variants of the CSV and JSON sources).
- Added: WordPress exports (wxr): posts and pages with author, dates, categories, tags, meta and featured image, or
  the media, categories, tags and authors of the export.
- Added: The format iCalendar (.ics, file or address): one record per event (and per task on request) with start
  and end as written, in ISO 8601 UTC and as timestamps (time zones and all-day dates included), recurrence rule,
  categories and organizer; read as a stream. Preset: the class event.
- Added: The format vCard (.vcf, 3.0 and 4.0): one record per contact with name parts, e-mail addresses, phone
  numbers, organization, address, birthday and photo address; read as a stream. No preset.
- Added: The format Google Merchant product feed (RSS with the g: namespace): ID, title, description, images, price
  and sale price with currency, availability, brand, GTIN, MPN, categories, shipping and tax. Preset: the class
  product of the webshop.
- Added: The formats Shopify product CSV (the rows of one handle are one product with its variants and images) and
  WooCommerce product CSV (variations nested in their variable product), with prices as decimals, the currency as
  an option and the tax fields. Preset: the class product of the webshop.
- Added: Markdown files with front matter (markdown), one file or a folder as ZIP (Jekyll, Hugo, Obsidian): title,
  date, tags, summary, the body as HTML and every front matter key; YAML and TOML read without a library.
- Added: Media files with EXIF and IPTC (media), one file or a folder as ZIP: caption, keywords, photographer,
  copyright, date taken, camera, GPS and a content hash; the transforms image and file import the file itself out
  of the run's ZIP, and a remote ID from the hash imports the same file once.
- Added: Charts on the dashboard (sqliimport/list): the records of the last 30 days per day by outcome, the share
  of runs without errors, records processed, average and slowest duration, and the imports with the most failures.
- Added: The Statistics page (sqliimport/statistics) for review and tuning: the last 7, 30, 90 or 365 days or a
  chosen period, filters by import, source type, user and kind of run (dry runs only on request), trends of runs,
  records, durations and failure rate, a table per import with a sparkline, average and 95th percentile duration,
  records per second, failure rate and the most common errors, a comparison with the period before or a chosen
  one, suggestions ("fails on the field price in 12 % of its records", "slow since <date>") and the table as CSV.
- Added: expImportStatistics, the aggregation of the run history as pure functions (tested without a database)
  and loaders with generic SQL for MySQL, PostgreSQL, SQLite and Oracle.
- Added: Podcast feeds (podcast) and YouTube or Vimeo channel feeds (video_feed): enclosure type and length,
  duration, episode, season, image, video ID, embed address and views on every RSS and Atom record.
- Added: YAML and TOML data files (yaml, toml), read by a parser of the extension (the same on every server).
- Added: Google Sheets by its link (google_sheets), read as the sheet's CSV export at every run.

- Added: Imports in Exponential's transfer registry (kernel 6.0.15 and later): Import into this folder (edit/new
  with (parent)) and Import objects of this class ((class)), the other tools on the dashboard and in the left menu.
- Added: Files another tool hands over (edit/new/(from)/<tool>/(job)/<id>): an Export (xrowextract) job with its column
  manifest, a CIE (bccie) export; only when the user may download that job.
- Added: The formats Export (xrowextract) files (the mapping from the column manifest; a re-import updates), CIE form
  submissions (UTF-16 too) and RSS export of another Exponential site.
- Added: Download mapping (JSON) and Load a mapping…, so a mapping moves between imports and installations; the
  results download of a run (formerly the CSV report) has the node ID.
- Added: The transform media_object: an image object for an image address, made once per file, for object relations.
- Added: The format SQL database or query (sql): the rows of a single SELECT against MySQL or MariaDB, PostgreSQL,
  SQLite or, with [SqlSourceSettings] SiteDatabase=enabled, this site's database. The query is checked in the
  dialect of its driver (comments and strings taken out, one statement, no writing word or function), the connection
  is read-only with a time limit, the password is the name of a secret, and a server in a private network needs
  [SqlSourceSettings] AllowedHosts[]. With the example database share/examples/sql-teas.sqlite.
- Added: The format E-mail inbox via IMAP (imap): one record per message with sender, recipients, subject, date,
  text and HTML body and the names and sizes of the attachments, decoded to UTF-8. The mailbox is read without
  changing it unless the import marks the messages as seen; the extension imap is used where it is installed, else
  a small IMAP client over TLS. The preset makes articles found again by mail-{message_id}.
- Added: The names of the secrets on the Settings page (never their values), and the settings of the SQL and IMAP
  sources there.

- Added: Notifications of runs that ended, set per import (Processing): when (failed or with errors, failed, every
  run, never), a notice for the starter on the dashboard (New since you last looked; read when the run is opened)
  and mails with the counts, the first errors and the link; fetch( 'sqliimport', 'notices' ) for a bell.

- Added: Translations by column: the mapping step maps a column per language of the site to the translatable
  attributes, and a run publishes the object with those translations.
- Added: The format Pages of a site by its sitemap (sitemap): the public pages a sitemap, a sitemap index or the
  Sitemap lines of robots.txt list, filtered by address patterns, with title, description, canonical address,
  language and fields picked by CSS or XPath selectors (body keeps its HTML). Preset: the class article.
- Added: The format Web page scraper (webpage): fields picked from one page or a list of addresses, one record per
  repeating item of a page, following a next page link.
- Added: The crawl of both formats obeys robots.txt (Allow, Disallow, Crawl-delay), spaces its requests, reads at
  most [CrawlSettings] MaxPages pages with the checks of an address source, sends no cookies or credentials and runs
  no JavaScript; a page it may not or could not read is a failed row of the run.

- Added: The format Drupal (drupal): content of a Drupal site read through JSON:API page by page, with the included
  images, authors and tags flattened into fields (title, body, intro, path, image_url, tags); the preset makes
  articles. Authentication none, basic or a bearer token, by secret name.
- Added: The format Another Exponential site (exponential_site): the children of a node of another site (or a subtree
  to a depth), read through its REST API v1 with every attribute; authentication none, basic, a token or API key,
  or OAuth2 (password or refresh token grant). The mapping is made from the first record and matches the remote ID.
- Added: The format Joomla articles (joomla): CSV and XML (J2XML or <article>) exports; intro and full text joined,
  the images JSON read, categories by title; the preset makes articles.
- Added: The format Exponential packages (ezpkg): every content object of a .ezpkg is a record with its attributes,
  read with PharData without extracting the archive; the mapping comes from the package and matches the remote IDs,
  so importing a package again updates its objects. Images and files of a package are taken from the run's copy.
- Added: [PlatformSettings] MaxPages, MaxItems and MaxResponseMegabytes for the sources that read a site themselves.
- Added: Oracle (oracle) for the SQL source: oci8, else pdo_oci; host, port and service name, Easy Connect or a TNS
  name of [SqlSourceSettings] AllowedTnsNames[]; a read-only transaction that is never committed, AL32UTF8, dates and
  timestamps in ISO 8601, a decimal point in numbers, LOBs read as text.
- Added: Microsoft SQL Server (sqlsrv) for the SQL source: pdo_sqlsrv, else pdo_dblib (FreeTDS), else PDO_ODBC with
  the driver of [SqlSourceSettings] OdbcDriver; ApplicationIntent=ReadOnly, UTF-8, encryption by SqlServerEncrypt and
  SqlServerTrustServerCertificate.
- Added: The SELECT-only check of the SQL source reads T-SQL (bracketed names, N'...' strings, nested comments) and
  Oracle SQL (q'[...]' strings, quoted package names) and refuses EXEC, system procedures, SELECT ... INTO, MERGE,
  OPENROWSET, OPENQUERY, OPENDATASOURCE, locking hints, PL/SQL blocks, FOR UPDATE, DBMS_ and UTL_ packages and
  database links.
- Added: Test connection on the source step of an SQL import: connects with the options of the form, reads the first
  row of the query and shows its columns or the masked error, without saving.
- Added: The databases the SQL source can read on this server, in the catalogue and on the source step, with what the
  host needs for a missing driver; the job queue's workers note their PHP and its drivers, so the editor tells when
  runs work although the web server's PHP has no driver.
- Added: The format MongoDB collection (mongodb): the documents of a collection read through the PHP extension
  mongodb (no composer library) with a find only: filter, projection and sort as JSON (Extended JSON for ObjectId and
  dates), $where, $function, $accumulator, $out and $merge refused at any depth, system collections not read. Paging
  by _id or by skip and limit, a page size and a limit, the read preference. Nested documents become dotted fields;
  ObjectId as hex, dates in ISO 8601 UTC, Decimal128 as a string, Binary in base64 (a UUID as a UUID), arrays as
  JSON or a joined list. No credentials in the URI: the user is an option, the password the name of a secret.
  Settings in [MongoDbSourceSettings] (AllowedHosts[], Timeout, MaxBatchSize).
- Added: The format Redis keys (redis): the keys that match a pattern, walked with SCAN (MATCH, COUNT; never KEYS),
  each with _key, _type and _ttl: a hash's fields, a string (decoded when it is JSON), the values of a list, set or
  sorted set (with scores), the entries of a stream. Only SCAN, TYPE, TTL, HGETALL, GET, LRANGE, SMEMBERS, ZRANGE and
  XRANGE are sent after AUTH and SELECT. Through the PHP extension redis, else a small RESP client over a socket of
  its own (TLS verified). Settings in [RedisSourceSettings] (AllowedHosts[], Client, Timeout, MaxValueMegabytes,
  MaxScannedKeys, TestScanRounds).
- Added: Test connection and the list of drivers (with what the job queue's workers have) for the MongoDB and Redis
  sources; the example snapshots share/examples/mongodb-articles.ndjson and redis-products.ndjson.
- Added: The format Elasticsearch or OpenSearch index (elasticsearch): the documents of an index, alias or pattern
  through the search API, _source flattened to dotted field names with _id and _index; paged with a point in time
  (Elasticsearch 7.10 and later, OpenSearch 2.4 and later), search_after or a scroll for older servers. Only searches
  are sent, a query may hold only query, sort and _source, scripts are refused anywhere in it; basic, API key and
  bearer authentication by the names of secrets; [SearchSourceSettings] AllowedHosts[] and MaxPages. With Test
  connection, the driver list and the example snapshot share/examples/search-articles.ndjson.
- Added: The format DuckDB query over files (duckdb): a single SELECT over Parquet, CSV or JSON files (also a pattern)
  as the view data, or over a DuckDB database file opened read-only, paged with LIMIT and OFFSET. Files only inside
  [SourceSettings] AllowedPaths[], addresses only with [DuckDbSourceSettings] AllowRemoteFiles=enabled; the query
  check refuses COPY, ATTACH, INSTALL, LOAD, SET, PRAGMA and the functions that read other files; the session cannot
  load extensions, is sandboxed to the import's files (Sandbox, DuckDB 1.3 and later) and its configuration locked.
  Through the duckdb program (no shell, time and size limits) or PHP FFI with libduckdb; with Test connection, the
  driver list and the example share/examples/duckdb-teas.csv.
- Added: The format Airtable table (airtable): the records of a table, a view or a filter formula through the Airtable
  Web API, page by page with offset; attachments as addresses the mapping can download, linked records as IDs,
  collaborators as name and e-mail address. Read-only, the personal access token by the name of a secret, five
  requests a second and a wait after 429; Test connection reads the first record.
- Added: The format Notion database (notion): the pages of a database through the Notion API (2022-06-28) with filter
  and sorts, page by page with start_cursor; every property type as a plain value, and on request the first level of
  the page content as Markdown or HTML. Read-only, the integration token by the name of a secret, waits after 429;
  Test connection reads the first page.
- Added: The format LDAP directory (ldap): the entries of a search (base DN, RFC 4515 filter checked before it is
  sent, attributes, scope sub, one or base) over ldaps:// or StartTLS with the certificate checked, page by page with
  the paged results control; binary attributes as base64 or left out, objectGUID also as text, password attributes
  never read. Bind and search only, the password by the name of a secret, servers in private networks only from
  [LdapSourceSettings] AllowedHosts[]; Test connection and the driver list say whether this PHP and the job queue's
  workers have the extension ldap.
- Added: The format CouchDB database (couchdb): all documents (_all_docs), the rows of a view or the answer of a Mango
  query (_find) over HTTP, with _id and _rev, nested objects as dotted fields; paged by the extra row (startkey,
  startkey_docid), by bookmark, keys in slices; design documents left out by default. Only GET /, POST /_session,
  _all_docs, _find and _view requests are sent (each checked before it goes out), a Mango selector may only use
  Mango's query operators; basic or cookie authentication by the name of a secret; [CouchDbSourceSettings]
  AllowedHosts[] and MaxPages; Test connection, the driver list and share/examples/couchdb-articles.ndjson.
- Added: The format Couchbase query (couchbase): the results of a SQL++ SELECT through the REST API of the Query
  service (8093, TLS 18093) with readonly=true on every request and a check that lets only one SELECT or
  WITH ... SELECT without parameters through (INSERT, UPSERT, UPDATE, DELETE, MERGE, CREATE, DROP, ALTER, GRANT,
  REVOKE, EXECUTE FUNCTION, INFER, CURL(), transactions and system keyspaces refused); paged by LIMIT and OFFSET or by
  keyset; [CouchbaseSourceSettings] AllowedHosts[], QueryTimeout and MaxPages; Test connection, the driver list and
  share/examples/couchbase-products.ndjson.
- Added: The format Azure Cosmos DB container (cosmosdb, API for NoSQL): the items of a SELECT query through the REST
  API, each request signed with the account key (HMAC-SHA256, no SDK) or sent with a resource token, both by the name
  of a secret; paged with continuation tokens, across partitions or for one partition key; parameters, user-defined
  functions and the words of writing statements refused; [CosmosDbSourceSettings] AllowedHosts[] and MaxPages; Test
  connection, the driver list and share/examples/cosmosdb-orders.ndjson. An account of the API for MongoDB is read
  with the MongoDB source.
- Added: Aggregation pipelines in the MongoDB source (mode aggregate): the aggregate command sent as a read command,
  with reading stages only ($match, $project, $group, $lookup, $unionWith, $facet and the like, the pipelines inside
  checked the same way, $geoNear only first; $out, $merge, $function, $accumulator, $where, $currentOp, $listSessions
  and any unknown stage refused), read through one cursor or paged with $skip and $limit; the paging cursor for a find
  too; MongoDB Atlas by its mongodb+srv:// URI documented with an example.
- Added: RedisJSON keys in the Redis source: keys of the type ReJSON-RL are read with JSON.GET at a path (json_path,
  default $) and flattened like a hash; JSON.GET is the only command added to the read-only commands.
- Added: The format Amazon DynamoDB table (dynamodb): the items of a table or index through the DynamoDB API, signed
  with AWS Signature Version 4 by a class of its own (no SDK); Scan or Query with key condition, filter, attribute
  names and values, projection, index and consistent read, page by page with ExclusiveStartKey. Only Scan and Query
  (DescribeTable for Test connection) are ever sent; maps flattened, numbers as text, lists as JSON, sets joined or
  JSON. The secret access key and session token by the name of a secret; custom endpoints (DynamoDB Local) in private
  networks only from [DynamoDbSourceSettings] AllowedHosts[].
- Added: Google Cloud service accounts for the sources: the JSON key by the name of a secret, a JWT signed with RS256
  exchanged for an access token that is kept for the run, the key and the token masked in every message.
- Added: The format Firestore collection (firestore): the documents of a collection, subcollection or collection group
  through the Firestore REST API, as a structured query (where checked before it is sent, order, select) paged with a
  cursor or offset, or the list of a collection paged with pageToken; every typed value mapped, maps flattened.
  Read-only scope by default and the role roles/datastore.viewer.
- Added: The format BigQuery query (bigquery): the rows of a single SELECT or WITH in GoogleSQL (DML, DDL, scripts,
  EXPORT DATA, LOAD DATA and CALL refused), every query with a bytes billed limit ([GoogleCloudSourceSettings]
  MaximumBytesBilled), polled and paged with pageToken; INT64 and NUMERIC as text, TIMESTAMP ISO, RECORD flattened,
  REPEATED as JSON. Test connection is a free dry run that shows the bytes the query would process.
- Added: The format Firebase Realtime Database (firebase_rtdb): the children of a path through the REST API, GET
  only, in key order with limitToFirst and startAt, or the keys first (shallow) for big trees; a service account or a
  legacy database secret by the name of a secret.
- Added: The format Cassandra or ScyllaDB query (cassandra): the rows of a single CQL SELECT, paged with the paging
  state, through the PHP extension cassandra or a built-in client of the native protocol v4 (password authentication,
  TLS, the common types); maps as JSON, user-defined types flattened. The password by the name of a secret, contact
  points in private networks only from [CassandraSourceSettings] AllowedHosts[]; the built-in client is so far tested
  against a scripted server only.
- Added: The format Neo4j or Memgraph graph (neo4j): the rows of a Cypher query through Neo4j's HTTP transactional
  endpoint (access-mode READ), the Query API ("accessMode": "READ") or Bolt with a small Bolt 4.0 to 4.4 client of its
  own (RUN in mode "r", PULL n per page), which also reads Memgraph. Nodes as their properties with _labels and
  _element_id, relationships with _type, _start and _end, paths as JSON, temporal values in ISO 8601, points as "x,y".
  Clauses that write (CREATE, MERGE, SET, DELETE, LOAD CSV, FOREACH, CALL { } IN TRANSACTIONS), USE system and the
  procedures and functions that write, load or run code (dbms.*, db.create*, apoc.create/merge/load/periodic/cypher
  ..., gds.*.write) are refused; paging with SKIP and LIMIT over HTTP; [Neo4jSourceSettings].
- Added: The format ArangoDB query (arangodb): the results of an AQL query through the cursor API (batchSize, the
  next batch with POST or PUT, a streaming cursor, an open cursor deleted after an early stop), documents flattened
  with _key, _id and _rev; INSERT, UPDATE, REPLACE, REMOVE, UPSERT and calls of code refused; basic or JWT
  authentication by the names of secrets; [ArangoDbSourceSettings].
- Added: The format ClickHouse query (clickhouse): a single SELECT through the HTTP interface with readonly=2 (or 1),
  max_execution_time and max_result_rows, in JSONEachRow, paged with LIMIT and OFFSET; statements and clauses that
  write or change settings and the table functions that reach outside the server (url, s3, file, remote, mysql,
  postgresql, hdfs, jdbc, odbc, executable ...) refused unless [ClickHouseSourceSettings] AllowedTableFunctions[] lists
  one; user and password as headers, never in the address.
- Added: The format Snowflake query (snowflake): a single SELECT, WITH, SHOW or DESCRIBE through the SQL API v2 with
  key-pair authentication (a JWT signed RS256 with openssl, the fingerprint computed from the public key; the private
  key and its passphrase by the names of secrets), warehouse, database, schema and role; partitions paged, running
  statements polled; FIXED as text, timestamps in ISO 8601, VARIANT, OBJECT and ARRAY decoded and flattened;
  [SnowflakeSourceSettings].
- Added: The format InfluxDB query (influxdb): Flux through /api/v2/query (annotated CSV, several tables, error
  tables, an optional pivot) with an allow-list of packages and to(), wideTo(), sleep() and string interpolation
  refused, or InfluxQL through /query (SELECT or SHOW only, INTO refused, paged with LIMIT and OFFSET per series);
  _time in ISO 8601, tags and fields as columns; [InfluxDbSourceSettings]. TimescaleDB is read through the SQL source's
  PostgreSQL driver (doc/sources.md).
- Added: Test connection, the driver list (with what the job queue's workers have) and an example snapshot in
  share/examples for each of these five formats.

### Updated

- Updated: The export of the Settings page writes the definitions file of version 2 (references, secret names, no
  keys) of the imports one may manage, and its import goes through Import definitions, which shows what a file
  would create before anything is created; an existing import is no longer changed without being asked.
- Updated: The tick also runs within the cron part expqueue, so schedules need no cron line of their own; a lock
  keeps two ticks from running at once.
- Updated: A preset maps only the fields the site's class can take (by attribute and datatype).
- Updated: Two policies, as the owner chose: manage (Manage imports) and run (Run imports), both with the handler
  limitation; the functions view, edit, rollback, ai and settings of 2.0.0-alpha.1 are gone. manageimports of 1.x
  counts as manage, listimports lets one look; migrate-1x --roles gives manage to the roles with manageimports.
- Updated: The pages of 1.x are part of the 2.x pages, so none of them is needed any more. The dashboard lists the
  1.x import requests (request an import of a 1.x handler with its options, cancel, interrupt, purge history, the
  progress, notes and run of each); Schedules lists the 1.x scheduled imports (run now, edit their frequency,
  options and start, enable, disable, delete, add one). The left menu has no "sqliimport 1.x" group any more.
- Updated: The addresses of the 1.x pages (items, scheduledlist, addimport, addscheduled, alterimport,
  removescheduled, purgelist) redirect a GET to the matching 2.x page with their ids and offset; a POST with the 1.x
  fields still does what it did (form token and handler limitation checked as before) and then redirects there.

- Updated: The unit tests run on PHPUnit 9 to 13: the AI assist and translation tests loop over their cases instead
  of using @dataProvider annotations, which PHPUnit 12 and later no longer read.
- Updated: composer.json describes release 2 and suggests expai for the AI assist; the suggestion of openspout is
  gone (spreadsheets are read without a library).

### Removed

- Removed: The templates of the 1.x pages (items, scheduledlist, addimport, addscheduled, altererror and the part
  postbutton); their addresses stay as redirects.

### Fixed

- Fixed: The progress of a 1.x import request always read as 0 %: the percentage, kept under the member name of its
  column, was read through the attribute of the same name in a circle.
- Fixed: The run page of a queued or running run ended in an error (2.0.0-alpha.1).
- Fixed: Spaces at the ends of a text argument of a transform (replace(search=" GmbH")) were cut off.

## 2.0.0-alpha.1 (2026-10-22)

The first release of 7x SQLI Import 2: the foundation and the engine, with the dashboard and run pages of the
administration. The import editor (upload, mapping grid, preview, schedules in the administration) comes with
2.0.0-beta.1. Every 1.x handler, setting, table, policy and page keeps working.

### Added

- Added: The 2.x engine on the job queue (expqueue): a run is a chain of jobs (start, chunks of 200 records, finish)
  in its own job group and resource, with checkpoints, cancel at any time, and one run per import at a time while
  different imports run in parallel (it replaces the one global lock of 1.x).
- Added: Imports stored in the database (sqliimport_definition) with their source, handler, target, behaviour and
  typed JSON options, and the tables sqliimport_mapping, sqliimport_mapping_field, sqliimport_schedule,
  sqliimport_run, sqliimport_run_row and sqliimport_run_log, defined once in expImportSchema and generated for MySQL,
  PostgreSQL, SQLite and Oracle (share/db_schema.dba, sql/<engine>/schema.sql).
- Added: The sources CSV/TSV (delimiter and encoding detected), XML (record element, XSD validation), RSS and Atom (one
  set of fields), JSON and NDJSON, from an upload, an http(s) address (private networks refused unless allowed) or a
  server file inside [SourceSettings] AllowedPaths[], read as streams with resumable cursors.
- Added: The no-code handler "mapping": source fields to class attributes with chains of named transforms (27
  built-in, more as kernel services), matching by remote ID pattern or attribute, parents from the record, update
  policies, and dry runs that record the changed fields without publishing.
- Added: Every 1.x handler runs in the 2.x engine through expImportLegacyHandlerAdapter, untouched; its progression
  notes go to the run's log.
- Added: A row per record of a run (outcome, object, versions before and after, nodes added, the record of a failed
  row) and a log per run; "Retry failed rows" reprocesses only those records.
- Added: Schedules: once, every N minutes, hourly, daily, weekly, monthly or a cron expression, in a time zone and
  across daylight saving time, queued by the new cron part "sqliimport" (every minute), which also purges runs older
  than [RunSettings] KeepDays.
- Added: The console commands ext:sqliimport:install-schema, list, run (--dry-run, --wait), status, cancel, retry,
  migrate-1x (reports first; --apply, --roles), tick and purge.
- Added: The Imports dashboard (sqliimport/list: key figures, Run now, the imports, the runs filtered by status) and the
  run page (sqliimport/run/<id>: progress, outcomes, records with their changes, log, Cancel, Retry failed rows), built
  from the administration's shared components, in light and dark mode, without inline CSS or JavaScript.
- Added: The policies view, edit, run, manage, rollback, ai and settings (edit and run with the handler limitation);
  roles with the 1.x policies listimports and manageimports keep their access.
- Added: The audit trail branch system.import.* (runs started, finished, failed, cancelled; imports changed; 1.x
  migrated), the kernel service sqliimport.registry and the tags sqliimport.source, sqliimport.handler and
  sqliimport.transform for a site's own sources, handlers and transforms.
- Added: The manual in English and German in doc/ and doc/ger-de/, unit tests (sources, transforms, mapping,
  schedules, options, schema, styling and script rules) and GitHub Actions for PHP 8.0 to 8.5.

### Updated

- Updated: The left menu of the Imports tab is the administration's shared menu (parts/ini_menu.tpl) with admin4's width
  switch; the 1.x pages keep their content.
- Updated: The admin header tab is called Imports (German: Importe).
- Updated: The 1.x cron part sqliimport_run hands the pending and scheduled 1.x imports to the 2.x engine when the job
  queue is installed (deprecated in favour of the cron part sqliimport).
- Updated: Cancel, interrupt, remove and purge on the 1.x pages are small POST forms with a confirmation instead of
  links; a GET request changes nothing.
- Updated: composer.json requires expqueue and expui and suggests expai; README.md describes release 2.

### Fixed

- Fixed: On Exponential 6 the fields of a 1.x import request and of a 1.x scheduled import read as empty (their getter
  bypassed the kernel's persistent storage), so the 1.x list and cronjob saw nothing.
- Fixed: The options of a 1.x import were cut on SQLite (the NUL bytes of a serialized object); they are now stored
  with a marker on every database, and only the options class is unserialized.
- Fixed: A scheduled 1.x import replaced its options by empty ones when they were read twice.
- Fixed: Option text with a line without "=" warned on PHP 8, and "=" inside a value was split in the handler option
  line of the command line.
- Fixed: The values written by the 1.x templates (labels, handler names, options, error messages) are escaped.

### Removed

- Removed: The jscal2 calendar with its themes and border-radius.css; the date of a 1.x scheduled import is a date
  field.

### Renamed

- Renamed: The 1.x list of import requests moved from sqliimport/list to sqliimport/items (sqliimport/list is the 2.x
  dashboard); the PostgreSQL schema directory sql/postgesql is sql/postgresql; the 1.x README is
  doc/content-api-and-handlers-1x.md.

## 1.3.1 (2026-10-22)

See [doc/CHANGELOG](doc/CHANGELOG).
