<!-- markdownlint-disable MD033 MD041 -->
<picture>
  <source media="(prefers-color-scheme: dark)" srcset="assets/kumo-banner-dark.svg">
  <img src="assets/kumo-banner-light.svg" alt="KUMO">
</picture>
<!-- markdownlint-enable MD033 MD041 -->

# Kumo

Kumo is a **theme for self-hosted apps**: near-black blue in dark mode and brand blue in light mode, with one matching look across all of them. Some apps are dark only; the table shows which.

You can use it in 21 apps:

- **Reading and search:** FreshRSS, Karakeep, SearXNG
- **Photos, documents and media:** Immich, Paperless-ngx, Jellyfin, Plex, Music Assistant
- **Downloads and libraries:** Sonarr, Radarr, Lidarr, Prowlarr, Chaptarr, qBittorrent, SABnzbd
- **Home and server:** Home Assistant, Zigbee2MQTT, Homepage, Dockhand, Authentik (sign-in page), Uptime Kuma (status pages)

For anything else, copy the [main theme CSS](#the-main-theme-css) into your own project.

![Kumo in FreshRSS, Karakeep, Home Assistant, Immich, SearXNG and Zigbee2MQTT](assets/overview.png)

This repository also has three [extensions for FreshRSS](#freshrss-extensions), which work with any theme.

## Get the theme for an app

Choose your app. Its page has screenshots, the theme file and the install steps. To copy a theme file, open it on GitHub and use the **Copy raw file** button.

| App | Modes | How it is added |
| --- | --- | --- |
| [Authentik](authentik/README.md) | Dark | Paste into the brand's custom CSS |
| [Chaptarr](chaptarr/README.md) | Dark | A small script at container start |
| [Dockhand](dockhand/README.md) | Dark and light | A small script at container start |
| [FreshRSS](freshrss/KumoVision/README.md) (KumoVision) | Dark and light | A theme folder |
| [Home Assistant](home-assistant/README.md) | Dark and light | A theme file |
| [Homepage](homepage/README.md) | Dark | `custom.css` in the config folder |
| [Immich](immich/README.md) | Dark and light | Paste into the custom CSS setting |
| [Jellyfin](jellyfin/README.md) | Dark | Paste into the custom CSS setting |
| [Karakeep](karakeep/README.md) | Dark and light | A small script at container start |
| [Lidarr](theme-park/README.md) | Dark | A theme option for your own theme.park |
| [Music Assistant](music-assistant/README.md) | Dark and light | A small script at container start |
| [Paperless-ngx](paperless/README.md) | Dark and light | A small script at container start |
| [Plex](theme-park/README.md) | Dark | A theme option for your own theme.park |
| [Prowlarr](theme-park/README.md) | Dark | A theme option for your own theme.park |
| [qBittorrent](theme-park/README.md) | Dark | A theme option for your own theme.park |
| [Radarr](theme-park/README.md) | Dark | A theme option for your own theme.park |
| [SABnzbd](theme-park/README.md) | Dark | A theme option for your own theme.park |
| [SearXNG](searxng/README.md) | Dark and light | A small script at container start |
| [Sonarr](theme-park/README.md) | Dark | A theme option for your own theme.park |
| [Uptime Kuma](uptime-kuma/README.md) status pages | Dark | Paste into the status page's custom CSS |
| [Zigbee2MQTT](zigbee2mqtt/README.md) | Dark and light | A small script at container start |

## The main theme CSS

These are the main Kumo colours and corner sizes. Copy the block below, or the [`kumo.css`](kumo.css) file, into any page or app where you can add CSS. It follows the light or dark setting of the browser.

```css
:root {
  color-scheme: light dark;

  /* The same in light and dark */
  --kumo-fill: #0d41aa;
  --kumo-fill-hover: #0a3388;
  --kumo-on-fill: #ffffff;
  --kumo-radius: 9px;
  --kumo-radius-small: 6px;

  /* Light */
  --kumo-page: #f4f6fb;
  --kumo-frame: #ffffff;
  --kumo-hover: #e5eaf6;
  --kumo-raised: #d9e1f4;
  --kumo-line: #c9d2e6;
  --kumo-line-strong: #7f8bac;
  --kumo-text: #0b1020;
  --kumo-text-soft: #434d6b;
  --kumo-text-muted: #636d8b;
  --kumo-accent: #0d41aa;
  --kumo-accent-hover: #0a3388;
  --kumo-good: #17683c;
  --kumo-warn: #8a5300;
  --kumo-bad: #b3243a;
}

@media (prefers-color-scheme: dark) {
  :root {
    --kumo-page: #05070d;
    --kumo-frame: #0e121c;
    --kumo-hover: #171c2a;
    --kumo-raised: #1f2638;
    --kumo-line: #2a3450;
    --kumo-line-strong: #56607e;
    --kumo-text: #f2f4fa;
    --kumo-text-soft: #a7afc4;
    --kumo-text-muted: #7f88a3;
    --kumo-accent: #8fa6f0;
    --kumo-accent-hover: #a9bbf5;
    --kumo-good: #7fd6a4;
    --kumo-warn: #f0b95a;
    --kumo-bad: #f0808c;
  }
}
```

They are only variables, so nothing changes until your CSS uses them. For example:

```css
body {
  background: var(--kumo-page);
  color: var(--kumo-text);
}

a {
  color: var(--kumo-accent);
}

.card {
  background: var(--kumo-frame);
  border: 1px solid var(--kumo-line);
  border-radius: var(--kumo-radius);
}

button {
  background: var(--kumo-fill);
  color: var(--kumo-on-fill);
  border: 0;
  border-radius: var(--kumo-radius-small);
}
```

| Variable | Use it for |
| --- | --- |
| `--kumo-page` | The page background |
| `--kumo-frame` | Cards, sidebars, menus and dialogs |
| `--kumo-hover`, `--kumo-raised` | Rows under the mouse, and selected or raised items |
| `--kumo-line`, `--kumo-line-strong` | Borders, and borders that must stand out |
| `--kumo-text`, `--kumo-text-soft`, `--kumo-text-muted` | Main text, secondary text, and small details |
| `--kumo-fill`, `--kumo-fill-hover`, `--kumo-on-fill` | Buttons, and the text on them |
| `--kumo-accent`, `--kumo-accent-hover` | Links, icons and selected text |
| `--kumo-good`, `--kumo-warn`, `--kumo-bad` | Status colours |
| `--kumo-radius`, `--kumo-radius-small` | Corners of cards, and of controls inside them |

For dark only, use the values from the dark block in `:root`, and set `color-scheme: dark`. The apps in the table above do not need this file: their own theme files are complete.

## FreshRSS extensions

For [FreshRSS](https://freshrss.org) 1.31.0 or later, in [`freshrss/`](freshrss). Each works on its own: install only the ones you want.

| Extension | Type | What it does |
| --- | --- | --- |
| [KumoStash](freshrss/xExtension-KumoStash/README.md) | User | Sends starred articles to Karakeep, Linkwarden, Linkding or a webhook, with tags, filters, a retry queue and back-fill |
| [KumoReader](freshrss/xExtension-KumoReader/README.md) | User | Drops YouTube Shorts, lists video chapters, pauses videos you leave, adds a published-date column and aligns the star and read buttons; each has its own switch |
| [KumoFavicons](freshrss/xExtension-KumoFavicons/README.md) | System | Refreshes ageing feed icons after scheduled refreshes, so pages never wait for an icon download |

A **user** extension is enabled by each user for themselves. A **system** extension is enabled by an administrator for the whole instance.

### Install the extensions

1. Download this repository ([zip](https://github.com/alteredpark/Kumo/archive/refs/heads/main.zip)), or clone it:

   ```sh
   git clone https://github.com/alteredpark/Kumo.git
   ```

2. Copy the extension folders you want from `freshrss/` into the `extensions/` folder of FreshRSS, for example `freshrss/xExtension-KumoStash`.
   With Docker, that is the folder mounted at `/var/www/FreshRSS/extensions/`.
3. In FreshRSS, open **Settings → Extensions** and enable them. KumoStash and KumoReader then have settings to fill in (gear icon).

To update, download again and replace the folders. Your settings are kept, because FreshRSS stores them outside the extension folders.

## Issues and security

Report bugs and ideas in [Issues](https://github.com/alteredpark/Kumo/issues).
Report security problems privately, as described in [SECURITY.md](SECURITY.md).

## Licence

[AGPL-3.0](LICENSE), like FreshRSS.
