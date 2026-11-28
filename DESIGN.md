---
name: Samass Market homepage
description: The owner-approved blue/gold homepage, compact rows, and customer-facing Inter typography.
colors:
  primary: "#0745a6"
  primary-deep: "#062b70"
  gold: "#ffb515"
  ink: "#101526"
  surface: "#f2f4f6"
  white: "#ffffff"
typography:
  display:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: "clamp(36px, 4.17vw, 54px)"
    fontWeight: 700
    lineHeight: 1.11
  body:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: "14px"
    lineHeight: 1.4
  headline:
    fontSize: "24px"
    fontWeight: 750
    lineHeight: "29px"
rounded:
  hero: "20px"
  card: "16px"
  control: "12px"
spacing:
  tight: "8px"
  gutter: "13px"
  section: "24px"
components:
  button-primary:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.white}"
    rounded: "{rounded.control}"
    height: "37px"
---

# Samass Market homepage design system

## Overview

The approved `design/reference.png` is the spatial contract, not an inspiration
board. Layout/color/motion rules apply only to `body.samass-homepage`. The owner's
2026-11-26 refinement explicitly extends Inter typography to customer-facing
shared layouts, including existing form surfaces; it changes no form behavior,
authentication, seller tools or catalogue/detail layout. The fixed
reference raster is 863 x 1822 pixels; this is not original browser viewport or
DPR metadata. The owner's explicit fidelity refinements extend that reference.
Product truth overrides unsupported
commercial claims in the picture. See `design/homepage-reference-notes.md`.

## Colors

Royal/deep blue carry the information strip, primary controls and footer. The
white/cool-white field and pale-blue imagery preserve the reference's ground.
Gold is reserved for the hero rule, count badge edge, section marks and search
action. Values live in `design-tokens.json` and homepage CSS custom properties.

## Typography

Inter is the owner's explicit choice for hero/brand, navigation, cards, prices,
buttons, forms, search, footer and informational text. Normal/italic variable
WOFF2 files are self-hosted under `public/assets/fonts/inter/`, weights100–900,
with font-display swap, preload and accompanying SIL OFL. Customer CSS changes
font declarations only; Font Awesome/icon classes and SVG families stay intact.
The original reference font identity remains unverified; this is an authorized
override, not a claim of identifying it. No external font request is required.

French Home & Living uses a58% copy column on desktop and19px/21px heading at
761--999px so its longer translation retains the action's lower clearance. English
and the supplied artwork remain unchanged; actual compact-desktop clearance29.4px.

## Layout

Owner brief 847970fd (2026-11-26) keeps the three original artworks and blue/gold
identity. All scenes share one HTML headline, exact description,99/22/EN-FR facts
and badge; only the210px CTA label/destination changes. Facts stay visible on
mobile, with text above artwork at <=760px. Desktop2.14 ratio/corners stay intact.
The original image/responsive sources and both1836x857 blue campaign PNGs are
unchanged; the owner's blue-artwork decision remains final. No shared image tint.

The39px blue information strip and blue footer span the viewport. Their contents,
header/navigation and main page share a centered1280px maximum-width container;
the hero and products retain bounded widths. The80px header,49px navigation,
desktop2.14-ratio hero,three promotions,four shops,search panel and facts retain
their approved composition.

Pastel category circles contain blue24-unit inline SVG line icons,46px rendered
size and1.5-unit stroke, mapped to all22 existing category IDs. Nine equally spaced
desktop positions include View All; the category rail scrolls on narrow screens.
Category photographs remain intact for other pages.

Top Picks contains Electronics then Women's Fashion, followed by three approved
banners, Home & Decoration, Tablets & Smartphones, four shops, then Featured Finds
and More to Explore. Search/facts/footer follow unchanged. All six rows contain
five existing products (30 distinct total); five/three/two visible desktop/tablet/
mobile tracks. Fashion keeps three real10022 items plus smartwatch10005 and
backpack10079 explicitly labelled Curated pick / Sélection associée; their actual
categories10010/10003 remain. Existing related picks receive the same honest card
disclosure. No Includes-category subtitles. Separate outlined/subtly filled999px
category/browse pills sit outside the grids. New rows take the remaining catalogue
by ascending ID,five then five,excluding earlier20; no popularity/rating claims.

