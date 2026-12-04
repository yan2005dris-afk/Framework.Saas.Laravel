<!-- impeccable:design-schema 1 -->

# Visual system — restaurant panel

## Direction

The selected sketch uses **Mesa** as a demo label only; the product name remains undecided. Its visual world draws from food-market lot labels: clear provenance, variety and batch information, translated into a calm operational interface for restaurant teams. The interface should feel precise and useful during a busy service, with familiar web controls and no decorative packaging effects.

## Palette

- Ink / navigation: `#2A203D`
- Page ground: `#F4F0E5`
- Primary signal / selected navigation: `#C7DF42`
- Primary action: `#E86C46`
- Content surface: `#FFFFFF`
- Secondary text: `#746D78`
- Divider: `#DDD6C9`
- Product states must include text or icon in addition to color.

Use the lime and coral accents for the current section, primary action and meaningful state. Keep large surfaces warm and neutral; do not turn every card into a colored label.

## Type and data

Use a legible system sans throughout the operational UI. Headings are compact and direct; labels are small, uppercase only when they identify a state or category. Use tabular numerals for quantities, currency and service counts. Preserve clear Spanish copy and allow it to wrap without clipping.

## Composition and components

- Keep a persistent, labeled navigation rail on wide screens; collapse it into a standard, accessible mobile navigation pattern on narrow screens.
- Use a clear page heading, supporting explanation when useful, and one primary action.
- Group related operational information in white panels with restrained borders and a small radius.
- Use label strips or a single edge accent to make status easy to scan; never imitate physical labels with bevels, shadows or fake print texture.
- Keep order identity, buyer, items, fulfillment and current state together wherever the task requires them.
- Use native links, buttons, form controls and dialogs with visible keyboard focus and complete interaction states.

## Responsive and motion

Reflow operational grids and rows into a readable single-column sequence on mobile. Preserve task priority and all essential order details; do not rely on horizontal scrolling for primary work. Support 320 px width and 200% zoom. Motion is limited to 150–250 ms state feedback and respects `prefers-reduced-motion`.

## Product truth

Do not invent restaurant metrics, prices, testimonials, menu items or availability. Clearly label illustrative demo records. The server remains authoritative for tenant, permissions, prices, inventory and reservation availability.
