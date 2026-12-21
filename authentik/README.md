# Kumo theme for Authentik

A plain, dark sign-in page for [Authentik](https://goauthentik.io): a centred card with a blue frame, and no background image.

![Authentik sign-in page with the Kumo theme](screenshots/sign-in.png)

Tested on Authentik 2026.11.

## What it changes

- Near-black page with a thin blue line along the bottom, and the sign-in card in the true centre
- The background image, the "Powered by authentik" footer and the language selector are hidden
- Field labels are hidden where the field already says the same; screen readers still get them
- If your sign-in step has a "Forgot password?" link, it becomes a **Reset** button beside the main one. The word is English only: change `content: "Reset"` near the end of the file for another language

Your own logo stays: set it in the same brand.

## Install

1. In the Authentik admin interface, open **System → Brands** and edit your brand.
2. Paste the contents of [`kumo.css`](kumo.css) into **Custom CSS** and save.
3. Open the sign-in page in a private window to check it.

To remove it, empty the field. If you ever cannot sign in to do that, the same setting can be changed through Authentik's API or its database.

## Licence

[AGPL-3.0](../LICENSE)
