# Smart Campus Design Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Redesign Smart Campus React and PHP UI to match `DESIGN.md`: cinematic dark login, transactional cream dashboards, shadcn pill components, and consistent PHP shell styling.

**Architecture:** Build design tokens first, then apply them to React shadcn components, React login/shell, PHP login, and PHP role headers. Preserve all backend routes, sessions, API calls, CRUD handlers, and existing PHP page markup.

**Tech Stack:** PHP 8/XAMPP, MySQL, React 19, TypeScript, Vite, Tailwind CSS, shadcn-style UI components, Bootstrap 5 PHP pages.

---

## File Structure

Modify:
- `src/components/ui/button.tsx` — add shadcn pill variants matching `DESIGN.md`.
- `src/components/ui/animated-hero.tsx` — convert hero to Smart Campus cinematic dark editorial component.
- `src/App.tsx` — apply React login and authenticated transactional shell classes.
- `index.php` — mirror cinematic login design in PHP.
- `includes/header_admin.php` — transactional light admin shell and Bootstrap overrides.
- `includes/header_dosen.php` — transactional light dosen shell and Bootstrap overrides.
- `includes/header_mahasiswa.php` — transactional light mahasiswa shell and Bootstrap overrides.

Do not modify:
- API files unless verification proves login seed data missing.
- Existing CRUD PHP page markup unless a visual issue cannot be fixed through header CSS overrides.

---

### Task 1: React shadcn Pill Button Variants

**Files:**
- Modify: `src/components/ui/button.tsx`
- Verify: `npm run build`

- [ ] **Step 1: Read current button component**

Open `src/components/ui/button.tsx` and confirm it exports `Button` and `buttonVariants` using `cva`.

- [ ] **Step 2: Replace button variant map**

In `src/components/ui/button.tsx`, replace the `buttonVariants` definition with this code:

```tsx
const buttonVariants = cva(
  "inline-flex items-center justify-center whitespace-nowrap rounded-full text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-black focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50",
  {
    variants: {
      variant: {
        default: "bg-black text-white hover:bg-zinc-700",
        destructive: "bg-red-600 text-white hover:bg-red-700",
        outline: "border border-black bg-white text-black hover:bg-zinc-100",
        secondary: "bg-zinc-200 text-black hover:bg-zinc-300",
        ghost: "bg-transparent text-black hover:bg-zinc-100",
        link: "text-black underline-offset-4 hover:underline",
        "primary-pill": "bg-black text-white hover:bg-zinc-700",
        "outline-on-dark": "border-2 border-white bg-black text-white hover:bg-white hover:text-black",
        "outline-on-light": "border border-black bg-white text-black hover:bg-zinc-100",
        "aloe-pill": "bg-[#c1fbd4] text-black hover:bg-[#aef6c5]",
        "ghost-pill": "bg-transparent text-black hover:bg-zinc-100",
      },
      size: {
        default: "h-11 px-5 py-2",
        sm: "h-9 px-4",
        lg: "h-12 px-7",
        icon: "h-10 w-10",
      },
    },
    defaultVariants: {
      variant: "default",
      size: "default",
    },
  },
)
```

- [ ] **Step 3: Run build**

Run:

```bash
npm run build
```

Expected: TypeScript and Vite build complete with `✓ built`.

---

### Task 2: React Cinematic Hero

**Files:**
- Modify: `src/components/ui/animated-hero.tsx`
- Verify: `npm run build`

- [ ] **Step 1: Replace hero component**

Replace full contents of `src/components/ui/animated-hero.tsx` with:

