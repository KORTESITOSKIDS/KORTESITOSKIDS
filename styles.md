# STYLES — Kortesitos Kids

Visual guide for the app. It covers styles only (typography, colors, shapes and responsive layout). Every value is defined ONCE in `src/assets/styles/variables.css`; components use the variables and never hard-code a color, font or size.

> Colors are based on photos of the storefront sign and the Instagram logo, so they are approximate. When the owner delivers the official logo and colors, change them only in `variables.css`.

---

## 1. Typography

**Single family: Fredoka** (Google Fonts, SIL OFL license, free for commercial use).
Used across the WHOLE app: titles, buttons, prices, body text and forms. No other font is used.

Install (the font ships inside the app, no dependency on Google servers):

```bash
npm install @fontsource/fredoka
```

In `src/main.js`:

```js
import '@fontsource/fredoka/400.css'
import '@fontsource/fredoka/500.css'
import '@fontsource/fredoka/600.css'
import '@fontsource/fredoka/700.css'
```

### Weights (same letterform, only the weight changes)

| Use | Weight |
|---|---|
| Titles, business name, buttons | 700 |
| Subtitles, service names, prices, labels | 500–600 |
| Paragraphs, long text, form fields | 400 |

Do not use 700 for paragraphs or small text (it hurts readability).

### Sizes

| Variable | Size | Use |
|---|---|---|
| `--text-xs` | 12 px | Notes, small labels |
| `--text-sm` | 14 px | Secondary text |
| `--text-base` | 16 px | Normal text (minimum for paragraphs) |
| `--text-lg` | 18 px | Service name, buttons |
| `--text-xl` | 22 px | Section titles |
| `--text-2xl` | 28 px | Screen title |
| `--text-3xl` | 36 px | Main title (landing, desktop hero) |

Line height: 1.5 for paragraphs, 1.2 for titles. Titles and text use a **solid color**, never multicolor.

---

## 2. Colors

Direction: **magenta** as the primary color (the pink of the "K" and "Kids" on the storefront sign), with bright accents taken from the awning and the sign letters. Text is always dark (ink) or white on the primary magenta.

### 2.1 Brand

| Variable | Value | Use |
|---|---|---|
| `--color-primary` | `#CF1A6E` | **Primary button**, header, active tab |
| `--color-primary-hover` | `#B3135C` | Primary button pressed; primary-colored text on soft backgrounds |
| `--color-primary-soft` | `#FFE3F0` | Soft background: chips, icon circles, cards |
| `--color-yellow` | `#FFD500` | Selected time slot, badges, highlights |
| `--color-aqua` | `#19D3C5` | "Available" tags, duration tags |
| `--color-sky` | `#3DA9FC` | Info tags, secondary highlights |
| `--color-lime` | `#7ED321` | Fun accents, progress |
| `--color-orange` | `#FF8A1F` | Promotions, attention-grabbing tags |
| `--color-whatsapp` | `#25D366` | WhatsApp logo only (its official color). Never for text, buttons or states |

### 2.2 Base

| Variable | Value | Use |
|---|---|---|
| `--color-bg` | `#FFF6FA` | App background (very light pink) |
| `--color-surface` | `#FFFFFF` | Cards, forms |
| `--color-ink` | `#1E1033` | Primary text |
| `--color-ink-soft` | `#5A4B78` | Secondary text |
| `--color-border` | `#F3D3E2` | Borders and dividers |

### 2.3 States

| Variable | Value | Background | Use |
|---|---|---|---|
| `--color-success` | `#0E7A4F` | `--color-success-bg` `#DDF8EC` | Confirmed booking, completed service |
| `--color-error` | `#C62828` | `--color-error-bg` `#FFECEC` | Errors, invalid fields, cancelled |

The error red is close to the primary magenta. Errors must ALWAYS include an icon and a message, never color alone.

### 2.4 Awning stripe (decoration only)