Actual30 EN/FR scenes at1440/768/600/375/320 pass loaded artwork,shared message,
stable geometry and no page overflow. Detailed evidence/limits are in the latest
desktop review and engineering state. Owner visual approval is pending.

## Elevation & Depth

Hero-specific motion:450ms image crossfade over the outgoing opaque scene. One
immutable text/facts overlay and stable210px CTA eliminate copy replay and blank
buttons. Default4000ms autoplay is configurable1000–60000ms. Native arrows/three
dots remain visible; accessible Pause/Resume is first in tab order and appears on
keyboard focus only. Hover pauses temporarily; pointer navigation resumes after
leaving. Keyboard focus stops until explicit Resume. Offscreen/hidden guards stop
timers. Reduced motion starts paused and uses immediate manual changes. Inactive/
transitioning images and the transitioning CTA are inert; the settled image and
correct dot become accessible. No slider library.

Shop anchors remain stable119px desktop hit targets. Child surfaces lift3px with
0 6px 14px rgb(6 43 112 /13%) shadow over220ms; optional logo scale1.025.
Keyboard focus uses the same lift/gold outline. Reduced motion removes transforms
and makes feedback immediate. Native hover/focus rectangles and captures verify
stable neighbouring layout.

Soft offset shadows and cool tonal card surfaces follow the reference. Primary
controls carry a restrained blue gradient. Routine hover feedback uses220ms:
product child surfaces lift3px and images scale1.035, category circles lift2px,
enabled controls lift1px. Outer hit targets and neighboring geometry stay fixed.
Keyboard focus uses a gold outline. Reduced motion suppresses spatial transforms,
keeps immediate shadow feedback and uses instant rail scrolling. No entrance
animations or bouncing are introduced. The hero is the sole automatic carousel.

## Shapes

20px hero corners,16px cards,13px promotions,12px primary controls,circular category
frames and product actions. The gold edge on the hero's curved count badge is
intentional reference geometry, not a generic accent stripe.

## Components

The header search and newsletter-shaped search panel use the EXISTING CSRF POST
search route. Product images/titles navigate to existing public detail routes;
round cart SVG buttons are natively disabled with localized explanatory accessible
labels. No cart mutation is enabled. Rails
use native scrolling and real previous/next buttons. View All is a native details
directory of22 real category links. Disabled account access is visibly noninteractive.
The four real shop labels replace invented testimonials; factual catalogue counts
replace delivery/returns/payment promises. Footer links use existing destinations.

Product cards use160px contain-fit image frames,16px corners,soft cool surfaces,
two-line12px/16px titles and consistent content height. At1440px/DPR1, cards are
240x270.67 CSS pixels (approximately271px high), with10px gaps. Five outlined gold stars
are explicitly labelled Not rated/Non noté; no rating value or review total is
asserted. Strong blue17px FCFA prices (16px mobile) use English comma grouping and
French narrow nonbreaking-space grouping. A disabled cart is visually distinct;
detail navigation remains on the title/image.

The separate product-detail page still has the legacy header/footer. Its visual
consistency gap is recorded; its font now uses the explicitly approved Inter,
while changing its layout still requires a separate approved task.

## Do's and Don'ts

- Do preserve the approved raster files and use HTML for interface text and SVG
  geometry for icons. The footer uses a monochrome CSS rendering of the same logo.
- Do keep data escaped,prices in FCFA,English/French keys aligned and styles scoped.
- Do retain the hierarchy,spacing and section order when adapting real content.
- Don't invent reviews,ratings,discounts,subscription delivery,app downloads or
  transactional functionality to imitate unsupported details in the reference.
- Don't turn homepage layout/color/motion tokens into global legacy-page styling
  or enable backend flags; only customer Inter has site-wide authorization.
