# Ana

*Every theorem in ETH's Analysis I & II: as flashcards, as an index, and as a graph.*

<p align="center">
  <img src="docs/header.png">
</p>

Ana reads the LaTeX source of a lecture script and pulls out every definition, theorem, proposition, lemma, corollary and axiom. **Study** deals them as flashcards, a theorem's name on the front and its statement on the back, shuffled or in document order and narrowable to one chapter. **List** is the whole script as an index, filtered by type and optionally grouped by chapter, each entry expanding to its statement. **Graph** is the picture above: one node per theorem, an arrow from A to B when A's proof uses B, and a colour per chapter, with double-clicking a node hiding everything it is not connected to.

A fun project I built in 2017 to help me and my friends study for the analysis exam. It is live at [janiks.me/eth/ana](https://janiks.me/eth/ana) (in German).

> **Status: archived.** This is a 2017 project, published as a record of the work. [Known issues](#known-issues) lists what is broken. None of it is fixed.

It is two halves: `tex2db/` turns the LaTeX into a relational database, and `web/` is the app that reads it.

## Content and copyright

The lecture script (*Analysis I und II*, Vorlesungsskript 2016/2017) is the work of Manfred Einsiedler and Andreas Wieser at ETH Zürich. This repository excludes both the script and the theorem data extracted from it.

The exclusion covers the parser's output as well as the `.tex` sources. Each row's `tex` column holds the statement or proof as written, so those tables together reproduce most of the book. `db/seed/` keeps the part that does not come from the script: lecture dates mapped to ETH recording ids, and the six theorem-type labels.

Loading the schema and the seed data therefore starts the app with every view empty. The MIT license in `LICENSE` covers the source code and nothing else.

## How it fits together

```
  LaTeX sources ──► tex2db/extract.php ──► INSERT statements ──► [ MySQL ] ◄──► api/ ◄──► web/
   (~116 .tex)      (run in a browser)      (copied by hand)                  (raw SQL)   study · list · graph
                                                                     ▲
                                                                     └──── web/admin/ writes edits back
```

The parser ran once, to populate the database. Everything after that happened in the browser through `web/admin/`: importance ratings, summaries, video timestamps, proof→theorem links, all written straight to MySQL. The database was the source of truth, and the SQL files under `db/` are partial snapshots taken along the way.

`tex2db/parser.php` is a generic tag scanner. `latexParser.php` registers the LaTeX vocabulary on top of it (`\chapter{`, `\begin{definition}`, `\begin{proof}`) and keeps the counters that produce numbering like `2.1`. `include.php` holds the file order, hand-maintained because it defines document order. `extract.php` prints the generated SQL into a `<pre>` block for copying into phpMyAdmin; it writes neither database nor file.

The web app is AngularJS 1.6, with KaTeX for maths, vis.js for the graph, and `localStorage` for study progress. `web/views/` holds one folder per route. `web/admin/` is the authoring interface, and `web/legacy/new/` is its abandoned predecessor. The stub directories `web/study/`, `web/list/`, `web/graph/`, `web/detail/` and `web/settings/` are a pre-rewrite hack for Angular's `html5Mode` deep links.

## Layout

```
tex2db/          LaTeX → SQL parser (legacy/ = superseded extractors)
db/
  schema.sql     13 tables
  seed/          lecture dates → ETH video ids, theorem types
  extracted/     parser output, gitignored, see Content and copyright
api/             PHP backend (database.json = credentials, gitignored)
web/             AngularJS app: views/, admin/, vendor/, route stubs
docs/            images used by this README
_private/        local-only: LaTeX sources, notes, gitignored
```

## Running it

It needs PHP with MySQL. Copy `api/database.example.json` to `api/database.json`, then load `db/schema.sql` and `db/seed/*.sql`.

To serve it, put `web/` at the deployment path with `api/` one level inside it:

```bash
rsync -a --delete --exclude admin  web/  user@host:/path/to/eth/ana/
rsync -a --delete --exclude legacy api/  user@host:/path/to/eth/ana/api/
```

The excludes drop the write surface: neither `web/admin/` nor `api/legacy/` has any authentication. `db/`, `tex2db/` and `_private/` never reach the server.

Three places hardcode the deployment path and have to agree: `<base href>` in `web/index.html` and in `web/admin/index.html`, and `backendBaseURL` in `web/service/database.service.js`. That URL also sits inside both minified bundles, so editing the source alone changes nothing. When they disagree, every asset 404s at once and the console fills with Angular errors, which looks like a broken app instead of a wrong path.

The root `.htaccess` serves the repository root directly, as an alternative to the layout above. It needs `mod_rewrite` and `Options +FollowSymLinks`, and Apache reports that missing option as a 403 on the whole directory.

## Known issues

- **Various bugs in Latex rendering.** Some expressions or commands do not render fully.
- **The API executes SQL sent by the client.** `api/index.php` runs the `sql` string from the POST body with `Access-Control-Allow-Origin: *`, and the project has no authentication anywhere. `api/readonly.php` rejects anything that is not a `SELECT` or `SHOW`, but it works by inspecting a string of SQL. The controls that hold are granting the MySQL user `SELECT` only, and leaving `web/admin/` and `api/legacy/` off the server.
- **`tex2db/include.php` connects as MySQL `root` with no password.** The host is hardcoded, and it ignores `api/database.json` entirely.
- **`api/database.json` sits inside the served tree.** `api/.htaccess` refuses it on Apache. nginx ignores that file, and so does Apache without `AllowOverride`, so check that it returns 403.
- **The committed dumps predate the committed schema.** They use `type` where the schema says `type_id`, and carry no `chapters` or `proofs_to_theorems` rows.
- **The build is not reproducible.** The `.min.js` bundles came from [CodeKit](https://codekitapp.com), a paid macOS app, driven by the `@codekit-append` directives in `web/app.js`. They are committed because nothing here can regenerate them, and the HTML loads the bundle instead of the sources, so editing a source file does nothing until the bundle is rebuilt.
- **Some dependencies load from a CDN.** `angular-route`, `angular-touch` and `angular-sanitize` come from googleapis, KaTeX and MathJax from cdnjs. MathJax is required even though KaTeX does the visible rendering; `web/vendor/README.md` explains why.
- **The list view's search box does nothing.** It binds `ng-model="searchInput"`, which no filter and no controller reads.
- `web/legacy/`, `api/legacy/` and `tex2db/legacy/` are dead code kept for the record. Nothing outside them depends on them.
