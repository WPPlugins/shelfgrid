# Mega Menu module (shelfgrid)

A module of the ShelfGrid Block plugin, loaded from `shelfgrid.php`. Any top-level item of a classic menu (Appearance → Menus) can open a full-width panel built in the block editor, on hover, keyboard focus or tap. The panel content is fetched only when a visitor opens it.

Option, meta, REST and CSS names keep the `shelfgrid_mm` / `shelfgrid-mega-menu` prefixes of the standalone plugin this started as (merged 2026-10-22), so menus set up before the merge keep working. No build step, no dependencies.

## Use

1. Appearance → Menus, open a menu.
2. Expand a **top-level** item. Under **Mega menu template** choose **Page**, then choose the page under **Page shown in the panel**.
3. Save the menu. The panel works on the front end straight away.

The page's content is the panel. Build it with the block editor or Elementor. Keep it short, since the panel grows with its content.

Works for any `wp_nav_menu()` call that does not pass its own walker: theme menu locations, the Navigation Menu widget and `wp_nav_menu( [ 'menu' => … ] )`. A nav widget that brings its own walker (some builder widgets do) is not changed, so it will not show panels.

## Setting up a panel (Appearance → Menus)

Hover a top-level menu item and click its **Mega menu** button (modelled on the ElementsKit megamenu modal). The modal has:

- a switch, **Open a mega menu panel under this item**;
- the **Build / Edit panel content** button opens the block editor in a full-screen frame over the Menus screen, on a hidden `shelfgrid_mm_content` post that belongs to this item (created on first click, titled "*Item* mega menu"). Click **Update** in the editor, then **Close editor**. Closing with unsaved changes asks first.

Panel posts are edge to edge, like a canvas page: the editor's root container drops the theme's content width, and when shelfgrid is active the post starts on its **ShelfGrid Canvas** template (Canvas and Full Width are both offered in the editor's Template setting). On the front end the panel is a bare wrapper: no padding, max-width, background, border or shadow. The container block inside brings all of that, so a boxed or full-width panel, its colours and its shadow are set on the container.

Settings save over REST (`/shelfgrid-mega-menu/v1/item/{id}`) the moment you click Save or open the editor, independent of the big Save Menu button. Rows with a panel show a tick on the button. Deleting the menu item deletes its content post.

The content post type is hidden from the admin menu, search and the front end; only `post.php` (inside the frame) can open it, and there the admin menu, toolbar and footer are stripped so the editor fills the frame.

## Behaviour

Modelled on the plleki.com Ledger header (`data-megamenu`).

- **Trigger:** the link and its chevron share one pill. It turns grey on hover, lilac while its panel is open, and the chevron turns over.
- **Mouse:** hovering a trigger opens its panel at once. Moving to another trigger slides the new panel in from that side while the old one slides out, and one shared backdrop changes height to fit. The menu closes 100 ms after the pointer leaves it, or at once when the pointer enters a top-level item that has no panel. A strip under the trigger covers the gap down to the panel.
- **Keyboard:** focusing the link or chevron opens the panel. Tab moves into the panel. Left and right arrows move between panels. Escape closes and returns focus to the chevron.
- **Touch and click:** tapping the chevron opens the panel; tapping it again closes it. A press outside closes it.
- **Desktop (1024px and up):** the panel spans the page edge to edge directly under the header, with no styling of its own. A panel taller than the room below the header scrolls. Below 1024px it becomes an accordion inside the menu, with no animation.
- Only one panel is open at a time. Reduced motion turns the animation off.

## Page speed

- Front-end CSS and JS load only when a menu item has a panel. The flag is an autoloaded option, `shelfgrid_mm_active`, kept current when menu items are saved or deleted.
- The panel's HTML is not in the page. On first open, the plugin requests `/wp-json/shelfgrid-mega-menu/v1/panel/{content_id}`. The response holds the rendered page, plus the stylesheets and scripts that the page needs and that are not already on the page. Those are added at that moment.
- If that REST request fails for any reason (REST API disabled by a plugin, blocked by a firewall, a 403/404, an HTML error page), the script fetches the same data from `admin-ajax.php?action=shelfgrid_mm_panel&id={content_id}` instead and keeps using admin-ajax for the rest of the page view. Same data, same one-hour cache.
- Rendered panels are cached as transients for one hour. The cache key includes the page's modified date, so saving the page refreshes its panel.
- After a successful load, reopening a panel makes no further request. A failed load can be retried by opening it again.

## Hooks

| Kind | Name | Purpose |
|---|---|---|
| filter | `shelfgrid_mega_menu_panel_html` | `( string $html, WP_Post $page )` changes the panel HTML before it is cached. |
| filter | `shelfgrid_mega_menu_panel_cache_ttl` | `( int $ttl, WP_Post $page )` cache lifetime in seconds (default `HOUR_IN_SECONDS`). |
| event | `shelfgrid-mm:loaded` | Fired on the panel element (bubbles) after its content is in the DOM. |

CSS custom properties, set on `.shelfgrid-mm-nav` (the menu's `<ul>`):

- Colours: `--shelfgrid-mm-bg` (the shared backdrop behind the panels), `--shelfgrid-mm-muted` (chevron and status text), `--shelfgrid-mm-hover` (trigger hover pill), `--shelfgrid-mm-active` (open trigger pill).
- Size: `--shelfgrid-mm-travel` (slide distance, default 0.75rem).
- Motion: `--shelfgrid-mm-duration` and `--shelfgrid-mm-ease` (panel and backdrop, 280ms), `--shelfgrid-mm-quiet` and `--shelfgrid-mm-ease-quiet` (closing and pill hover, 150ms), `--shelfgrid-mm-stagger` (55ms delay on the panel's last block when it has more than one).

Panels sit along the bottom of the nearest `<header>`, or of the menu's parent element when there is no `<header>`.

## Limits

- Panels only hang off top-level items. A panel item's sub-menu is not printed.
- The plugin captures stylesheets and scripts that are enqueued as files while the page renders. Page-builder CSS printed inline in `<head>` may not be picked up, so check a panel that uses builder widgets before relying on it.
- Inline `<script>` tags inside the panel content run when the panel opens. Scripts that depend on the page's own initialisation may need the `shelfgrid-mm:loaded` event.
- Don't enable this and **ShelfGrid Mega Menu** (`shelfgrid-mega-menu`) on the same menu. Both replace the nav walker.

## Files

```
shelfgrid-mega-menu.php                 bootstrap, constants, activation flag
includes/class-plugin.php            front-end assets, walker swap, active flag
includes/class-menu-item-fields.php  Appearance → Menus metabox, save, page picker
includes/class-walker.php            toggle and panel placeholder for top-level items
includes/class-panel.php             REST route, render, cache, asset collection
assets/css/shelfgrid-mega-menu.css      panel, toggle and responsive styles
assets/js/shelfgrid-mega-menu.js        hover, focus, tap, lazy load, asset injection
assets/js/admin-menu-item.js         shows the page picker when "Page" is chosen
```

## Meta keys

| Where | Key | Value |
|---|---|---|
| `nav_menu_item` post meta | `_shelfgrid_mm_template` | `page` (absent when none) |
