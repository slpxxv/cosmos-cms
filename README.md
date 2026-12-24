# slpxxv/cosmos-cms

Strony i bloki treści dla [Cosmos](https://github.com/slpxxv/cosmos).

## Instalacja

```bash
composer config repositories.cosmos-cms vcs https://github.com/slpxxv/cosmos-cms.git
composer require slpxxv/cosmos-cms:^0.1
php artisan cosmos:upgrade          # przy React także: npm run build
```

Wymaga `slpxxv/cosmos-framework` `^0.1`.

## Użycie

- Panel: *Content → Pages* i *Content → Blocks*.
- Strona ma własny adres (zmiana adresu zostawia 301), meta title i description, trafia do sitemap i full page cache.
- Strona o adresie `home` jest pokazywana na `/`. Trasa `/` aplikacji ma pierwszeństwo (w zwykłym Laravelu usuń ją z `routes/web.php`).
- Ekran strony ma sekcje *Content*, *Search Engine Optimization* i *Design*. Pola innych modułów (`etc/forms.php`) trafiają do *Additional settings*. *Save* ma też warianty *Save & Duplicate* (kopia jest wyłączona) i *Save & Close*.
- *Edit with Page Builder* otwiera edytor na pełny ekran. Elementy przeciąga się na żywy podgląd, teksty zmienia się bezpośrednio na stronie, resztę w ustawieniach elementu (ikona suwaków albo dwuklik). Zmiany publikuje dopiero *Save* strony.
- Elementy: Row, Columns, Tabs, Text, Heading, Buttons, Divider, HTML Code, Image, Video, Banner, Slider, Map (OpenStreetMap) i Block. Można je zagnieżdżać, ale nie w elemencie tego samego rodzaju; Row stoi tylko na najwyższym poziomie.
- *Save as Template* zapamiętuje zawartość strony, *Apply Template* wstawia ją na innej.
- HTML z pola `content` (starsze strony, import) edytor pokazuje jako element *HTML Code* i przejmuje przy pierwszym zapisie.
- Blok wstawisz w treść przez `{{block kod}}`, a w layoucie:

```json
{"block": "footer.contact", "class": "Cosmos\\Cms\\UI\\Block\\CmsBlock", "component": "Cosmos_Cms::Content", "args": {"code": "contact"}}
```

- Motyw może zmienić jedną stronę handlem layoutu `cms_page_view_<adres>` (`/` zamienione na `_`).

## Własne elementy

Moduł dodaje typ klasą z listą pól i szablonem, wymienioną w `etc/cms_sections.php`:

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

Szablon ma jeden element główny i dostaje `$section` (`anchor()`, `name()`, `text('pole')`, `lines('pole')`), `$sections` (widoczne elementy najwyższego poziomu), `$index` i `$block`. Bloki layoutu czytają tę samą listę przez `$block->pageData('sections')`.

Opcjonalnie: `defaults()` (wartości nowego elementu), `group()` (nagłówek na liście), `icon()` (wnętrze `<svg>` 24×24), `isStandalone()` (element sam rysuje `<section>` i stoi tylko na najwyższym poziomie), `slots()` (element mieści inne; szablon wypisuje je przez `$block->column($section, $numer, $ile)` w znaczniku z `{!! $block->slot($numer) !!}`). `{!! $block->editable($section, 'pole') !!}` w znaczniku z tekstem pozwala pisać na podglądzie. Pozostałe elementy najwyższego poziomu opakowuje szablon `Cosmos_Cms::section/wrapper`, który motyw może nadpisać.

Typy pól: `text`, `textarea`, `richtext`, `code`, `number`, `email`, `color`, `toggle`, `select`, `image`.

**Treść to HTML wypisywany bez filtrowania** (także `<script>`). Uprawnienia *CMS pages* i *CMS blocks* dawaj tylko zaufanym osobom.

Testy: `composer install && composer check`.

## Licencja

MIT, zobacz [LICENSE.md](LICENSE.md).
