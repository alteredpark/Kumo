# Changelog

## 2.0.0 (2026-12-30)

- **Finds icons**: the feed's own image, YouTube channel pictures, the website's icons and manifest, page images, then `/favicon.ico` (from the Broad Site Icon Fetcher extension), when a feed is added and from the settings page.
- Found icons are looked for again after a set number of days (30 by default); the old icon stays if the website does not answer.
- A settings page, for administrators, and a button in each feed's icon dialog.
- Icons found by Broad Site Icon Fetcher are taken over as they are, so that extension can be removed.


## 1.0.0 (2026-12-21)

First public release: refreshes feed icons from 12 days old after scheduled feed refreshes.
