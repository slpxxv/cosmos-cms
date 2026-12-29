# slpxxv/cosmos-cms

Pages, a page builder and reusable content blocks for [Cosmos](https://github.com/slpxxv/cosmos).

## Installation

```bash
composer config repositories.cosmos-cms vcs https://github.com/slpxxv/cosmos-cms.git
composer require slpxxv/cosmos-cms:^0.1
php artisan cosmos:upgrade          # with React also: npm run build
```

Requires PHP 8.4 and `slpxxv/cosmos-framework` `^0.2`.

## Pages

- Admin area: *Content → Pages* and *Content → Blocks*.
- A page has its own address (changing it leaves a 301 redirect), a meta title and a description. It is included in the sitemap and the full page cache.
- The page with the address `home` is shown at `/`. A `/` route of the application takes precedence (in plain Laravel, remove it from `routes/web.php`).
- The page form has the sections *Content*, *Search Engine Optimization* and *Design*. Fields added by other modules (`etc/forms.php`) go to *Additional settings*.
- *Save & Duplicate* also makes a disabled copy of the page. *Save & Close* returns to the list.
- A theme can change a single page with the layout handle `cms_page_view_<address>` (`/` becomes `_`).

## Page Builder

*Edit with Page Builder* opens a full-screen editor with a live preview of the page.

- Drag elements onto the page, or click them to add. Edit text directly on the page; open the other settings with the sliders icon or a double click.
- Elements: Row, Columns, Tabs, Text, Heading, Buttons, Divider, HTML Code, Image, Video, Banner, Slider, Map (OpenStreetMap) and Block.
- Elements can be nested, but not inside an element of the same kind. A Row stands at the top level only.
- *Save as Template* stores the elements of a page, *Apply Template* puts them on another one.
- Nothing is published until the page is saved.
- HTML in the `content` field (older or imported pages) opens as an *HTML Code* element and is moved there on the first save from the builder.

## Blocks

Insert a block into content with `{{block code}}`, or into a layout:

```json
{"block": "footer.contact", "class": "Cosmos\\Cms\\UI\\Block\\CmsBlock", "component": "Cosmos_Cms::Content", "args": {"code": "contact"}}
```

## Translations

Texts are written in English; `i18n/pl.json` holds the Polish ones. They can be changed in *System → Configuration → Translations*. A script of the administration gets its texts from `UI/Block/ScriptTexts.php`: add a new `t('...')` there too, a test compares the lists.

## Custom Elements

A module adds an element with a class that lists its fields and template, registered in `etc/cms_sections.php`:

```php
final class QuoteSection extends SectionType
{
    public function code(): string { return 'quote'; }
    public function label(): string { return __('Quote'); }
    public function template(): string { return 'Acme_Blog::section/quote'; }
    public function fields(): array
    {
        return [FormField::make('text', __('Text'))->type('textarea')->rules(['required', 'string'])];
    }
}
```

```php
// etc/cms_sections.php
return [QuoteSection::class];
```

The template has a single root element and receives:

| Variable | Content |
|---|---|
| `$section` | the element: `anchor()`, `name()`, `text('field')`, `lines('field')` |
| `$sections` | visible top-level elements; layout blocks read the same list with `$block->pageData('sections')` |
| `$index` | position of the element |
| `$block` | rendering helpers |

Optional methods:

| Method | Purpose |
|---|---|
| `defaults()` | values of a new element |
| `group()` | heading in the list of elements |
| `icon()` | the inside of a 24×24 `<svg>` |
| `isStandalone()` | the element draws its own `<section>` and stands at the top level only |
| `slots()` | the element holds others; print them with `$block->column($section, $number, $count)` inside a tag with `{!! $block->slot($number) !!}` |

Add `{!! $block->editable($section, 'field') !!}` to a tag that prints a field to make its text editable on the page.

Other top-level elements are wrapped by the `Cosmos_Cms::section/wrapper` template, which a theme can override.

Field types: `text`, `textarea`, `richtext`, `code`, `number`, `email`, `color`, `toggle`, `select`, `image`.

## Security

**Content is HTML printed without filtering**, including `<script>`. Grant the *CMS pages* and *CMS blocks* permissions only to people you trust.

## Tests

```bash
composer install && composer check
```

## License

MIT, see [LICENSE.md](LICENSE.md).
