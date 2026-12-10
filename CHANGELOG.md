# Changelog

## [Unreleased]

## 2.1.8 (2026-12-10)

### Changed

- **The CMS field's CSS and JS are built with Vite 8 instead of laravel-mix 6** (`build-assets.mjs`,
  `yarn build`; see README "Building the front-end assets"), as on the 3.x line. Build tooling only: the
  output keeps its names and paths (`client/dist/js/bundle.js`, `client/dist/css/namedlinkfield.css`),
  the same admin globals stay external (jQuery, React, Injector, FieldHolder) and reactstrap stays
  bundled, at the same version. What differs in the built files: `bundle.js` is a plain IIFE without the
  webpack runtime and without Babel's ES5 helpers (12 KB instead of 14 KB), and the classnames licence
  notice sits in the file instead of `bundle.js.LICENSE.txt`; the CSS has the same rules (only their
  order in the file differs). Leaving mix clears every open advisory in the build
  tooling (OSV on `yarn.lock`: 12 before, 0 after); none of it was installed with the module.
- Removed with mix: `webpack.mix.js`, `.babelrc`, `client/dist/mix-manifest.json` (nothing reads it),
  `bundle.js.LICENSE.txt`, and the committed `bundle.js.map` / `namedlinkfield.css.map` (no built file
  pointed at them, and they described the webpack output). The unused devDependency `bootstrap-sass` is
  gone.

## 2.1.7 (2026-11-17)

### Changed

- **Rebuilt the CMS field bundle with a current build toolchain** (#68, #69). The JS build
  dependencies now match the 3.x line, which clears the open security advisories in the build
  tooling (none of it is installed with the module). `client/dist/bundle.js` shrinks from 251 KB to
  14 KB: reactstrap 9.2 tree-shakes, so the unused react-dom and scheduler copies that 9.0 pulled in
  are gone. The field itself is unchanged; the files are identical to what 3.x already ships.

## 2.1.6 (2026-11-02)

### Fixed

- `$Link.URL` no longer escapes an `&` twice (it reached the page as `&amp;amp;`) (#52).
  `getURL()` returns the raw URL from every link type, and the template escapes it exactly once;
  `$Link.URL.RAW` gives the URL as stored.
- The scaffolded CMS field takes the title it is given, and adding a `NamedLinkFormField` under the
  name of the scaffolded one replaces it instead of throwing "a field called '<name>Title' appears
  twice" (#53). Placing or labelling the field no longer needs `removeByName()` first.
- `composer.json` now requires `silverstripe/cms` (`^4 || ^5`) and `silverstripe/admin` (`^1 || ^2`),
  which the field needs: it builds its page picker on `SiteTree` (#55). Every install that could
  use the field already had both, so no Silverstripe 4/5 install is dropped.

### Changed

- **PHP callers of `getURL()`** now receive the raw URL (before: HTML-escaped for the URL, Page and
  Email link types). Code that echoes it straight into HTML without escaping must escape it itself;
  templates need no change.

## 2.1.5 (2026-10-08)

### Fixed

- Picking a page in the Page tree now reloads the text-anchor dropdown with that page's anchors,
  without saving and reopening the record first (#43). DependentDropdownField bound its change
  handler to the TreeDropdownField's server-rendered placeholder input, which the admin's React
  render replaces; the module now listens on the live input (`client/src/js/legacy/LinkFormField.entwine.js`).
