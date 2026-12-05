# 🖼️ Login Background for Pelican Panel

<p align="center">
  <img src="https://img.shields.io/badge/Pelican_Panel-1.0.0--rc.4-blue?style=for-the-badge&color=6C5CE7" alt="Pelican Panel 1.0.0-rc.4">
  <img src="https://img.shields.io/badge/Core_files-untouched-blue?style=for-the-badge&color=a855f7" alt="Core files untouched">
  <img src="https://img.shields.io/badge/License-MIT-green?style=for-the-badge&color=2ecc71" alt="MIT License">
</p>

<p align="center">
  <img src="https://raw.githubusercontent.com/laalaalaee/login-background/main/screenshot.webp" alt="Pelican login page with a custom background and a glass card" width="100%">
</p>

<p align="center"><b>Your wallpaper on the Pelican login page. Upload, save, done.</b></p>

---

## ✨ Features

- 🖼️ **Your own image**: upload a JPG, PNG or WebP straight from the admin area. No SSH, no file editing.
- 📦 **Works on any server**: the image is shrunk in your browser before it uploads. A 5.8 MB 8K wallpaper is sent as ~280 KB, so even panels with a 1 MB upload limit take it. No nginx or PHP changes.
- ⚡ **Stays fast**: the server saves it as Full HD WebP, around 130 KB, so your login page loads instantly.
- 🌗 **Always readable**: darken the image as much as you like, and put the form on a frosted glass card. Works in light and dark theme.
- 📱 **Phone photos just work**: pictures taken on a phone come out the right way up, and portrait photos stay portrait.
- 🔒 **Admins only**: the settings live in **Admin → Plugins**, next to the plugin.
- 🛡️ **Update proof**: no panel file is changed, so panel updates never wipe your background. The dashboard is not touched at all.
- 🤝 **Keeps the credit**: the "Powered by Pelican" footer stays, and is made readable on top of your image.

---

## 🚀 Installation

**From the Plugin Hub**

1. In your panel, go to **Admin → Plugins → Browse Plugin Hub**.
2. Find **Login Background** and click **Install**.

**From a zip**

1. Download the latest zip from [Releases](https://github.com/laalaalaee/login-background/releases).
2. Go to **Admin → Plugins → Import from File**, pick the zip, then click **Install**.

Then click **Settings** on the plugin, upload your image and hit Save. Open the login page in a private window to see it.

---

## ⚙️ Settings

| Setting | What it does | Default |
|---|---|---|
| **Background image** | The picture behind the login form | none |
| **Darken background** | 0 = untouched, 90 = very dark, so the form stays easy to read | 55 % |
| **Glass card** | See-through, blurred card behind the form | on |
| **Glass blur** | How strong the blur is | 18 px |

Without an image the plugin does nothing, so your login page looks exactly like stock Pelican.

---

## 🛠️ Requirements

- Pelican Panel **1.0.0-rc.4** (tested).
- Any modern browser (that is where the image gets shrunk).
- PHP **GD**, which Pelican already needs, to save it as WebP. Without it the image is kept as uploaded.

---

## ❓ Troubleshooting

<details>
<summary><b>The upload fails</b></summary>

The plugin shrinks images in your browser, so this should not happen. If it does, your server blocks even small uploads: in the panel's nginx config, add `client_max_body_size 100m;` to the `server` block (it is part of Pelican's install guide), then run `nginx -t && systemctl reload nginx`.
</details>

<details>
<summary><b>I don't see my background</b></summary>

Open the login page in a private window. You are signed in, so the normal tab skips the login page, and browsers also cache images.
</details>

<details>
<summary><b>Which pages change?</b></summary>

Every page that uses Pelican's sign-in layout: login, password reset and similar. Nothing else.
</details>

---

## 🗑️ Uninstall

**Admin → Plugins → Uninstall**, and the login page goes back to stock.

Your image and settings are kept in case you reinstall. To remove them too, run this in your panel folder:

```bash
rm -rf storage/app/public/login-background storage/app/login-background.json
```

---

## 📄 License

[MIT](LICENSE) © laalaalaee
