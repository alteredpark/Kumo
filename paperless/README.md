# Kumo theme for Paperless-ngx

Near-black blue in dark mode, brand blue in light mode, for [Paperless-ngx](https://docs.paperless-ngx.com).

![Paperless-ngx documents page with the Kumo theme, dark](screenshots/dark.png)

![Paperless-ngx documents page with the Kumo theme, light](screenshots/light.png)

Tested on Paperless-ngx 3.6.

## What it changes

- Dark, light and automatic modes (**Settings → Appearance**)
- The top bar is near-black in both modes. Pages, cards, menus, pop-ups and the selected document get one matching set of colours and rounded corners
- The [Inter](https://rsms.me/inter/) font, loaded from Google Fonts. To avoid that request, delete the `@import` line; your system font is used instead
- It sets the primary colour for everyone, so each user's own **theme colour** setting has no effect

## Install

Paperless-ngx has no custom CSS setting, so a small script adds the theme each time the container starts. It survives image updates.

1. Copy [`kumo.css`](kumo.css) and [`apply-theme.sh`](apply-theme.sh) into a folder next to your compose file, for example `kumo-theme`, and make the script executable:

   ```sh
   chmod +x kumo-theme/apply-theme.sh
   ```

2. Add the folder and the entrypoint to the Paperless-ngx web server service:

   ```yaml
   entrypoint: ["/kumo-theme/apply-theme.sh"]
   volumes:
     - ./kumo-theme:/kumo-theme:ro
   ```

3. Recreate the container with `docker compose up -d`, then reload the page with Ctrl+F5.

After changing `kumo.css`, restart the container. To remove the theme, take out both lines and recreate the container.

If the theme cannot be applied, the script still starts Paperless-ngx as normal.

## Licence

[AGPL-3.0](../LICENSE)
