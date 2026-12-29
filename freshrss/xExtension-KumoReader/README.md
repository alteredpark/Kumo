# KumoReader

A [FreshRSS](https://freshrss.org) extension with small reading tweaks, mostly for YouTube channel feeds.
Each one has its own switch, and everything is off until you switch it on.

| Tweak | What it does |
| --- | --- |
| **Drop YouTube Shorts** | Shorts are dropped when feeds refresh, so they never reach your unread list |
| **Show video chapters** | A YouTube video's chapters are listed under the player; clicking one jumps the video to that point |
| **Pause videos you leave** | A video pauses when you open another article or collapse its article, and starting one video pauses the others |
| **Published-date column** | The article list gets a date column on the right (`13:28 221126`: the time, then the day, month and year), with the full date on hover |
| **Align star and read buttons** | The star and read/unread buttons get equal-width columns, star first |
| **KumoVision extras** | For the [KumoVision](../KumoVision/README.md) theme: clicking the category you are viewing opens or closes it, the FreshRSS version at the foot of the sidebar, the Favourites count in line with the others, a tooltip on the mark-all-as-read button, and the statistics charts in the Kumo colours |

![Video chapters under the player, and the published-date column](screenshots/chapters.png)

![KumoReader settings: one switch per tweak](screenshots/settings.png)

The screenshots use the [KumoVision](../KumoVision/README.md) theme.

## Requirements

- FreshRSS 1.31.0 or later
- For **Show video chapters** and **Pause videos you leave**: the official [YouTube Video Feed](https://github.com/FreshRSS/Extensions/tree/main/xExtension-YouTube) extension, enabled, which builds the video player
- For the **Published-date column**: **Date of publication** ticked for the **Top line** under **Article icons** in **Settings → Display** (on by default)

## Install

1. Download this repository ([zip](https://github.com/alteredpark/Kumo/archive/refs/heads/main.zip)) or `git clone` it.
2. Copy the `freshrss/xExtension-KumoReader` folder into the `extensions/` folder of FreshRSS.
   With Docker, that is the folder mounted at `/var/www/FreshRSS/extensions/`.
3. In FreshRSS, open **Settings → Extensions** and enable **KumoReader**.
4. Open its settings (gear icon), tick the tweaks you want, and submit.

It is a user extension: each user enables it and chooses their own tweaks.

## How Shorts are detected

| Article link | Result |
| --- | --- |
| `youtube.com/shorts/<id>` | A Short: dropped |
| `youtube.com/watch?v=<id>` | Checked with YouTube, as below |
| Anything else | Kept |

For a `watch` link, the extension asks YouTube for `youtube.com/shorts/<id>`:

- YouTube redirects normal videos to `/watch`, so the article is kept.
- YouTube serves Shorts directly. Private and removed videos are served the same way, so the video must also be 3 minutes or shorter (the Shorts limit) to be dropped.
- Any unclear answer (rate limit, consent page, no length) keeps the article.

Answers are cached per user (up to 5000 videos), so each video is checked once.
Dropped Shorts are written to the FreshRSS log with their title, when the log level is `notice` or lower (the default `production` setting only logs warnings).

## What is sent, and where

Only **Drop YouTube Shorts** contacts anything: `www.youtube.com`, and only for articles whose link is a YouTube `watch` address, when feeds refresh:

- a `HEAD` request for `https://www.youtube.com/shorts/<id>`;
- if that answers directly, a `GET` of `https://www.youtube.com/watch?v=<id>` to read the video length.

Both use the instance's proxy settings, a cookie that skips YouTube's consent page (`SOCS=CAI`), and a browser user agent.
Chapters are read from the video description already in the feed, and the player is controlled in the browser through the YouTube embed.

## Licence

[AGPL-3.0](../../LICENSE), like FreshRSS.
