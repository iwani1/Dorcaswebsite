# Queen Dor's theme (Concept A, Minimal Luxury)

A classic WordPress theme for WooCommerce, built from Concept A in `redesign/concept-a/`. No page builder; no jQuery in the theme's own code.

## What it does
- **Header:** announcement bar, sticky header, a Shop panel (built from the main menu's child items plus "Shop by meaning"), search, account, bag.
- **Bag drawer:** slides in from the right and uses the WooCommerce Store API (add, change quantity, remove). Because the bag is loaded in the browser, page caching (LiteSpeed) never shows one shopper's bag to another.
- **Predictive search:** `/wp-json/queendor/v1/search?q=` matches product names, categories, symbols and what the symbols mean ("patience" finds Akoma).
- **Shop pages:** sidebar filters (symbol, price band, occasion tag) that update in place without a reload, sorting, filter chips, and a filter drawer on phones.
- **Symbol pages** (`/symbol/sankofa/`) show the symbol's meaning above its pieces. The `[queendor_symbol_index]` shortcode for the Symbols page is provided only if nothing else provides it.
- **Product page:** gallery with hover zoom (thumbnails appear once a product has gallery photos), the meaning, ring sizes as buttons, a delivery/packaging/returns/payment box, accordions, "Pairs well with", reviews and related pieces.
- **Cart and checkout:** WooCommerce's block cart and checkout, restyled to match. Paystack keeps working unchanged.
- **Fonts:** Cormorant Garamond and Jost are self-hosted and preloaded, including the ₵ sign.

## Settings (Appearance › Customize › Queen Dor's theme)
- Announcement text.
- Homepage: hero, trust bar, gift band, story.
- Newsletter: enter a MailPoet form ID; the newsletter band stays hidden until you do.
- Product-page delivery, returns and care text.
- Ring-size table.
- Studio contact details.

All defaults are the live site's own wording.

**Symbol meanings:** set them in Products › Attributes › Symbol › edit a term's description. Put the short meaning on the first line and the longer line on the second. Until you do, the meanings from the current site are used.

**Menus (Appearance › Menus):**
- Main menu: an item with child items (e.g. Shop → Necklaces, Earrings…) becomes the Shop panel.
- Footer: Shop and Footer: Help are optional; without them the footer lists categories and the standard help pages.

## Before activating on the live site
1. Take a full backup, or use a staging copy.
2. Deactivate the plugins this theme replaces. They would double up:
   - Side Cart WooCommerce
   - WPC Smart Quick View
   - Max Mega Menu
3. Variation Swatches can stay; the theme detects it and leaves ring sizes to it. Deactivating it gives you the theme's own size buttons.
4. Check whether the "Queen Dor's — Launch Fixes" plugin prints its own footer. If it does, turn that part off.
5. Check whether the Luxrio child theme defines anything you still need (shortcodes, snippets). The theme already covers `[queendor_symbol_index]`.
6. Clear LiteSpeed Cache after switching.

## Tested
Tested locally on WordPress 7.1.5, WooCommerce 11.3.1 and PHP 8.3 with the store's 14 products. Checked:
- Quick add and ring-size validation
- Bag quantity and remove
- Filters, search, and a full block-checkout order
- axe WCAG 2.2 AA on the home, shop, product, symbol and account pages, at 1440px and 390px

Fonts are under the SIL Open Font License.