Divider under the header and between sections. Never for text, buttons or icons.
Pattern: color, white, color, white… using `--color-yellow`, `--color-aqua`, `--color-sky`, `--color-lime`, `--color-orange`, repeated.

---

## 3. Allowed combinations (minimum contrast 4.5:1)

| Text | Background | Contrast | Use |
|---|---|---|---|
| White | `primary` | 5.2 | Primary button, header |
| White | `primary-hover` | 6.6 | Primary button pressed |
| `ink` | `bg` | 16.8 | Normal text |
| `ink` | `primary-soft` | 14.9 | Chips, soft cards |
| `ink-soft` | `bg` / white | 7.3 / 7.7 | Secondary text |
| `primary` | `bg` | 4.9 | Titles, links (large text preferred) |
| `primary-hover` | `primary-soft` | 5.5 | Active chip text |
| `ink` | `yellow` | 12.6 | Selected slot, badges |
| `ink` | `aqua` | 9.5 | Availability tags |
| `ink` | `sky` | 7.0 | Info tags |
| `ink` | `lime` | 9.5 | Accents |
| `ink` | `orange` | 7.6 | Promotions |
| `success` | `success-bg` | 4.8 | Success state |
| `error` | white / `error-bg` | 5.6 / 4.9 | Error state |

### Forbidden
- White text on yellow, aqua, sky, lime or orange.
- `primary` text on `primary-soft` (4.35, fails). Use `primary-hover` there.
- Any color other than `primary` as the primary button.
- Awning stripe colors used for text or buttons. Only exception: the multicolor letters of the logo (`BrandLogo`), which mimic the storefront sign.
- Two primary buttons on the same screen (the floating Liquid Glass account pill in `PublicHeader` uses `.glass-liquid-primary` as navigation chrome, separate from page content CTAs).

---

## 4. Shapes and spacing

Soft, rounded, friendly. Everything is rounded; nothing has sharp corners.

| Variable | Value | Use |
|---|---|---|
| `--radius-sm` | 12 px | Inputs, small tags |
| `--radius-md` | 20 px | Cards |
| `--radius-lg` | 28 px | Header bottom corners, large panels |
| `--radius-pill` | 999 px | Buttons, chips, search bar, badges |

- **Touch targets:** minimum 48 px height for any tappable element (buttons, chips, time slots, tabs).
- **Primary button:** full width on mobile, 52 px tall, pill-shaped, Fredoka 700.
- **Spacing scale:** 4, 8, 12, 16, 24, 32, 48 px (`--space-1` … `--space-7`). Page side padding: 16 px on mobile, 24 px on tablet, 32 px on desktop.
- **Shadows:** very light and rarely used (`0 2px 8px rgba(30, 16, 51, 0.08)`). Separation comes from soft backgrounds and borders.

---

## 5. Responsive layout

Mobile first. The same screens adapt; the navigation and the grid change.

| Breakpoint | Name | Width |
|---|---|---|
| default | Mobile | < 768 px |
| `md` | Tablet | ≥ 768 px |
| `lg` | Desktop | ≥ 1024 px |

