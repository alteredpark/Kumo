# Kumo theme for Sonarr, Radarr, Lidarr and Prowlarr

Near-black blue for the arr apps, as a theme option for [theme.park](https://theme-park.dev).

![Sonarr series page with the Kumo theme](screenshots/series.png)

![Sonarr settings with the Kumo theme](screenshots/settings.png)

Tested on Sonarr 4 with the LinuxServer.io image. The series in the screenshot is [Pioneer One](https://en.wikipedia.org/wiki/Pioneer_One), released under a Creative Commons licence.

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
3. Add the theme.park mod to each arr app, with the app's own name after `theme.park:`:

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

## Licence

[AGPL-3.0](../LICENSE)
