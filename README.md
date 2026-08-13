# 🌸 Pink Blog
### *A lightweight, cute, and SEO-friendly blog system by AmirReza83*

![PHP](https://img.shields.io/badge/PHP-7.4+-777BB4?style=flat&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-4479A1?style=flat&logo=mysql&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-pink?style=flat)

---

## ✨ Features

- 📝 **WYSIWYG Editor** – Like WordPress, but cuter!
- 🔍 **Built-in SEO** – Auto-generated titles, descriptions, keywords, Open Graph, Twitter Cards & Schema.org
- 🖼️ **Image upload** – with security checks & auto-thumbnail
- 🔐 **Secure login** – CSRF, session timeout, login attempt limiter
- 📱 **Fully responsive** – works on mobile, tablet & desktop
- ⚡ **Lightweight** – no frameworks, just pure PHP + MySQL
- 🧁 **Cute design** – pink & soft aesthetic with smooth animations

---

## 🛠️ Tech Stack

- PHP 7.4+
- MySQL 5.7+
- PDO
- HTML5 + CSS3 (no external libs)
- Vanilla JS (WYSIWYG editor)

---

## 📦 Complete Installation Guide

### 🧭 Before you start

This guide works for:
- ✅ **Localhost** (XAMPP / WAMP / MAMP)
- ✅ **Linux hosting** (cPanel, DirectAdmin, VPS)
- ✅ **Windows / macOS / Linux**

You only need:
- A web server (Apache / Nginx)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- A browser (Chrome / Firefox / Edge)

---

### 📥 Step 1 – Download the project

#### Option A – via Git (recommended)
```bash
git clone https://github.com/amirreza-83/pink-blog.git
```

#### Option B – manual ZIP
1. Go to https://github.com/amirreza-83/pink-blog
2. Click the green **"Code"** button → **"Download ZIP"**
3. Extract the ZIP file on your computer

---

### 🖥️ Step 2 – Move files to your server

#### 🔹 For XAMPP (Windows / macOS / Linux)
- Copy the **entire folder** (e.g. `pink-blog`) into:
  - `C:\xampp\htdocs\` (Windows)
  - `/Applications/XAMPP/htdocs/` (macOS)
  - `/opt/lampp/htdocs/` (Linux)

#### 🔹 For WAMP
- Copy into `C:\wamp64\www\`

#### 🔹 For MAMP
- Copy into `C:\MAMP\htdocs\` (Windows) or `/Applications/MAMP/htdocs/` (macOS)

#### 🔹 For Linux hosting (cPanel / DirectAdmin)
- Upload **all files** to your `public_html` folder using:
  - File Manager (in cPanel)
  - FTP (FileZilla, WinSCP, etc.)

> 💡 **Important:** The main file is named `php.txt`.  
> You can **rename it to `index.php`** so it loads automatically when someone visits your site.

---

### 🗄️ Step 3 – Create a MySQL database

#### 🔹 In XAMPP / WAMP / MAMP
1. Open your browser and go to:  
   `http://localhost/phpmyadmin`
2. Click on **"New"** in the left sidebar.
3. Choose a name like `blog83` – **use only letters, numbers, and underscores**.
4. Set **Charset** to: `utf8mb4_general_ci` (supports emojis 😊)
5. Click **"Create"**.

#### 🔹 In cPanel / hosting
1. Log in to your hosting control panel.
2. Find **"MySQL Databases"**.
3. Create a new database (e.g. `youruser_blog83`).
4. Create a **database user** and **password**.
5. **Add the user to the database** with **ALL PRIVILEGES**.

> 📝 Write down your:
> - Database name
> - Username
> - Password
> - Host (usually `localhost`)

---

### ⚙️ Step 4 – Configure the blog

Open the main file (`php.txt` or `index.php`) in any text editor (Notepad++, VS Code, Sublime, etc.).

Find this section (around line 10–15):

```php
// ========== Database setting ==========
define('DB_HOST', 'localhost');
define('DB_NAME', 'blog83');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');
```

Change it according to your setup:

| Setting | Localhost (XAMPP) | Live hosting |
|---------|-------------------|---------------|
| `DB_HOST` | `localhost` | `localhost` (or the host given by your provider) |
| `DB_NAME` | `blog83` | `youruser_blog83` |
| `DB_USER` | `root` | `youruser_blog83` |
| `DB_PASS` | `''` (empty) | `your_strong_password` |

---

### 🔐 Change admin credentials (important!)

Find this section (around line 18–19):

```php
// ========== admin account ==========
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', '123456');
```

**Change both** to something only you know:

```php
define('ADMIN_USERNAME', 'your_username');
define('ADMIN_PASSWORD', 'your_strong_password');
```

> ⚠️ **Don't use `admin` / `123456` on a live server – it's not secure!**

---

### 🖼️ Customize site info (optional)

You can also change these:

```php
define('SITE_NAME', 'AmirReza83');          // your blog name
define('SITE_DESCRIPTION', '...');          // meta description
define('SITE_KEYWORDS', '...');             // SEO keywords
define('SITE_AUTHOR', 'AmirReza83');        // your name
```

---

### 🚀 Step 5 – Run the blog for the first time

#### 🔹 Localhost
Open your browser and go to:
```
http://localhost/pink-blog/
```
or if you renamed the file to `index.php`:
```
http://localhost/pink-blog/index.php
```

✅ The blog will **automatically create** the database tables when you first load it.  
You don't need to run any SQL manually.

#### 🔹 Live hosting
Just visit your domain:
```
https://yourdomain.com/
```

If you see a **white page** or **error**, check:
- File permissions (folders should be `755`, files `644`)
- That the database credentials are correct
- That PHP version is 7.4+

---

### 🔑 Step 6 – Log in to the admin panel

1. Go to:
   ```
   http://localhost/pink-blog/?admin=1
   ```
   or for live:
   ```
   https://yourdomain.com/?admin=1
   ```

2. Enter the **admin username** and **password** you set in Step 4.

3. You're in! 🎉

From the admin panel you can:
- ➕ Add new posts with the WYSIWYG editor
- 🗑️ Delete posts
- 🖼️ Upload images
- 🔄 Reset demo posts
- 👀 See all your posts with pagination

---

### 🧪 Step 7 – Test everything

- ✅ Create a test post with an image
- ✅ View it on the front page
- ✅ Check that the SEO meta tags appear in the `<head>`
- ✅ Try logging out and back in
- ✅ Try uploading a JPG / PNG / GIF / WebP

---

### 🛠️ Common issues & fixes

| Problem | Solution |
|---------|----------|
| **"Database connection error"** | Check DB name, user, password – they must match exactly |
| **White screen after login** | Rename `php.txt` to `index.php` or check PHP errors in logs |
| **Image upload fails** | Make sure `uploads/` folder exists and is writable (CHMOD 755) |
| **"Too many login attempts"** | Wait 15 minutes or clear the `login_attempts` table in phpMyAdmin |
| **Editor not showing** | Enable JavaScript in your browser |
| **404 error** | Make sure you're in the correct folder (e.g. `htdocs/pink-blog/`) |

---

### 🧼 Step 8 – Clean up (optional but recommended)

- Delete the `php.txt` file if you renamed it to `index.php`
- Make sure `uploads/` contains an `.htaccess` file (it's auto-created)
- Change the default `baner.png` to your own logo

---

## 🎨 Customization tips

| What you want to change | Where to look |
|-------------------------|---------------|
| **Colors** | Inside `<style>` – search for `#b3416b` (pink) and `#d87a9a` (light pink) |
| **Font** | Change `font-family` in the `*` or `body` CSS rule |
| **Logo / banner** | Replace `uploads/baner.png` (recommended size: 1100×200) |
| **Footer text** | At the very bottom of the HTML – search for `footer-hidden-login` |
| **Posts per page** | Change `$perPage = 10;` (front) and `$adminPerPage = 20;` (admin) |
| **Default editor content** | Inside the `<div id="editor">` tag |

---

## 📂 Folder permissions (Linux / hosting)

Run these commands via SSH or set via cPanel File Manager:

```bash
chmod 755 uploads/
chmod 644 uploads/.htaccess
chmod 644 uploads/index.html
chmod 644 index.php   # or your main file
```

---

## 🔐 Security Features

- ✅ CSRF protection on all forms
- ✅ Session regeneration after login
- ✅ Login attempt throttling (5 attempts / 15 min)
- ✅ XSS filtering (`sanitizeInput`)
- ✅ SQL injection prevention (PDO prepared statements)
- ✅ Upload folder protected via `.htaccess`
- ✅ Disabled right-click & dev tools (basic level)

---

## 📂 Folder Structure

```
pink-blog/
├── index.php          # main file (you can rename php.txt to index.php)
├── uploads/           # uploaded images + baner.png + .htaccess
└── README.md          # you're here 💖
```

---

## 🧁 Screenshots

> *The design is pink, soft, and gives a cozy vibe – perfect for personal blogs, tech diaries, or anime-loving devs.*

---

## 🤝 Contributing

Pull requests are welcome!  
If you find a bug or have an idea, feel free to open an issue or fork the repo.

---

## 📄 License

MIT © [AmirReza83](https://github.com/amirreza-83)

---

## 🌸 Support

If you like this project, give it a ⭐ on GitHub and share it with your friends!

---

**Made with 💖 and lots of ☕ by AmirReza83**
