# slpxxv/cosmos-cms

Strony i bloki treści dla [Cosmos](https://github.com/slpxxv/cosmos).

## Instalacja

```bash
composer config repositories.cosmos-cms vcs git@github.com:slpxxv/cosmos-cms.git
composer require slpxxv/cosmos-cms
php artisan cosmos:upgrade          # przy React także: npm run build
```

Rdzeń wymagany w wersji `^1.0`.

## Użycie

- Panel: *Content → Pages* i *Content → Blocks*.
- Strona ma własny adres (zmiana adresu zostawia 301), meta title i description, trafia do sitemap i full page cache.
- Strona o adresie `home` jest pokazywana na `/`. Trasa `/` aplikacji ma pierwszeństwo (w zwykłym Laravelu usuń ją z `routes/web.php`).
- Blok wstawisz w treść przez `{{block kod}}`, a w layoucie:

```json
{"block": "footer.contact", "class": "Cosmos\\Cms\\UI\\Block\\CmsBlock", "component": "Cosmos_Cms::Content", "args": {"code": "contact"}}
```

- Motyw może zmienić jedną stronę handlem layoutu `cms_page_view_<adres>` (`/` zamienione na `_`).

**Treść to HTML wypisywany bez filtrowania** (także `<script>`). Uprawnienia *CMS pages* i *CMS blocks* dawaj tylko zaufanym osobom.

Testy: `composer install && composer test`.
