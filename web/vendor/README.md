# Vendored dependencies

Third-party libraries, committed rather than fetched by a package manager.
See "Why these are committed" below.

None of this is covered by the repository's MIT license — each library is
under its own, listed here.

| Library | Version | License | Used for |
|---|---|---|---|
| [AngularJS](https://angularjs.org) | 1.6.3 | MIT | the app framework |
| [angular-hotkeys](https://github.com/chieffancypants/angular-hotkeys) | 1.7.0 | MIT | arrow-key navigation between cards |
| [angular-katex](https://github.com/tsemerad/angular-katex) | 0.9.0 | MIT | KaTeX ↔ Angular binding |
| [Bootstrap](https://getbootstrap.com) | 4.0.0-alpha.6 | MIT | layout and components |
| [Tether](https://github.com/shipshapecode/tether) | bundled with Bootstrap 4 alpha | MIT | Bootstrap positioning dependency |
| [jQuery](https://jquery.com) | 2.1.0 | MIT | Bootstrap dependency |
| [Font Awesome](https://fontawesome.com) | 4.7.0 | fonts SIL OFL 1.1, CSS MIT | icons |
| [vis.js](https://visjs.org) | 4.20.0 | Apache 2.0 or MIT | the theorem-dependency graph |

Only the files the app actually references were copied, not the full
distributions.

## Still loaded from a CDN

Not vendored, so the app needs network access for these:

- `angular-route`, `angular-touch`, `angular-sanitize` 1.6.3 — from
  ajax.googleapis.com. No local copy existed to vendor.
- KaTeX 0.8.3 (`katex.min.js`, `katex.min.css`, `contrib/auto-render.min.js`)
  — from cdnjs. A local KaTeX copy existed but its README documents 0.7.1,
  so vendoring it would have been a silent downgrade rather than a
  like-for-like swap. The pinned 0.8.3 URLs were kept instead.

- MathJax 2.7.9, from cdnjs. Required, despite KaTeX doing the visible
  rendering. It was previously loaded from `cdn.rawgit.com`, which shut down in
  2018; that tag was briefly removed here on the assumption it had been a dead
  request ever since, which was wrong. `angular-katex` calls
  `MathJax.Hub.Config()` and `.Configured()` from its own `configure()`, which
  Angular runs during its config phase, so without the global the app dies at
  bootstrap with `$injector:modulerr` and no view renders at all. It is also
  the fallback typesetter for `autoRender`. Repointed at cdnjs rather than
  vendored, because MathJax 2.x fetches its own font and extension files at
  runtime and a partial copy is worse than none. The
  `delayStartupUntil=configured` parameter pairs with that `.Configured()` call
  and must stay.

Two source maps are referenced by the minified files. Bootstrap's is included.
Angular's was not distributed with the copy this came from, so its
`sourceMappingURL` comment was stripped rather than left to 404 in the console.

## Why these are committed

The usual practice is a manifest plus a lockfile, with the dependencies
themselves gitignored and installed by a package manager. That is the right
default for a project under active development.

This one is an archive with no build step and no package manager — the
sources were concatenated by CodeKit, a GUI app, and the HTML loads plain
`<script>` tags. Adding npm to fetch 2017-era versions would introduce a
toolchain the project never had, in order to depend on registry entries
staying available. Committing the files instead means a clone runs as-is,
now and in ten years.

The trade-offs that make this reasonable here: it is 3.5 MB, the files never
change, and this repository is not going to grow. Where any of those stop
holding, use a manifest instead.