```tsx
import { useEffect, useMemo, useState } from "react";
import { motion } from "framer-motion";
import { ArrowRight, ShieldCheck } from "lucide-react";
import { Button } from "@/components/ui/button";

type HeroProps = {
  eyebrow?: string;
  prefix?: string;
  titles?: string[];
  description?: string;
  primaryAction?: string;
  secondaryAction?: string;
};

function Hero({
  eyebrow = "Platform akademik terpadu",
  prefix = "Kampus digital yang",
  titles: titleItems,
  description = "Smart Campus System menyatukan akademik, pembayaran, absensi, pengumuman, dan parkir dalam satu pengalaman kampus yang rapi.",
  primaryAction = "Masuk ke Sistem",
  secondaryAction = "Lihat Fitur",
}: HeroProps) {
  const [titleNumber, setTitleNumber] = useState(0);
  const titles = useMemo(
    () => titleItems?.length ? titleItems : ["modern", "terintegrasi", "cepat", "rapi", "efisien"],
    [titleItems]
  );

  useEffect(() => {
    const timeoutId = setTimeout(() => {
      setTitleNumber((current) => (current === titles.length - 1 ? 0 : current + 1));
    }, 2000);
    return () => clearTimeout(timeoutId);
  }, [titles.length, titleNumber]);

  return (
    <section className="relative w-full overflow-hidden bg-black text-white">
      <div className="pointer-events-none absolute inset-0 opacity-40 [background-image:linear-gradient(rgba(255,255,255,.08)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,.08)_1px,transparent_1px)] [background-size:64px_64px]" />
      <div className="relative mx-auto grid max-w-7xl gap-12 px-6 py-16 lg:grid-cols-[1.05fr_.95fr] lg:px-10 lg:py-24">
        <div className="flex flex-col justify-center">
          <div className="mb-8 inline-flex w-fit items-center gap-2 rounded-full border border-white/20 px-4 py-2 text-xs tracking-[0.18em] text-white/80">
            <ShieldCheck className="h-4 w-4" />
            {eyebrow}
          </div>
          <h1 className="max-w-4xl text-6xl font-[330] leading-none tracking-[0.04em] text-white md:text-7xl lg:text-8xl">
            <span className="block">{prefix}</span>
            <span className="relative mt-2 block h-[1.05em] overflow-hidden text-[#c1fbd4]">
              {titles.map((title, index) => (
                <motion.span
                  key={title}
                  className="absolute left-0 top-0"
                  initial={{ opacity: 0, y: 80 }}
                  transition={{ type: "spring", stiffness: 60, damping: 18 }}
                  animate={titleNumber === index ? { y: 0, opacity: 1 } : { y: titleNumber > index ? -90 : 90, opacity: 0 }}
                >
                  {title}
                </motion.span>
              ))}
            </span>
          </h1>
          <p className="mt-8 max-w-2xl text-lg font-medium leading-8 text-white/70 md:text-xl">
            {description}
          </p>
          <div className="mt-10 flex flex-wrap gap-3">
            <Button variant="outline-on-dark" size="lg">{secondaryAction}</Button>
            <Button variant="aloe-pill" size="lg">{primaryAction}<ArrowRight className="ml-2 h-4 w-4" /></Button>
          </div>
        </div>
        <div className="relative min-h-[420px] rounded-t-[28px] border border-white/10 bg-[#0a0a0a] p-4 shadow-[inset_0_1px_0_rgba(255,255,255,.08)]">
          <div className="grid h-full grid-cols-6 grid-rows-6 gap-3">
            <div className="col-span-4 row-span-3 rounded-2xl border border-white/10 bg-white/[.04] p-5">
              <div className="mb-8 h-3 w-28 rounded-full bg-white/20" />
              <div className="h-20 rounded-xl bg-[#c1fbd4]" />
            </div>
            <div className="col-span-2 row-span-2 rounded-2xl border border-white/10 bg-white/[.04]" />
            <div className="col-span-2 row-span-2 rounded-2xl border border-white/10 bg-white/[.08]" />
            <div className="col-span-3 row-span-3 rounded-2xl border border-white/10 bg-white/[.04] p-5">
              <div className="space-y-3">
                <div className="h-3 rounded-full bg-white/20" />
                <div className="h-3 w-4/5 rounded-full bg-white/20" />
                <div className="h-3 w-3/5 rounded-full bg-white/20" />
              </div>
            </div>
            <div className="col-span-3 row-span-2 rounded-2xl border border-white/10 bg-[#1e2c31]" />
            <div className="col-span-6 row-span-1 rounded-2xl border border-white/10 bg-white/[.04]" />
          </div>
        </div>
      </div>
    </section>
  );
}

export { Hero };
```

- [ ] **Step 2: Run build**

Run:

```bash
npm run build
```

