# Kumo theme for Music Assistant

Near-black blue in dark mode and brand blue in light mode, for [Music Assistant](https://music-assistant.io).

![Music Assistant with the Kumo theme, dark](screenshots/dark.png)

![Music Assistant with the Kumo theme, light](screenshots/light.png)

Tested on Music Assistant 2.11.1, with the official Docker image.

## What it changes

- Pages, sidebar, player bar, menus and form fields, and the sign-in page
- It follows the light or dark mode chosen in Music Assistant. The player bar still takes its tint from the cover of the song that is playing

## Install

Music Assistant has no custom CSS setting, so a small script adds the theme each time the container starts. It survives image updates.

1. Copy [`kumo.css`](kumo.css) and [`apply-theme.sh`](apply-theme.sh) into a folder next to your compose file, for example `kumo-theme`, and make the script executable:

   ```sh
   chmod +x kumo-theme/apply-theme.sh
   ```

2. Add the folder and the entrypoint to your Music Assistant service:

   ```yaml
   music-assistant:
     entrypoint: ["/kumo-theme/apply-theme.sh"]
     volumes:
       - ./kumo-theme:/kumo-theme:ro
   ```

   Keep your existing volumes. If your service also sets `command:`, it is passed on to Music Assistant.

3. Recreate the container with `docker compose up -d`, then reload the page with Ctrl+F5.

The container log shows `kumo-theme: added to …` when it worked. If the theme cannot be added, Music Assistant still starts as normal.

After changing `kumo.css`, restart the container. To remove the theme, take out both lines and recreate the container.

This is for the Docker image. The Home Assistant add-on cannot use it.

## Licence

[AGPL-3.0](../LICENSE)
