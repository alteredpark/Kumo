# Changelog

## 1.2.0 (2026-12-30)

- **Readeck** and **Wallabag** as services, alongside Karakeep, Linkwarden, Linkding and the webhook. Wallabag signs in with an API client and your account; the secret and password are kept like the API keys.


## 1.1.0 (2026-12-27)

- **First-time setup** box in the settings: shows how many articles were starred before KumoStash was set up (those are never sent on their own), with **Queue all current favourites** and **Leave them**. It goes away after either button.

## 1.0.0 (2026-12-21)

First public release.

- Sends starred articles to Karakeep, Linkwarden, Linkding and a webhook, in any combination.
- Tags (fixed, feed name, category name), excerpt, and category destinations (Karakeep lists, Linkwarden collections).
- Remove the star a chosen number of days after a successful sync, or keep it (0, the default).
- Filters by category and feed.
- Retry queue: up to 5 attempts, only to the services that failed.
- Background mode, and back-fill of existing favourites.
- **Share → KumoStash** button to send any article on demand.
- **Save and test connection** shows the account each service is connected as.
- Requests use the HTTP client of FreshRSS: internal addresses need `internal_host_allowlist`, and the instance proxy settings apply.
