{{--

|--------------------------------------------------------------------------
| Custom head — orbita
|--------------------------------------------------------------------------

Loads the two webfonts used by the theme.

If your instance must run without third-party requests, drop the matching
.woff2 files into 'extra/custom-assets/' and swap the <link> below for
@font-face rules using themeAsset('your-font.woff2').

--}}

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&family=IBM+Plex+Mono:wght@400;500&display=swap">

{{-- Quick-settings file: the one place to calibrate the theme without
     reinstalling it. Its !important declarations override the defaults
     from the main theme stylesheet. --}}
<link rel="stylesheet" href="{{ themeAsset('orbita-settings.css') }}">

<meta name="theme-color" content="#08080c">
