<?php

return [
	'kumofavicons' => [
		'intro' => 'Finds a good icon for each feed and keeps every feed icon fresh in the background, after the scheduled feed refreshes. Icons you upload yourself are never replaced.',
		'finding' => 'Finding icons',
		'find_new' => 'Find an icon when a feed is added',
		'sources' => 'Looks, in this order, at the feed\'s own image (RSS, Atom, JSON Feed), the channel picture for YouTube feeds, the website\'s icons, its Web App Manifest, Open Graph, Twitter Card and JSON-LD images, then /favicon.ico.',
		'found_days' => 'Look again after (days)',
		'found_days_help' => 'Found icons are looked for again after this many days (7 to 365), so a new logo or channel picture shows up. If the website does not answer, the old icon stays.',
		'your_feeds' => 'Your feeds',
		'count' => '%d feeds use an icon found by KumoFavicons.',
		'broad_count' => '%d feeds use an icon found by Broad Site Icon Fetcher. KumoFavicons takes them over at the next scheduled refresh, or now with the button: the icons stay as they are.',
		'take_over' => 'Take them over now',
		'taken_over' => '%d icons taken over.',
		'fetch_missing' => 'Find icons for feeds without one',
		'refresh_all' => 'Find all icons again',
		'reset' => 'Forget found icons',
		'confirm_reset' => 'Go back to FreshRSS\'s own icons for every feed whose icon KumoFavicons found?',
		'reset_done' => 'Found icons forgotten.',
		'done' => '%1$d of %2$d feeds have an icon from KumoFavicons.',
		'missed' => 'None found for:',
		'saved' => 'Settings saved.',
	],
];
