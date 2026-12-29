# Studio UI smoke test

Run from the repository root with Node.js, Playwright and Chrome installed:

```powershell
$env:PLAYWRIGHT_MODULE = 'path/to/node_modules/playwright'
$env:FABRIC_JS_PATH = 'path/to/fabric-5.3.0.min.js'
node tests/studio-smoke.cjs
node tests/appearance-preview.cjs
node tests/team-smoke.cjs
node tests/order-client.cjs
php tests/order-flow.php
```

`PLAYWRIGHT_MODULE` is optional when `playwright` resolves normally. `CHROME_PATH` optionally selects a Chrome executable. Fabric is the same 5.3.0 browser dependency already loaded by the plugin.

The test runs the actual frontend template, stylesheet and editor code in a browser with an in-memory product/catalog and mocked REST responses. It checks the tool panels, inline colour and size choice (several sizes require an explicit choice, the cart button explains what is missing), the text field, layers, history, stable object positions across viewport changes, the back-side offer with its surcharge, preview mode, templates with confirmation, cart failure recovery and success, theme colours, touch targets and responsive access at 1440, 1024, 768, 390 and 320 pixels. Screenshots go to the ignored `tmp/ui-qa` directory. No live shop or customer data is accessed.

This does not replace a WordPress/WooCommerce integration test of admin persistence, live product data, pricing, or successful checkout.

Mobile coverage also checks the five-tab bar (AI tools switched off) without horizontal scrolling, that an open bottom sheet never covers the tab bar, the top cart button opening the order summary with final cart submission and bulk ordering, cold-start prices (including numeric-only data without the desktop price container), centred icons under theme button padding, restoring an unfinished design from the browser after a reload, the edit button on the selected object's corner (opens the formatting sheet with the text field, without moving the object), and that with a theme header above the designer the stage still ends at the tab bar so the selection toolbar is visible without scrolling, and that a theme wrapper with a transform (e.g. for a sliding menu) does not push the tab bar and sheets off the screen.

The appearance test uses the real admin preview markup and script with form fixtures. It verifies changing primary/secondary colors, square corners, and restoring defaults without submitting a form.

The team designer test (`team-smoke.cjs`) needs PHP on the path (or `PHP_BINARY`): `tests/render-team-page.php` renders the real `/csapatruha-tervezo/` template with the module's own settings code and admin-style choice texts and a large image below the cards. It then runs that template, stylesheet and script with an in-memory catalog and a mocked order endpoint. It checks the mode choice, the work-only presets, the logo preset (file chooser, 9×9 cm at the left chest), editing a back text that keeps its preset width, the print price groups, the colour × size quantities with the discount on product + print, the contrast warning, cart failure and success with the full request body (rows, per-colour previews, ~300 dpi print files), the own image upload, a kids shirt added to the same order (scaled to its smaller print area, read-only preview, its own sizes, prices and print files, one band for the combined quantity), the roster as step 3 with the quantities summed in step 4 and back to the editable grid when the name fields are removed (name, number, size and colour per shirt, the active player shown on the canvas and its side, duplicate number warning, the name/number surcharge, the shared print without names and one name/number file per player), restoring a draft with its roster after reload, and phone widths 390 and 320 without horizontal scrolling.

The team test starts with an expired nonce, so a passing order also proves the refresh and retry.

`order-client.cjs` covers the ordering path of the main designer: the print fee, size and back-side surcharge shown before ordering, an expired nonce, the design key sent to the cart, the ~300 dpi print file, a preview without the print area frame, a back-only design, and a 10 MB photo (re-encoding, undo and redo, draft restored from IndexedDB, a request that fits a small host).

`order-flow.php` needs only PHP with GD. It runs the plugin's own save, cart, price, access and clean-up code against small stand-ins for the WordPress and WooCommerce functions, including the unslashing in `wp_insert_post`, repeated cart recalculation and same-named cart fees. `NB_INC=path/to/other/inc` runs it against another copy of the code.

`minify-check.php` runs every plugin script through `matthiasmullie/minify` (the minifier LiteSpeed Cache uses for "JS Minify") and checks the output with `node --check`. A misread regular expression such as `/^image\//` turned into a syntax error on the live site and stopped the whole designer. Clone `matthiasmullie/minify` and `matthiasmullie/path-converter`, then:

```bash
MINIFY_SRC=path/to/minify/src PATH_CONVERTER_SRC=path/to/path-converter/src php tests/minify-check.php
```

## AI images

`tests/ai/*.cjs` drive the real plugin in a real WordPress, with OpenAI replaced by `openai-mock.php`. **Use a disposable WordPress only**: `setup.php` overwrites the plugin settings and empties the AI log. It refuses to run where the mock is not active.

1. Install WordPress (WooCommerce is not needed), activate the plugin, set pretty permalinks.
2. Copy `tests/ai/openai-mock.php` to `wp-content/mu-plugins/`. It answers every outgoing request itself, so nothing reaches the network.
3. Serve the site with several workers, e.g. `PHP_CLI_SERVER_WORKERS=8 php -S 127.0.0.1:8099 router.php` (the job runs in one request while the browser polls in another).

```bash
export NB_WP_DIR=/path/to/wordpress NB_WP_URL=http://127.0.0.1:8099
for t in gift designer handover mobile limits admin; do node tests/ai/$t.cjs; done
```

They share one site, so run them one after the other. `PLAYWRIGHT_MODULE`, `CHROME_PATH`, `FABRIC_JS_PATH` and `PHP_BINARY` work as above.

- `gift.cjs`: the gift planner from form to shirt and back, the free-text path, the photo path, caption re-check, errors.
- `designer.cjs`: the AI panel of the main designer: design from text, recolouring, portrait, caricature, cartoon, funny roles, background removal of a plain background, undo, draft.
- `handover.cjs`: a gift design arriving over an unfinished one, a reload while an image is being made, a refused request.
- `mobile.cjs`: 375 px, used-up quota.
- `limits.cjs`: access levels, nonce, validation, quotas under parallel requests, monthly budget, private files, WP-Cron fallback, clean-up, stuck jobs, parallel limit.
- `admin.cjs`: the five tabs, the write-only key, adding, renaming and deleting styles, new factory styles joining a saved list, prompts and reset.

Not covered: real OpenAI answers (image quality, caption accuracy, refusals), the cart with a real WooCommerce, and the neural cut-out of real photos (checked by hand).
