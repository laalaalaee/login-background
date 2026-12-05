# Changelog

## 1.0.1 (2026-12-05)

- Settings are saved with Laravel's file helper instead of a direct PHP file call, as required by the plugin review on pelican.dev. Nothing changes for users: your image and settings stay where they are.

## 1.0.0 (2026-12-05)

First release.

- Upload a login background from Admin → Plugins → Settings
- Images are shrunk in the browser before upload, so it works with 1 MB server upload limits
- Saved as Full HD WebP, phone photos are turned upright
- Darken slider and optional glass card, light and dark theme
- "Powered by Pelican" footer stays readable on the image
