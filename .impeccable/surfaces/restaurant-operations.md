# Restaurant operations surface

- **Mode:** Operate
- **Build path:** code
- **Scope:** authenticated shell, dashboard, order work queue, menu and product management, and reservation screens once their backend is integrated.
- **User and task:** restaurant owners and staff need to understand the service state and act on assigned work quickly, including from a phone.
- **Success:** the next useful action and current order state are easy to identify; role permissions remain clear; the public menu and internal operations feel like one product.
- **Must remain true:** tenant isolation, role authorization, server-side pricing/stock/availability, current order transitions, and buyer details attached to order history. No standalone CRM.
- **Chosen sketch:** `.impeccable/mocks/decision/model-pick.html` — approved first-viewport composition reference for code-led implementation.
- **Chosen direction:** “Etiquetas de lote del mercado,” from labels that identify provenance, variety and batch. Keep the system's hierarchy, flat high-contrast inks, restrained label accents and tabular data; do not literalize food packaging or add fake texture.
- **Raises:** product cards retain their image/name/action grouping across reflow; every status uses text or icon as well as color; operational and monetary figures align for quick comparison.
- **Signature interaction:** when an order changes stage, its state label and position update together while order number, buyer and fulfillment context remain attached; provide a clear, accessible confirmation.
- **Motion grammar:** short 150–250 ms state feedback only; no page-load choreography; honor reduced-motion preferences.
- **Risk:** status colors and labeled blocks could make the panel feel like packaging. Use them only for navigation selection, primary actions and meaningful states, with familiar controls and neutral content panels.
- **Responsive behavior:** persistent sidebar on wide viewports; accessible collapsed navigation on narrow viewports; operational content reflows without losing priority or requiring horizontal scrolling.
- **Review evidence:** capture the rendered desktop and mobile surfaces after implementation; verify keyboard focus, labels, error states and 320 px reflow.
