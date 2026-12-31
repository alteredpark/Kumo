# Kumo theme for Homepage

Near-black blue in dark mode and brand blue in light mode for the [Homepage](https://gethomepage.dev) dashboard, with even cards and tabs.

![Homepage dashboard with the Kumo theme, dark](screenshots/dark.png)

![Homepage dashboard with the Kumo theme, light](screenshots/light.png)

Tested on Homepage 2.11.

## What it changes

- Page, cards, tabs and headings, with light blue descriptions and a brand blue selected tab
- A dark band behind the logo and tabs in both modes
- A 1360px page on wide screens with one 10px gap everywhere: between tabs, columns and rows, and under the tabs
- Section headings are plain titles that never fold, with 25px above them and 10px below. The spacing is measured for a heading icon drawn 22px tall; Homepage draws [Material Design Icons](https://pictogrammers.com/library/mdi/) 21–26px tall, so a heading can sit a pixel or two off
- The page ends 36px under the last cards, as much space as above the logo
- Dark and light, with Homepage's light/dark switch at the bottom right. On wide screens the refresh button moves into the header, at the far right
- Status dots in lime green for up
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
