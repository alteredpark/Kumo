# KumoStash

A [FreshRSS](https://freshrss.org) extension that sends an article to your bookmark manager when you star it.

| Service | Tested with | What it receives |
| --- | --- | --- |
| [Karakeep](https://karakeep.app) | 0.36 | Link bookmark with title, tags, note, source "RSS", and optionally a list |
| [Linkwarden](https://linkwarden.app) | 2.17 | Link with name, tags, description, and optionally a collection |
| [Linkding](https://linkding.link) | 1.47 | Bookmark with title, tags and description |
| [Readeck](https://readeck.org) | 0.23 | Bookmark with title and labels (tags); Readeck saves the page itself |
| [Wallabag](https://wallabag.org) | 2.6 | Entry with title and tags; Wallabag saves the page itself |
| Webhook | any | JSON `POST` (see [Webhook](#webhook)) |

Tick any combination: each ticked service receives every starred article.

![KumoStash settings: services, with their addresses and saved API keys](screenshots/settings.png)

The screenshots use the [KumoVision](../KumoVision/README.md) theme.

## Contents

- [Requirements](#requirements)
- [Install](#install)
- [Set up](#set-up)
- [Settings](#settings)
- [Share menu button](#share-menu-button)
- [Services on your own network](#services-on-your-own-network)
- [Webhook](#webhook)
- [What is sent, and where](#what-is-sent-and-where)
- [Good to know](#good-to-know)

## Requirements

- FreshRSS 1.31.0 or later
- PHP with cURL (included in the official FreshRSS Docker image)
- An account and API key on each service you use

## Install

1. Download this repository ([zip](https://github.com/alteredpark/Kumo/archive/refs/heads/main.zip)) or `git clone` it.
2. Copy the `freshrss/xExtension-KumoStash` folder into the `extensions/` folder of FreshRSS.
   With Docker, that is the folder mounted at `/var/www/FreshRSS/extensions/`.
3. In FreshRSS, open **Settings → Extensions** and enable **KumoStash**.

It is a user extension: each user enables and configures it for themselves.
Nothing is sent until you tick a service and fill in its details.

## Set up

Open **Settings → Extensions → KumoStash** (gear icon).

| Service | URL | API key |
| --- | --- | --- |
| Karakeep | Your Karakeep address, e.g. `https://karakeep.example.com` | Karakeep → **Settings → API Keys** |
| Linkwarden | Your Linkwarden address | Linkwarden → **Settings → Access Tokens** |
| Linkding | Your Linkding address | Linkding → **Settings → Integrations → REST API** |
| Readeck | Your Readeck address | Readeck → your profile → **API tokens → Create a new API token**, with the **Bookmarks** permission |
| Wallabag | Your Wallabag address | Wallabag → **API clients management → Create a new client**: its **Client ID** and **Client secret**, plus your Wallabag username and password (Wallabag's API signs in with them) |
| Webhook | The full URL that receives the `POST` | Optional, sent as `Authorization: Bearer <key>` |

1. Tick each service you want and fill in its URL and API key.
2. Press **Save and test connection**. Each service reports `connected as <your account>`, or the error it gave.

Saved keys, the Wallabag client secret and the Wallabag password are never shown again. Leave a field blank to keep what is saved, or tick **Remove the saved key**.

## Settings

| Setting | What it does |
| --- | --- |
| **Tags** | Comma-separated tags added to every bookmark (default `freshrss`) |
| **Also tag with the feed name / category name** | Adds the article's feed and/or category as tags |
| **Excerpt length** | Characters of the article text saved as the note or description; `0` turns it off |
| **Linkwarden default collection** | Collection name for Linkwarden; blank uses your default collection |
| **Category destinations** | One per line: `FreshRSS category = destination`, the Linkwarden collection and Karakeep list of that name (see [Good to know](#good-to-know)) |
| **Remove the star after** | Days after a successful sync before the star is removed (1–3650); `0`, the default, keeps the star |
| **Only these categories** | Only send articles from the chosen categories; none chosen means all |
| **Never send from these feeds** | Articles from these feeds are never sent |
| **Retry failed articles** | Retries after each feed refresh, up to 5 attempts, only to the services that failed |
| **Send in the background** | Starring only queues the article; it is sent at the next feed refresh, so starring stays instant even when a service is slow |

The **Queue** section shows waiting articles, with **Send queue now** and **Clear queue**.

KumoStash only sends articles starred while it is set up.
Articles you starred before are not sent, and never lose their star, until you queue them once: the settings page shows a **First-time setup** box with how many are waiting, with **Queue all current favourites** and **Leave them**.
The box goes away after either button; **Queue all current favourites** stays under **Queue** for later.

**Queue all current favourites** adds every article you have already starred to the queue.
If **Remove the star after** is above 0, those articles lose their star that many days after they are sent, so set it to `0` first if you want to keep your stars.

The days are counted from when every ticked service has accepted the article; an article that failed keeps its star.
The star is removed at the first feed refresh after the time is up.
Unstarring an article yourself cancels its pending removal, and starring it again restarts the clock.

## Share menu button

To send any article on demand (starred or not):

1. Open **Settings → Integration**.
2. Add **KumoStash** to the sharing services and save.
3. Use **Share → KumoStash** on any article.

![The Share menu on an article, with KumoStash in it](screenshots/share.png)

It sends to every ticked service at once and reports the result.
It ignores the filters, does not change the star, and does not use the queue.

## Services on your own network

FreshRSS blocks requests to internal addresses (such as `127.0.0.1`, `10.x.x.x`, `192.168.x.x` or Docker container names), to protect against server-side request forgery.
KumoStash uses the same rule. A service on your own network fails with `internal address blocked` until an administrator allows it, in either place:

- `data/config.php`: `'internal_host_allowlist' => ['karakeep:3000'],`
- Docker: the environment variable `INTERNAL_HOST_ALLOWLIST=karakeep:3000`; separate several with spaces

Each entry is `host:port` or an address range such as `10.0.0.0/8`.
Use the same `host:port` as in the KumoStash URL.

## Webhook

Each starred article is sent as a JSON `POST`:

```json
{
	"event": "favourite",
	"source": "freshrss",
	"url": "https://example.com/article",
	"title": "Article title",
	"tags": ["freshrss", "Feed name"],
	"note": "Excerpt, or empty",
	"feed": "Feed name",
	"category": "Category name",
	"destination": "Mapped destination, or empty"
}
```

**Save and test connection** sends `{"event": "test", "source": "freshrss"}`.
Any `2xx` answer counts as success.

## What is sent, and where

KumoStash only contacts the services you tick, at the URLs you enter. It sends:

- the article's link, title and tags;
- the excerpt, if **Excerpt length** is above 0 (not to Readeck or Wallabag, which save the page themselves);
- the feed and category names, as tags if ticked, and always in the webhook payload;
- for Karakeep and Linkwarden, a request to read your lists or collections when you use destinations;
- for Wallabag, a sign-in with the client ID, client secret, username and password, once per run, for a short-lived access token;
- when you test the connection, a request for your account name.

Nothing is ever deleted on the services.
API keys and the Wallabag password are stored in your FreshRSS user configuration, are never shown back in the settings page, and are not written to logs.

## Good to know

| Situation | What happens |
| --- | --- |
| The article is already bookmarked | Karakeep, Linkding and Wallabag keep a single copy. Linkwarden keeps one copy when its **Prevent duplicate links** setting is on, otherwise it adds another. Readeck adds another. |
| Category destinations with Readeck or Wallabag | Not used: they have no lists or collections to send to. The article still gets its tags. |
| A tag with a comma, for Wallabag | The comma becomes a space, since Wallabag separates tags with commas |
| A Karakeep list in **Category destinations** does not exist | The bookmark is still saved, without a list. Create the list in Karakeep first. |
| A Linkwarden collection in **Category destinations** does not exist | Linkwarden creates it the first time and KumoStash reuses it after that. |
| Tags longer than 50 characters | Shortened for Linkwarden, which refuses longer tags |
| A service fails | The article keeps its star, and is retried if **Retry failed articles** is on. After 5 failed attempts it is dropped from the queue and keeps its star. |
| A service answers with a redirect | Treated as an error: use the service's final address (often `https://`) |

Each request times out after 10 seconds.
**Last sync** on the settings page shows the result of the latest send.

## Licence

[AGPL-3.0](../../LICENSE), like FreshRSS.
