# PB Transport

## Overview

A bold, trustworthy design system for PB Transport (Putra Bali Transport, Sanur). PB Transport takes its palette straight from the brand mark: a fiery red-to-orange-to-yellow swoosh set against deep black and crisp white. The interface pairs warm Balinese brand energy with compact, scannable Shadcn UI component proportions suited for daily fleet, booking, and accounting operations.

## Colors

Colors are sampled from the PB Transport logo:

- **Primary** (#E31E24): Call-to-action buttons, active sidebar items, selected calendar dates (Swoosh Red)
- **Primary Hover** (#C4181E): Hover and pressed state for primary red actions
- **Secondary** (#F26B21): Secondary accents, progress bars, route highlights (Swoosh Orange)
- **Accent** (#FDB913): Highlights on dark surfaces, active badges, focus rings (Swoosh Gold)
- **Brand Dark** (#0B0B0B): Persistent sidebar navigation, hero summary bands, calendar header, print accents (Logo Black)
- **Neutral** (#767676): Control borders and secondary icons (Foggy Gray)
- **Background** (#FFFFFF): Primary workspace canvas
- **Surface** (#F7F7F7): Subtle card fills, table headers, dialog footers
- **Text Primary** (#222222): Headlines, titles, primary table and ledger content
- **Text Secondary** (#595959): Supporting metadata and descriptions (WCAG AA 7.0:1 on white)
- **Text on Dark** (#FFFFFF): Primary text on Brand Dark surfaces
- **Border** (#DDDDDD): Dividers, card outlines, table row borders
- **Success** (#006E04): Confirmed bookings, verified deposits, settled invoices
- **Warning** (#8A4F00): Pending deposits, approaching 5,000 KM service alerts (WCAG AA 6.21:1 on white)
- **Error** (#9E1C13): Validation errors, overdue maintenance, unpaid balances

### Brand Gradient

- **Swoosh Gradient**: `linear-gradient(135deg, #E31E24 0%, #F26B21 55%, #FDB913 100%)`
- Use for hero accents, progress bars, and subtle dividers. Never as a background behind body text, and never on buttons (buttons stay solid Primary Red).

### Contrast Notes

- White text on Primary Red (#E31E24) passes WCAG AA at 4.69:1. Pair with weight 600 for crisp legibility.
- Accent Gold (#FDB913) fails contrast on white. Use it only on Brand Dark (#0B0B0B), or as a badge fill with #222222 text on top.
- Always pair status colors with clear text labels or symbols rather than relying on color alone.

## Typography

- **Display Font**: Nunito Sans (weights 600, 700, 800)
- **Body Font**: DM Sans (weights 400, 500, 600, 700)
- **Code / Numeric ID Font**: JetBrains Mono (weights 400, 600)

Scale tokens (`--text-xs` through `--text-9xl`):
- `text-xs`: `0.75rem` (12px), line-height `calc(1 / 0.75)`
- `text-sm`: `0.875rem` (14px), line-height `calc(1.25 / 0.875)`
- `text-base`: `1rem` (16px), line-height `calc(1.5 / 1)`
- `text-lg`: `1.125rem` (18px), line-height `calc(1.75 / 1.125)`
- `text-xl`: `1.25rem` (20px), line-height `calc(1.75 / 1.25)`
- `text-2xl`: `1.5rem` (24px), line-height `calc(2 / 1.5)`
- `text-3xl`: `1.875rem` (30px), line-height `calc(2.25 / 1.875)`

## Elevation

- **Level 1**: `0 1px 2px rgba(0,0,0,0.08), 0 4px 12px rgba(0,0,0,0.05)` for elevated cards and KPI tiles.
- **Level 2**: `0 2px 4px rgba(0,0,0,0.08), 0 8px 24px rgba(0,0,0,0.12)` for modals, date pickers, and dropdown menus.
- On Brand Dark surfaces, replace shadows with a `1px solid rgba(255,255,255,0.14)` border.

## Components (Shadcn UI Padding & Sizing Standard)

- **App Shell & Sidebar Navigation**: Persistent `256px` left sidebar in Brand Dark (`#0B0B0B`) on desktop (`>= 1024px`) with grouped module links (`6px 12px` item padding, `8px` radius, `#E31E24` active fill). On tablet and mobile (`< 1024px`), collapses into a slide-over drawer triggered from a labeled `Menu` button in the `56px` sticky topbar.
- **Buttons (Shadcn UI sizing)**:
  - Default (`.pb-btn`, `h-9`): `36px` (`2.25rem`) height on desktop, `6px 14px` (`0.375rem 0.875rem`) padding, `8px` radius, DM Sans `14px` (`--text-sm`) weight `600`.
  - Small (`.pb-btn-sm`, `h-8`): `32px` (`2rem`) height on desktop, `4px 12px` (`0.25rem 0.75rem`) padding, `12px` (`--text-xs`) weight `600`.
  - Large (`.pb-btn-lg`, `h-10`): `40px` (`2.5rem`) height on desktop, `8px 20px` (`0.5rem 1.25rem`) padding, `14px` (`--text-sm`) weight `600`.
  - Touch adaptation: On mobile/tablet viewports (`< 1024px`), interactive buttons and controls expand to `44px` minimum touch target height while preserving compact desktop density.
- **Inputs & Selects (Shadcn UI sizing)**: `36px` (`2.25rem`, `h-9`) height on desktop (`44px` on touch screens), `4px 12px` (`0.25rem 0.75rem`) padding, `1px solid #767676` border, `8px` border-radius, DM Sans `14px` (`--text-sm`). Textareas use `8px 12px` (`0.5rem 0.75rem`) padding. Numeric and currency inputs format thousands separators live (`1.250.000` / `1,250,000`) with an inline `Rp` prefix group where applicable.
- **Date & Date-Time Picker**: Custom themed popup calendar (`12px` radius, Level 2 shadow, Brand Dark `#0B0B0B` month header with white typography and `#FDB913` navigation hover, Primary Red `#E31E24` selected date, `2px solid #0B0B0B` today outline).
- **Badges (Shadcn UI sizing)**: Compact pill (`9999px` radius), `2px 10px` (`0.125rem 0.625rem`) padding, DM Sans `12px` (`--text-xs`) weight `600`, `1.25` line-height.
- **Filter Chips**: Pill-shaped (`9999px` radius), `32px` (`2rem`) height on desktop (`44px` on touch screens), `4px 12px` (`0.25rem 0.75rem`) padding, `12px` (`--text-xs`) weight `600`. Selected state uses `#222222` fill with white text.
- **Cards & Tables**: Cards use `12px` radius, `1px solid #DDDDDD` border, and `20px` (mobile) to `24px` (`1.5rem`, desktop) padding. Data tables use `40px` header height (`0 12px` padding) and `8px 12px` (`0.5rem 0.75rem`) cell padding.

## Spacing

- Base unit: `4px` / `8px` Shadcn rhythm (`0.25rem`, `0.375rem`, `0.5rem`, `0.75rem`, `1rem`, `1.25rem`, `1.5rem`, `2rem`)
- Control internal padding: `4px 12px` inputs/small buttons, `6px 14px` standard buttons, `2px 10px` badges, `8px 12px` table cells
- Card & modal padding: `20px` mobile, `24px` (`1.5rem`) desktop
- Grid & section spacing: `16px` (`1rem`) to `24px` (`1.5rem`) between cards and panels

## Border Radius

- `4px`: License plate tags, small inline code markers
- `8px`: Buttons, inputs, selects, sidebar links, table wrappers
- `12px`: Cards, dialogs, date picker popups, chart/calendar panels
- `16px`: Dark hero summary strip
- `9999px`: Badges, filter chips, avatar circles

## Do's and Don'ts

- Do let Brand Dark (`#0B0B0B`) anchor the persistent left sidebar, hero strip, and calendar popup header so the PB Transport logo sits on its native black background
- Do use the red-to-yellow Swoosh Gradient sparingly as a thin accent line or progress bar
- Don't overuse Primary Red: reserve it for primary CTAs, active sidebar state, and selected calendar dates
- Don't use Accent Gold as text on white backgrounds
- Do format currency and numeric inputs with live thousand separators for unambiguous data entry
- Don't rely on color alone for status: pair semantic fills with clear localized labels