Expected: build completes successfully.

---

### Task 3: React Login Shell

**Files:**
- Modify: `src/App.tsx` login branch around `if (route === "login")`
- Verify: `npm run build`

- [ ] **Step 1: Replace login outer shell classes and structure**

In `src/App.tsx`, inside `if (route === "login")`, remove unused `loginTitles` and `loginSubtitle` constants. Replace the returned top-level login JSX with a black canvas structure:

```tsx
return (
  <div className="min-h-screen bg-black text-white">
    <header className="mx-auto flex max-w-7xl items-center justify-between px-6 py-6 lg:px-10">
      <div className="flex items-center gap-3">
        <div className="flex h-10 w-10 items-center justify-center rounded-full border border-white/20 bg-white text-black">
          <Shield className="h-5 w-5" />
        </div>
        <span className="text-sm font-semibold tracking-[0.22em]">SMART CAMPUS</span>
      </div>
      <button
        onClick={() => setDarkMode(!darkMode)}
        className="rounded-full border border-white/20 px-4 py-2 text-xs font-medium text-white/80 hover:bg-white hover:text-black"
      >
        {darkMode ? "Light" : "Dark"}
      </button>
    </header>

    <main className="mx-auto grid max-w-7xl gap-10 px-6 pb-16 lg:grid-cols-[1fr_440px] lg:px-10">
      <Hero
        eyebrow="Platform akademik terpadu"
        prefix="Kampus digital yang"
        titles={["modern", "terintegrasi", "cepat", "rapi", "efisien"]}
        description="Smart Campus System menyatukan akademik, pembayaran UKT, absensi, pengumuman, dan parkir dalam satu pengalaman kampus yang rapi."
        secondaryAction="Lihat fitur"
        primaryAction="Masuk sekarang"
      />

      <div className="flex items-center">
        <div className="w-full rounded-3xl border border-white/10 bg-[#0a0a0a] p-8 shadow-[inset_0_1px_0_rgba(255,255,255,.08)]">
          <div className="mb-8">
            <p className="text-xs uppercase tracking-[0.22em] text-white/50">Login akademik</p>
            <h2 className="mt-3 text-3xl font-[330] tracking-wide text-white">Selamat Datang</h2>
            <p className="mt-2 text-sm text-white/55">Masuk menggunakan akun Smart Campus Anda.</p>
          </div>
          {/* keep existing notification, form, and demo account block here; update their className to dark pill styles in next step */}
        </div>
      </div>
    </main>
  </div>
);
```

Move the existing notification, form, submit `Button`, and demo account block into the marked card area.

- [ ] **Step 2: Update login form classes**

For each login `<label>`, use:

```tsx
className="mb-2 block text-xs font-medium uppercase tracking-[0.18em] text-white/50"
```

For each login `<input>`, use:

```tsx
className="h-12 w-full rounded-full border border-white/15 bg-black px-5 text-sm text-white outline-none transition focus:border-white focus:ring-2 focus:ring-white/20"
```

For the submit `Button`, use:

```tsx
<Button type="submit" variant="aloe-pill" className="mt-2 w-full">
  Masuk ke Sistem <ArrowRight className="ml-2 h-4 w-4" />
</Button>
```

For the demo account wrapper, use:

```tsx
className="mt-6 rounded-3xl border border-white/10 bg-white/[.03] p-4 text-xs text-white/60"
```

For demo account `<code>` elements, use:

```tsx
className="rounded-full bg-white/10 px-2 py-1 text-[#c1fbd4]"
```

- [ ] **Step 3: Include dosen demo account in React login**

Add this row to the React demo account block:

```tsx
<div className="flex justify-between items-center">
  <span>Dosen: <code className="rounded-full bg-white/10 px-2 py-1 text-[#c1fbd4]">dosen001</code></span>
  <span>Pass: <code className="rounded-full bg-white/10 px-2 py-1 text-[#c1fbd4]">dosen123</code></span>
</div>
```

- [ ] **Step 4: Run build**

Run:

```bash
npm run build
```

Expected: build completes successfully.

---

### Task 4: React Transactional App Shell

