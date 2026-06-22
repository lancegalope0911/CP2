# Sidebar Navigation — Active Item Highlight

This document describes how the dashboard sidebar marks the current section as selected, including the default Dashboard highlight on login and click-to-select behavior.

## Expected Behavior

When a user lands on any role dashboard (`user.php`, `admin.php`, or `techn.php`):

1. The sidebar starts **collapsed** (60px, icons only).
2. **Dashboard** is highlighted with the same rose/mauve background and shadow as the mouse `:hover` state.
3. The highlight **persists** after the mouse moves away.
4. The highlight remains visible in both collapsed and expanded sidebar states.

When the user **clicks another sidebar item**:

1. That item is highlighted immediately (same style as hover).
2. The previously selected item (including Dashboard) loses its highlight.
3. Only **one** item is selected at a time.
4. **Logout** is excluded — it navigates to the login page and is not treated as a selectable section.

## Visual Tokens

Defined in `css/main_interface.css`:

| Token | Value | Usage |
|-------|-------|-------|
| `--nav-highlight-bg` | `#bd8084` | Selected / hover background |
| `--nav-highlight-shadow` | `0 4px 12px rgba(0, 0, 0, 0.25)` | Selected / hover elevation |
| `--nav-text-color` | `#610107` | Icon and label color |

## How It Works

### 1. HTML — `data-nav` on each item, `selected` on the default

Each nav `<li>` has a `data-nav` identifier. Dashboard starts with `class="selected"`:

```html
<li class="nav-list-item selected" data-nav="dashboard">
    <a href="#" class="nav-link">...</a>
</li>
<li class="nav-list-item" data-nav="tickets">
    <a href="#" class="nav-link">...</a>
</li>
```

Nav identifiers by page:

| Page | `data-nav` values |
|------|-------------------|
| `user.php` | `dashboard`, `tickets`, `messages`, `settings` |
| `admin.php` | `dashboard`, `utilities`, `analytics`, `messages`, `settings` |
| `techn.php` | `dashboard`, `tickets`, `messages`, `settings` |

### 2. CSS — `.selected` matches `:hover`

In `main_interface.css`:

```css
.nav-list-item:hover,
.nav-list-item.selected {
    background-color: var(--nav-highlight-bg);
    box-shadow: var(--nav-highlight-shadow);
}
```

The persistent highlight is driven only by `.selected`. Hover is temporary.

### 3. JavaScript — load default + click to switch

In `js/behavior.js`:

| Function | Purpose |
|----------|---------|
| `initNavSelection()` | On load, keeps an existing `.selected` item or defaults to Dashboard |
| `setSelectedNavItem(item)` | Moves `.selected` to one item and updates `body[data-page]` |
| `initNavClickSelection()` | Listens for clicks on placeholder links (`href="#"`) and selects the clicked item |

Click handling rules:

- Links with `href="#"` → `preventDefault()`, move `.selected` to clicked item.
- Links with a real URL (e.g. Logout → `login_signup.php`) → browser navigates normally; no selection change.

## Marking a Section Active on a Separate Page

When you split nav items into their own PHP files later:

1. Remove `class="selected"` from Dashboard on non-dashboard pages.
2. Add `class="selected"` to the `<li>` for the current section.
3. Set `<body data-page="tickets">` (or the matching id) on that page.

No CSS changes are required — `.nav-list-item.selected` handles all sections.

## Files Involved

| File | Role |
|------|------|
| `css/main_interface.css` | Hover + selected styles, CSS variables |
| `js/behavior.js` | Sidebar collapse/expand + nav selection on load and click |
| `pages/user.php` | User dashboard nav markup |
| `pages/admin.php` | Admin dashboard nav markup |
| `pages/techn.php` | Technician dashboard nav markup |

## Cache Busting

Dashboard pages load assets with a version query string (e.g. `behavior.js?v=1.2`). Bump the version after CSS/JS changes if browsers show stale behavior.

## Testing Checklist

- [ ] Log in and open each role dashboard.
- [ ] Confirm Dashboard is highlighted on first load (before clicking anything).
- [ ] Click **Tickets** (or **Utilities** on admin) — it highlights; Dashboard unhighlights.
- [ ] Click **Messages**, then **Settings** — highlight moves each time; only one item stays selected.
- [ ] Click **Dashboard** again — Dashboard re-highlights; other items unhighlight.
- [ ] Click **Logout** — navigates to login; no broken selection state on the current page.
- [ ] Collapse the sidebar (mouse away) — selected icon still shows the rose/mauve highlight.
- [ ] Hard refresh (`Ctrl+F5`) if styles or click behavior do not update after changes.
