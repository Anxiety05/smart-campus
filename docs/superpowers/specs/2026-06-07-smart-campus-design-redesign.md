# Smart Campus Full Design Redesign Spec

Date: 2026-06-07
Status: Approved by user
Source: `DESIGN.md`

## Goal

Redesign the full Smart Campus visual system across React SPA and PHP pages using the latest `DESIGN.md` language. The system must feel coherent across login, admin, dosen, and mahasiswa flows while preserving existing backend logic, routes, sessions, and API behavior.

## Scope

In scope:
- React login and authenticated SPA layout in `src/App.tsx`.
- React shadcn-style primitives in `src/components/ui/*`.
- PHP login page `index.php`.
- PHP role shells: `includes/header_admin.php`, `includes/header_dosen.php`, `includes/header_mahasiswa.php`.
- CSS overrides in PHP shells for Bootstrap cards, tables, forms, badges, and buttons.
- Build and syntax verification.
- Basic login redirect checks for admin, dosen, and mahasiswa where database credentials exist.

Out of scope:
- Backend/auth rewrite.
- Database schema changes unless an existing login test proves a missing seeded account.
- Replacing Bootstrap across PHP pages with new markup.
- Adding remote images or requiring internet assets.

## Approved Design Direction

Use a two-track design system from `DESIGN.md`:

1. **Cinematic dark track** for login/landing.
   - Black canvas `#000000`.
   - Giant thin display typography.
   - Editorial negative space.
   - CSS-only visual panels instead of external photography.
   - Minimal CTAs with pill buttons.

2. **Transactional light/cream track** for dashboards, CRUD, tables, and forms.
   - Cream canvas `#fbfbf5`.
   - White elevated surfaces.
   - Hairline borders `#e4e4e7`.
   - Aloe/mint accents only for light-track highlights.
   - Pill buttons, pill chips, clean table dividers.

No third visual track. Existing blue/purple gradient style should be removed or reduced to tiny role accent details only.

## Typography

Use available web-safe/open fonts while approximating `DESIGN.md`:
- Display: Inter Display if available, otherwise Helvetica/Arial with thin weights.
- UI/body: Inter / Plus Jakarta Sans fallback where existing PHP uses it, with shadcn-compatible sizing.
- Global feature setting: `font-feature-settings: "ss03"` on root/body.

Display principles:
- Login hero uses thin-weight display, 56–96px responsive.
- Dashboard page titles use calmer 28–48px display/heading scale.
- UI labels, buttons, captions use 12–16px Inter-style weights.

## Colors and Tokens

Core tokens:
- `--canvas-night: #000000`
- `--canvas-night-elevated: #0a0a0a`
- `--canvas-light: #ffffff`
- `--canvas-cream: #fbfbf5`
- `--ink: #000000`
- `--on-primary: #ffffff`
- `--aloe-10: #c1fbd4`
- `--pistachio-10: #d4f9e0`
- `--hairline-light: #e4e4e7`
- `--shade-30: #d4d4d8`
- `--shade-40: #a1a1aa`
- `--shade-50: #71717a`
- `--shade-70: #3f3f46`
- `--radius-pill: 9999px`

Role colors stay secondary:
- Admin: black/ink base with tiny blue indicator only if needed.
- Dosen: aloe/mint chip or avatar accent.
- Mahasiswa: pistachio/aloe-light chip or avatar accent.

## Buttons

All buttons use pill shape. Rounded-rectangle button styles are removed from redesigned surfaces.

Required variants:
- `primary-pill`: black background, white text, pill radius.
- `outline-on-dark`: transparent/black background, white border, white text.
- `outline-on-light`: white background, black border, black text.
- `aloe-pill`: aloe background, black text.
- `ghost-pill`: transparent, subtle hover, pill radius.

React shadcn `Button` should support these variants. PHP Bootstrap `.btn`, `.btn-primary`, `.btn-outline-primary`, `.btn-danger`, and related classes should be overridden in the role headers to match the same pill vocabulary.

## Login / Landing Design

Apply to React login and `index.php`.

Layout:
- Full viewport black canvas.
- Top dark nav with Smart Campus wordmark and one pill action if useful.
- Main area uses responsive two-column layout on desktop, stacked on mobile.
- Hero side contains editorial headline, rotating word/line if already present, concise campus value copy, and one primary action.
- Login form side uses a dark elevated card with hairline/inset highlight.
- Demo credential chips appear as compact pills inside the card.

