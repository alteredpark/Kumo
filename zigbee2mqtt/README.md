# Kumo theme for Zigbee2MQTT

Near-black blue in dark mode and brand blue in light mode, for [Zigbee2MQTT](https://www.zigbee2mqtt.io).

![Zigbee2MQTT with the Kumo theme, dark](screenshots/dark.png)

![Zigbee2MQTT with the Kumo theme, light](screenshots/light.png)

Tested on Zigbee2MQTT 2.14.4, with the official Docker image.

## What it changes

- Three entries of its own in the theme list (the brush icon at the bottom of the sidebar): **Kumo** follows your system's light or dark setting, **Kumo Light** and **Kumo Dark** stay on one
- Pages, sidebar, cards, tables, menus and form fields, with rounded corners and even gaps
- Home: the overview figures as a row of tiles
- Dashboard: three columns of device tiles up to 2560px wide, so the controls have room (WindFront itself shows four from 1280px). Switches and sliders keep their own size, and the remove button matches the other buttons
- About, OTA and Tools: the content sits on cards
- The app's own themes stay as they are

## Install

Zigbee2MQTT has no custom CSS setting, so a small script adds the theme each time the container starts. It survives image updates.

1. Copy [`kumo.css`](kumo.css) and [`apply-theme.sh`](apply-theme.sh) into a folder next to your compose file, for example `kumo-theme`, and make the script executable:

   ```sh
   chmod +x kumo-theme/apply-theme.sh
   ```

2. Add the folder and the entrypoint to your Zigbee2MQTT service:

   ```yaml
   zigbee2mqtt:
     entrypoint: ["/kumo-theme/apply-theme.sh"]
     volumes:
       - ./kumo-theme:/kumo-theme:ro
   ```

   Keep your existing volumes. If your service also sets `command:`, it is passed on to Zigbee2MQTT.

3. Recreate the container with `docker compose up -d`, then reload the page with Ctrl+F5.

4. Open the brush icon at the bottom of the sidebar and choose **Kumo**, **Kumo Light** or **Kumo Dark**.

The container log shows `kumo-theme: added to …`, `kumo-theme: Kumo added to the theme list (…)` and `kumo-theme: Dashboard set to 3 columns (…)` when it worked. If a new version changes the code a step looks for, that step does nothing and Zigbee2MQTT still starts as normal.

After changing `kumo.css`, restart the container. To remove the theme, take out both lines and recreate the container.

This is for the default interface, WindFront. The older `zigbee2mqtt-frontend` package is not changed. The screenshots use the demo devices that come with WindFront.

## Licence

[AGPL-3.0](../LICENSE)
