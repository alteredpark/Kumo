# KumoFavicons

A [FreshRSS](https://freshrss.org) extension that keeps feed icons fresh in the background.

FreshRSS downloads a new feed icon when a page asks for one that is 15 to 20 days old, so that page waits on the feed's website.
KumoFavicons refreshes icons from 12 days old, after the scheduled feed refreshes, so pages always find a fresh copy.

| | |
| --- | --- |
| Runs | After a scheduled (command-line) feed refresh, at most once per run; never during a page load or the **Refresh** button |
| Per run | Up to 20 icons, oldest first, for at most 30 seconds |
| Downloads | With the same functions as FreshRSS itself, so the same proxy and internal-address rules apply |
| Failed download | The old icon is kept and tried again in another cycle, like FreshRSS does; a feed with no icon at all is tried again after a day |
| Custom icons | Icons uploaded by users are never touched |
| Log | One line per run in the admin log (refreshed, failed, still to do), when the log level is `notice` or lower; the default `production` setting only logs warnings |

## Requirements

- FreshRSS 1.31.0 or later
- Scheduled feed refreshes from the command line: the official Docker image's `CRON_MIN`, or a cron job running `app/actualize_script.php` or `cli/actualize-user.php`

## Install

1. Download this repository ([zip](https://github.com/alteredpark/Kumo/archive/refs/heads/main.zip)) or `git clone` it.
2. Copy the `freshrss/xExtension-KumoFavicons` folder into the `extensions/` folder of FreshRSS.
   With Docker, that is the folder mounted at `/var/www/FreshRSS/extensions/`.
3. As an administrator, open **Settings → Extensions** and enable **KumoFavicons**.

It is a system extension: it works for the whole instance and has no settings.

## What is sent, and where

Only to the websites of your feeds, for their icons: the same requests FreshRSS makes when it refreshes an icon itself.

## Licence

[AGPL-3.0](../../LICENSE), like FreshRSS.
