# KumoReader

A [FreshRSS](https://freshrss.org) extension with small reading tweaks, many of them for YouTube channel feeds.
Each one has its own switch, and everything is off until you switch it on.

| Group | Tweak | What it does |
| --- | --- | --- |
| YouTube | **Video player** | A YouTube or PeerTube article shows the video's player. Options: fit it to the article's width or set a size, load it only when the thumbnail is clicked, show the video's description under it, use YouTube's cookie-free player, and ask in the article whether YouTube may see your FreshRSS's address (YouTube needs it to play) |
| YouTube | **Drop YouTube Shorts** | Shorts are dropped when feeds refresh, so they never reach your unread list |
| YouTube | **Show video chapters** | A YouTube video's chapters are listed under the player; clicking one jumps the video to that point |
| YouTube | **Pause videos you leave** | A video pauses when you open another article or collapse its article, and starting one video pauses the others |
| Articles | **Clickable links** | Web addresses written as plain text in an article (`https://…`, `www.…`) become links that open in a new tab |
| Articles | **Mark above as read** | A button at the foot of an open article marks it and every article above it as read |
| Article list | **Published-date column** | A date column on the right, in the format you choose: date and time formats, their order, and the separator between them (with a live preview). The full date shows on hover |
| Article list | **Align star and read buttons** | The star and read/unread buttons get equal-width columns, star first |
| Article list | **One button per toolbar choice** | The toolbar's read and unread buttons become one that steps through unread, read and both; the same for favourites and non-favourites, and for the three views |
| Article list | **Fold button** | A button beside the sort button folds every article to its title line, or opens them all |
| Article list | **Reading time** | Minutes to read each article, before the date (words a minute can be set). Empty for videos |
| Article list | **Wrap long titles** | A long title goes onto more lines instead of being cut off |
| Article list | **Hide emojis in names and titles** | Emojis are left out of feed names and article titles where they are shown; the feeds themselves are unchanged |
| Subscriptions | **YouTube links** | Subscribe by pasting any YouTube address: a channel, @handle, video, Short or playlist becomes the channel's or playlist's feed |
| Subscriptions | **Feed and category IDs** | A **Show IDs** button on Subscription management shows each feed's and category's ID, for the API, the command line and searches such as `f:12` |
| KumoVision theme | **KumoVision extras** | For the [KumoVision](../KumoVision/README.md) theme: clicking the category you are viewing opens or closes it, the FreshRSS version at the foot of the sidebar, the Favourites count in line with the others, a tooltip on the mark-all-as-read button, and the statistics charts in the Kumo colours |

KumoReader does the jobs of these extensions, so they are not needed alongside it: YouTube Video Feed (the player), YouTubeChannel2RssFeed, Clickable Links, Mark Previous as Read, ReadingTime, Title-Wrap, Quick Collapse and ShowFeedID.

![Video chapters under the player, and the published-date column](screenshots/chapters.png)

![KumoReader settings: one switch per tweak](screenshots/settings.png)

The screenshots use the [KumoVision](../KumoVision/README.md) theme.

## Requirements

- FreshRSS 1.31.0 or later
- For **Show video chapters** and **Pause videos you leave**: the **Video player** switched on (or the official [YouTube Video Feed](https://github.com/FreshRSS/Extensions/tree/main/xExtension-YouTube) extension, which builds the same player)
- For YouTube videos to play inside FreshRSS: `www.youtube.com` (or `www.youtube-nocookie.com` with the cookie-free player) in **Settings → Privacy → Sites allowed to see your server address**. The video player offers to add it from the first video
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

| Tweak | Contacts | When |
| --- | --- | --- |
| **Drop YouTube Shorts** | `www.youtube.com`: a `HEAD` of `https://www.youtube.com/shorts/<id>`, and if that answers directly, a `GET` of the `watch` page to read the video length | When feeds refresh, for articles whose link is a YouTube `watch` address |
| **YouTube links** | `www.youtube.com`: the channel or video page you pasted, to read its channel ID | When you add a feed with a YouTube @handle, `/c/`, custom channel or video address (channel, user and playlist addresses are rewritten without asking) |
| **Video player** | Your browser loads the YouTube or PeerTube player, or with the click-to-play option only the thumbnail from `i.ytimg.com` until you click it | When you open a video article |

The server's requests use the instance's proxy settings and a cookie that skips YouTube's consent page (`SOCS=CAI`).
Chapters are read from the video description already in the feed, and the player is controlled in the browser through the YouTube embed.
Everything else happens in your browser, with what is already on the page.

## Credits

The video player is the player of the [YouTube Video Feed](https://github.com/FreshRSS/Extensions/tree/main/xExtension-YouTube) extension by Kevin Papst and Inverle (GPL-3.0), with only the player kept.
The other tweaks were written for KumoReader, after ideas from the extensions listed above.

## Licence

[AGPL-3.0](../../LICENSE), like FreshRSS.
