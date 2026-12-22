# Release Notes

## 2.0.1

- A form without an image yet (a new resource) shows "Add the image first: the tags are placed on it." instead of
  the red error "The image could not be loaded.", which is kept for an image that fails to load.

## 2.0.0 (unreleased)

- Requires PHP 8.2+, Laravel 12 or 13 and Nova 5.
- Nova 5: the delete icon uses laravel-nova-ui (Heroicons v2), `Errors` comes from `laravel-nova`
  (Nova 5 removed form-backend-validation), signatures match Nova 5's `Field` (`resolve(): void`).
- Fixed: removing a tag and adding another gave two rows the same key and attribute (Vue reused the wrong
  row; errors went to the wrong row). Rows keep their own key and are renumbered.
- Fixed: `minRows()` added no rows (the stored rows replaced them on mount).
- Fixed: an image that cannot be loaded (or from another host, CORS) left the field loading forever; the
  image is checked with an `<img>` now, and a translatable message is shown.
- Fixed: the index showed the length of the stored JSON string; it shows the number of tags.
- Fixed: a request without the field (hidden, readonly) set the attribute to null; an array (API client)
  crashed `json_decode()`.
- Fixed: nova-translatable event listeners were never removed; `Nova` and `Validator` facade aliases are
  no longer needed; static closures in tag fields no longer become null.
- Layout subclasses of whitecube/nova-flexible-content are validated too.
- Build: Vite 8 instead of Laravel Mix; README usage.
- Tests: PHPUnit (on a Nova stub), a JSDOM test of the built field with the real laravel-nova-ui, CI.

## [1.0.0] - xxx-xx-xx

- First version
