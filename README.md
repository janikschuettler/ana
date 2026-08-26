# eth-ana

A flashcard study tool for the ETH Zürich *Analysis I und II* lecture script,
built in 2017, in two halves:

1. **`tex2db/`** — a parser that reads the LaTeX source of the lecture script
   and turns its theorems, proofs, definitions and chapter structure into rows
   in a relational database.
2. **`web/`** — a single-page web app that studies those rows as flashcards,
   browses them as a list, and renders the proof-dependency structure as an
   interactive graph.

> **Status: archived.** This is a 2017 project, published as a record of the
> work rather than as something to deploy. It has not been run since, and the
> parser and API described below carry problems that are documented rather than
> fixed — see [Known issues](#known-issues) before running any of it.

## Content and copyright

The lecture script this tool was built around — *Analysis I und II*,
Vorlesungsskript 2016/2017 — is the work of **Manfred Einsiedler and Andreas
Wieser** (ETH Zürich).

Neither the script nor the theorem data extracted from it is included here.
The omission covers two things that might look separable but are not:

- **The LaTeX sources.** Roughly 250 MB of `.tex`, figures and build output.
- **The parser's output** — the `theorems`, `definitions` and `proofs` rows
  that `tex2db/` produces. These are not metadata. Each row's `tex` column
  holds the statement or proof as written, so the tables together amount to a
  re-serialisation of most of the book. Publishing them would republish the
  script in a different file format, which is the same act with extra steps.

What survives in `db/seed/` is genuinely separate work: lecture dates mapped to
ETH recording ids, and the six theorem-type labels. Neither derives from the
script's text.

The practical consequence is that **this repository contains the machinery but
not the content**. Load the schema and the seed data and the app will start,
but every view will be empty, because the tables the views read are the ones
the parser fills. To see it work you need your own copy of the lecture script
and the right to use it.

The MIT license in `LICENSE` covers the source code here and nothing else.

## How it fits together

```
  LaTeX sources ──► tex2db/extract.php ──► INSERT statements ──► [ MySQL ] ◄──► api/ ◄──► web/
   (~116 .tex)      (run in a browser)      (copied by hand)                  (raw SQL)   study · list · graph
                                                                     ▲
                                                                     └──── web/admin/ writes edits back
```

The parser was a **one-time bootstrap, not a repeatable build**. After the
initial import, content was refined in the browser through `web/admin/` —
importance ratings, summaries, lecture-video timestamps, proof→theorem links —
and those edits went straight to MySQL. The database was the source of truth;
the SQL files under `db/` are partial snapshots taken along the way.

### tex2db

`tex2db/parser.php` is a generic tag scanner: it walks a string, matches
registered open/close tag pairs, and dispatches to a handler.
`tex2db/latexParser.php` registers the LaTeX vocabulary on top of it —
`\chapter{`, `\section{`, `\begin{definition}`, `\begin{proof}`, `\lecture{` and
so on — and maintains the chapter/section counters that produce numbering like
`2.1`. `tex2db/include.php` holds the configuration: which files to read, in
what order (the ordering is explicit and hand-maintained, since it defines
document order), and the target column layout.

`tex2db/extract.php` is the entry point. It prints the generated SQL into a
`<pre>` block — it does not write to a database and does not write a file. The
workflow was: open it in a browser on a local PHP stack, then copy the output
into phpMyAdmin.

### web

AngularJS 1.6. `web/app.js` is the module root; `web/service/` holds data
access; `web/views/` holds one folder per route, each with a template and its
controller. Math is rendered with KaTeX, falling back to MathJax. The graph view
uses vis.js. Study progress and settings live in `localStorage`.

`web/study/`, `web/list/`, `web/graph/`, `web/detail/` and `web/settings/` each
hold a two-line HTML file that redirects to the app root — a pre-rewrite hack
for Angular's `html5Mode` deep links, which must sit beside `index.html`
because those are the paths Angular produces. The root `.htaccess` now handles
routing properly and these are never reached, so they are dead weight kept
only as the fallback for a server without `mod_rewrite`. They were always
partial: only the five fixed routes, and the route is lost on the redirect.

`web/admin/` is the authoring interface for editing entries and linking proofs
to the theorems they depend on. `web/legacy/new/` is its abandoned predecessor.

### api

One endpoint, `api/index.php`. See [Known issues](#known-issues) — it is not a
design worth copying.

## Layout

```
tex2db/          LaTeX → SQL parser
  legacy/        superseded single-purpose extractors, kept for reference
db/
  schema.sql     13 tables
  seed/          hand-authored reference data (lecture dates → ETH video ids,
                 theorem types) — not derived from the script, so committed
  extracted/     parser output — gitignored, see Content and copyright
api/             PHP backend for the web app
  database.json  credentials — gitignored, copy from database.example.json
  legacy/        earlier endpoint variants, unused
.htaccess        serves web/ at the deployment root
index.html       fallback entry point when mod_rewrite is unavailable
web/             AngularJS single-page app
  views/         one folder per route
  admin/         authoring interface
  study/ list/   deep-link redirect stubs, one per route
  graph/ etc.
  vendor/        third-party libraries, under their own licenses
  legacy/        superseded app versions and LaTeX-rendering experiments
_private/        local-only: LaTeX sources, notes — gitignored
```

## Running it

You will need PHP with MySQL, and a web server serving the repository root.

```bash
cp api/database.example.json api/database.json
# fill in database credentials, then:
mysql -u <user> -p <database> < db/schema.sql
mysql -u <user> -p <database> < db/seed/lectures.sql
mysql -u <user> -p <database> < db/seed/types_of_theorems.sql
```

Serve the repository root. The root `.htaccess` rewrites everything into
`web/`, so the app answers at the deployment path itself rather than at
`.../web/`. `api/` is passed through untouched; `db/` and `tex2db/` are denied.

Three settings encode the deployment path and **must agree**:

| where | setting |
|---|---|
| `.htaccess` | `RewriteBase /eth/ana/` |
| `web/index.html` | `<base href="/eth/ana/">` |
| `web/service/database.service.js` | `backendBaseURL = "/eth/ana/api/"` |

Plus `<base href="/eth/ana/admin/">` in `web/admin/index.html`. Changing
`database.service.js` alone has no effect — `web/index.html` loads
`web/app.min.js`, so the bundles carry their own copy of that URL and must be
edited too. See [Known issues](#known-issues) on the build.

`mod_rewrite` is required. Without it the assets 404, because `<base href>`
then points a level too high; the fallback is to set `<base href>` to
`<path>/web/`, delete `.htaccess`, and accept `/web/` in every URL.

To run the parser, put the LaTeX sources where `$sourcePath` in
`tex2db/include.php` expects them and open `tex2db/extract.php` in a browser.

With only the seed data loaded the app comes up empty — see
[Content and copyright](#content-and-copyright).

## Known issues

Documented, not fixed. In rough order of how much they matter:

- **The API executes arbitrary SQL from the client.** `api/index.php` takes a
  `sql` string out of the POST body, runs it, and sets
  `Access-Control-Allow-Origin: *`. The Angular client composes the statements —
  `web/service/database.service.js` generates `SELECT`, and the admin app
  generates `INSERT`/`UPDATE`/`DELETE`. Anyone who can reach the endpoint has
  full read and write access to the database. Do not expose this to a network.
- **`tex2db/include.php` opens its own MySQL connection as `root` with no
  password**, hardcoded to `127.0.0.1`, separately from `api/database.json`.
- **The credentials file sits inside the served tree.** `api/database.json` is
  reachable over HTTP unless the server is configured to refuse it.
  `api/.htaccess` does that on Apache, but it is silently ignored on nginx or
  where `AllowOverride` is off. Verify it returns 403 before trusting it.
- **The committed dumps do not match the committed schema.** They insert into
  `type` and `lecture_note_chapter`; `db/schema.sql` declares `type_id` and
  `chapter_id`. They are also incomplete — there is no `chapters` data, which
  every view needs for numbering, and none for `proofs_to_theorems`, which the
  graph view is built on. They are snapshots from an older schema generation,
  not a reproducible export.
- **The build is not reproducible.** `web/app.min.js` and the other `.min.js`
  files were produced by [CodeKit](https://codekitapp.com), a paid macOS app,
  driven by the `@codekit-append` directives in `web/app.js`. The bundles are
  committed because they cannot otherwise be regenerated, and `index.html` loads
  the bundle rather than the sources. Editing a source file therefore has no
  effect until the bundle is rebuilt.
- **Three dependencies still come from a CDN.** `angular-route`,
  `angular-touch` and `angular-sanitize` load from ajax.googleapis.com, and
  KaTeX from cdnjs, so the app needs network access. Everything else is in
  `web/vendor/` — see the README there for versions and licenses.
- **Deployment paths are hardcoded.** `<base href>` in `web/index.html` assumes
  a specific serving path.
- `web/legacy/`, `api/legacy/` and `tex2db/legacy/` are dead code kept for the
  record. Nothing outside those directories depends on them.
