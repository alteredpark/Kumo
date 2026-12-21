# Kumo theme for Home Assistant

Near-black blue in dark mode and brand blue in light mode, for [Home Assistant](https://www.home-assistant.io).

![Home Assistant overview with the Kumo theme, dark](screenshots/dark.png)

![Home Assistant overview with the Kumo theme, light](screenshots/light.png)

Tested on Home Assistant 2026.12. It is a normal theme file, so it sits next to your other themes.

## Install

1. If you do not use themes yet, add this to `configuration.yaml` and restart Home Assistant:

   ```yaml
   frontend:
     themes: !include_dir_merge_named themes
   ```

2. Copy [`kumo.yaml`](kumo.yaml) into the `themes` folder next to `configuration.yaml`.
3. Open **Developer tools → Actions** and run **Home Assistant Frontend: Reload themes** (`frontend.reload_themes`).
4. Click your name at the bottom of the sidebar and choose **Kumo** as the theme. Each user, and each device, has their own choice.

To remove it, choose another theme and delete the file.

## Licence

[AGPL-3.0](../LICENSE)
