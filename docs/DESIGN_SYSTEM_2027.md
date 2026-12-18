# VaultKey Digital — 2027 Design System ("Encrypted Future Commerce")

## 1. Visual Philosophy
**Encrypted Future Commerce** combines zero-trust cybersecurity clarity with dark 2027 spatial gaming aesthetics: frosted depth, controlled refractive highlights, live cryptographic status feedback, and zero visual clutter.

---

## 2. Color Tokens (`public/assets/css/store.css`)
| Token | Value | Purpose |
| :--- | :--- | :--- |
| `--vk-void` | `#050508` | Deep void canvas background |
| `--vk-charcoal` | `#0b0d14` | Recessed surface & thumbnail wells |
| `--vk-surface-elevated` | `#101420` | Dropdowns, modals, secondary docks |
| `--vk-glass` | `rgba(15, 19, 32, 0.58)` | Glassmorphism 2.0 card fill |
| `--vk-glass-strong` | `rgba(11, 14, 24, 0.86)` | Navigation shell, command palette, sticky docks |
| `--vk-cyan` | `#00F0FF` | Primary electric cipher & active focus |
| `--vk-violet` | `#8B5CFF` | Holographic ambient glow & spatial gradient pair |
| `--vk-gold` | `#F5C451` | Featured & high-confidence AI match highlights |
| `--vk-emerald` | `#10F5A0` | Verified security pulse & live stock indicator |
| `--vk-border` | `rgba(255, 255, 255, 0.08)` | Hairline structural edge |
| `--vk-border-specular` | `rgba(255, 255, 255, 0.16)` | Top specular light refraction edge |
| `--vk-text` | `#F3F6FC` | Primary high-contrast body copy |
| `--vk-muted` | `#94A3B8` | Secondary telemetry & metadata |

---

## 3. Elevation System
- **Level 0 — Void Stage**: `#050508` + subtle radial volumetric cyan/violet ambient orbs + `<canvas id="vk-particle-canvas">` + 3% SVG micro-noise overlay.
- **Level 1 — Frosted Surface (`.vk-card`)**: `backdrop-filter: blur(20px) saturate(155%)`, `1px solid var(--vk-border)`, inner top hairline refraction.
- **Level 2 — Spatial Interactive Card (`.vk-card-spatial`)**: Dynamic cursor spotlight (`radial-gradient` anchored to `--mx`/`--my`), subtle 3D perspective tilt (`±4.5deg`), diagonal light sweep on hover.
- **Level 3 — Floating Command & Buy Docks**: Stronger frosted backdrop (`0.86` alpha + `28px` blur), soft neon halo shadow.
- **Level 4 — Overlays & Command Search Modal**: Elevated spotlight container with blurred page scrim.

---

## 4. Typography Hierarchy
- **Display & UI Sans**: `'Inter', system-ui, -apple-system, sans-serif` with optical letter-spacing (`-0.03em` for `h1`/display, `-0.02em` for section titles).
- **Cryptographic Telemetry & Keys**: `'JetBrains Mono', ui-monospace, monospace` for SKUs, live cipher previews, order tokens, decrypted keys, and confidence telemetry.
- **RTL Parity**: Complete bidirectional support (`dir="rtl"` for `fa` and `ar`) using logical padding/margins and directional overrides.

---

## 5. Motion Principles
- **Spring Curve**: `--vk-ease-spring: cubic-bezier(0.22, 1, 0.36, 1)` for card lifts, modal entrances, and reveals.
- **Native View Transitions**: `@view-transition { navigation: auto; }` where supported.
- **Scroll Reveals**: Progressive `IntersectionObserver` reveal (`vk-reveal` → `is-visible`) keeping initial content accessible even if JS is disabled.
- **Reduced Motion**: `@media (prefers-reduced-motion: reduce)` immediately disables canvas particles, 3D tilt, ambient orb movement, pulse rings, and shimmer sweeps.

---

## 6. Component & Page Architecture
- **Global Shell (`layouts/store.blade.php`)**: Sticky frosted navbar, live vault online indicator, `Ctrl+K` / `Cmd+K` Predictive Command Search modal wired to `/api/v1/catalog?q=...`, 6-locale switcher, customer account menu, and structured footer.
- **Homepage (`store/home.blade.php`)**: Split hero + Living Encrypted Vault interactive 3D token card, Smart Region Personalization assistant, expandable Category Bento grid, Popular Spatial Product cards, Why VaultKey 4-card grid, interactive 4-step purchase journey, expandable Trust & Security Center with key decryption visualizer, searchable FAQ, and Support CTA.
- **Catalog (`store/catalog.blade.php`)**: Horizontal brand category rail, frosted AJAX filter dock, live stock & Smart Region Match badges on cards.
- **Product Page (`store/product.blade.php`)**: Cinematic product visual showcase with light sweep, real-time trust telemetry, Smart Region Compatibility verification, sticky Buy Dock, Schema.org `Product` JSON-LD.
- **Checkout (`store/checkout.blade.php`)**: 3-step encrypted progress indicator, dynamic supplier parameter fields, live USD total computation, biometric-style confirmation feedback on submit.
