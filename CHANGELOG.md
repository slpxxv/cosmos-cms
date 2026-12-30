# Changelog

## Unreleased

Requires `slpxxv/cosmos-framework` `^0.2`.

- Polish translation of the pages, blocks and Page Builder, the storefront elements included.
- The texts of the Page Builder and page form scripts, and the messages of broken rules, can be translated.
- A new element gets an anchor without diacritics, so a translated name one with diacritics makes a readable address.
- The images and `{{block}}` blocks of a page are read in one query each. Images need the `findMany()` of the coming framework release; with an older one they are read one by one as before.
- Saving in Page Builder looks up images and block options once instead of once for each element.
- Elements of a page are inserted one depth of nesting at a time. The inserts no longer fire Eloquent model events of `SectionRecord`.
- The page edit screen reads the page fewer times.
- The page form and Page Builder look like the rest of the administration of framework 0.2.
