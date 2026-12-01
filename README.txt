=========================================================
BOLIGERIA BLOG | KING FRESH MUSIC - FULL STACK PACKAGE
=========================================================

FILES INCLUDED IN THIS ZIP:
1. index.html   -> Your complete website frontend (design, player, tabs, admin dashboard)
2. api.php      -> The PHP server backend that saves songs, news, artists, and uploaded files permanently
3. data/db.json -> Your permanent JSON database storing all songs, news articles, and artists
4. uploads/     -> Folder where uploaded MP3s, cover arts, and news photos are saved permanently
5. .htaccess    -> Configures your server to allow large MP3 file uploads (up to 64MB)

HOW TO DEPLOY & MAKE IT LIVE FOREVER:
1. Upload ALL files and folders from this ZIP into your hosting root folder (usually `public_html` or `htdocs` on cPanel, InfinityFree, FreeHostia, Hostinger, Namecheap, etc.).
2. Keep your existing local assets (`logo.png`, `kingfresh.png`, `back.jpg`, `b.jpg`, `gbwoy.jpg`, and your existing `.mp3` files) in the same root folder so your initial songs and images load properly.
3. Make sure the `data/` and `uploads/` folders have write permissions (CHMOD 755 or 775 - most hosts set this automatically).
4. Open your website URL in any browser!

ADMIN ACCESS:
- Click "Admin Access" at the top right of your website.
- Default Admin Password: kingfresh2026
  (You can change `$ADMIN_PASSCODE = "kingfresh2026";` inside `api.php` anytime).
- Inside the Admin Control Center, you can:
  * Upload new Songs (MP3 + Cover Image) permanently to your server
  * Post new News Articles (with Image) permanently to your server
  * Add new Artist Profiles permanently to your server
  * Delete any Song, News Post, or Artist Profile permanently!