### Mobile (< 768 px) — the reference layout
- **Header:** primary color block with rounded bottom corners (`--radius-lg`): greeting or screen title, and a pill search bar.
- **Category chips:** horizontal scroll, pill-shaped; the active chip is filled with `primary`, the rest use `primary-soft`.
- **Service row:** icon circles (`primary-soft`) with the service name underneath.
- **Cards:** one column, photo on top, name, price and a small circular action button.
- **User avatar** (`shared/UserAvatar`): round photo; without one, the initial on a brand color picked from the name (`primary-soft` with `primary-hover` text, or `yellow`, `aqua`, `sky`, `lime` or `orange` with `ink` text), so each person keeps the same color on every screen. Deactivated accounts use `border` with `ink-soft`.
- **Service ticket** (`public/services/ServiceTicket`, category page): each service is a salon ticket: photo, name and short description, then a dashed line with two notches and the stub with the "Ver detalles" button. On mobile the stub is below with the duration; on desktop it is on the right with the price. The whole ticket opens the service page.
- **Duration** (`public/services/ServiceDuration`): one clock filled with `aqua` per hour and a half-filled one for the last 30 minutes, always followed by the text ("1 h 30 min").
- **Service page** (`views/public/services/Service`, pieces in `public/services/ServiceDetail*` and `ServiceBookingBar`): the same ticket, big. On mobile: the photo on top with a glass "‹ Category" pill, then name, full description, price and duration; the stub floats fixed at the bottom with the slider and "Después eliges peluquero, día y hora.", and once the price scrolls away it also shows name and price. The bottom tab bar and the header "Reservar" pill are hidden on this page. On desktop: horizontal ticket (photo, details, stub with price and the primary "Reservar" button).
- **Slide to confirm** (`ui/controls/SlideCommit`): `primary` pill track with white text and three carets (hidden under 375 px), and a `surface` circle handle with the icon in `primary`. Dragging cuts the stub's dashed line; on confirm the handle unfurls into a `success` pill ("¡Listo!"). A tap, Enter or End also confirm. It respects reduced motion.
- **Category hero** (`public/categories/CategoryHero`): short band with a frosted card (name and summary) on the left, the whole photo on the right and the same photo blurred as the background. No button.
- **Bottom tab bar** (`ui/navigation/TabBar`, filled by `layout/navbar/BottomNav`): a floating glass pill, 12 px from the sides and above the safe area, with up to 5 items. Public, in this order: Services, About, Home (in the middle), Book and Account ("Mi cuenta" signed in, "Ingresar" signed out, "Mi panel" for staff); on mobile the account link lives only here, not in the header. Admin: 5 items. Worker: Agenda, Schedule ("Horario"), History, Register, Profile.
- **Tab bar glass:** `surface` at 72% with a strong blur, a light top edge, the standard shadow and a soft `primary` glow. It turns solid `surface` when the phone asks to reduce transparency or the browser can't blur. The active item has `primary-hover` text, the `fill` icon and a `primary-soft` pill that slides to it with the `sheet` easing and stretches a little while it travels (no slide with reduced motion).
- **Header and footer** are UI components (`layout/header/public/PublicHeader`, `layout/footer/AppFooter`) shared by every public page through `PublicLayout`. On mobile, `PublicHeader` floats as Liquid Glass pills (`HeaderBrandPill` on the left + quick "Book" glass pill on the right, without repeating the account link from `BottomNav`).
- **Login and register** use `AuthLayout`: no header, footer or tab bar. Mobile: logo and awning stripe on top, form below. Desktop: magenta brand panel on the left (white logo, short message, illustration, awning stripe) and the form on the right.
- **Auth & zone transition screen** (`layout/brand/AppLoadingScreen`, driven by `useLoadingScreen`): full `primary` background with inverted sticker `BrandLogo`, white pill progress bar, and contextual message on sign-in, verification, sign-out, initial protected-route restore, and `PanelLayout` ↔ `PublicLayout` transitions (never shown on normal intra-zone tab navigation or lists with skeletons; fades out immediately when ready and respects `prefers-reduced-motion`).
- **Toasts** appear at the bottom right on desktop and at the top center on mobile, where the on-screen keyboard never covers them. They are the only way the app shows a message: results, validation errors and loading errors. A field with an error only gets an `error` border, with no text box. Each type has its own style: success (`success` on `success-bg`), error (`error` on `error-bg`, always with an icon), info (`sky` accent), warning (`orange` accent) and loading (`primary` spinner).
- **Modals** use `BottomSheet`: on mobile a floating sheet that slides up from the bottom (8 px margin, `radius-lg`, up to 3/4 of the screen, grab handle, drag down to close) over an `ink` overlay at 40% with a light blur; on desktop the same content in a centered dialog. The slide uses the `sheet` easing.
- **Lists with filters** (admin movements, `admin/inventory/MovementHistory`): one bar on top of the list with the search field and a "Filtros" button that shows how many filters are in use. The filters open in a `BottomSheet`; each filter in use becomes a removable `primary-soft` chip under the bar. From 1536 px (`2xl`) the filters stay in a 320 px column on the left and the list takes the rest. Rows use two lines on mobile and one line with column headers from 1024 px, adding columns as the screen grows.
- **Booking CTA:** a full-width primary button fixed at the bottom of the screen ("Book appointment").

