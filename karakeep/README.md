# Kumo theme for Karakeep

Near-black blue in dark mode and brand blue in light mode, for [Karakeep](https://karakeep.app).

![Karakeep with the Kumo theme, dark](screenshots/dark.png)

![Karakeep with the Kumo theme, light](screenshots/light.png)

Tested on Karakeep 0.36.0, with the official Docker image.

## What it changes

- Pages, cards, menus, buttons and form fields
- It follows the light or dark mode chosen in Karakeep. The browser extension and phone apps are not affected
- Sidebar lists with sub-lists work like folders, with [`kumo.js`](kumo.js): clicking a list shows its bookmarks and opens it, clicking it again closes it. Ctrl, Shift and middle clicks are left alone
- Optional: Lucide icons in place of the lists' emoji in the sidebar (see below)

## Install

Karakeep has no custom CSS setting, so a small script adds the theme each time the container starts. It survives image updates.

1. Copy [`kumo.css`](kumo.css), [`kumo.js`](kumo.js) and [`apply-theme.sh`](apply-theme.sh) into a folder next to your compose file, for example `kumo-theme`, and make the script executable:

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

The container log shows `kumo-theme: added to …` and `kumo-theme: added kumo.js to …` when it worked. If the theme cannot be added, Karakeep still starts as normal.

After changing `kumo.css`, restart the container. To remove the theme, take out both lines and recreate the container.

## Icons instead of emoji for your lists (optional)

Karakeep's own links (Home, Tags, Archive) use [Lucide](https://lucide.dev/icons) icons, but each list shows the emoji picked for it. Lists have no icon setting, so a small script can write a rule for each list that draws a Lucide icon in its place, in the same colour as the text. It changes only the sidebar.

1. In Karakeep, open **Settings → API keys** and make a key.
2. Copy [`list-icons.py`](list-icons.py) and [`list-icons.txt`](list-icons.txt) into the `kumo-theme` folder, next to `kumo.css`.
3. Edit `list-icons.txt`: one line per list, the list's name, `=`, then an icon name from [lucide.dev/icons](https://lucide.dev/icons):

   ```
   Shopping = shopping-cart
   Work = briefcase
   Work / Videos = presentation
   ```

   - Write the name as it shows in the sidebar; capitals do not matter. **All lists** and **Favourites** work too.
   - A sub-list gets the icon for its name. To give it a different one, write the lists above it first, with ` / ` between them, as with `Work / Videos`.
   - A list that is not in the file keeps its emoji. Anything after a `#` is ignored.
4. Run the script with the address you open Karakeep at and the key. It needs Python 3 and internet access to download the icons:

   ```sh
   KARAKEEP_URL=https://karakeep.example.com KARAKEEP_API_KEY=your-key python3 kumo-theme/list-icons.py
   ```

   It writes `list-icons.css` next to the script. It also lists any list that is not in the file, any line that matches no list, and any icon name that does not exist.
5. Restart the container, then reload the page with Ctrl+F5. `apply-theme.sh` adds `list-icons.css` after `kumo.css`.

When you add or rename a list, or change an icon, edit `list-icons.txt` and repeat steps 4 and 5. To go back to emoji, delete `list-icons.css` and restart the container.

## Licence

[AGPL-3.0](../LICENSE)
