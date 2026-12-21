<!-- markdownlint-disable MD033 MD041 -->
<picture>
  <source media="(prefers-color-scheme: dark)" srcset="assets/kumo-banner-dark.svg">
  <img src="assets/kumo-banner-light.svg" alt="KUMO">
</picture>
<!-- markdownlint-enable MD033 MD041 -->

# Kumo

Add-ons for self-hosted apps by alteredpark, ready to use, with a folder per app.

## FreshRSS

A theme and extensions for [FreshRSS](https://freshrss.org) 1.31.0 or later, in [`freshrss/`](freshrss). Each works on its own: install only the ones you want.

![FreshRSS with the KumoVision theme, dark](freshrss/KumoVision/screenshots/dark-list.png)

| Add-on | Type | What it does |
| --- | --- | --- |
| [KumoVision](freshrss/KumoVision/README.md) | Theme | A calm near-black blue look in dark and light, with a compact sidebar and article list |
| [KumoStash](freshrss/xExtension-KumoStash/README.md) | User | Sends starred articles to Karakeep, Linkwarden, Linkding or a webhook, with tags, filters, a retry queue and back-fill |
| [KumoReader](freshrss/xExtension-KumoReader/README.md) | User | Drops YouTube Shorts, lists video chapters, pauses videos you leave, adds a published-date column and aligns the star and read buttons; each has its own switch |
| [KumoFavicons](freshrss/xExtension-KumoFavicons/README.md) | System | Refreshes ageing feed icons after scheduled refreshes, so pages never wait for an icon download |

Each user chooses their own **theme**. A **user** extension is enabled by each user for themselves. A **system** extension is enabled by an administrator for the whole instance.

### Install

1. Download this repository ([zip](https://github.com/alteredpark/Kumo/archive/refs/heads/main.zip)), or clone it:

   ```sh
   git clone https://github.com/alteredpark/Kumo.git
   ```

2. Copy the extension folders you want from `freshrss/` into the `extensions/` folder of FreshRSS, for example `freshrss/xExtension-KumoStash`.
   With Docker, that is the folder mounted at `/var/www/FreshRSS/extensions/`.
3. In FreshRSS, open **Settings → Extensions** and enable them. KumoStash and KumoReader then have settings to fill in (gear icon).

The theme goes in a different folder: see [Install KumoVision](freshrss/KumoVision/README.md#install).

To update, download again and replace the folders. Your settings are kept, because FreshRSS stores them outside the extension folders.

## Themes for other apps

The same near-black blue look for other self-hosted apps. Each folder has the theme file and a README with screenshots and install steps.

| App | Modes | How it is added |
| --- | --- | --- |
| [Authentik](authentik/README.md) | Dark | Paste into the brand's custom CSS |
| [Chaptarr](chaptarr/README.md) | Dark | A small script at container start |
| [Dockhand](dockhand/README.md) | Dark and light | A small script at container start |
| [Home Assistant](home-assistant/README.md) | Dark and light | A theme file |
| [Homepage](homepage/README.md) | Dark | `custom.css` in the config folder |
| [Immich](immich/README.md) | Dark and light | Paste into the custom CSS setting |
| [Jellyfin](jellyfin/README.md) | Dark | Paste into the custom CSS setting |
| [Karakeep](karakeep/README.md) | Dark and light | A small script at container start |
| [Music Assistant](music-assistant/README.md) | Dark and light | A small script at container start |
| [Paperless-ngx](paperless/README.md) | Dark and light | A small script at container start |
| [SearXNG](searxng/README.md) | Dark and light | A small script at container start |
| [Sonarr, Radarr, Lidarr, Prowlarr, qBittorrent, SABnzbd, Plex](theme-park/README.md) | Dark | A theme option for your own theme.park |
| [Uptime Kuma](uptime-kuma/README.md) status pages | Dark | Paste into the status page's custom CSS |
| [Zigbee2MQTT](zigbee2mqtt/README.md) | Dark and light | A small script at container start |

## Issues and security

Report bugs and ideas in [Issues](https://github.com/alteredpark/Kumo/issues).
Report security problems privately, as described in [SECURITY.md](SECURITY.md).

## Licence

[AGPL-3.0](LICENSE), like FreshRSS.
