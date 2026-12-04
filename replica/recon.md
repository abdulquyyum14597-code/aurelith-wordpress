# Recon: quartz/porcelain surface brand site (reference: caesarstoneus.com, read 2026-12-04)

Source: public pages only (home, catalog, one product page). Automated browsers get 403, so this
map is built from the page text, not screenshots. Clean room: structure and flows only.

## Core loop
Browse colours -> open a surface -> order up to 4 samples / find where to buy.

## Screens
| ID | screen | purpose |
|---|---|---|
| S01 | Home | hero, catalog entry, colour carousel, tools grid, values, warranty, testimonials, newsletter |
| S02 | Catalog | filterable grid of surfaces (collection, colour, pattern, finish, thickness) |
| S03 | Surface detail | gallery, finish/thickness, sample + buy CTAs, spec tabs, edges, care, similar |
| S04 | Collections | collection landing |
| S05 | Inspiration | project gallery |
| S06 | Journal | blog index + post |
| S07 | Samples | sample basket (max 4) + request form |
| S08 | Where to buy | dealer list by state |
| S09 | Care & warranty | care guide, warranty terms |
| S10 | Sustainability | commitments, certifications |
| S11 | Professionals | architects, fabricators |
| S12 | About / FAQ / Contact / 404 | |
| S13 | Room preview (ours) | slab on kitchen photo |
| S14 | Style finder (ours) | 4-step quiz |

## Flows
- F01 Find a colour: S01 -> S02 filter -> S03 (happy path: 3 clicks)
- F02 Order samples: S03 add -> S07 basket -> submit (max 4, edge: 5th add blocked)
- F03 Compare: pin from S02/S03 -> compare tray -> table (max 3)
- F04 Where to buy: S03 -> S08 filter state

## Out of scope (skip)
Third-party visualiser/AR, 25 region sites, real checkout for sample shipping, pro portal login.
