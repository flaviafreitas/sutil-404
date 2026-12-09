# Sutil 404

Give visitors a way back when they open a missing page. Sutil 404 lets you write your own message, show a button to the home page, and style the screen from WordPress. The requested URL stays in the address bar and the response remains HTTP 404.

![The Sutil 404 editor showing the Terracotta preset](docs/screenshots/settings.png)

## Set up your 404

**Requirements** · WordPress 6.7+ and PHP 7.4+

1. Download the plugin ZIP from [Releases](https://github.com/flaviafreitas/sutil-404/releases), or use **Code → Download ZIP** for the repository version.
2. In WordPress, open **Plugins → Add New Plugin → Upload Plugin**, upload the ZIP, and activate **Sutil 404**.
3. Open **Settings → Sutil 404** and edit the page using the three tabs.

| In the editor | You can |
| --- | --- |
| **Layout** | Start with Morning Mist, Forest Night, Terracotta, or Warm Paper. Choose a centered, split, or minimal layout and an optional looping animation for the 404 number. |
| **Content** | Write the heading and message, add a footer note, or customize the button that leads home. |
| **Appearance** | Add a logo, choose colors and opacity, or use a gradient or a background photo. |

Switch between desktop and mobile in the preview, save, and visit any missing URL on your site. The number stays still for visitors who prefer reduced motion.

See the public page in [Terracotta](docs/screenshots/layout-split.png), [Forest Night](docs/screenshots/layout-dark.png), or [Warm Paper](docs/screenshots/layout-minimal.png).

## Manage the page

- Clear **Use the custom 404 page** and save to switch back to your theme's 404 template.
- Use **Settings tools** to restore defaults or move your settings to another site with a JSON file. Choose images again from the destination site's Media Library.
- Deleting Sutil 404 through WordPress removes its saved settings.

## Working on the plugin

Use the WordPress filters `sutil_404_defaults` for default values, `sutil_404_options` for the settings used on the public page, and `sutil_404_css_vars` for the renderer's CSS variables.

See [Contributing](CONTRIBUTING.md) for tests and Sass compilation, [Changelog](CHANGELOG.md) for version history, and [Security](SECURITY.md) for private reporting.

The live settings preview was inspired by [Sutil Login](https://github.com/HeyRenan/sutil-login). Sutil 404 is licensed under the [GPL v2 or later](LICENSE).

### Theme integration

The public 404 page inherits the site's body and heading font families. A logo is shown only when one is selected in the plugin settings; removing it also clears the preview.

For block themes, the plugin renders the `header` and `footer` template parts when they exist. Without those parts, the page still loads WordPress styles, fonts, scripts and hooks, with no theme-compat header or footer. Classic themes retain their layout when both `header.php` and `footer.php` exist; otherwise the plugin uses its own document shell.
