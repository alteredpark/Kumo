# Kumo theme for Immich

Brand blue in light mode and near-black blue in dark mode, for the [Immich](https://immich.app) web app.

![Immich photos page with the Kumo theme, dark](screenshots/dark.png)

![Immich photos page with the Kumo theme, light](screenshots/light.png)

Tested on Immich 4.0.

## What it changes

- Pages, sidebar, top bar, cards, dialogs and form fields, in dark and light. It follows Immich's own theme switch.
- Buttons and the selected sidebar row use one brand blue in both modes.
- The text font is Inter. Immich's security policy blocks the Google Fonts stylesheet, so `kumo.css` loads the font files themselves from Google's font server.
- Sidebar, with [`kumo.js`](kumo.js) and [`apply-theme.sh`](apply-theme.sh):
  - **Albums** lists your 10 most recently changed albums under it, not 3.
  - Clicking **Albums** from another page opens the albums page and the list. On the albums page it opens or closes the list.
  - A section heading, such as **LIBRARY**, folds and unfolds the rows under it. The browser remembers it.

The colours work on their own. The sidebar changes need the script.

## Install

1. In Immich, open **Administration → Settings → Theme Settings**, paste the contents of [`kumo.css`](kumo.css) into **Custom CSS** and save.
2. For the sidebar changes, copy [`kumo.js`](kumo.js) and [`apply-theme.sh`](apply-theme.sh) into a folder next to your compose file, for example `kumo-theme`.

3. Add the folder and the entrypoint to the `immich-server` service:

   ```yaml
   immich-server:
     entrypoint: ["tini", "--", "/bin/sh", "/kumo-theme/apply-theme.sh"]
     volumes:
       - ./kumo-theme:/kumo-theme:ro
   ```

   Keep your existing volumes. `tini` is the image's own init, so Immich still shuts down cleanly.

4. Recreate the container with `docker compose up -d`, then reload the page with Ctrl+F5.

The container log shows `kumo-theme: added kumo.js to …` and `kumo-theme: 10 recent albums in the sidebar (…)` when it worked. If a new Immich version changes the code the script looks for, that part does nothing and Immich starts as normal.

It applies to everyone who uses the web app. The phone apps are not affected.

To remove it, empty the **Custom CSS** field, take out the two lines and recreate the container.

## Licence

[AGPL-3.0](../LICENSE)
