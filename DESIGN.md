# DESIGN.md: YUME STICKER

## Direction Summary
- **Product:** YUME STICKER (Sticker & Audio Pack API Studio)
- **Surface Mode:** Operate (interactive sticker creation studio and Sanctum API console)
- **Dials:** `ENERGY 2 / RHYTHM 2 / MOTION 1`
- **Visual Language:** Tactile Micro-UI / Neumorphic-Glass Hybrid

## Color System (WCAG AA Verified)
Core palette uses warm neutral tactile surfaces with one deliberate Cobalt accent (max 2 neutral cores + 1 accent, R-29). All 19 foreground/background pairings were verified with `contrast-check.py` (>= 5.66:1).

### Light Tactile Mode
- Ground: `#ECEAE4` (Warm Alabaster)
- Elevated Tactile Surface: `#F4F2ED`
- Recessed Input Well: `#E3E0D8`
- Primary Ink: `#1C1B18` (14.32:1 on ground, 15.39:1 on surface)
- Muted Ink: `#535048` (6.69:1 on ground, 7.19:1 on surface)
- Single Accent: `#2B4C7E` (8.61:1 with `#FFFFFF`, 7.70:1 on surface)
- Semantic Status (paired with text/labels): OK `#1B6B4A`, Warn `#8A5300`, Error `#A62626`

### Dark Tactile Mode
- Ground: `#18191C` (Matte Obsidian)
- Elevated Tactile Surface: `#202226`
- Recessed Input Well: `#131417`
- Primary Ink: `#F1EFEA` (15.30:1 on ground, 13.86:1 on surface)
- Muted Ink: `#A6A39B` (6.98:1 on ground, 6.32:1 on surface)
- Accent: `#2B4C7E` (primary buttons) / `#7AA6E8` (text accent, 6.41:1 on surface)
- Semantic Status: OK `#5AD19E`, Warn `#F0B354`, Error `#F28B82`

## Typography (Self-Hosted via Vite Bunny Fonts)
- **Display & Wordmark:** `Bricolage Grotesque` (500, 600, 700), chosen for its warm geometric-tactile character rather than default AI sans fonts.
- **Body & UI Controls:** `Onest` (400, 500, 600), chosen for high legibility across dense form controls and mobile viewports.
- **Technical API Data:** `Azeret Mono` (400, 500), restricted strictly to HTTP methods, endpoint paths, status codes, file metadata, and Bearer token previews.

## Tactile & Glass Discipline (R-10, R-11, R-12, R-31)
- **Glassmorphism Dose Cap (R-10):** applied strictly to 2 elements only: (1) `.yg-glass-bar` sticky topbar, and (2) `.yg-glass-sheet` modal dialog surfaces. All studio plates, sticker cards, and forms remain solid matte.
- **Radius Hierarchy (R-11):** `16px` for major plates/modals, `12px` for tactile keys and recessed wells, `8px` for inline type/status tags.
- **Motion (MOTION 1):** physical press detent (`translateY(1px)` + inset shadow) and hover lift only; zero endless loops or decorative pulses.
- **Responsive Architecture (R-03):** 3 distinct viewport states (Desktop 12-col rail + 2-col sticker grid, Tablet single-pane with bottom switcher, Mobile `< 640px` single-column with `44px+` safe-area bottom navigation).