### Tablet (≥ 768 px)
- Cards in 2 columns. The bottom tab bar stays.
- Content centered with a maximum width of 720 px.

### Desktop (≥ 1024 px)
- **Top navbar** (`layout/header/public/`, floating Liquid Glass capsules: `HeaderBrandPill` on the left, `PublicNavPill` in the center, and `PublicActionPill` in `.glass-liquid-primary` on the right) replaces the bottom tab bar.
- Cards in 3 columns; content centered with a maximum width of 1120 px.
- Booking flow: form on the left, summary card on the right.
- **Admin and worker panels:** unified floating Liquid Glass top bar (`layout/header/panel/`, brand pill on the left + notification bell and user avatar bubbles on the right, opening anchored frosted dropdowns via `ui/overlays/AppDropdown` on desktop and `ui/overlays/BottomSheet` on mobile) + content area up to 1120 px (the Servicios section, with its Servicios and Categorías tabs, uses the full screen width with 32 px side margins, 48 px from 1536 px), bottom floating glass dock (`ui/navigation/Dock`, filled by `layout/navbar/PanelDock`, 48 px → 62 px subtle magnification with reduced motion support) on desktop when the role has more than one section, and the bottom tab bar on mobile.
- **Category board** (`admin/categories/CategoryBoard`): as many category columns as fit, each at least 320 px, stretched to fill the row so none is cut off (1280 px → 3, 1440 px → 4, 1920 px → 5, 2560 px → 7). With fewer categories they keep that width; the rest scroll sideways.
- **Shift calendar** (`shared/ShiftWeekBoard`): the seven days in columns with the hours down the side, from the earliest opening to the latest closing of the week; under `lg`, day buttons (Lun…Dom, with a `primary` dot or the `error` icon) and one day at a time. Each shift is a `primary-soft` block with a `primary` border; the one being changed is `primary` with white text; one the business no longer covers is `error-bg` with `error` text, icon and "Fuera del horario del local" (only the icon, in the top corner, when the block has no room for the note). Shifts of 1 hour or less use `--text-xs`, and a 30-minute one shows only its start. Closed hours are striped `bg`/`border`. The admin changes a day in a panel beside the calendar from `xl` and in the `BottomSheet` below it, with the same form.

---

## 6. CSS variables (copy to `variables.css`)

```css
:root {
  /* Brand */
  --color-primary: #CF1A6E;
  --color-primary-hover: #B3135C;
  --color-primary-soft: #FFE3F0;
  --color-yellow: #FFD500;
  --color-aqua: #19D3C5;
  --color-sky: #3DA9FC;
  --color-lime: #7ED321;
  --color-orange: #FF8A1F;
  --color-whatsapp: #25D366;

  /* Base */
  --color-bg: #FFF6FA;
  --color-surface: #FFFFFF;
  --color-ink: #1E1033;
  --color-ink-soft: #5A4B78;
  --color-border: #F3D3E2;

  /* States */
  --color-success: #0E7A4F;
  --color-success-bg: #DDF8EC;
  --color-error: #C62828;
  --color-error-bg: #FFECEC;

  /* Typography */
  --font-main: 'Fredoka', sans-serif;
  --text-xs: 0.75rem;
  --text-sm: 0.875rem;
  --text-base: 1rem;
  --text-lg: 1.125rem;
  --text-xl: 1.375rem;
  --text-2xl: 1.75rem;
  --text-3xl: 2.25rem;

  /* Shapes */
  --radius-sm: 12px;
  --radius-md: 20px;
  --radius-lg: 28px;
  --radius-pill: 999px;

  /* Spacing */
  --space-1: 4px;
  --space-2: 8px;
  --space-3: 12px;
  --space-4: 16px;
  --space-5: 24px;
  --space-6: 32px;
  --space-7: 48px;

  /* Touch target */
  --tap-min: 48px;
}
```

