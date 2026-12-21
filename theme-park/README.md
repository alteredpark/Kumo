# Kumo theme for theme.park apps

Near-black blue for Sonarr, Radarr, Lidarr, Prowlarr, qBittorrent, SABnzbd and Plex, as a theme option for [theme.park](https://theme-park.dev).

![Sonarr series page with the Kumo theme](screenshots/sonarr.png)

![qBittorrent with the Kumo theme](screenshots/qbittorrent.png)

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

2. Copy `kumo.css` to `theme-park/www/css/theme-options/kumo.css` and restart theme.park. It then creates a Kumo version for every app it supports.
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

- **qBittorrent:** the theme.park mod downloads qBittorrent's web pages from GitHub each time the container starts, and switches on the alternative web interface in `qBittorrent.conf`. The container needs internet access at that moment. To go back, set `TP_DISABLE_THEME=true` and start it once before you remove the mod.
- **SABnzbd:** tested with the web interface colour scheme on **Auto** and **Night**. The theme.park documentation recommends **Light**.
- **Plex:** film and series pages show their artwork darkened, to match the library. Only the web app served by your own server changes. app.plex.tv, phones and TVs do not.

## Licence

[AGPL-3.0](../LICENSE)
