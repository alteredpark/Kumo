# Kumo theme for Jellyfin

Near-black blue for the [Jellyfin](https://jellyfin.org) web client, on top of its built-in dark theme.

![Jellyfin film library with the Kumo theme](screenshots/films.png)

Tested on Jellyfin 12.4. The films in the screenshot are made up.

## What it changes

- Page, top bar, menus, dialogs and form fields
- Light blue for links and selected items, brand blue for buttons and watched marks
- Rounded corners on posters and boxes

## Install

1. In Jellyfin, open **Dashboard → Branding** and find the **Custom CSS** field. Older versions have it under **Dashboard → General**.
2. Paste in the contents of [`kumo.css`](kumo.css) and save.
3. Reload the page with Ctrl+F5.

It applies to everyone who uses the web client, and to apps that show the web client. Keep the display theme set to **Dark**. Native TV apps are not affected.

To remove it, empty the field.

## Licence

[AGPL-3.0](../LICENSE)
