# Kumo theme for Chaptarr

Near-black blue, for [Chaptarr](https://hub.docker.com/r/chaptarr/chaptarr).

![Chaptarr library page with the Kumo theme](screenshots/library.png)

![Chaptarr author page with the Kumo theme](screenshots/author.png)

Tested on Chaptarr 0.9.1000.0, with the official Docker image. The authors in the screenshots are public-domain writers; the portraits come from Chaptarr's own metadata.

## What it changes

- Pages, sidebar, toolbar, cards, dialogs and form fields
- Author pages: the book list sits on one card, without the extra box around each group
- It is always dark, whichever theme is chosen in the settings
- Status colours, such as green for downloaded and red for missing, stay as they are

## Install

Chaptarr has no custom CSS setting, so a small script adds the theme each time the container starts. It survives image updates.

1. Copy [`kumo.css`](kumo.css) and [`apply-theme.sh`](apply-theme.sh) into a folder next to your compose file, for example `kumo-theme`, and make the script executable:

   ```sh
   chmod +x kumo-theme/apply-theme.sh
   ```

2. Add the folder and the entrypoint to your Chaptarr service:

   ```yaml
   chaptarr:
     entrypoint: ["/kumo-theme/apply-theme.sh"]
     volumes:
       - ./kumo-theme:/kumo-theme:ro
   ```

   Keep your existing volumes. If your service also sets `command:`, it is passed on to Chaptarr.

3. Recreate the container with `docker compose up -d`, then reload the page with Ctrl+F5.

The container log shows `kumo-theme: added to …` when it worked. If the theme cannot be added, Chaptarr still starts as normal.

After changing `kumo.css`, restart the container. To remove the theme, take out both lines and recreate the container.

## Licence

[AGPL-3.0](../LICENSE)
