# Plandalf for Mautic

Setup guide with screenshots: https://plandalf.com/docs/websites/mautic

Add a Buy button to open a Checkout, an inline Checkout to pay on a landing page or a Deadline timer to show time remaining. Sellers need a Plandalf account. Free for your first $2k in sales.

Download [v1.0.0](https://github.com/plandalf/MauticPlandalfBundle/releases/download/v1.0.0/MauticPlandalfBundle-1.0.0.zip). Extract MauticPlandalfBundle into plugins beside Mautic's other bundles. From the Mautic root run `php bin/console cache:clear`, then `php bin/console mautic:plugins:reload`. Administrators can save shop settings in Configuration under Plandalf.

In the landing page builder, type `{plandalf` in a text block and pick a token, or type one in full. Give it a paragraph of its own. Use a complete HTML page with a body. Replace course and spring. Keep each token on one line without formatting inside it. Email send and display events remove these tokens from the subject, HTML and plain text. No Checkout scripts run in email. Load on every page applies only to landing pages.

    {plandalf:buy|link=course|label=Buy now|frame=modal|size=standard|align=left|css=plandalf-button|timer=spring}
    {plandalf:checkout|link=course}
    {plandalf:timer|timer=spring|frame=inline}

## Options

Use a Checkout link (the final path segment) or slug in `link`. Enter a Timer slug in `timer` for a Deadline timer or to apply a timer to a Buy button. Deadline timers need your shop's own host. Set Plandalf host to admin.plandalf.dev (default) or your shop hostname ending in .plandalf.dev. Default mode is Live. Load on every page starts off.

- Button text uses `label` (Buy now). CSS class uses `css` (plandalf-button).
- Opens as uses `frame`. Choose Centred box (modal), Panel from the side (slideout), Sheet from the bottom (bottom) or Full screen (fullscreen).
- Checkout size uses `size`. Choose standard, compact, wide or fullscreen.
- Alignment uses `align`. Choose left, center or right.
- Shows as uses `frame` for timers. Choose In the page (inline), Floating bar (bar) or Strip at the top of the page (banner).
- Mode uses `mode`. Leave it out for the site default or use live or test. For Test, add your site's address in Plandalf under Settings > Advanced > Test domains and connect a Stripe test account; without both the checkout is live even when you choose Test.

Visitors load Plandalf's script at `https://<host>/js/plandalf-sdk.js` asynchronously once on pages with an element or optionally on every page. The script can fetch Checkout and timer data. No API keys or server calls to Plandalf. Remove duplicate SDK tags. For restrictive policies see https://plandalf.com/docs/help/troubleshooting#csp.

## Checks and removal

Tested 23 December 2026 with Mautic 7.3.0, PHP 8.4.19 and MariaDB 11.4 in Chrome: settings, a refused host, tokens picked and typed in the landing page builder, pages in code mode, a bad link, removal and restore, and the pages at 1280 and 390 wide with all three elements. `Tests/run.php` passes on PHP 8.2, 8.3 and 8.4 with `MAUTIC_ROOT=/path/to/mautic php Tests/run.php`. Emails were tested through Mautic's own event class, with no email sent. No test payment.

To remove, delete the tokens, move the bundle outside plugins, clear Mautic's production cache (remove the generated var/cache/prod directory if the console cannot boot), run `php bin/console cache:clear` and `php bin/console mautic:plugins:reload`, and purge cached landing pages.

GPL-3.0-or-later. See LICENSE.
