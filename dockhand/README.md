# Kumo theme for Dockhand

Near-black blue in dark mode and brand blue in light mode, for [Dockhand](https://github.com/Finsys/dockhand).

![Dockhand with the Kumo theme, dark](screenshots/dark.png)

![Dockhand with the Kumo theme, light](screenshots/light.png)

Tested on Dockhand 1.0.62, with the official Docker image.

## What it changes

- A **Kumo** entry of its own in both theme lists, for light and for dark
- Pages, sidebar, cards, tables, menus and form fields, in the Kumo colours with the Inter font
- Headings the same size on every page, and the Images page tabs as plain headings like the others
- The app's own themes, such as Default and Nord, stay as they are

## Install

Dockhand has no custom CSS setting, so a small script adds the theme each time the container starts. It survives image updates.

1. Copy [`kumo.css`](kumo.css) and [`apply-theme.sh`](apply-theme.sh) into a folder next to your compose file, for example `kumo-theme`, and make the script executable:

   ```sh
   chmod +x kumo-theme/apply-theme.sh
   ```

2. Add the folder and the entrypoint to your Dockhand service:

   ```yaml
   dockhand:
     entrypoint: ["/kumo-theme/apply-theme.sh"]
     volumes:
       - ./kumo-theme:/kumo-theme:ro
   ```

   Keep your existing volumes. If your service also sets `command:`, it is passed on to Dockhand.

3. Recreate the container with `docker compose up -d`, then reload the page with Ctrl+F5.

4. Open **Settings → General → Appearance** and choose **Kumo** for **Light theme**, **Dark theme** or both.

The container log shows `kumo-theme: added to …`, `kumo-theme: Kumo added to the theme lists (…)` and `kumo-theme: Kumo added to the accepted theme names (…)` when it worked. If a new version changes the code a step looks for, that step does nothing and Dockhand still starts as normal.

After changing `kumo.css`, restart the container. To remove the theme, take out both lines and recreate the container.

## Licence

[AGPL-3.0](../LICENSE)