---

## 7. Icons

**Single family: Phosphor Icons** (https://phosphoricons.com, MIT license). Vue package: `@phosphor-icons/vue` (import only the icons that are used).

```bash
npm install @phosphor-icons/vue
```

- The icon catalog is **not** loaded all at once. Each requirement (branch) uses only the icons it needs, always from Phosphor.
- Variants: `regular` by default; `fill` for the active tab and for states (confirmed, cancelled, error); `duotone` inside the soft circles of the service row.
- Size: 24 px by default, 20 px inside buttons and tags.
- Color: `primary` for active icons, `ink-soft` for inactive ones. Green and red only for the confirmed and cancelled/error states.
- Exception: brand logos keep their official color. The WhatsApp logo uses `whatsapp`, always, also inside fields.
- An icon never stands alone on an important button: it comes with text (accessibility).
- Phosphor has no comb or razor icon. For those services use another icon (paint-brush, sparkle) or a real photo supplied by the owner.

Reference names (examples, used only when a requirement needs them): `house`, `scissors`, `baby`, `smiley`, `hair-dryer`, `paint-brush`, `sparkle`, `tag`, `calendar-blank`, `calendar-check`, `clock`, `users-three`, `map-pin`, `phone`, `whatsapp-logo`, `instagram-logo`, `star`, `heart`, `magnifying-glass`, `list-checks`, `clock-countdown`, `receipt`, `chart-bar`, `money`, `storefront`, `pencil-simple`, `plus`, `trash`, `gear`, `sign-out`, `check-circle`, `x-circle`, `warning`, `bell`, `arrow-left`, `caret-right`, `share-network`.

---

## 8. Scroll and motion

### 8.1 Smooth scroll — Lenis (whole app)
- Library: **Lenis** (https://lenis.dev). Package `lenis`, with its Vue integration (`lenis/vue`).

```bash
npm install lenis
```

- Started **once**, in `App.vue`.
- Native touch scrolling is kept on phones (Lenis does not smooth touch by default). Do not change that.
- Scrollable areas inside the page (modals, demo bot chat, time-slot list) must have the `data-lenis-prevent` attribute.
- On every route change, scroll back to the top (`scrollTo(0)`).
- Respect `prefers-reduced-motion`: if the user has it on, Lenis is not started.

### 8.2 Pinned scroll sections — GSAP ScrollTrigger (later, public landing only)
- Technique: a section stays pinned on screen while scrolling drives an animation (*pin* + *scrub*), for example a "Book in 3 steps" section where the steps change as the user scrolls.
- **Planned for a later requirement**, in its own branch (e.g. `scrum-110-landing-scroll`), after the main flows work. Not part of the first prototype.
- Used **only** on the public landing, one or two sections at most. Never in the booking flow, the worker agenda or the admin panel.
- Must connect to Lenis (ScrollTrigger reads Lenis scroll position) and have a plain, non-animated fallback when `prefers-reduced-motion` is on.
- Each animated section is its own component (see the 400-line rule in `rules.md`).
- Avoid WebGL / heavy 3D: the app must stay light on low-end phones.

---

## 9. Pending (to be defined later in this same file)
- Components: button, service card, time slot, form, tab bar, sidebar.
