# Changelog

## [Unreleased]

## 3.1.4 (2026-12-10)

### Changed

- **The CMS field's CSS and JS are built with Vite 8 instead of laravel-mix 6** (`build-assets.mjs`,
  `yarn build`; see README "Building the front-end assets"). Build tooling only: the output keeps its
  names and paths (`client/dist/js/bundle.js`, `client/dist/css/namedlinkfield.css`), the same admin
  globals stay external (jQuery, React, Injector, FieldHolder) and reactstrap stays bundled, at the same
  version. What differs in the built files: `bundle.js` is a plain IIFE without the webpack runtime and
  without Babel's ES5 helpers (12 KB instead of 14 KB), the classnames licence notice sits in the file
  instead of `bundle.js.LICENSE.txt`, and the CSS minifier writes `flex:1 1 auto` / `flex:0 0 auto` as
  `flex:auto` / `flex:none`. Leaving mix clears every open advisory in the build tooling (OSV on
  `yarn.lock`: 12 before, 0 after); none of it was installed with the module.
- Removed with mix: `webpack.mix.js`, `.babelrc`, `client/dist/mix-manifest.json` (nothing reads it),
  `bundle.js.LICENSE.txt`, and the committed `bundle.js.map` / `namedlinkfield.css.map` (no built file
  pointed at them, and they described the webpack output). The unused devDependency `bootstrap-sass` is
  gone.

## 3.1.3 (2026-11-30)

### Fixed

- The field's parts sit in two rows, each edge to edge with the field's description (product owner's review,
  2026-11-30): the title and the type (the type as wide as its label and selected option; alone, as in a field
  without a title input, it fills the row), then the chosen target filling the row (page tree and anchor 3:2).
  Every sub-label stays on one line in front of its control. In a field without a title input and with two
  types (a canonical page/URL picker) the type label wrapped, the dropdown was cut off and the page tree sat
  left of and wider than it. Same at a 1200 and a 1650 px window. Styles only (`client/src/scss/namedlinkfield.scss`,
  rebuilt into `client/dist`), for the server-rendered field; React forms keep their layout.

## 3.1.2 (2026-11-30)

### Fixed

- The link type dropdown is as wide as its label and its selected option need (at least 30% of the row), and
  its label stays on one line. A fixed 30% cut the selected option off ("Een pagina va...") and wrapped a
  longer label onto two lines once the type was alone on its row, as in a field with fewer types. Next to
  the title (70%) it stays at 30% while that is enough; when it needs more it moves under the title. Styles only
  (`client/src/scss/namedlinkfield.scss`, rebuilt into `client/dist`), for the page editor and React forms.

## 3.1.1 (2026-11-30)

### Fixed

- A subclass of `NamedLinkFormField` keeps the field's layout: its page tree was as narrow as its content
  (a page title with its path wrapped onto two lines), as were the other inputs. `FormField::Type()` derives the
  holder's type class from the class name, and the stylesheet lays the inputs out under `.namedlinkform`;
  `Type()` now always returns `namedlinkform`, in the page editor and in React forms alike.

## 3.1.0 (2026-11-28)

### Added

- `NamedLinkFormField::setAllowedLinkTypes(array $types)` and the config default
  `allowed_link_types` limit the link types a field offers, using the existing type keys (`Page`,
  `URL`, `File`, `Email`, `Shortcode`) (#70). The dropdown lists only those; with a single type it
  is hidden. A submitted type that is not allowed fails validation. A stored link of a type that
  is no longer allowed is shown read-only with a notice and left unchanged on save, so nothing is
  lost silently. Works in the page editor (server-rendered field) and in React forms
  (`client/src/js/components/NamedLinkFormField.js`, rebuilt into `client/dist`).

## 3.0.5 (2026-11-02)

### Fixed

- `$Link.URL` no longer escapes an `&` twice (it reached the page as `&amp;amp;`) (#52).
  `getURL()` returns the raw URL from every link type, and the template escapes it exactly once;
  `$Link.URL.RAW` gives the URL as stored.
- The scaffolded CMS field takes the title it is given, and adding a `NamedLinkFormField` under the
  name of the scaffolded one replaces it instead of throwing "a field called '<name>Title' appears
  twice" (#53). Placing or labelling the field no longer needs `removeByName()` first.
- `composer.json` now requires `silverstripe/cms` (`^6`) and `silverstripe/admin` (`^3`),
  which the field needs: it builds its page picker on `SiteTree` (#55). Every install that could
  use the field already had both, so no Silverstripe 6 install is dropped.

### Changed

- **PHP callers of `getURL()`** now receive the raw URL (before: HTML-escaped for the URL, Page and
  Email link types). Code that echoes it straight into HTML without escaping must escape it itself;
  templates need no change.

## 3.0.4 (2026-10-08)

### Fixed

- Picking a page in the Page tree now reloads the text-anchor dropdown with that page's anchors,
  without saving and reopening the record first (#43). DependentDropdownField bound its change
  handler to the TreeDropdownField's server-rendered placeholder input, which the admin's React
  render replaces; the module now listens on the live input (`client/src/js/legacy/LinkFormField.entwine.js`).
