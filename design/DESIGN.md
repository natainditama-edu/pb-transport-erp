# PB Transport

## Overview

A bold, trustworthy design system for a transport brand. PB Transport takes its palette straight from the logo: a fiery red-to-orange-to-yellow swoosh set against deep black and crisp white. The aesthetic stays rounded, friendly, and photographic, but the energy shifts from "cozy stay" to "moving forward": confident, fast, and reliable.

## Colors

Colors are sampled from the PB Transport logo (approximate hex values; swap in exact brand values if you have the original logo file).

- **Primary** (#E31E24): Call-to-action buttons, key highlights, active states — Swoosh Red
- **Primary Hover** (#C4181E): Hover and pressed state for primary red actions
- **Secondary** (#F26B21): Secondary accents, progress, route highlights, badges — Swoosh Orange
- **Accent** (#FDB913): Highlights on dark surfaces, ratings, promo tags — Swoosh Gold
- **Brand Dark** (#0B0B0B): Header, hero, footer, and any surface that mirrors the logo's black background — Logo Black
- **Neutral** (#767676): Body text, secondary labels, icons — Foggy Gray
- **Background** (#FFFFFF): Primary page background, clean and open
- **Surface** (#F7F7F7): Card backgrounds, search bar fills, section dividers
- **Text Primary** (#222222): Headlines, titles, primary content
- **Text Secondary** (#717171): Descriptions, metadata, supporting text
- **Text on Dark** (#FFFFFF): Text and outlines on Brand Dark, matching the white "PB TRANSPORT" lettering
- **Border** (#DDDDDD): Dividers, card outlines, input borders
- **Success** (#008A05): Confirmed trips, verified drivers, positive confirmations
- **Warning** (#B26A00): Delays, pricing alerts, availability warnings (deeper amber so it stays distinct from Secondary Orange and readable on white)
- **Error** (#B42318): Booking errors, validation failures, cancellation (deeper crimson so it stays distinct from Primary Red; always pair with an icon and message, never color alone)

### Brand Gradient

- **Swoosh Gradient**: `linear-gradient(135deg, #E31E24 0%, #F26B21 55%, #FDB913 100%)`
- Use for hero accents, progress bars, dividers, and decorative route lines. Never as a background behind body text, and never on buttons (buttons stay solid Primary Red).

### Contrast Notes

- White text on Primary Red (#E31E24) passes for large/bold text and buttons (16px weight 600). Avoid small regular-weight white text on red.
- Accent Gold (#FDB913) fails contrast on white. Use it only on Brand Dark, or as a fill with #222222 text on top. Never as text on white.
- Secondary Orange (#F26B21) is for fills, icons, and large elements. For orange text on white, use Warning (#B26A00) or Primary Hover instead.

## Typography

- **Display Font**: Nunito Sans — loaded from Google Fonts
- **Body Font**: DM Sans — loaded from Google Fonts
- **Code Font**: JetBrains Mono — loaded from Google Fonts

Nunito Sans serves as the display face, bringing a rounded, humanist warmth to headlines and marketing copy at weights 700 and 800. DM Sans handles all body text, UI labels, and navigation at weights 400, 500, and 600. The typography system favors bold, large titles with generous line heights to feel open and scannable. Letter-spacing is kept at default or slightly loose (0.01em) for smaller text to maintain readability.

- **Hero Title**: Nunito Sans 48px/56px, weight 800, tracking -0.01em
- **Section Title**: Nunito Sans 32px/40px, weight 700
- **Card Title**: Nunito Sans 22px/28px, weight 700
- **Subtitle**: DM Sans 18px/24px, weight 600
- **Body Large**: DM Sans 16px/24px, weight 400
- **Body**: DM Sans 14px/20px, weight 400
- **Body Small**: DM Sans 12px/16px, weight 400
- **Label**: DM Sans 12px/16px, weight 600, tracking 0.02em, uppercase (wide tracking of 0.08em is allowed for "TRANSPORT"-style wordmark labels)
- **Code**: JetBrains Mono 14px/20px, weight 400

## Elevation

Shadow strategy is subtle, using soft neutral shadows. Level 1 (0 1px 2px rgba(0,0,0,0.08), 0 4px 12px rgba(0,0,0,0.05)) is used for cards and listing tiles. Level 2 (0 2px 4px rgba(0,0,0,0.08), 0 8px 24px rgba(0,0,0,0.12)) is used for modals, date pickers, and dropdown menus. Level 3 (0 6px 20px rgba(0,0,0,0.12), 0 16px 40px rgba(0,0,0,0.16)) is reserved for the sticky booking bar and full-screen overlays. On hover, cards transition from Level 1 to Level 2 with a 200ms ease transition. On Brand Dark surfaces, replace shadows with a 1px rgba(255,255,255,0.12) border.

## Components

- **Buttons**: Primary uses #E31E24 fill, white text, 14px/24px padding, 8px border-radius, weight 600 at 16px. Large variant is 48px height with 24px/32px padding. Secondary has 1px #222222 border, transparent fill, #222222 text (on Brand Dark: 1px #FFFFFF border, white text). Ghost button is text-only in #222222. Primary darkens to #C4181E on hover with 150ms transition. Keyboard focus ring: 2px #FDB913 outline with 2px offset.
- **Cards**: White background, 12px border-radius, 1px #DDDDDD border. Image fills top with 12px top border-radius. Content area has 16px padding. Title in Nunito Sans 18px weight 700, subtitle in DM Sans 14px #717171. Favorite icon positioned absolute top-right at 12px offset (filled #E31E24 when active). Hover lifts with Level 2 shadow and subtle translateY(-2px).
- **Inputs**: 48px height, 1px #DDDDDD border, 8px border-radius, 12px horizontal padding. Focused state: 2px #222222 border. Label above input in DM Sans 12px weight 600. Error state: 2px #B42318 border with error message in #B42318 below.
- **Chips**: Pill-shaped (9999px radius), 1px #DDDDDD border, transparent background, DM Sans 14px weight 600, 8px/16px padding. Selected state: #222222 background, white text, no border. Filter chips include leading icon at 16px. Promo chip variant: #FDB913 fill with #222222 text.
- **Badges**: Small pill, DM Sans 12px weight 600. Status variants: Success (#008A05 text on tinted fill), Warning (#B26A00), Error (#B42318), Promo (#FDB913 fill, #222222 text).
- **Lists**: Listing rows use horizontal layout with 56px thumbnail, 16px gap. Title in Nunito Sans 16px weight 600, description in DM Sans 14px #717171, price in DM Sans 16px weight 700. Separator is 1px #DDDDDD with full bleed.
- **Checkboxes**: 24px rounded square with 4px border-radius. Unchecked: 2px #717171 border. Checked: #222222 fill with white checkmark. Animated with 150ms ease.
- **Tooltips**: White background, 8px border-radius, Level 2 shadow, #222222 text at 14px weight 400, 12px/16px padding. Arrow in matching white.
- **Navigation**: Sticky header 80px height. Default is Brand Dark (#0B0B0B) background with the logo on the left, matching the logo's native black. Search bar center (48px height, 1px rgba(255,255,255,0.2) border, 9999px radius with icon sections), user menu right. Active nav item gets a 3px Swoosh Gradient underline. Mobile bottom navigation with 5 icons at 56px height; active icon in #E31E24 on light, #FDB913 on dark.
- **Search**: Central search bar divided into segments (Pickup | Drop-off | Date | Passengers) with vertical dividers. 9999px border-radius, 1px #DDDDDD border, Level 1 shadow. Search submit button is a circular Primary Red button with white magnifier icon. Expands into a full search panel on focus. Small variant is single-line with magnifying glass icon.
- **Hero / Banner**: Brand Dark background with white headline; one Swoosh Gradient accent line or curve as a decorative nod to the logo swoosh. Keep the gradient to a single decorative element per screen.

## Spacing

- Base unit: 8px
- Scale: 4px, 8px, 12px, 16px, 24px, 32px, 40px, 48px, 64px, 80px
- Component padding: 16px standard, 24px for cards and sections
- Section spacing: 48px between major sections, 24px between related groups
- Container max width: 1280px with 24px side margins (mobile), 40px (desktop)
- Card grid gap: 24px

## Border Radius

- 4px: Checkboxes, small tags
- 8px: Buttons, inputs, standard cards
- 12px: Listing cards, image containers, modals
- 16px: Large panels, search expansion, bottom sheets
- 9999px: Search bar, pills, chips, avatar circles

## Do's and Don'ts

- Do use photography as a primary design element — large, high-quality images of vehicles, routes, and destinations drive engagement
- Do let Brand Dark (#0B0B0B) carry the header, hero, and footer so the logo always sits on its native black background
- Do use the red-to-yellow Swoosh Gradient sparingly, as a single decorative accent per screen
- Don't overuse Primary Red — reserve it for primary CTAs, active states, and favorites; use Secondary Orange and Accent Gold for supporting highlights
- Don't use Accent Gold or Secondary Orange as text color on white backgrounds (fails contrast)
- Don't put red text or red icons on Brand Dark for small sizes; use white or Accent Gold instead
- Do use #222222 as the dominant text color on light surfaces for a warm, non-harsh reading experience
- Don't use pure black (#000000) for text — #0B0B0B is for surfaces only
- Do keep card layouts consistent with image-top, content-bottom pattern
- Don't use sharp corners — minimum 4px border-radius on all interactive elements
- Do provide generous touch targets (48px minimum) for all booking-critical actions
- Don't hide pricing — always show cost prominently with DM Sans weight 700
- Don't rely on color alone for status — pair Error and Warning colors with icons and text, since they sit close to the brand red and orange
