# Kumo theme for Homepage

Near-black blue in dark mode and brand blue in light mode for the [Homepage](https://gethomepage.dev) dashboard, with even cards and tabs.

![Homepage dashboard with the Kumo theme](screenshots/dashboard.png)

Tested on Homepage 2.10.

## What it changes

- Page, cards, tabs and headings, with light blue descriptions and a brand blue selected tab
- Dark and light, with the light/dark switch and the refresh button as two square buttons at the bottom right
- Cards in a row have the same height, and stat blocks share the full width of the card, up to four in a row
- The [Inter](https://rsms.me/inter/) font, loaded from Google Fonts. To avoid that request, delete the `@import` line; your system font is used instead

## Install

1. In `settings.yaml`, choose the slate colour, which this theme replaces:

   ```yaml
   color: slate
   ```

   Leave `theme` out to get the light/dark switch. To keep one mode, add `theme: dark` or `theme: light`.

2. Copy the contents of [`kumo.css`](kumo.css) into `custom.css` in your Homepage config folder.
3. Reload the page. If nothing changes, use the refresh button at the bottom right.

To remove it, empty `custom.css`.

## Licence

[AGPL-3.0](../LICENSE)
