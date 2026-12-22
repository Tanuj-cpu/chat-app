# Apache and Firebase release checks

## Apache 2.4

Use a dedicated HTTPS virtual host with a working PHP handler. Adapt these paths inside that virtual host. Enable mod_rewrite and mod_dir. Keep the parent directory inaccessible.

```apache
DocumentRoot "/srv/chat/public"
DirectoryIndex index.php
<Directory "/srv/chat">
    AllowOverride None
    Require all denied
</Directory>
<Directory "/srv/chat/public">
    Options FollowSymLinks
    AllowOverride FileInfo Options=Indexes,MultiViews
    Require all granted
</Directory>
```

The project root contains private files. Its existing rewrite rules skip real files and directories. Never point the site at that root. If the host fixes DocumentRoot at an empty directory such as /var/www/site, retain both Directory blocks above, omit DocumentRoot and add the following in the virtual host with mod_alias enabled.

```apache
<Directory "/var/www/site">
    AllowOverride None
    Require all denied
</Directory>
Alias "/" "/srv/chat/public/"
```

If the provider offers no virtual host access, keep the whole application outside the web tree and ask the provider to map the web directory to public/ only. Do not upload the project into public_html. Verify PHP handling and any Reverb WebSocket proxy on the actual host.

- Run `apachectl -t` and `apachectl -M` before reloading. Exercise actual HTTP requests because syntax checks alone skip per-directory files.
- Set APP_ENV=production, APP_DEBUG=false and APP_URL to the HTTPS origin. Supply production secrets privately. Allow PHP to write storage and bootstrap/cache. Restrict the service account to the deployment owner and PHP runtime. Never put it in public or Vite environment variables.
- Build with the correct Reverb settings using `npm run build`. Deploy public/build and the hidden public/.htaccess. Exclude public/hot, private symlinks, backups and development files. The rules reserve /storage, including public/storage. Review separately before enabling public uploads.
- Check / and /login for 200, /login/ for 301, the built JS and CSS and /firebase-messaging-sw.js for 200 with correct MIME types. Check /chat/users with Accept application/json for 401 as guest and 200 after login. POST routes use the web session and CSRF protection. Missing CSRF can produce 419 before authentication.
- Require 403 or 404 and no sensitive content for /.env, /.git/config, /composer.json, /vendor/autoload.php, /storage/logs/laravel.log, /storage/app/firebase/firebase_credentials.json, /config/app.php and /hot. Check every hostname and direct origin. Check directory listings are off.

## Live browser verification still required

Use an approved disposable Firebase project, HTTPS staging origin, isolated database and two authorized test accounts. Confirm the web config in resources/js/firebase.js and public/firebase-messaging-sw.js, public VAPID key and server account all belong to that project. Rebuild after changes. Never copy keys, raw tokens or captured request bodies into reports.

1. Start a fresh Chrome profile with system notifications enabled. Open DevTools Network with Preserve log. Sign in as A, stay on /dashboard and allow notifications. If prompts are suppressed, grant permission in site settings and reload. Check Application → Service Workers for the active messaging worker. Verify getToken resolves with a nonempty value using a breakpoint before the registration fetch. Check POST /firebase/token returns 200 and success true.
2. In the isolated database run `SELECT id, user_id, last_used_at FROM user_fcm_tokens ORDER BY id;`. Verify one new row for A and no unexpected recipients. Reload and verify the same device does not create a duplicate.
3. Set a breakpoint inside onMessage in the source or prettified app bundle. Keep A's dashboard focused. From a separate authorized session B send one unique chat message only to A, with A outside that conversation. Confirm one callback, one visible OS alert and the expected chat badge. Check the message body and monitor for duplicates. With separate authorization repeat with A backgrounded and check one notification and click navigation.
4. Log A out. Confirm POST /logout redirects to /, /chat/users returns 401 with JSON Accept, and the device row disappears while other devices remain. Cleanup now happens on the server during logout. Sign in as B in the same profile and verify only B owns the new registration. Log out again.
5. Block notifications in site settings. Reload and log in again. Verify no registration POST, usable chat, and normal logout. Restore permission. Use DevTools request blocking for */firebase/token and reload. Verify a failure without a success log, working logout, then unblock and reload to retry.
6. In the disposable build only, substitute an invalid VAPID key and repeat login and logout. Separately test a missing service account on the isolated server. Chat and authentication should remain available. Restore configuration before delivery tests.
7. To check stale-token handling, invalidate a disposable test registration using the Firebase SDK deleteToken in a test harness while retaining its staging database row. With authorization, attempt one delivery to that test device only. Verify an explicit UNREGISTERED response removes the row. Generic project or payload errors should leave it intact. Restore the staging setup and remove test data.

For local PHPUnit runs enable pdo_sqlite. The suite uses in-memory SQLite, null broadcasting and fake Firebase requests. It cannot verify actual push delivery or Reverb connectivity.
