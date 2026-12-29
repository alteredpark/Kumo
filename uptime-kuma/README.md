# Kumo theme for Uptime Kuma status pages

Near-black blue in dark mode and pale blue-grey in light mode, for [Uptime Kuma](https://uptime.kuma.pet) status pages. They work on their own, or embedded in a dashboard such as Homepage.

![Uptime Kuma status page with the Kumo theme, dark](screenshots/dark.png)

![Uptime Kuma status page with the Kumo theme, light](screenshots/light.png)

Tested on Uptime Kuma 2.5.13.

## What it changes

- The page, cards and groups in the Kumo colours, dark and light
- Lime green for up, in the heartbeat bars and the uptime pills; red for down, amber for pending and blue for maintenance
- Tags such as the certificate expiry in a quiet grey, so they do not compete with the status colours
- Smaller rows and headings. The logo, the footer and the **Edit Status Page** buttons are hidden. To edit a page later, open its address with `?edit` at the end
- The [Inter](https://rsms.me/inter/) font, loaded from Google Fonts. To avoid that request, delete the `@import` line; your system font is used instead

## Install

1. In Uptime Kuma, open **Status Pages**, choose a page and select **Edit Status Page**.
2. Set the theme to **Auto** to follow the browser, or to **Dark** or **Light**.
3. Paste the contents of [`kumo.css`](kumo.css) into **Custom CSS** and save. Each status page has its own field.

## Embed it

Uptime Kuma refuses to be embedded by other sites unless you allow it. Set this on its container:

```yaml
environment:
  - UPTIME_KUMA_DISABLE_FRAME_SAMEORIGIN=true
```

This also lets any other site embed your Uptime Kuma, so only use it where that is acceptable.

## Licence

[AGPL-3.0](../LICENSE)
