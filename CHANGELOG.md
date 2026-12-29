# Changelog

## Unreleased

- The images and `{{block}}` blocks of a page are read in one query each. Images need the `findMany()` of the coming framework release; with an older one they are read one by one as before.
- Saving in Page Builder looks up images and block options once instead of once for each element.
- Elements of a page are inserted one depth of nesting at a time. The inserts no longer fire Eloquent model events of `SectionRecord`.
- The page edit screen reads the page fewer times.
