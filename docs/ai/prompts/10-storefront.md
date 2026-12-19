# Phase 10: Storefront UI, "Aurora Bazaar" (unique, parallax, mobile-first)

**Before you start:** read `CLAUDE.md` §10 (design system; follow it), §3 (routes), `docs/ai/PROGRESS.md`, and `docs/ai/SPEC.md` P2, P3, P17. It depends on phases 02, 04 and 05. Phase 11 runs **in parallel** and owns the admin theme and `Modules/User` account views; don't touch them.

## Goal
A storefront that feels one of a kind: cinematic, layered parallax, tactile micro-interactions. It must stay **fast, accessible and simple to buy from**, especially on phones. The design sells; the checkout converts.

## Owned files
- `Modules/Storefront/**` (new module: controllers, views and routes for the public pages)
- `resources/storefront/**` (CSS and JS)
- `vite.config.js` (add the inputs)
- `package.json` (add `gsap` and `lenis`)
- `public/images/storefront/**` (SVG decor)
- Re-skin only, without changing logic:
  - the Cart and Order views `cart::index`, `order::checkout`, `order::success` and `order::track`. Override them via the Storefront module namespace, or edit them in place, keeping every form field name and route.
  - the auth views `resources/views/auth/{login,register,forgetpass,userotp,passconfirm}.blade.php`, so they use the storefront layout
- Leave the old `resources/views/frontend/**` in place, but route `/` (`home`) to the new homepage. The route name `home` must still resolve.

## Architecture
- Layout `storefront::layouts.shop` includes:
  - an announcement bar (scrolling marquee)
  - a glass sticky header: logo, category mega menu, search with live suggestions (`GET /search/suggest?q=`, JSON, throttled), account and a cart button with a count badge
  - the main content
  - a footer: store info, social links and policy pages from settings
  - the mobile bottom tab bar
  - a cart drawer
  - a toast region
- **Blade components** in `Modules/Storefront/resources/views/components/`: `product-card`, `price` (selling price, struck-through regular price, and a −X% pill, all from `PricingService`), `rating-less badge` (stock state), `section-heading`, `category-tile`, `quantity-stepper`, `empty-state`, `breadcrumbs`.
- JS (ES modules, Vite entry `resources/storefront/js/app.js`, CSS entry `resources/storefront/css/app.css`):
  - `motion.js`: Lenis + GSAP ScrollTrigger setup. Respect `prefers-reduced-motion` and skip heavy effects when `navigator.deviceMemory < 4` or `hardwareConcurrency < 4`.
  - `parallax.js`: `data-parallax="depth"` layers.
  - `reveal.js`: split-line headline reveals, clip-path section wipes, staggered card entrances.
  - `tilt.js`: 3D tilt plus magnetic buttons, on `(hover:hover) and (pointer:fine)` only.
  - `cart.js`: an add-to-cart fetch with CSRF, a fly-to-cart clone animation, the drawer render, quantity updates, and the badge count; it falls back to a normal form POST without JS.
  - `search.js`, `gallery.js` (swipe and zoom; pinch on mobile), `checkout.js` (live delivery quote on zone change, a summary update, and a submit lock with a spinner).
- Fonts are self-hosted or loaded from Google Fonts with `display=swap` and preconnect.
- Use no other UI frameworks. Bootstrap must not be loaded on storefront pages.

## Pages
1. **Home `/`:**
   - **Hero:** a full-bleed animated aurora gradient mesh behind a 3–4 layer depth parallax: floating featured-product cutouts at different depths moving with scroll and pointer, a giant split-text headline from `general.hero_title`, a subtitle, and a CTA. It scales down gracefully on mobile (fewer layers).
   - **Scroll-velocity marquee** of category names and the announcement.
   - **Categories:** a pinned horizontal scroll rail on desktop (ScrollTrigger pin) and a snap carousel on mobile.
   - **Sections:** "Featured" (a bento grid with a large first tile), "Hot deals" (discounted, with a gradient border glow and a live discount pill), "Best sellers" (numbered ranking cards), "New arrivals".
   - **Trust strip:** cash on delivery, fast delivery, easy returns (icons from settings flags).
   - **Footer CTA.**
   - Each section is hidden when empty. Data comes from the cached `CatalogService`.
