# Put Maurisafe online on LWS (private preview first)

This guide puts the new site at **https://demo.maurisafe.com** as a **private preview** for the client:

- the current maurisafe.com is **not touched**;
- visitors type a **preview password** once before they see anything;
- search engines are told to stay out (noindex + robots.txt);
- staff sign-in codes and invitations are sent by **real email** from `noreply@maurisafe.com`;
- the site is filled with **demo content** (courses, dates, trainees, results, reviews).

The same steps, with two lines changed in `.env`, are used later for the real launch on maurisafe.com (see the end).

Time: about 45 minutes the first time. You never need to paste a password into a chat: every password is typed straight into the LWS panel or the server.

> Menu names below are the ones LWS uses today (Dec 2026). If a button has a slightly different name on your screen, look for the closest one.

---

## What you need

- Your LWS customer area login (https://panel.lws.fr or https://www.lws.fr > *Customer area*).
- The ready-made package **`maurisafe-demo.zip`** (from the project Library). It already contains the `vendor/` folder, so you do not need Composer.
- Your own email address, and the email addresses of the client and of the client's reviewer (you type them into the site yourself at step 9).

---

## Step 1. Create the sending mailbox `noreply@maurisafe.com`

1. Customer area > **Manage** next to *maurisafe.com* > **Email addresses** (or *Email administration*).
2. **Create an email address**: name `noreply`, choose a strong password, save. Keep the password in your password manager. You will type it once on the server in step 6.
3. Open that mailbox's **Configuration** (or *Settings for email software*). Write down the **outgoing (SMTP) server** name, something like `mail61.lwspanel.com`. LWS uses **port 465** with **SSL**.

## Step 2. Help emails avoid the spam folder (DKIM and SPF)

1. Customer area > **Manage** next to *maurisafe.com* > in the *Email addresses* section, **Email administration**.
2. In **DKIM Activation**, click **Modify**, choose **Activate**, click **Validate**.
3. SPF: LWS adds it for its own mail servers by default. Leave it as it is. If the domain's DNS is managed somewhere else (for example Cloudflare), ask me and I will give you the exact records.

DNS changes can take up to a few hours. You can carry on meanwhile.

## Step 3. Create the database

1. Customer area > **Manage** on the hosting plan > **MySQL & PhpMyAdmin** (or *Databases*).
2. **Create a database**. Write down the 4 things it shows: **server** (host), **database name**, **user name**, and the **password** you chose (password manager, not chat).

## Step 4. Create the sub-domain `demo.maurisafe.com`

1. Customer area > **Manage** next to *maurisafe.com* > **Sub-domains** (in the *Domain* or *Advanced* section).
2. Create `demo`. LWS makes a folder for it, usually named `demo` in your web space. Note that folder's name.
   - If the panel lets you choose the folder, choose a new, empty folder such as `demo`. **Never** the main site's folder (`htdocs` / `www`).
3. Turn on HTTPS for it: on the domain's page, **SSL certificates** (or *Let's Encrypt*) > activate the free certificate for **demo.maurisafe.com**. It can take up to an hour to become active.

## Step 5. Upload the site

1. Hosting **Manage** > **File Manager**. Open the `demo` folder from step 4. It should be empty (delete a default `index.html` if there is one).
2. **Upload** `maurisafe-demo.zip` into that folder. When it has arrived, right-click it > **Extract** (Décompresser). You should now see `app`, `artisan`, `public`, `vendor`, `deploy`… directly inside `demo` (not inside a second folder). Delete the zip afterwards.

## Step 6. Run the installer (first time)

1. Hosting **Manage** > *Software* section > **SSH Terminal**. A black window opens.
2. Type (use your folder name if it is not `demo`) and press Enter after each line:

   ```
   cd demo
   bash deploy/lws/setup.sh
   ```

   - If it says **PHP is too old**, type instead:
     `PHP=/opt/php8.3/bin/php bash deploy/lws/setup.sh`
     and from then on type `/opt/php8.3/bin/php` wherever this guide says `php`.
