# Kumo theme for Homepage

Near-black blue for the [Homepage](https://gethomepage.dev) dashboard, with even cards and tabs.

![Homepage dashboard with the Kumo theme](screenshots/dashboard.png)

Tested on Homepage 2.10.

## What it changes

- Page, cards, tabs and headings, with light blue descriptions and a brand blue selected tab
- Cards in a row have the same height, and stat blocks are always four equal columns
- The [Inter](https://rsms.me/inter/) font, loaded from Google Fonts. To avoid that request, delete the `@import` line; your system font is used instead

## Install

1. In `settings.yaml`, choose the dark theme and the slate colour, which this theme replaces:

   ```yaml
   theme: dark
   color: slate
   ```

2. Copy the contents of [`kumo.css`](kumo.css) into `custom.css` in your Homepage config folder.
3. Reload the page. If nothing changes, use the refresh button at the bottom right.

To remove it, empty `custom.css`.

## Licence

[AGPL-3.0](../LICENSE)
