# orbita — a LinkStack theme

A dark glass card floating over an animated, interactive constellation.
Nodes drift across the screen, the mesh rotates slowly, stars twinkle, and a
temporary shockwave displaces the mesh when the visitor clicks or taps.

- Theme Name: orbita
- Theme Version: 1.0
- Theme Date: 2026-08-28
- Theme Author: salomaoparkour
- Theme Author URI: https://github.com/salomaoparkour
- Theme License: MIT
- Source code: https://github.com/salomaoparkour/linkstack-orbita-theme
- Color mode: dark
- Requires JavaScript: yes

## Features

- Responsive glass card for mobile and desktop screens
- Animated canvas constellation with drifting nodes and twinkling stars
- Click and touch shockwave interaction that starts on contact without blocking scrolling
- Reduced-motion support
- Quick settings through CSS custom properties
- No motion-sensor access or permission prompts

## Installation

1. Download the latest release archive.
2. In LinkStack, open **Admin Panel → Themes**.
3. Upload the theme archive and select **orbita** for your profile.

The LinkStack instance must allow custom code in themes because the animated
background is implemented in `extra/custom-body-end.blade.php`.

## Quick settings

Edit this file inside the installed theme:

```text
themes/<theme-folder>/extra/custom-assets/orbita-settings.css
```

Save the file and reload the profile page. Card appearance settings update as
soon as the browser recalculates the CSS. The five shockwave settings are read
whenever a new wave starts, so browser-inspector changes apply on the next tap
without a reload. Background density, background motion, and sheen settings
are still read when the page starts and require a reload.

The complete set of settings and their default values is:

```css
:root {
  /* Glass card */
  --orbita-card-background-opacity: 0.075 !important;
  --orbita-card-blur: 1px !important;
  --orbita-card-saturation: 150% !important;
  --orbita-card-border-opacity: 0.11 !important;
  --orbita-card-corner-radius: 30px !important;
  --orbita-card-top-offset: 18px !important;
  --orbita-card-sheen-travel: 34 !important;
  --orbita-card-sheen-speed: 1 !important;

  /* Animated background */
  --orbita-background-star-count: 420 !important;
  --orbita-background-node-count: 105 !important;
  --orbita-background-link-distance: 124 !important;
  --orbita-background-speed: 0.5 !important;
  --orbita-background-drift-speed: 1 !important;
  --orbita-background-rotation-speed: 1 !important;
  --orbita-background-twinkle-speed: 1 !important;

  /* Touch interaction */
  --orbita-tap-wave-speed: 0.5 !important;
  --orbita-tap-wave-glow: 0.10 !important;
  --orbita-tap-wave-push: 30 !important;
  --orbita-tap-wave-width: 50 !important;
  --orbita-tap-wave-duration: 2600 !important;
}
```

The shockwave controls work together:

| Setting | Meaning | Suggested range |
|---|---|---|
| `--orbita-tap-wave-speed` | Travel speed in pixels per millisecond | `0.1`–`1.5` |
| `--orbita-tap-wave-glow` | Visual intensity of the ring, stars, nodes, and links; `0` keeps only the displacement | `0`–`0.3` |
| `--orbita-tap-wave-push` | Maximum node displacement in pixels | `0`–`45` |
| `--orbita-tap-wave-width` | Width of the wave crest in pixels | `20`–`100` |
| `--orbita-tap-wave-duration` | Maximum wave lifetime in milliseconds | `500`–`5000` |

Speed and duration determine the approximate reach. With the defaults, the
wave travels about `0.5 × 2600 = 1300` pixels. It fades and disappears when
its duration ends, even when it has not reached every screen edge.

The suggested ranges above keep the effect subtle. The script also applies
technical safety limits: speed `0.01`–`3`, glow `0`–`1`, push `0`–`60`, width
`1`–`200`, and duration `100`–`10000`.

`--orbita-card-sheen-travel`, the count settings, link distance, animation
speeds, and all five shockwave settings are unitless numbers. Do not add `%`,
`px`, or `ms` to their values. Only use units where the example already shows
one, such as `--orbita-card-blur: 1px`.

## LinkStack Advanced Config

You can also override selected settings through **Admin Panel → Config →
Advanced Config**. Add a `<style>` element inside the existing multiline
`$analytics` value:

```php
$analytics = <<<EOD
<style>
html:root {
  --orbita-card-background-opacity: 0.1 !important;
  --orbita-card-blur: 8px !important;
}
</style>
EOD;
```

Keep any existing content in `$analytics`. The HTML may use multiple lines,
but the closing `EOD;` must remain on its own line. Use `html:root` and
`!important` so these values take priority over the quick-settings file.

## Theme structure

| File | Purpose |
|---|---|
| `skeleton-auto.css` | Base styles, variable defaults, glass card, and typography |
| `animations.css` | Entrance, hover, and reduced-motion styles |
| `brands.css` | Avatar, button, brand-icon, and social-icon styles |
| `share.button.css` | Share button and toast styles |
| `config.php` | LinkStack theme feature settings |
| `extra/custom-head.blade.php` | Webfont and quick-settings loading |
| `extra/custom-assets/orbita-settings.css` | User-editable theme settings |
| `extra/custom-body-end.blade.php` | Constellation canvas and interaction script |

## Used assets and acknowledgements

- [LinkStack default theme](https://github.com/LinkStackOrg/linkstack-default-theme),
  based on [Skeleton](https://github.com/dhg/Skeleton) — MIT License
- [Space Grotesk](https://github.com/floriankarsten/space-grotesk) — SIL Open
  Font License 1.1
- [IBM Plex](https://github.com/IBM/plex) — SIL Open Font License 1.1

The fonts are loaded from Google Fonts and are not bundled with the theme.

## License

orbita is released under the MIT License. See `LICENSE`.