**Files:**
- Modify: `src/App.tsx` authenticated shell around `return (` after `renderSidebarLinks`
- Verify: `npm run build`

- [ ] **Step 1: Update authenticated shell canvas**

Replace the authenticated root wrapper class with:

```tsx
className="min-h-screen bg-[#fbfbf5] text-black"
```

Replace sidebar class with:

```tsx
className="fixed bottom-0 top-0 z-20 flex w-72 shrink-0 flex-col justify-between border-r border-[#e4e4e7] bg-white"
```

Replace main container class with:

```tsx
className="flex min-h-screen flex-1 flex-col pl-72"
```

Replace top navbar class with:

```tsx
className="sticky top-0 z-10 flex h-16 items-center justify-between border-b border-[#e4e4e7] bg-white/90 px-8 backdrop-blur"
```

Replace content `<main>` class with:

```tsx
className="flex-grow p-8"
```

- [ ] **Step 2: Update sidebar active classes**

For every sidebar button active branch, replace active class string with:

```tsx
"bg-black text-white shadow-none"
```

For inactive branch, replace with:

```tsx
"text-zinc-600 hover:bg-zinc-100 hover:text-black"
```

Ensure each nav button base class includes `rounded-full`:

```tsx
className={`w-full flex items-center gap-3 px-4 py-3 rounded-full text-sm font-medium transition-all ${...}`}
```

- [ ] **Step 3: Replace dashboard gradient card classes**

For dashboard stat cards in `admin-dashboard`, replace gradient card class patterns with white/aloe transactional card classes:

Standard white cards:

```tsx
className="flex h-36 flex-col justify-between rounded-2xl border border-[#e4e4e7] bg-white p-5 text-black shadow-[0_8px_8px_rgba(0,0,0,.06),0_2px_2px_rgba(0,0,0,.05)]"
```

Featured aloe card:

```tsx
className="flex h-36 flex-col justify-between rounded-2xl border border-[#b4efc6] bg-[#c1fbd4] p-5 text-black shadow-[0_8px_8px_rgba(0,0,0,.06),0_2px_2px_rgba(0,0,0,.05)]"
```

Use aloe card only for one key metric, not all cards.

- [ ] **Step 4: Run build**

Run:

```bash
npm run build
```

Expected: build completes successfully.

---

### Task 5: PHP Cinematic Login

**Files:**
- Modify: `index.php`
- Verify: `php -l index.php`

- [ ] **Step 1: Replace CSS tokens and body style**

In `index.php`, inside `<style>`, define tokens near the top:

```css
:root {
    --canvas-night: #000000;
    --canvas-night-elevated: #0a0a0a;
    --canvas-light: #ffffff;
    --canvas-cream: #fbfbf5;
    --ink: #000000;
    --on-primary: #ffffff;
    --aloe-10: #c1fbd4;
    --hairline-dark: #1e2c31;
    --shade-40: #a1a1aa;
    --radius-pill: 9999px;
}
```

Replace `body` style with:

```css
body {
    font-family: 'Plus Jakarta Sans', Inter, -apple-system, BlinkMacSystemFont, sans-serif;
    min-height: 100vh;
    background: var(--canvas-night);
    color: var(--on-primary);
    position: relative;
    overflow-x: hidden;
    -webkit-font-smoothing: antialiased;
    font-feature-settings: "ss03";
}
```

- [ ] **Step 2: Replace gradient glow styles with editorial grid**

Remove `.bg-glow*` rules and add:

```css
.editorial-grid {
    position: fixed;
    inset: 0;
    pointer-events: none;
    opacity: .35;
    background-image:
        linear-gradient(rgba(255,255,255,.08) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,.08) 1px, transparent 1px);
    background-size: 64px 64px;
}
```

Replace the two `<div class="bg-glow ..."></div>` elements with:

```html
<div class="editorial-grid"></div>
```

- [ ] **Step 3: Update PHP login card styles**

Replace `.login-card` CSS with:

```css
.login-card {
    background: var(--canvas-night-elevated);
    border: 1px solid rgba(255,255,255,.1);
    border-radius: 28px;
    padding: 44px 40px;
    box-shadow: inset 0 1px 0 rgba(255,255,255,.08);
}
```

