# A link field (with title) for SilverStripe

A single inline link field which allows users to set a title/name for the link,
and select
 - a page + optional text-anchor from the site tree
 - a file from the assets dir
 - an e-mail address (mailto link)
 - define a custom URL to link to
 - or enter a shortcode

<img width="1069" height="114" alt="namedlinkfield" src="https://github.com/user-attachments/assets/4ee67dd7-9e0d-40d9-b2b0-bfb508275db2" />

## Usage
```php
use Restruct\SilverStripe\ORM\FieldType\NamedLinkField;
use Restruct\SilverStripe\Forms\NamedLinkFormField;

...

private static $db = array(
    'NextAction' => NamedLinkField::class,
);

...

public function getCMSFields()
{
    $fields = parent::getCMSFields();

    $fields->insertBefore(
        "Content",
        NamedLinkFormField::create('ActionButton')
    );

    return $fields;
}
```

## TODO
* Check source-class-HtmlEditorField_Toolbar.html#_LinkForm for inline uploading of files etc
* Make translatable/i18n

## This branch

`v2` is the maintenance line: Silverstripe 4 and 5, module versions `2.1.x`. It receives security and
bug fixes until Silverstripe 5 reaches end of life in April 2027. New work goes on `main` (`3.x`,
Silverstripe 6).

Silverstripe 4 reached end of life in April 2025. It is still allowed by `composer.json` so existing
installs keep working, but it is **not tested** - CI runs Silverstripe 5 only.

## Running the tests

The module needs a host Silverstripe project. Require it there through a Composer **path repository
with `symlink: true`** - `/tests` is `export-ignore`, so a dist or mirrored install has no tests -
add its test namespace to the host's `autoload-dev`, then (the path must precede `flush=1`):

```bash
vendor/bin/phpunit vendor/restruct/silverstripe-namedlinkfield/tests flush=1
```

## Building the front-end assets

The built CSS and JS in `client/dist/` are committed, so installing the module needs no Node
tooling. To change them, edit `client/src/` and rebuild with [Vite](https://vite.dev), from a
checkout of the module (Node `^20.19` or `>=22.12`; the lockfile is `yarn.lock`):

```bash
yarn install
yarn build    # minified, what gets committed
yarn dev      # unminified, with inline source maps
yarn watch    # as dev, rebuilding on every change
```

This build moved from Laravel Mix to Vite. The old commands and their replacements, run in the
module root (Node `^20.19` or `>=22.12`, the range Vite 8 needs):

| Was (mix) | Now (Vite) | What it does |
|---|---|---|
| `yarn prod` / `yarn production` | `yarn build` (`yarn production` still works) | production build into `client/dist` (minified, what gets committed) |
| `yarn dev` / `yarn development` | `yarn dev` (`yarn development` still works) | development build (unminified, inline source maps) |
| `yarn watch` | `yarn watch` | rebuild on change |

`build-assets.mjs` holds the build configuration. The output names (`client/dist/js/bundle.js`,
`client/dist/css/namedlinkfield.css`) are fixed, because `_config/config.yml` loads them by path.
Commit `client/src` and `client/dist` together, built with `yarn build`.
