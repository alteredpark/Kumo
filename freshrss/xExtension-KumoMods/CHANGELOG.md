# Changelog

## 0.5.0 (2026-12-20)

First public release.

- Sends starred articles to Karakeep, Linkwarden, Linkding and a webhook, in any combination.
- Tags (fixed, feed name, category name), excerpt, and category destinations (Karakeep lists, Linkwarden collections).
- Remove the star a chosen number of days after a successful sync, or keep it (0, the default).
- Filters by category and feed.
- Retry queue: up to 5 attempts, only to the services that failed.
- Background mode, and back-fill of existing favourites.
- **Share → StarStash** button to send any article on demand.
- **Save and test connection** shows the account each service is connected as.
- Requests use the HTTP client of FreshRSS: internal addresses need `internal_host_allowlist`, and the instance proxy settings apply.
