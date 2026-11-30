# Queen Dor's Fashion House: redesign concepts

Open `index.html` for the proposal: the audit, UX strategy, the scores, the recommendation, the technical plan and a costed roadmap.

| Folder | What it is |
|---|---|
| `concept-a/` | Minimal Luxury: working prototype (recommended base) |
| `concept-b/` | Editorial Glamour: working prototype |
| `concept-c/` | Contemporary Boutique: working prototype |
| `shared/catalog.js` | Sample catalogue taken from the live WooCommerce store (14 products, prices, policies) |
| `shared/engine.js` | Shared prototype logic: bag, filters, predictive search, routing, form validation |
| `assets/img/` | The store's product photos, converted to WebP at 480 and 960 px |
| `assets/shots/` | Screenshots used in the proposal |

## Run locally

```bash
cd redesign && python3 -m http.server 8000
```

Then open http://localhost:8000/.

Each concept has these views: `#home`, `#shop`, `#shop-rings`, `#product-<slug>`, `#cart`, `#checkout`, `#system` (design system).

## Prototype only

- The bag is kept in the browser's localStorage. No order is sent, and no payment is taken or simulated.
- `DEMO10` is a code that only works in the prototype, so you can test the discount field.
- Each product has a single photo in the store, so the gallery "views" are crops of that one photo.
- Descriptions for the four newest sets are marked as drafts, because the live listings show another product's text.
- The ring-size table uses standard UK circumferences until the studio supplies its own.