Replace `.input-wrapper input` background/text/border/radius with:

```css
.input-wrapper input {
    width: 100%;
    min-height: 48px;
    padding: 14px 16px 14px 48px;
    background: #000;
    border: 1px solid rgba(255,255,255,.16);
    border-radius: var(--radius-pill);
    color: #fff;
    font-size: 14.5px;
    font-family: inherit;
    font-weight: 500;
    transition: all 0.2s ease;
    outline: none;
}
```

Replace `.btn-login` with black/aloe pill:

```css
.btn-login {
    width: 100%;
    min-height: 48px;
    padding: 14px;
    background: var(--aloe-10);
    border: none;
    border-radius: var(--radius-pill);
    color: #000;
    font-size: 15px;
    font-weight: 700;
    font-family: inherit;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-top: 28px;
}
```

- [ ] **Step 4: Run PHP lint**

Run:

```bash
php -l index.php
```

Expected: `No syntax errors detected in index.php`.

---

### Task 6: Shared PHP Transactional Header CSS

**Files:**
- Modify: `includes/header_admin.php`
- Modify: `includes/header_dosen.php`
- Modify: `includes/header_mahasiswa.php`
- Verify: `php -l` each file

- [ ] **Step 1: Apply shared token block to each header**

In each header file, update `:root` to include these tokens while preserving role-specific values where needed:

```css
--canvas-light: #ffffff;
--canvas-cream: #fbfbf5;
--ink: #000000;
--on-primary: #ffffff;
--aloe-10: #c1fbd4;
--pistachio-10: #d4f9e0;
--hairline-light: #e4e4e7;
--shade-40: #a1a1aa;
--shade-50: #71717a;
--sidebar-width: 272px;
--sidebar-bg: #ffffff;
--sidebar-surface: #f8f8f2;
--sidebar-border: #e4e4e7;
--sidebar-text: #52525b;
--sidebar-text-hover: #000000;
--sidebar-active-bg: #000000;
--navbar-height: 68px;
--radius-pill: 9999px;
```

- [ ] **Step 2: Update body, sidebar, and topbar in each header**

Use these CSS definitions in all three header files:

```css
body {
    font-family: 'Plus Jakarta Sans', Inter, -apple-system, BlinkMacSystemFont, sans-serif;
    background: var(--canvas-cream);
    color: var(--ink);
    margin: 0;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
    font-feature-settings: "ss03";
}

.sidebar {
    position: fixed;
    top: 0; left: 0; bottom: 0;
    width: var(--sidebar-width);
    background: var(--sidebar-bg);
    z-index: 1100;
    display: flex;
    flex-direction: column;
    border-right: 1px solid var(--sidebar-border);
    overflow: hidden;
}

.sidebar-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    border-radius: var(--radius-pill);
    color: var(--sidebar-text);
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 4px;
    transition: all var(--transition-fast);
}

.sidebar-link:hover {
    background: var(--sidebar-surface);
    color: var(--sidebar-text-hover);
}

.sidebar-link.active {
    background: var(--sidebar-active-bg);
    color: #fff;
    box-shadow: none;
}

.navbar-top {
    position: fixed;
    top: 0; left: 0; right: 0;
    height: var(--navbar-height);
    background: rgba(255,255,255,.9);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border-bottom: 1px solid var(--hairline-light);
    z-index: 1000;
    display: flex;
    align-items: center;
    padding: 0 28px 0 calc(var(--sidebar-width) + 28px);
    gap: 16px;
}

.main-wrapper {
    margin-left: var(--sidebar-width);
    margin-top: var(--navbar-height);
    min-height: calc(100vh - var(--navbar-height));
    padding: 32px;
    max-width: calc(100vw - var(--sidebar-width));
    background: var(--canvas-cream);
}
```

- [ ] **Step 3: Add Bootstrap transactional overrides to each header**

Append this CSS before responsive rules in all three header files:

