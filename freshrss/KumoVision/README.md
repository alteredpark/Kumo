# KumoVision

A calm, near-black blue theme for [FreshRSS](https://freshrss.org), in dark and light.

![KumoVision, dark: article list](screenshots/dark-list.png)

![KumoVision, dark: open article](screenshots/dark-article.png)

![KumoVision, light: article list](screenshots/light-list.png)

![KumoVision, light: open article](screenshots/light-article.png)

The published-date column in the screenshots comes from the [KumoReader](../xExtension-KumoReader/README.md) extension.

## What it changes

| Part | What you get |
| --- | --- |
| **Sidebar** | Dark in both versions, with the FreshRSS logo at the top and **Settings** under **All** and **Favourites**. Compact rows, feeds indented under their category, plain unread numbers on the right, and a blue accent on where you are; **Important feeds** only shows when it has something unread |
| **Toolbar** | One centred row of joined buttons, with search on every screen size; there is no logo bar above it. Phones get two rows |
| **Article list** | One compact line per article, read titles dimmed, star and read buttons at the end of the row, and no heading for each day. Rows get a rounded highlight under the mouse and a brighter one for the selected article, with even space at both ends. The global view's panel has the same rows |
| **Articles** | Clear text on a plain page, blue links, and no duplicate preview image or download link beside the player. The bar under an article starts on the text's edge, and the article ends on a line |
| **End of the list** | A single **Mark all as read** button, hidden when nothing is unread |
| **Settings, menus and statistics** | The same surfaces, borders and rounded corners throughout. The settings cog for every settings link, subscription boxes that show all their feeds without scrolling inside, plain form buttons, and the archiving and unread-dates pages in even columns |
| **Icons** | An own set of line icons |

In English, **Subscription management** in the sidebar is shortened to **Feed Manager**, and **Main stream** to **All**.

## Requirements

- FreshRSS 1.31.0 or later
- A current browser (it uses CSS `:has()` and `color-mix()`)

## Install

1. Download this repository ([zip](https://github.com/alteredpark/Kumo/archive/refs/heads/main.zip)) or `git clone` it.
2. Copy the `freshrss/KumoVision` folder into the `p/themes/` folder of FreshRSS.
   With Docker, mount the folder instead, then recreate the container:

   ```yaml
   volumes:
     - ./KumoVision:/var/www/FreshRSS/p/themes/KumoVision:ro
   ```

3. In FreshRSS, open **Settings → Display**, choose **KumoVision** as the theme, and submit.

Each user chooses their own theme. If a page looks half-styled after an update, reload it with Ctrl+F5.

## Dark or light

Set **Automatic dark mode** in **Settings → Display**:

| Setting | Result |
| --- | --- |
| **Auto** | Follows your device: dark when the device is set to dark, light otherwise |
| **No** | Always light |

## Change the colours

Every colour is a variable at the top of [`kumovision.css`](kumovision.css), once for light, once for dark and once for the sidebar.
To change one without editing the theme, enable the **User CSS** extension that comes with FreshRSS and set it there, for example:

```css
/* Light */
:root {
  --kumo-accent: #17683c;
}

/* Sidebar */
.aside {
  --kumo-accent: #7fd6a4;
}

/* Dark */
@media (prefers-color-scheme: dark) {
  :root.darkMode_auto {
    --kumo-accent: #7fd6a4;
  }
}
```

## Credits

Inspired by Gravity by Frank Yonnetti. KumoVision has its own stylesheet and icons, on top of the shared base that comes with FreshRSS.

## Licence

[AGPL-3.0](../../LICENSE), like FreshRSS.
