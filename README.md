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
- Strona może składać się z sekcji: na jej ekranie edycji dodasz je, przesuniesz, ukryjesz i usuniesz. Sekcje są pokazywane pod polem *Content*.
- Blok wstawisz w treść przez `{{block kod}}`, a w layoucie:

```json
{"block": "footer.contact", "class": "Cosmos\\Cms\\UI\\Block\\CmsBlock", "component": "Cosmos_Cms::Content", "args": {"code": "contact"}}
```

- Motyw może zmienić jedną stronę handlem layoutu `cms_page_view_<adres>` (`/` zamienione na `_`).

## Własne typy sekcji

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

Szablon dostaje `$section` (`anchor()`, `name()`, `text('pole')`, `lines('pole')`), `$sections` (wszystkie widoczne sekcje strony), `$index` i `$block`. Bloki layoutu czytają tę samą listę przez `$block->pageData('sections')`. Nazwy pól zaczynające się od `section_` są zajęte.

**Treść to HTML wypisywany bez filtrowania** (także `<script>`). Uprawnienia *CMS pages* i *CMS blocks* dawaj tylko zaufanym osobom.

Testy: `composer install && composer check`.