```css
.btn, .btn-primary, .btn-outline-primary, .btn-success, .btn-warning, .btn-danger, .btn-secondary {
    border-radius: var(--radius-pill) !important;
    font-weight: 650;
    padding: 9px 18px;
    box-shadow: none !important;
}

.btn-primary {
    background: #000 !important;
    border-color: #000 !important;
    color: #fff !important;
}

.btn-outline-primary {
    background: #fff !important;
    border-color: #000 !important;
    color: #000 !important;
}

.card {
    border: 1px solid var(--hairline-light) !important;
    border-radius: 12px !important;
    background: #fff !important;
    box-shadow: 0 8px 8px rgba(0,0,0,.06), 0 2px 2px rgba(0,0,0,.05) !important;
}

.card-header {
    background: #fff !important;
    border-bottom: 1px solid var(--hairline-light) !important;
    font-weight: 650;
}

.table th {
    background: #fbfbf5 !important;
    color: #52525b !important;
    font-size: 11px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: .08em;
    border-bottom: 1px solid var(--hairline-light) !important;
}

.table td {
    border-color: var(--hairline-light) !important;
    color: #27272a;
}

.badge {
    border-radius: var(--radius-pill) !important;
    padding: 6px 10px;
    font-weight: 650;
}

.form-control, .form-select {
    min-height: 44px;
    border: 1px solid var(--hairline-light) !important;
    border-radius: 8px !important;
    box-shadow: none !important;
}

.form-control:focus, .form-select:focus {
    border-color: #000 !important;
    box-shadow: 0 0 0 3px rgba(0,0,0,.08) !important;
}
```

- [ ] **Step 4: Run PHP lint**

Run:

```bash
php -l includes/header_admin.php && php -l includes/header_dosen.php && php -l includes/header_mahasiswa.php
```

Expected: no syntax errors in all three files.

---

### Task 7: Verification Pass

**Files:**
- Verify: React build and PHP files

- [ ] **Step 1: Build React**

Run:

```bash
npm run build
```

Expected: `✓ built`.

- [ ] **Step 2: PHP lint modified files**

Run:

```bash
php -l index.php && php -l includes/header_admin.php && php -l includes/header_dosen.php && php -l includes/header_mahasiswa.php
```

Expected: no syntax errors.

- [ ] **Step 3: Start local PHP server**

Run:

```bash
php -S 127.0.0.1:8087 -t .
```

Expected: server listens on `127.0.0.1:8087`. If port is busy, use `8088` and update commands below.

- [ ] **Step 4: Test admin login redirect**

Run in another shell:

```bash
curl -s -i -c /tmp/sc-admin.txt -d 'username=admin&password=admin123' http://127.0.0.1:8087/index.php | tr -d '\r' | sed -n '1,12p'
```

Expected output includes:

```text
HTTP/1.1 302 Found
Location: /smart-campus/admin/dashboard.php
```

- [ ] **Step 5: Test dosen login redirect**

Run:

```bash
curl -s -i -c /tmp/sc-dosen.txt -d 'username=dosen001&password=dosen123' http://127.0.0.1:8087/index.php | tr -d '\r' | sed -n '1,12p'
```

Expected output includes:

```text
HTTP/1.1 302 Found
Location: /smart-campus/dosen/dashboard.php
```

- [ ] **Step 6: Test mahasiswa login redirect**

Run:

```bash
curl -s -i -c /tmp/sc-mhs.txt -d 'username=mhs001&password=mhs123' http://127.0.0.1:8087/index.php | tr -d '\r' | sed -n '1,12p'
```

Expected output includes:

```text
HTTP/1.1 302 Found
Location: /smart-campus/mahasiswa/dashboard.php
```

- [ ] **Step 7: Stop local server**

Stop the PHP server process with Ctrl+C or the task stop tool.

---

## Self-Review

Spec coverage:
- Cinematic login: Tasks 2, 3, 5.
- Transactional dashboard shell: Tasks 4, 6.
- shadcn pill components: Task 1.
- PHP role shells: Task 6.
- Accessibility/touch targets: Tasks 1, 3, 5, 6 use pill buttons and 44px+ inputs.
- Verification: Task 7.

Placeholder scan:
- No TODO/TBD/later placeholders.
- Each task includes exact file paths and exact commands.

Type consistency:
- Button variant names match Task 1 and later usage: `outline-on-dark`, `aloe-pill`.
- Hero prop names match Task 2 and Task 3 usage.