Hero visual:
- No remote Unsplash/image dependency.
- Build CSS-only editorial campus panels: abstract dark frames, thin grid lines, soft monochrome cards, or dashboard-like silhouettes.
- Avoid colorful gradient blobs.

Functional behavior:
- Login form submission remains unchanged.
- Password toggle and demo credential fill stay where currently implemented in PHP.
- React login API call remains unchanged.

## Authenticated React SPA Design

Layout:
- Cream app canvas.
- Fixed light sidebar with pill active nav.
- Sticky topbar on light canvas with date/session/user controls.
- Main content area uses cream background and white cards.

Components:
- Dashboard stat cards become white/aloe/pistachio transactional cards, not gradients.
- Tables use hairline dividers, compact headers, pill badges.
- Forms use shadcn-style inputs and pill submit/cancel actions.
- Modals use white cards, 12px radius, soft stacked shadow.

Navigation:
- Sidebar active item: black pill with white text or aloe pill for role emphasis.
- Role identity appears as small chip/avatar only.
- Logout uses pill/ghost danger style, not a block gradient.

Data flow:
- Keep `apiFetch`, state hooks, routes, CRUD handlers, and modal logic unchanged.
- Redesign should change structure/classes, not API contracts.

## PHP Role Shell Design

Apply to:
- `includes/header_admin.php`
- `includes/header_dosen.php`
- `includes/header_mahasiswa.php`

Layout:
- Cream body background.
- Light sidebar with Smart Campus wordmark.
- Sticky/fixed light topbar.
- Main wrapper on cream background.
- Content cards remain driven by existing page markup, styled by header CSS overrides.

Sidebar:
- White/cream surface.
- Pill active links.
- No large colored gradients.
- Role-specific accent only on avatar/chip/logo detail.

Bootstrap overrides:
- `.card`: white, hairline border, 12px radius, subtle stacked shadow.
- `.card-header`: white/cream, thin divider, restrained title typography.
- `.table`: clean dividers, small uppercase headers, no heavy colored backgrounds.
- `.btn*`: pill variants.
- `.badge*`: pill chips.
- `.form-control`, `.form-select`: 44px min target, 8px radius, hairline border.
- `.alert`: calm pill/card style with role-appropriate status color.

## PHP Login Page Design

`index.php` should mirror React login visual direction closely:
- Black cinematic canvas.
- Thin display hero.
- CSS-only editorial panel visual.
- Dark elevated login card.
- Pill inputs/actions.
- Demo credentials as pill chips.

The PHP login logic stays unchanged.

## Error Handling

- Login errors remain visible near the form.
- Error cards use high-contrast accessible colors.
- No hidden errors behind animations.
- Existing PHP `htmlspecialchars` output remains intact.
- Existing React `notification` state remains intact.

## Accessibility

- Button and input hit targets stay at least 44px high.
- Text contrast must remain readable on black and cream canvases.
- Focus states must be visible on inputs and buttons.
- Sidebar active state cannot rely on color alone; it also uses pill fill/shape.
- Responsive layout must preserve form first usability on mobile.

## Testing and Verification

Required checks after implementation:
1. `npm run build`.
2. PHP lint:
   - `php -l index.php`
   - `php -l includes/header_admin.php`
   - `php -l includes/header_dosen.php`
   - `php -l includes/header_mahasiswa.php`
3. Basic login redirect tests through a local PHP server:
   - Admin: `admin / admin123` redirects to admin dashboard.
   - Dosen: `dosen001 / dosen123` redirects to dosen dashboard if seeded.
   - Mahasiswa: `mhs001 / mhs123` redirects to mahasiswa dashboard.
4. Visual smoke checks:
   - Login page uses black cinematic canvas.
   - Dashboard shell uses cream/light transactional canvas.
   - Buttons are pill-shaped across React and PHP.
   - Sidebar active state is visible and pill-shaped.
   - Tables/forms remain usable on desktop and mobile.

## Implementation Notes

- Prefer tokenized CSS classes and variables over one-off page styling.
- Keep comments sparse and match existing style.
- Do not introduce external image dependencies.
- Do not change backend routes or API payloads.
- Because project is not a git repository, no commit can be created unless the user initializes git.
