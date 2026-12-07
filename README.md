# Sutil 404

[![CI](https://github.com/flaviafreitas/sutil-404/actions/workflows/ci.yml/badge.svg)](https://github.com/flaviafreitas/sutil-404/actions/workflows/ci.yml)
&nbsp;[![License: GPL v2+](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE)
&nbsp;[![WordPress 6.7+](https://img.shields.io/badge/WordPress-6.7%2B-21759b.svg)](https://wordpress.org/)
&nbsp;[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/)

Build a 404 page that feels at home on your WordPress site. Sutil 404 pairs a live preview with responsive layouts, branding controls, and automatic text contrast. It keeps the requested URL and sends an HTTP 404 response.

![Sutil 404 settings and split layout preview](docs/screenshots/settings.png)

## Layouts

| Split | Centered with Midnight | Minimal |
| :---: | :---: | :---: |
| ![Split 404 page](docs/screenshots/layout-split.png) | ![Centered 404 page using the Midnight preset](docs/screenshots/layout-dark.png) | ![Minimal 404 page](docs/screenshots/layout-minimal.png) |

## Features

- **Three responsive layouts.** Choose Centered, Split, or Minimal. Try the Daylight, Midnight, Split, and Minimal presets to set the layout, palette, and corner radius together.
- **Live preview.** Review changes in **Settings → Sutil 404** and switch between desktop and mobile before saving.
- **404 animations.** Give the number a continuous glow, float, pulse, or bounce. Visitors who prefer reduced motion see a static number.
- **Copy and branding.** Edit the heading, message, home button label, and footer note. Use a dedicated logo or inherit the theme's custom logo.
- **Backgrounds and automatic contrast.** Choose a solid color, gradient, or background image with an adjustable overlay. Color pickers include opacity controls. Text contrast uses the configured background as the reference for translucent panels and buttons.
- **Portable JSON.** Export settings and load them into another site's preview. Pick images from the destination site's Media Library.
- **Theme fallback and clean uninstall.** Turn off the custom 404 page to use the theme's template again. WordPress removes the per-site settings when you delete the plugin.

## Installation

### Install a ZIP

1. Download **sutil-404.zip** from [GitHub Releases](https://github.com/flaviafreitas/sutil-404/releases). To try the repository version, choose **Code → Download ZIP**.
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**, upload the ZIP, and activate **Sutil 404**.

### Install with Git

    cd wp-content/plugins
    git clone https://github.com/flaviafreitas/sutil-404.git

Activate **Sutil 404** in the WordPress Plugins screen.

## Configuration

The Minimal layout is active on a fresh installation. Open **Settings → Sutil 404** and use the **Layout**, **Content**, and **Appearance** tabs to make your changes. Check the live preview, save, and visit a missing URL on your site. Import, export, and reset are available under **Settings tools**.

Clear **Use the custom 404 page** and save to return to your theme's 404 template. Click **Restore defaults** to reset the plugin's settings.

## Developer hooks

Use `sutil_404_defaults` to set initial values and `sutil_404_options` to adjust the resolved options on the public 404 page. `sutil_404_css_vars` accepts overrides for the plugin's CSS custom properties.

    add_filter('sutil_404_defaults', function (array $defaults): array {
        $defaults['accent'] = '#1d4ed8';
        return $defaults;
    });

    add_filter('sutil_404_css_vars', function (array $vars): array {
        $vars['--s404-radius'] = '12px';
        return $vars;
    });

## Development and tests

    find . -name '*.php' -print0 | xargs -0 -n1 php -l
    node --check assets/admin.js
    php tests/run.php

PHP 7.4+ and WordPress 6.7+ are supported. The plugin's settings screen uses the native WordPress Media Library and the live preview runs in plain JavaScript.

## Related projects

Sutil 404 takes its settings and preview workflow from Sutil Login.

| Plugin | Purpose |
| --- | --- |
| [Sutil Login](https://github.com/HeyRenan/sutil-login) | Customize the WordPress login screen. |
| [Sutil Chat](https://github.com/HeyRenan/sutil-chat) | Add a floating WhatsApp button. |
| [Sutil Consent](https://github.com/HeyRenan/sutil-consent) | Manage a cookie consent banner. |

[Contributing](CONTRIBUTING.md) · [Security](SECURITY.md) · [Changelog](CHANGELOG.md)