2. **Shop `/shop` and `/category/{slug}`:**
   - A sticky filter bar: chips for categories, sort, and a price range; a bottom-sheet filter on mobile.
   - A grid of product cards: image, name, selling price, struck regular price, discount badge, availability, a quick-add button and a details link.
   - Paginated, with a "Load more" progressive enhancement over plain links.
   - Search `/search?q=` reuses the same view.
3. **Product `/product/{slug}`:**
   - The gallery with a zoom/lightbox.
   - The price block with savings ("You save ৳300 (20%)").
   - Stock status (exact count shown only when low).
   - Quantity stepper, Add to cart, and **Buy now** (adds to the cart and goes to checkout).
   - Short description and a full-description accordion.
   - Related products from the same category.
   - On mobile, a sticky bottom buy bar.
   - JSON-LD Product schema and OG meta.
4. **Cart `/cart`:** the line items with steppers, removal, savings, delivery estimate, total, and a checkout CTA. Show an empty state with suggestions when the cart is empty.
5. **Checkout `/checkout`:**
   - **One page; must feel effortless:**
     - Three big fields (Name, Mobile with a `01XXXXXXXXX` hint and `inputmode="tel"`, Full address textarea).
     - A zone segmented control only when location-based fees are on.
     - Payment method radio cards (only the available ones).
     - An optional note (collapsed).
   - The order summary sits in a sticky column on desktop and in a collapsible top summary on mobile.
   - The CTA reads "Place order · ৳X".
   - Logged-in customers pick from their saved addresses.
   - Inline validation errors, an autofocused first error, and a preserved hidden idempotency key.
6. **Success `/order/success/{token}`:** a celebratory micro-animation (confetti burst, reduced-motion safe), plus the order number, items, totals, payment method and the tracking link with a copy button. Includes a "Create an account to track faster" prompt if the customer is a guest and registration is enabled.
7. **Track `/track` and `/track/{token}`:** an animated vertical timeline with the courier tracking link.
8. **Static pages** `/page/{slug}` (About, Privacy, Terms, Return policy). Content comes from settings (add `pages.*` keys through `SettingService` with default text). Admin editing of pages can be a simple settings group "Pages" (additive to the Setting module).
9. **Auth pages:** login, register and forgot-password in the storefront style (a split layout with an aurora art panel). Mobile is the primary layout.
10. **Maintenance page** for `storefront.open`.
11. **404/500 pages** in the storefront style (`resources/views/errors/404.blade.php`, `500.blade.php`), with no debug information.

## Performance and accessibility (must pass)
- **Images:** the LCP hero image uses `fetchpriority="high"`; everything else uses `loading="lazy"` with width and height set and `srcset` from the media conversions.
- **Code splitting:** CSS stays under 60KB gzipped; JS is split so GSAP loads only on pages that use it (a dynamic import on the home page).
- **Accessibility:**
  - All interactive elements are reachable by keyboard and show a focus-visible ring.
  - Contrast is AA; the aurora text always sits on a sufficiently dark or light overlay.
  - The drawer and modals trap focus and close on Esc.
- With JS disabled, browse, add to cart (form POST), the cart and checkout still work.
- Test the layout at 360, 390, 768, 1024 and 1440 widths. There is no horizontal scroll on mobile.

## Tests
- Feature tests that GET each page and get 200:
  - home: with empty data, and with seeded data
  - shop, category, search, product, cart, checkout
  - success with a valid token
  - track
  - static page
  - 404
- The product page shows the struck-through regular price and the −20% badge for the 1000/800 product, and shows neither when the prices are equal.
- Checkout hides COD when it is disabled.
- The search-suggest JSON contains only safe fields.
- `npm run build` succeeds, and `public/build/manifest.json` contains the storefront entries.

## Done when
The build passes, the tests pass, and PROGRESS.md includes a short "Design notes" section describing the motion system and fallbacks.
