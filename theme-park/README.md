# Kumo theme for theme.park apps

Near-black blue for Sonarr, Radarr, Lidarr, Prowlarr, qBittorrent, SABnzbd and Plex, as a theme option for [theme.park](https://theme-park.dev). qBittorrent also gets a light version, which follows its own colour scheme setting.

![Sonarr series page with the Kumo theme](screenshots/sonarr.png)

![qBittorrent with the Kumo theme, dark](screenshots/qbittorrent.png)

![qBittorrent with the Kumo theme, light](screenshots/qbittorrent-light.png)

![SABnzbd settings with the Kumo theme](screenshots/sabnzbd.png)

![Plex home page with the Kumo theme](screenshots/plex.png)

Tested with the LinuxServer.io images of Sonarr 4, qBittorrent 5.3.1, SABnzbd 5.2.0 and Plex 1.43.6. Radarr, Lidarr and Prowlarr share Sonarr's design. The series in the Sonarr screenshot is [Pioneer One](https://en.wikipedia.org/wiki/Pioneer_One), released under a Creative Commons licence; the films are made up.

## How it works

theme.park supplies the base stylesheet for each app, and [`kumo.css`](kumo.css) supplies the colours. The public theme.park site only offers its own themes, so you need your own copy of theme.park to serve this one.

## Install

1. Run [theme.park](https://docs.theme-park.dev/setup/) yourself, at an address your browser can reach:

   ```yaml
   theme-park:
     image: ghcr.io/themepark-dev/theme.park:latest
     environment:
       - PUID=1000
       - PGID=1000
     volumes:
       - ./theme-park:/config
     ports:
       - 8080:80
   ```

2. Copy `kumo.css` to `theme-park/www/css/theme-options/kumo.css`, and the [`icons`](icons) folder to `theme-park/www/css/icons`. Restart theme.park. It then creates a Kumo version for every app it supports.
3. Add the theme.park mod to each app, with the app's own name after `theme.park:`:

   ```yaml
   sonarr:
     image: lscr.io/linuxserver/sonarr:latest
     environment:
       - DOCKER_MODS=ghcr.io/themepark-dev/theme.park:sonarr
       - TP_DOMAIN=themes.example.com
       - TP_THEME=kumo
   ```

   `TP_DOMAIN` is the address of your theme.park, without `https://`. If it only uses plain HTTP, add `TP_SCHEME=http`.

4. Recreate the apps with `docker compose up -d`, then reload with Ctrl+F5.

If the app is served over HTTPS, theme.park must be too, or the browser blocks the stylesheet.

To remove it, take out the three variables and recreate the app.

## Notes per app

- **qBittorrent:** dark and light. It follows **Options → Behavior → Color scheme**; on **Auto** it follows the system. The toolbar uses [Lucide](https://lucide.dev) line icons in the Kumo colours, from the `icons` folder (ISC licence, see [`icons/LICENSE-lucide.txt`](icons/LICENSE-lucide.txt)). The theme.park mod downloads qBittorrent's web pages from GitHub each time the container starts, so the container needs internet access at that moment.
  - If the page still looks like plain qBittorrent after the restart, turn on **Options → Web UI → Use alternative WebUI** with the folder `/themepark`, and save. The mod writes this setting to a place that qBittorrent 5 no longer reads when its settings were made by an older version.
  - To go back, untick **Use alternative WebUI**, then remove the mod.
- **SABnzbd:** dark, laid out like the Kumo Homepage theme: cards without borders, one blue fill for the selected tab and for Save Changes, and even 16px gaps. Tested with the Glitter colour scheme on **Night** and **Auto**, in the normal and compact layouts, with **Full width** on and off. The theme.park documentation recommends **Light**.
- **Plex:** film and series pages show their artwork dimmed and faded into the page further down, to match the library, with a solid top bar and sidebar. Only the web app served by your own server changes. app.plex.tv, phones and TVs do not.

## Licence

[AGPL-3.0](../LICENSE)
