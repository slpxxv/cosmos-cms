# slpxxv/cosmos-cms

Strony i bloki treści dla [Cosmos](https://github.com/slpxxv/cosmos).

## Instalacja

```bash
composer config repositories.cosmos-cms vcs git@github.com:slpxxv/cosmos-cms.git
composer require slpxxv/cosmos-cms
php artisan cosmos:upgrade          # przy React także: npm run build
```

Wymaga `slpxxv/cosmos-framework` `^0.1`.

## Użycie

- Panel: *Content → Pages* i *Content → Blocks*.
- Strona ma własny adres (zmiana adresu zostawia 301), meta title i description, trafia do sitemap i full page cache.
- Strona o adresie `home` jest pokazywana na `/`. Trasa `/` aplikacji ma pierwszeństwo (w zwykłym Laravelu usuń ją z `routes/web.php`).
- Ekran strony ma grupy *General*, *Content*, *Search engine optimization* i *Design*. Pola innych modułów (`etc/forms.php`) trafiają do *Additional settings*.
- *Edit with Page Builder* w grupie *Content* otwiera edytor: elementy przeciąga się na żywy podgląd, a zapis publikuje całość naraz. Elementy: wiersz z kolumnami, nagłówek, tekst, obraz, przycisk, linia, wideo, HTML i blok CMS. Elementy są pokazywane pod polem *Content*.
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

Opcjonalnie: `defaults()` (wartości nowego elementu), `group()` (nagłówek na liście), `isStandalone()` (element sam rysuje `<section>` i stoi tylko na najwyższym poziomie). Pozostałe elementy najwyższego poziomu opakowuje szablon `Cosmos_Cms::section/wrapper`, który motyw może nadpisać.

Typy pól: `text`, `textarea`, `richtext`, `code`, `number`, `email`, `color`, `toggle`, `select`, `image`.

**Treść to HTML wypisywany bez filtrowania** (także `<script>`). Uprawnienia *CMS pages* i *CMS blocks* dawaj tylko zaufanym osobom.

Testy: `composer install && composer check`.
