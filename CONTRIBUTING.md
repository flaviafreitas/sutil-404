# Contributing to Sutil 404

Open an issue to discuss larger changes to the 404 page or settings workflow. For a pull request, explain the behavior you're changing and include screenshots when the layout changes.

## Local checks

    find . -name '*.php' -print0 | xargs -0 -n1 php -l
    node --check assets/admin.js
    php tests/run.php

After changing the public page styles, use Dart Sass to rebuild the CSS loaded by WordPress.

    sass --no-source-map assets/scss/page.scss assets/page.css

Keep compatibility with PHP 7.4 and use the WordPress APIs for storing settings, escaping output, and selecting media. Check the preview and the public page with all three layouts, including a narrow viewport. Confirm that a missing URL returns HTTP 404 and the home button points to the site's home URL.
