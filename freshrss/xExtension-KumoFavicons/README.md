# KumoFavicons

A [FreshRSS](https://freshrss.org) extension that finds a good icon for every feed, and keeps all feed icons fresh in the background.

FreshRSS guesses a feed's icon from its website and downloads a new copy when a page asks for one 15 to 20 days old, so that page waits on the website.
KumoFavicons looks harder for the right icon, and does the refreshing after the scheduled feed refreshes, so pages always find a fresh copy.

## Finding icons

When a feed is added (or from the settings page, for all feeds), KumoFavicons looks at, best first:

| Source | Example |
| --- | --- |
| The feed's own image | RSS channel image, Atom icon or logo, JSON Feed icon |
| The channel picture | For YouTube feeds, the channel's avatar |
| The website's icons | `apple-touch-icon`, `icon`, `shortcut icon`, the Web App Manifest, `mask-icon`, `fluid-icon`, `image_src` |
| Page images | Open Graph, Twitter Card and JSON-LD images |
| `/favicon.ico` | The last resort |

The first real image wins (larger ones first within a source). It is stored as the feed's icon, shown instead of FreshRSS's own guess.
Icons you upload yourself are never replaced.

## Keeping icons fresh

| | |
| --- | --- |
| Runs | After a scheduled (command-line) feed refresh; never during a page load or the **Refresh** button |
| Icons FreshRSS found | Refreshed from 12 days old: up to 20 per run, oldest first, for at most 30 seconds |
| Icons KumoFavicons found | Looked for again after a set number of days (30 by default), so a new logo or channel picture shows up: up to 10 per user and run. If the website does not answer, the old icon stays |
| Failed download | The old icon is kept and tried again later; a feed with no icon at all is tried again after a day |
| Log | One line per run in the admin log, when the log level is `notice` or lower; the default `production` setting only logs warnings |

## Settings

Open **Settings → Extensions → KumoFavicons** (gear icon), as an administrator.

| Setting | What it does |
| --- | --- |
| **Find an icon when a feed is added** | On by default |
| **Look again after (days)** | 7 to 365; 30 by default |
| **Find icons for feeds without one** | Goes through your feeds one at a time, showing progress, then lists any it found nothing for |
| **Find all icons again** | The same, for every feed |
| **Forget found icons** | Your feeds go back to FreshRSS's own icons |

A feed's own icon dialog (**Manage feed → icon**) also gets a button that searches again for just that feed.

![KumoFavicons settings: finding icons, how often to look again, and the buttons for your feeds](screenshots/settings.png)

The screenshot uses the [KumoVision](../KumoVision/README.md) theme.

KumoFavicons replaces the Broad Site Icon Fetcher extension, and takes over the icons it found as they are, so it can be removed.

## Requirements

- FreshRSS 1.31.0 or later
- Scheduled feed refreshes from the command line: the official Docker image's `CRON_MIN`, or a cron job running `app/actualize_script.php` or `cli/actualize-user.php`

## Install

1. Download this repository ([zip](https://github.com/alteredpark/Kumo/archive/refs/heads/main.zip)) or `git clone` it.
2. Copy the `freshrss/xExtension-KumoFavicons` folder into the `extensions/` folder of FreshRSS.
   With Docker, that is the folder mounted at `/var/www/FreshRSS/extensions/`.
3. As an administrator, open **Settings → Extensions** and enable **KumoFavicons**.

It is a system extension: it works for every user of the instance, and its settings are for administrators.

## What is sent, and where

Only to your feeds and their websites (and, for YouTube feeds, the channel page on `www.youtube.com`): the feed, its home page, its manifest and the icon images.
Requests go through FreshRSS's own HTTP client, with each feed's proxy and request settings, and the same internal-address rules.

## Credits

Finding icons comes from the [Broad Site Icon Fetcher](https://github.com/bowencool/xExtension-BroadIconFetcher) extension by Bowen (AGPL-3.0).

## Licence

[AGPL-3.0](../../LICENSE), like FreshRSS.
