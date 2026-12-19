<div align="center">

![Extension icon](Resources/Public/Icons/Extension.svg)

# TYPO3 extension `typo3_toolbox`

[![Supported TYPO3 versions](https://badgen.net/badge/TYPO3/14/orange)]()
[![License](https://poser.pugx.org/move-elevator/typo3-toolbox/license)](LICENSE.md)
[![last commit](https://img.shields.io/github/last-commit/move-elevator/typo3-toolbox)](https://github.com/move-elevator/typo3-toolbox/commits)

</div>

This extension provides several tools for TYPO3 integrators and developers.

## Features:
- Adds an event listener to minify HTML output
- Adds an event listener to add save and close button
- Adds a xClass for TYPO3 asset collector which will automatically render `noscript` tags beside CSS link tags, which can be adopted to optimize CSS preloading (see: https://web.dev/articles/defer-non-critical-css)
- Adds a view helper which can return the uid of the first content element on a page X
- Adds a CSS view helper that enables the rendering of a `noscript` variant and allows inline styles to be replaced by a key-value-based `inlineReplacements` option flag
- Adds a sentry middleware and frontend module ...
- Adds a custom TYPO3 page renderer template which removes some unnecessary spaces and changes the order of inline CSS injection
- Adds a backend avatar provider that assigns the move elevator logo to backend users with an `@move-elevator.de` email address (when no custom avatar is set)
- Adds two backend dashboard widgets (Welcome, End-of-Life) in a dedicated *move:elevator* widget group, plus `moveElevatorEditor` and `moveElevatorAdmin` dashboard presets
- Adds a reusable Fluid partial which preloads webfonts via `<link rel="preload">` in the page head
- Resolves `%env(...)%` placeholders in extension configuration on read, so secrets never end up in `config/system/settings.php`
- Adds Vite view helpers (`tb:vite.css`, `tb:vite.js`) on top of `praetorius/vite-asset-collector`, which inline the CSS of the first content element and preload the rest
- Adds a `CastUtility` to narrow untyped values (database rows, settings, Fluid arguments) for PHPStan level max
- Ships a PHPStan extension that types `$GLOBALS['TCA']` and `$GLOBALS['TYPO3_CONF_VARS']` for PHPStan level max

## Version support

| Extension version | TYPO3 | PHP      |
|-------------------|-------|----------|
| 3.x               | 14.3  | 8.4, 8.5 |
| 2.x               | 14.3  | 8.4, 8.5 |
| 1.x               | 13.4  | 8.4, 8.5 |

## Installation

### Composer

``` bash
composer require move-elevator/typo3-toolbox
```

## Configuration

### Sentry

Add the following environment variables to your `.env` file to configure Sentry:

```dotenv
SENTRY_DSN=''
SENTRY_ENVIRONMENT=''
SENTRY_RELEASE=''
```

If you want to use the Sentry frontend monitoring as well, you can use the shipped Sentry Monitoring Service JavaScript or just adopt this.

For example:

```
<f:asset.script
    defer="1"
    identifier="sentryMonitoringService"
    nonce="{f:security.nonce()}"
    priority="1"
    src="EXT:typo3_toolbox/Resources/Public/JavaScript/Service/SentryMonitoringService.min.js"
/>
```

Sentry monitoring is enabled by default for frontend and backend issue/ performance tracking, but can be disabled via the extension configuration if required.

Disable backend issue tracking:

```
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['typo3_toolbox']['sentryBackendEnabled'] = 0;
```

Disable frontend issue/ performance tracking:

```
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['typo3_toolbox']['sentryFrontendEnabled'] = 0;
```

## Documentation

### Content Minifier

The `ContentMinifierEventListener` automatically minifies the HTML output of all cacheable frontend pages. It hooks into the TYPO3 `AfterCacheableContentIsGeneratedEvent` and is active by default — no configuration required.

The listener delegates to `HtmlMinifier`, which minifies inline `<script>` and `<style>` bodies through `JavaScriptMinifier` and `StyleSheetMinifier` before applying the HTML rules. Script types other than JavaScript — `application/ld+json`, `importmap`, `speculationrules`, `text/x-template` — are never treated as code.

#### Optimizations

| Optimization                     | Description                                                                                                                                                                                                   |
|----------------------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| Minify inline JavaScript         | Removes `//` and `/* */` comments and squeezes whitespace around punctuation. String, template literal and regular expression content is preserved byte for byte, and linebreaks that automatic semicolon insertion depends on are kept |
| Minify inline CSS                | Removes `/* */` comments and squeezes whitespace around `{`, `}`, `;`, `,` and after `:`. Descendant combinators, `calc()` operators and string content are preserved                                          |
| Collapse whitespace              | Converts linebreaks, tabs, and multiple spaces into single spaces                                                                                                                                             |
| Remove inter-tag spaces          | Removes spaces between HTML tags (preserves inline tags: `a`, `b`, `strong`, `img`, `em`, `i`, `span`, `small`, `big`)                                                                                        |
| Fix self-closing tags            | Converts `" />` to `">` for HTML5 conformity                                                                                                                                                                  |
| Remove redundant type attributes | Strips `type="text/css"` from `<style>` and `type="text/javascript"` from `<script>` tags                                                                                                                     |
| Normalize class attributes       | Collapses multiple spaces within `class` attribute values                                                                                                                                                     |
| Minify JSON-LD schemas           | Re-encodes `<script type="application/ld+json">` content as compact JSON; removes invalid schemas                                                                                                             |
| Remove CKEditor data attributes  | Strips `data-list-item-id` attributes from `<li>` elements added by CKEditor 5 ([TYPO3#109002](https://forge.typo3.org/issues/109002), [CKEditor5#19006](https://github.com/ckeditor/ckeditor5/issues/19006)) |
| Trim tag content whitespace      | Removes leading/trailing whitespace inside `h1`–`h6`, `p`, `li`, `td`, `th`, `dt`, `dd`, `button`, and `label` tags                                                                                           |

### Backend Avatar

The `MoveElevatorAvatarProvider` automatically assigns the move elevator logo (`Resources/Public/Icons/me.svg`) as the backend avatar for any backend user whose email address ends with `@move-elevator.de`.

Personal avatars uploaded via the user settings always take precedence — the logo is only used as a fallback when no custom avatar is configured.

### Dashboard Widgets

The extension ships two backend dashboard widgets, grouped under the
*move:elevator* widget group. Two ready-made dashboard presets are provided:
`moveElevatorEditor` (Welcome) and
`moveElevatorAdmin` (both widgets plus the core `t3information` and
`sysLogErrors` widgets).

Widget options are configured at registration time. To adjust them for your
project, re-declare the widget service in your own `Configuration/Services.yaml`
and pass an `$options` array — the snippets below show the available options.

Every label, title and intro text accepts either a plain string or an `LLL:`
reference, so a project can localize its dashboard without changing code.

> Screenshots: _to be captured from a running instance._

#### Welcome (`typo3ToolboxWelcome`)

The personalized entry point of a project dashboard: a time-of-day greeting for
the current backend user (real name, falling back to the username), an optional
intro text, and any number of typed cards. Renders with zero configuration.

| Option            | Type       | Default                | Description                                                        |
|-------------------|------------|------------------------|--------------------------------------------------------------------|
| `emoji`           | `string`   | `👋`                   | Shown before the greeting. Set to an empty string to omit it.       |
| `intro`           | `string`   | –                      | Intro paragraph below the greeting.                                 |
| `branding.enabled`| `bool`     | `true`                 | Whether the footer logo and claim are shown.                        |
| `branding.logo`   | `string`   | move:elevator logo     | `EXT:` resource path, or any URL/path used as-is.                    |
| `branding.claim`  | `string`   | `move:elevator`        | Text next to the logo.                                              |
| `branding.url`    | `string`   | `https://www.move-elevator.de/` | Link target of logo and claim, opened in a new tab. Set to an empty string to render the claim as plain text. |
| `cards`           | `array`    | `[]`                   | Cards to render, see below.                                         |

Each card has a `type` and an optional `title`:

- **`contact`** — a contact person: `name` (required), `role`, `image`, and
  `channels` of type `email`, `phone` or `mobile`. The `mailto:`/`tel:` href is
  built from the value, so a number can be written the way it should be read
  (`+49 170 12 34 56` → `tel:+49170123456`).
- **`links`** — a link collection; each link takes `label` plus **either** `url`
  **or** a backend `module` route (with optional `params`) and an optional `icon`.
  Links whose module route does not exist are skipped rather than rendered dead.
- **`custom`** — raw HTML for anything the typed cards do not cover. It is
  rendered unescaped, so only ever feed it deployed configuration, never user
  input.

Misconfiguration fails fast with the exact config path, e.g.
`cards.0.channels.1.type: unknown channel type "fax"`.

```yaml
services:
  MoveElevator\Typo3Toolbox\Widget\WelcomeWidget:
    arguments:
      $options:
        emoji: '🚀'
        intro: 'LLL:EXT:my_sitepackage/Resources/Private/Language/be.xlf:dashboard.intro'
        branding: { logo: 'EXT:my_sitepackage/Resources/Public/Icons/logo.svg', claim: 'Acme Corp', url: 'https://acme.example' }
        cards:
          - type: contact
            title: 'Your contact'
            name: 'Jane Doe'
            role: 'Project lead'
            image: 'EXT:my_sitepackage/Resources/Public/Images/jane.jpg'
            channels:
              - { type: email, value: 'jane@example.com' }
              - { type: mobile, value: '+49 170 12 34 56' }
          - type: links
            title: 'Handy links'
            links:
              - { label: 'Style guide', url: 'https://example.com/styleguide', icon: 'actions-book-open' }
              - { label: 'List view', module: 'records', params: { id: 1 } }
          - type: custom
            html: '<p>Deployment freeze until Monday.</p>'
    tags:
      - name: dashboard.widget
        identifier: typo3ToolboxWelcome
        groupNames: 'moveElevator'
        title: 'LLL:EXT:typo3_toolbox/Resources/Private/Language/locallang_be.xlf:widgets.welcome.title'
        description: 'LLL:EXT:typo3_toolbox/Resources/Private/Language/locallang_be.xlf:widgets.welcome.description'
        iconIdentifier: 'actions-heart'
        height: 'medium'
        width: 'medium'
```

#### End-of-Life (`typo3ToolboxEndOfLife`)

An admin-facing lifecycle overview: one segmented timeline bar per component on
a shared time axis with a "today" marker, including TYPO3 ELTS awareness.
Lifecycle data is read from [endoflife.date](https://endoflife.date), cached for
24h; a stale copy is kept indefinitely as a fallback, so API outages never break
the dashboard. Hovering a segment reveals its phase and date range (e.g.
`Security support: 2027-04-30 – 2028-10-31`); an open end reads as `open`, a
boundary the API reports as reached without a date as `unknown`.

**TYPO3, PHP and the database are detected automatically.** The database comes
from the default Doctrine connection: MariaDB and MySQL are tracked per
`major.minor`, PostgreSQL per `major`; SQLite and unrecognized platforms are
skipped, since they have no support lifecycle worth warning about. A database
that cannot be reached simply contributes no bar.

Everything else — Node.js, Solr, … — has to be listed under `components`:

```yaml
components:
  - { product: 'nodejs', version: '22' }
```

The phase colors run green → amber → orange, followed by a hatched section once
support has run out. Extended support is deliberately *not* red: being in it is a
lifecycle state, not an error. Red is reserved for the badges that really do
demand action ("ELTS required", "End of life"). The final section is hatched
rather than a flat grey so it does not read as a fourth phase.

Note that "extended support" is the generic lifecycle phase as endoflife.date
reports it — MariaDB, for instance, genuinely has one until 2033. Only the
*badges* speak of ELTS, since that is TYPO3's own paid programme.

| Option                 | Type    | Default                    | Description                                                                    |
|------------------------|---------|----------------------------|--------------------------------------------------------------------------------|
| `components`           | `array` | `[]`                       | Additional components, each `{ product, version, eltsContract?, label? }`. Also overrides an auto-detected product of the same id. |
| `warningThresholdDays` | `int`   | `180`                      | Show an early warning when free security support ends within this many days.   |
| `timeWindow.from`      | `string`| `-1 year`                  | Axis start — relative (e.g. `-1 year`) or absolute (`YYYY-MM-DD`).             |
| `timeWindow.to`        | `string`| `+4 years`                 | Axis end — relative or absolute.                                              |

`product` is an [endoflife.date](https://endoflife.date) product id (e.g.
`typo3`, `php`, `nodejs`). Set `eltsContract: true` on a component to signal that
an ELTS contract exists: inside the ELTS phase this renders a neutral
"ELTS active until …" badge instead of the red "ELTS required" badge. Listing an
auto-detected product (`typo3`, `php`, or the database) explicitly overrides its
detected entry — e.g. to flag an ELTS contract, or to pin a database version that
detection gets wrong behind a proxy.

```yaml
services:
  MoveElevator\Typo3Toolbox\Widget\EndOfLifeWidget:
    arguments:
      $options:
        warningThresholdDays: 120
        timeWindow: { from: '-1 year', to: '+4 years' }
        components:
          - { product: 'typo3', version: '13', eltsContract: true }
          - { product: 'nodejs', version: '22' }
    tags:
      - name: dashboard.widget
        identifier: typo3ToolboxEndOfLife
        groupNames: 'moveElevator'
        title: 'LLL:EXT:typo3_toolbox/Resources/Private/Language/locallang_be.xlf:widgets.endOfLife.title'
        description: 'LLL:EXT:typo3_toolbox/Resources/Private/Language/locallang_be.xlf:widgets.endOfLife.description'
        iconIdentifier: 'content-widget-chart-bar'
        height: 'medium'
        width: 'large'
```

> **Permissions:** the End-of-Life widget has no hard permission check in code.
> Restrict it to administrators (or specific groups) via the *Allowed dashboard
> widgets* setting of the relevant backend user groups.

### Font Preload

The partial `Resources/Private/Partials/PageView/FontPreload.html` renders one `<link rel="preload">` tag per webfont into the page head. It replaces the boilerplate of an `<f:for>` loop wrapped in `<f:page.headerData>` that would otherwise be repeated in every project.

#### Setup

The extension does not register its partial path itself, since it cannot know how a project builds its page object. Add it once per project.

For a `PAGEVIEW` page object, register the extension's `Resources/Private/` directory — `PAGEVIEW` derives its template, partial and layout paths from `paths`:

```
page.10.paths.1 = EXT:typo3_toolbox/Resources/Private/
```

For a `FLUIDTEMPLATE` page object, register the partial directory directly:

```
page.10.partialRootPaths.1 = EXT:typo3_toolbox/Resources/Private/Partials/
```

Fluid resolves the highest index first, so a low index keeps the project's own partials in charge and lets it override `PageView/FontPreload` with its own copy.

#### Usage

```html
<f:render partial="FontPreload" arguments="{
    path: 'EXT:site_package/Resources/Public/Fonts/',
    fonts: {
        0: 'barlow-condensed-v13-latin-regular.woff2',
        1: 'barlow-condensed-v13-latin-500.woff2',
        2: 'barlow-v13-latin-regular.woff2',
        3: 'instrument-serif-v5-latin-italic.woff2'
    }
}"/>
```

#### Arguments

| Argument          | Type       | Default      | Description                                                                                |
|-------------------|------------|--------------|--------------------------------------------------------------------------------------------|
| `fonts`           | `string[]` | required     | Font files to preload, each one prefixed with `path`                                       |
| `path`            | `string`   | `''`         | Base path prepended to every font file, e.g. `EXT:site_package/Resources/Public/Fonts/`     |
| `type`            | `string`   | `font/woff2` | MIME type rendered as the `type` attribute                                                 |
| `crossorigin`     | `string`   | `anonymous`  | `crossorigin` attribute value, required so the preloaded font is reused by the font loader  |
| `useCacheBusting` | `bool`     | `false`      | Whether to append a cache buster to the resource URI                                       |

Arguments are declared via `<f:argument>`, so omitting `fonts` raises a `MissingArgumentException` instead of silently rendering nothing.

### Vite assets

`tb:vite.css` and `tb:vite.js` add the CSS and JavaScript of components and content elements
built by Vite. They use the manifest and the dev server settings of
[`praetorius/vite-asset-collector`](https://github.com/s2b/vite-asset-collector)
(`EXTENSIONS/vite_asset_collector`).

`tb:vite.css`:

- With the dev server, the dev server delivers the stylesheet (hot reload).
- Otherwise the CSS is inlined into the `<head>` when `critical="true"` is set or the content
  element in `data` is the first one on the page. Relative `url()` references are rewritten
  to absolute paths.
- Every other stylesheet is added with `rel="preload" as="style" data-js="preloaded-style"`
  plus a `<noscript>` fallback. The project's frontend switches these links to
  `rel="stylesheet"`, e.g. `document.querySelectorAll('[data-js="preloaded-style"]').forEach(link => { link.rel = 'stylesheet' })`.

`tb:vite.js` adds the entry as a module script without its CSS (that is left to `tb:vite.css`) and
a `modulepreload` for every chunk it imports.

```html
<tb:vite.css identifier="Button" type="component" critical="true"/>
<tb:vite.css identifier="Splide" type="vendor" data="{data}"/>
<tb:vite.css identifier="Hero" type="contentblock" block="heroHeader" data="{data}"/>
<tb:vite.css identifier="Critical" entry="EXT:site/Resources/Private/Scss/Critical.scss" critical="true"/>

<tb:vite.js identifier="Accordion"/>
<tb:vite.js identifier="FormFileService" type="service"/>
<tb:vite.js block="eventList"/>
<tb:vite.js entry="EXT:site/Resources/Private/TypeScript/Index.ts"/>
```

| Argument     | View helper | Description                                                                                     |
|--------------|-------------|-------------------------------------------------------------------------------------------------|
| `identifier` | css, js     | Fills `{identifier}` in the entry pattern. Required for `tb:vite.css` (asset collector identifier) |
| `type`       | css, js     | Entry pattern to use. `tb:vite.js` defaults to `contentblock` when `block` is set, else `component` |
| `block`      | css, js     | Content block folder name, fills `{block}` in the entry pattern                                  |
| `entry`      | css, js     | Explicit Vite entrypoint, overrides `type`, `identifier` and `block`                             |
| `data`       | css         | Content element record (array or record object) with `uid`, `pid`, `colPos`, `sys_language_uid` |
| `critical`   | css         | Always inline the stylesheet                                                                     |

#### Entry patterns

The entry is derived from a pattern per asset (`css`, `js`) and type. The toolbox ships no
defaults, so every project configures the types its templates use in `config/system/settings.php`
or `additional.php`. `{identifier}` and `{block}` are replaced by the view helper arguments, and the
type names are free to choose:

```php
'EXTENSIONS' => [
    'typo3_toolbox' => [
        'vite' => [
            'css' => [
                'component' => 'EXT:site/Resources/Private/Scss/Components/{identifier}.scss',
                'vendor' => 'EXT:site/Resources/Private/Scss/Vendor/{identifier}.scss',
                'contentblock' => 'EXT:site/ContentBlocks/ContentElements/{block}/assets/frontend.scss',
            ],
            'js' => [
                'component' => 'EXT:site/Resources/Private/TypeScript/Components/{identifier}.ts',
                'service' => 'EXT:site/Resources/Private/TypeScript/Service/{identifier}.ts',
                'contentblock' => 'EXT:site/ContentBlocks/ContentElements/{block}/assets/frontend.ts',
            ],
        ],
    ],
],
```

With this configuration the calls above resolve to:

| Call                                                          | Entry                                                               |
|---------------------------------------------------------------|---------------------------------------------------------------------|
| `<tb:vite.css identifier="Button" type="component"/>`         | `EXT:site/Resources/Private/Scss/Components/Button.scss`            |
| `<tb:vite.css identifier="Splide" type="vendor"/>`            | `EXT:site/Resources/Private/Scss/Vendor/Splide.scss`                |
| `<tb:vite.css identifier="Hero" type="contentblock" block="heroHeader"/>` | `EXT:site/ContentBlocks/ContentElements/heroHeader/assets/frontend.scss` |
| `<tb:vite.js identifier="Accordion"/>`                        | `EXT:site/Resources/Private/TypeScript/Components/Accordion.ts`     |
| `<tb:vite.js identifier="FormFileService" type="service"/>`   | `EXT:site/Resources/Private/TypeScript/Service/FormFileService.ts`  |
| `<tb:vite.js block="eventList"/>`                             | `EXT:site/ContentBlocks/ContentElements/eventList/assets/frontend.ts` |

A type without a configured pattern throws an exception. Calls with `entry` need no pattern.

#### Keeping an existing namespace

Projects that already use their own `me:css` / `me:js` view helpers can keep their templates. They
delete their own view helpers and add the toolbox namespace in front of their own in
`Configuration/Fluid/Namespaces.php`:

```php
return [
    'me' => ['MoveElevator\\Typo3Toolbox\\ViewHelpers\\Vite', 'MoveElevator\\Site\\ViewHelpers'],
];
```

### CastUtility

`MoveElevator\Typo3Toolbox\Utility\CastUtility` narrows `mixed` values, e.g. from database rows,
settings, form definitions or Fluid arguments, without `@var` annotations. Scalars and `null` are
cast like a plain PHP cast. Arrays and objects, which PHP would cast to a meaningless result, return
the default.

| Method                                    | Returns                                                  |
|-------------------------------------------|----------------------------------------------------------|
| `toInt(mixed $value, int $default = 0)`   | `int`                                                    |
| `toFloat(mixed $value, float $default = 0.0)` | `float`                                              |
| `toString(mixed $value, string $default = '')` | `string`, also for `\Stringable` objects            |
| `toArray(mixed $value)`                   | the array itself, otherwise `[]`                         |
| `toRecord(mixed $value)`                  | `array<string, mixed>` with string keys only, otherwise `[]` |

### PHPStan extension

PHPStan only knows `$GLOBALS` as `array<mixed>`, so every `$GLOBALS['TCA']` and
`$GLOBALS['TYPO3_CONF_VARS']` access fails on level max. The toolbox ships
`MoveElevator\Typo3Toolbox\PHPStan\GlobalConfigurationTypeExtension`, which types these arrays as
nested configuration.

With [`phpstan/extension-installer`](https://github.com/phpstan/extension-installer) it is
registered automatically. Otherwise include it in the project's `phpstan.neon`:

```neon
includes:
    - vendor/move-elevator/typo3-toolbox/Configuration/PHPStan/extension.neon
```

### Environment placeholders in extension configuration

TYPO3 writes `$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']` back to `config/system/settings.php`
whenever it synchronizes extension configuration, e.g. during `typo3 extension:setup` or when
settings are saved in the Install Tool. A secret merged into `EXTENSIONS` from `additional.php`
therefore ends up in plain text in `settings.php`.

Keep an `%env(...)%` placeholder in `settings.php` instead and drop the override from
`additional.php`:

```php
'EXTENSIONS' => [
    'typo3_image_compression' => [
        'apiKey' => '%env(TINY_IMG_API_KEY)%',
    ],
],
```

The toolbox replaces the core `ExtensionConfiguration` service with
`EnvAwareExtensionConfiguration`, which resolves the placeholders in the return value of `get()`.
`$GLOBALS` and `settings.php` keep the placeholder, so every write-back stores the placeholder
again. The placeholder may also be part of a value, e.g. `https://%env(API_HOST)%/v1`. A missing
environment variable resolves to an empty string.

Extensions benefit as long as they read their configuration through
`ExtensionConfiguration::get()`, injected or via `GeneralUtility::makeInstance()`. Code that reads
`$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']` directly gets the unresolved placeholder. The Install
Tool shows the placeholder as well, since it runs without the toolbox services.

### Middlewares

| Middleware            | Path/ Parameter   | Description                                                                |
|-----------------------|-------------------|----------------------------------------------------------------------------|
| SentryMiddleware      | /api/sentry       | Returns sentry environment data as json which is consumed in the frontend. |

The route only answers at the root of the TYPO3 installation, which may be a subpath (e.g. a feature
branch deployment under `https://stage.example.com/<branch>/api/sentry`). The Sentry Monitoring
Service derives that root from its own script URL.

### TypoScript

The extension ships a site set (`Toolbox`) that includes the following TypoScript configuration:

- **Admin Panel** (`Config.typoscript`): Enables the TYPO3 admin panel and sets the custom page renderer template.

### Page TSconfig

The site set also provides default Page TSconfig via `page.tsconfig`:

- **TCEMAIN** (`TCEMAIN.tsconfig`): Configures default user/group permissions and table-specific copy behavior for `pages` and `tt_content` (disables prepending "[Translate to...]" on copy, keeps copied elements visible).
- **Clipboard** (`Mod.tsconfig`): Enables the clipboard in the web list module.
- **Link Validator** (`Extensions/LinkValidator.tsconfig`): Enables validation for `db`, `file` and `external` link types and sets a 10-second timeout for external link validation.

### User TSconfig

The extension provides a default `user.tsconfig` that configures the admin panel modules:

- Enabled: `cache`, `edit`, `preview`
- Disabled: `debug`, `info`, `publish`, `tsdebug`

## Upgrade to 3.0

- `praetorius/vite-asset-collector` is now a dependency of the toolbox and gets installed in every
  project.
- The deprecated `useNonce` argument of `tb:asset.css` is removed. Use `csp` instead.
- Projects that switch from their own `CastUtility` to the toolbox one: `toInt()` and `toFloat()`
  now cast every scalar and `null` like PHP does. A non-numeric string or `null` returns `0`
  instead of the given default.
- Projects that switch to the toolbox PHPStan extension remove their own
  `GlobalConfigurationTypeExtension` and its `services` entry from `phpstan.neon`.

## License

This project is licensed
under [GNU General Public License 2.0 (or later)](LICENSE.md).
