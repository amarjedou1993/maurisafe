# Make the site fast on your Windows computer (XAMPP)

Out of the box, XAMPP's PHP runs with **OPcache off**. Then every page re-reads all of Laravel's files from disk, which makes each click 2 to 3 times slower than it needs to be. The live server on LWS has OPcache on, so this only affects your own computer. It takes 3 minutes to fix, once.

## 1. Open php.ini

1. Open the **XAMPP Control Panel**.
2. On the **Apache** row, click **Config**, then **PHP (php.ini)**. The file opens in Notepad. (It is `C:\xampp\php\php.ini`. You can also open it in VS Code.)

## 2. Turn OPcache on

Press **Ctrl F** in Notepad and search for each line below. Make each one look exactly like this, with **no `;` at the start** (a `;` means "switched off"):

```ini
zend_extension=opcache
opcache.enable=1
opcache.enable_cli=1
opcache.memory_consumption=256
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=0
```

- `zend_extension=opcache` is near the other `extension=` lines. If it is not in the file at all, add it on a new line just above the line `[opcache]`.
- The `opcache.` lines are under the `[opcache]` heading. If one is missing, add it under that heading.
- `opcache.enable_cli=1` matters because `php artisan serve` runs PHP from the command line. Without it, OPcache stays off there even when the rest is on.
- `validate_timestamps=1` and `revalidate_freq=0` keep your code edits showing up straight away, with no restart.

Save the file.

## 3. Restart

- If you use `php artisan serve`: stop it in the VS Code terminal (**Ctrl C**) and run `php artisan serve` again.
- If you use XAMPP's Apache: click **Stop** then **Start** on the Apache row.

## 4. Check it worked

In the VS Code terminal, inside the project folder:

```bash
php -r "echo (function_exists('opcache_get_status') && opcache_get_status(false)) ? 'OPcache is ON' : 'OPcache is OFF';"
```

It should print `OPcache is ON`. If it prints OFF, check the lines above again (a leftover `;` is the usual cause), and that you edited `C:\xampp\php\php.ini` (run `php --ini` to see which file PHP reads).

## Optional: serve the site with XAMPP's Apache instead of `php artisan serve`

`php artisan serve` answers one request at a time. When the pointer rests on a link, the site fetches that page early; with `artisan serve` a click that comes right after has to wait in line. Apache answers several at once, so it feels quicker still. On Windows, `artisan serve` cannot be made to answer more than one at a time.

1. Open `C:\xampp\apache\conf\extra\httpd-vhosts.conf` and add at the end (change the path to where the project is):

   ```apache
   <VirtualHost *:8080>
       DocumentRoot "C:/Users/You/Projects/maurisafe/public"
       <Directory "C:/Users/You/Projects/maurisafe/public">
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

2. Open `C:\xampp\apache\conf\httpd.conf`, find `Listen 80` and add a line `Listen 8080` under it.
3. In the project's `.env`, set `APP_URL=http://localhost:8080`.
4. Restart Apache in the XAMPP Control Panel and open http://localhost:8080.
