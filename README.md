# Warface userbars

PHP + Imagick generator for Warface profile bars and rank cards.

## Requirements

- PHP 8.1+
- Imagick extension

## Run

```powershell
php index.php
```

The script will ask for:

- nickname
- clan tag
- rank number
- badge, mark, and stripe image URLs
- total hours
- PvP matches
- PvE matches
- K/D
- favorite PvP and PvE classes

Generated images are saved to `output/`.

## Project structure

- `index.php` - generator script
- `assets/fonts` - bundled fonts
- `assets/images` - background, rank sprite, and logo
- `output` - generated PNG files
