# Design plan (frontend-design, two passes)

Subject: Aurelith Surfaces, a fictional quartz and porcelain surface brand.
Audience: homeowners mid-renovation, plus kitchen designers.
Primary job: find a surface you love, then hold a real sample in your hand.

## Pass 1 (first instinct), then the review
- Cream background, serif display, terracotta accent. This is default #1 from the skill, so it's cut.
- Identical rounded product cards with soft shadows. This is default #4, so it's cut.

## Pass 2 (revised, grounded in the subject)
- **Colour comes from the stone yard, not a mood board.** Cool honed grey instead of cream, basalt for text, and one patina green (oxidised copper fittings on stone) as the only accent.
- **The bold move is the sample chip.** Every surface is shown as a physical sample chip: portrait 3:4, a punched hole at the top (real chips hang on a ring), and the surface code printed like a stamp. Catalog, carousels, basket, compare and quiz all reuse this one object.
- **Everything else stays quiet.** Flat sections, hairline borders only where they separate data (specs), and no shadows except on the open drawer.
- **Radius means something.** It's 2px everywhere, the "eased edge" of a cut slab, and the chip hole is the only circle.
- **Type:** Schibsted Grotesk, one variable family. Display at 500 with tight tracking and sentence case. Codes use tabular figures. No all-caps eyebrows.
- **Layout:** left-aligned, with a 12-column grid at 1440 (max 1320px content). Photography goes full-bleed. Text measure is 64ch at most.
- **Motion:** one moment only. The drawer slides in, and chips lift 2px when added to the basket (a direct response to an action). `prefers-reduced-motion` turns both off.

```
[wordmark   Surfaces  Collections  Inspiration  Pros      search  samples(2)]
[ full-bleed kitchen photo                                ┌─chip──┐          ]
[ Headline, bottom-left, large                            │  o    │ A-104    ]
[ one line + [Browse surfaces]                            │ slab  │ Order    ]
[------------------------------------------------------------------------- ]
[ chips row (scroll) o o o o o o                                           ]
[ Room preview: kitchen photo  | chip picker                               ]
[ collections: 1 big + 2 stacked                                           ]
```
