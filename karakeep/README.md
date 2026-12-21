# Kumo theme for Karakeep

Near-black blue in dark mode and brand blue in light mode, for [Karakeep](https://karakeep.app).

![Karakeep with the Kumo theme, dark](screenshots/dark.png)

![Karakeep with the Kumo theme, light](screenshots/light.png)

Tested on Karakeep 0.36.0, with the official Docker image.

## What it changes

- Pages, cards, menus, buttons and form fields
- It follows the light or dark mode chosen in Karakeep. The browser extension and phone apps are not affected

## Install

Karakeep has no custom CSS setting, so a small script adds the theme each time the container starts. It survives image updates.

1. Copy [`kumo.css`](kumo.css) and [`apply-theme.sh`](apply-theme.sh) into a folder next to your compose file, for example `kumo-theme`, and make the script executable:

   ```sh
   chmod +x kumo-theme/apply-theme.sh
   ```

2. Add the folder and the entrypoint to your Karakeep service:

   ```yaml
   karakeep:
     entrypoint: ["/kumo-theme/apply-theme.sh"]
     volumes:
       - ./kumo-theme:/kumo-theme:ro
   ```

   Keep your existing volumes. If your service also sets `command:`, it is passed on to Karakeep.

3. Recreate the container with `docker compose up -d`, then reload the page with Ctrl+F5.

The container log shows `kumo-theme: added to …` when it worked. If the theme cannot be added, Karakeep still starts as normal.

After changing `kumo.css`, restart the container. To remove the theme, take out both lines and recreate the container.

## Licence

[AGPL-3.0](../LICENSE)
