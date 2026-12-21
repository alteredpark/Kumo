# Kumo theme for Uptime Kuma status pages

Turns an [Uptime Kuma](https://uptime.kuma.pet) status page into a compact, see-through panel to embed in a dashboard such as Homepage.

![Uptime Kuma status page with the Kumo theme, embedded in a dark page](screenshots/status-page.png)

Tested on Uptime Kuma 2.5.13.

## What it changes

- Transparent background, so your dashboard shows through
- Smaller rows and headings, with the page title and footer hidden
- The [Inter](https://rsms.me/inter/) font, loaded from Google Fonts. To avoid that request, delete the `@import` line; your system font is used instead

It is made for embedding on a dark page. Opened on its own, the page has a white background.

## Install

1. In Uptime Kuma, open **Status Pages**, choose a page and select **Edit Status Page**.
2. Set the theme to **Dark**.
3. Paste the contents of [`kumo.css`](kumo.css) into **Custom CSS** and save. Each status page has its own field.

## Embed it

Uptime Kuma refuses to be embedded by other sites unless you allow it. Set this on its container:

```yaml
environment:
  - UPTIME_KUMA_DISABLE_FRAME_SAMEORIGIN=true
```

This also lets any other site embed your Uptime Kuma, so only use it where that is acceptable.

If the panel gets a white background, your dashboard declares itself dark. Add this style to the frame: `color-scheme: normal`.

## Licence

[AGPL-3.0](../LICENSE)
