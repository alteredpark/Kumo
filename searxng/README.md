# Kumo theme for SearXNG

Near-black blue in dark mode and brand blue in light mode, for [SearXNG](https://docs.searxng.org).

![SearXNG with the Kumo theme, dark](screenshots/dark.png)

![SearXNG with the Kumo theme, light](screenshots/light.png)

Tested on SearXNG 2026.12.23, with the official Docker image.

## What it changes

- Search page, results, preferences and menus
- It follows the style chosen in the preferences: auto, light or dark. The black style looks the same as dark
- The results page has a dark band behind the search box and categories, in both modes
- A short footer on one line: SearXNG and its version, then the source code, issues, stats, other instances and maintainer links

## Install

SearXNG has no custom CSS setting, so a small script adds the theme each time the container starts. It survives image updates.

1. Copy [`kumo.css`](kumo.css) and [`apply-theme.sh`](apply-theme.sh) into a folder next to your compose file, for example `kumo-theme`, and make the script executable:

   ```sh
   chmod +x kumo-theme/apply-theme.sh
   ```

2. Add the folder and the entrypoint to your SearXNG service:

   ```yaml
   searxng:
     entrypoint: ["/kumo-theme/apply-theme.sh"]
     volumes:
       - ./kumo-theme:/kumo-theme:ro
   ```

   Keep your existing volumes. If your service also sets `command:`, it is passed on to SearXNG.

3. Recreate the container with `docker compose up -d`, then reload the page with Ctrl+F5.

The container log shows `kumo-theme: added to …` when it worked. If the theme cannot be added, SearXNG still starts as normal.

After changing `kumo.css`, restart the container. To remove the theme, take out both lines and recreate the container.

## Licence

[AGPL-3.0](../LICENSE)