3. The first run creates the settings file `.env` and stops. Go back to the **File Manager**, open `demo/.env` (turn on *show hidden files* if you do not see it) and fill in every value under a `# FILL IN` line:

   | Line | What to put |
   | --- | --- |
   | `APP_URL` | `https://demo.maurisafe.com` |
   | `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | the 4 things from step 3 |
   | `MAIL_HOST` | the SMTP server from step 1, e.g. `mail61.lwspanel.com` |
   | `MAIL_PASSWORD` | the `noreply` mailbox password |
   | `MAURISAFE_DEMO_PASSWORD` | the preview password you will give the client, e.g. `sand-dune-tea` |

   Passwords go **between the double quotes** already there, like `DB_PASSWORD="Xy7…"`. (If a password contains a `"` character, change it in the LWS panel to one without.) Save the file.
4. Back in the terminal, run the installer again:

   ```
   bash deploy/lws/setup.sh
   ```

   It checks PHP, creates the tables, loads the courses and the demo data, and finishes with **Done.**

## Step 7. Check that email really arrives

In the terminal (put your own address):

```
php artisan maurisafe:mail-test you@gmail.com
```

- **Sent** + the email is in your inbox: perfect.
- In **spam**: wait a few hours for DKIM (step 2), then try again. For a score and advice, send the test to the address shown on https://www.mail-tester.com.
- **Sending failed**: the message says why. Usually a typo in `MAIL_HOST` or `MAIL_PASSWORD`. Fix `.env`, run `php artisan config:cache`, try again.

## Step 8. Create your own account

```
php artisan maurisafe:create-staff
```

Answer the questions: your full name, your real email, role **super_admin**, then a password (12+ characters, upper and lower case, a number). The password is typed in the terminal and is not shown.

## Step 9. Open the preview and invite the client

1. Open **https://demo.maurisafe.com**. Type the preview password. You see the site with demo courses and dates.
2. Go to **https://demo.maurisafe.com/login**, sign in. A 6-digit code arrives by email: type it. Tick *Remember this device* if you like.
3. **Settings > Staff accounts > Add a person** for each real person, with their **real email**:
   - the client (e.g. role **Super admin**, or **Admin** if they should not manage staff),
   - the client's reviewer (role **Reviewer**, then give them courses or sessions to review).

   Each person gets an email with a private link (valid 7 days) to choose their own password. Later sign-ins ask for an emailed code.
4. Send the client, by your usual channel: the link **https://demo.maurisafe.com** and the **preview password**, and tell them to look for the invitation email (and the spam folder).

The sample staff names you see in lists (Yahya, Lalla, Hamza…, with `@maurisafe.test` addresses) are demo data only. The installer gave them random passwords, so nobody can sign in with them.

---

## Updating the preview later

1. Upload the new `maurisafe-demo.zip` into the same folder and **Extract**, choosing **overwrite**. Your `.env`, uploaded photos and exam papers are kept.
2. In the SSH Terminal: `cd demo` then `bash deploy/lws/setup.sh`.

## If something goes wrong

| You see | Do this |
| --- | --- |
| "500 Server Error" | Look at the newest file in `demo/storage/logs/`. Send me the last lines (they never contain passwords). |
| The site shows a folder list or "Index of" | The sub-domain points to the wrong folder: it must be the folder that holds `artisan` (or its `public` folder). |
| "Not secure" warning | The SSL certificate of step 4 is not active yet. Wait, or activate it again. |
| Changed `.env` but nothing changed | Run `php artisan config:cache`. |
| Sign-in code never arrives | Run the mail test of step 7. Check the spam folder. |

## Later: the real launch on maurisafe.com

Same steps in the main site's folder (after a backup of the current site), with in `.env`:

```
APP_URL=https://maurisafe.com
MAURISAFE_DEMO=false
MAURISAFE_DEMO_PASSWORD=
```

No demo data is loaded then, search engines are welcome, and the old addresses (`/basic-first-aid`, `/inscription`…) keep working through redirects.
