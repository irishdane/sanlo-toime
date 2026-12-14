# Putting Scholar DTR online (alwaysdata, Free plan)

This guide takes the app from GitHub (`irishdane/sanlo-toime`) to a live site at
`https://YOURNAME.alwaysdata.net`. It takes about 30 minutes the first time.

In the commands below, replace **`ACCOUNT`** with your alwaysdata account name
(the part before `.alwaysdata.net`).

> alwaysdata's menus may be worded slightly differently from what's written here.
> Look for the closest match.

---

## 1. Create the account

1. Go to **alwaysdata.com** and sign up for the **Free** plan (1 GB, free for life, non-profit use).
2. Choose your account name carefully: it becomes your web address, `ACCOUNT.alwaysdata.net`.
3. Log in to the admin panel at **admin.alwaysdata.com**.

## 2. Create the database

1. In the admin panel, open **Databases → MySQL**.
2. Add a database. alwaysdata puts your account name in front, e.g. **`ACCOUNT_scholardtr`**.
3. Open **Databases → MySQL → Users**, add a user and give it access to that database.
   Use a strong password and keep it somewhere safe.
4. Note these four values; they go in `.env` later:
   - Host: **`mysql-ACCOUNT.alwaysdata.net`**
   - Database: `ACCOUNT_scholardtr`
   - User and password from step 3

## 3. Set the PHP version

Laravel 12 needs **PHP 8.2 or newer**.
In the admin panel, find the **PHP version** setting (under *Environment* or in the site settings in step 6)
and choose the newest **8.x** offered.

## 4. Open a terminal on the server (SSH)

1. Open **Remote access → SSH** and turn on password login for your SSH user.
2. Connect from PowerShell on your laptop:

   ```powershell
   ssh ACCOUNT@ssh-ACCOUNT.alwaysdata.net
   ```

   (alwaysdata also has a terminal in the browser: look for **Web SSH** in the admin panel.)

> **No SSH on the Free plan?** Tell Claude. The fallback is to run `composer install --no-dev`
> on your laptop, upload the folder by SFTP, and run the setup commands as a one-time
> scheduled task in the admin panel.

## 5. Install the app on the server

Run these in the SSH terminal, one line at a time:

```bash
cd ~/www
git clone https://github.com/irishdane/sanlo-toime.git scholar_dtr
cd scholar_dtr
php -v                                   # should say 8.2 or higher
composer install --no-dev --optimize-autoloader
cp .env.alwaysdata.example .env
nano .env                                # fill in every CHANGE_ME (see below), Ctrl+O Enter to save, Ctrl+X to exit
php artisan key:generate --force
php artisan migrate --force
php artisan optimize
```

What to put in `.env`:

| Setting | Value |
|---|---|
| `APP_URL` | `https://ACCOUNT.alwaysdata.net` |
| `DB_HOST` | `mysql-ACCOUNT.alwaysdata.net` |
| `DB_DATABASE` | `ACCOUNT_scholardtr` |
| `DB_USERNAME` / `DB_PASSWORD` | the database user from step 2 |

Keep `APP_ENV=production` and `APP_DEBUG=false`. **Do not** run `php artisan db:seed`;
the live site should not have the demo account (the app skips it in production anyway).

## 6. Point the website at the app

1. Open **Web → Sites** and edit the site for `ACCOUNT.alwaysdata.net`.
2. Set:
   - **Type:** PHP
   - **Root directory:** `/www/scholar_dtr/public`   ← must end in **`/public`**
   - **PHP version:** the 8.x from step 3
3. Turn on **force HTTPS** / redirect HTTP to HTTPS if the option is there.
   (The app sends forms over https in production, so the site must use HTTPS.)
4. Save.

## 7. Check that it works

1. Open `https://ACCOUNT.alwaysdata.net`. The sign-in page should appear.
2. Click **Create an account**, register yourself, and set your duty schedule.
3. Add a day and upload a test photo of a DTR.
4. Open `https://ACCOUNT.alwaysdata.net/nothing-here`. You should see a plain
   "Not Found" page, **not** a page full of code (that would mean `APP_DEBUG` is still on).

Then share the link with the San Lorenzo scholars.

---

## Updating the live site later

After you `git push` changes from your laptop, update the server:

```bash
ssh ACCOUNT@ssh-ACCOUNT.alwaysdata.net
cd ~/www/scholar_dtr
bash deploy.sh
```

`deploy.sh` briefly shows a maintenance page, pulls the new code, installs packages,
updates the database, refreshes the caches, and brings the site back.

If `deploy.sh` hangs on this server, use the quick update instead (it does the same,
without the maintenance page or reinstalling packages):

```bash
cd ~/www/scholar_dtr && git pull --ff-only && php artisan migrate --force && php artisan optimize:clear && php artisan optimize && echo updated
```

The last two steps throw away the old caches and build new ones. The cached settings, routes and
pages make every request faster, so keep `php artisan optimize` at the end of every update.

## Sections, Head Librarians and the coordinator

Who sees what:

| Role | Can do |
|---|---|
| **Scholar** | Signs up, picks their **library section**, keeps their own DTR. |
| **Head Librarian** | Confirms scholars who chose their section, then **views** their DTR, calendar and scans. Cannot edit. |
| **Coordinator (OSA)** | Sees every section, creates Head Librarian accounts and chooses their sections. |

Scholars can't make themselves heads, and a head only sees scholars **in their own sections
whom they have confirmed**. If a scholar changes section, the new head confirms them again.

**The coordinator has one fixed email**, saved in `.env` as `COORDINATOR_EMAIL` (not in the
code, because the code is public on GitHub). Nobody can sign up with that email, and it can't be
used for a Head Librarian account.

**First time only: set the email and create the account.** In the SSH terminal:

```bash
cd ~/www/scholar_dtr
sed -i '/^COORDINATOR_EMAIL=/d' .env; read -rp 'Coordinator email: ' E; printf "COORDINATOR_EMAIL=%s\n" "$E" >> .env; unset E
rm -f bootstrap/cache/config.php
php artisan dtr:coordinator
```

It shows the email, then asks for the full name and password (the coordinator, or someone
sitting with them, types it; it stays hidden). Then the coordinator signs in and opens
**Head Librarians** to add each head with a temporary password, given to them in person.
Heads change it in **Profile → Change password**.

**New coordinator later?** Run the same commands with the new email. The new account becomes
the coordinator and the old one loses that role. Forgot the coordinator password? Run
`php artisan dtr:coordinator` again and answer *yes* to setting a new password.

Scholars who signed up before sections existed are asked to choose their section the next
time they open their DTR.

## Turn on the AI reader for handwritten DTRs (free)

Without this, the scan button uses a basic reader that only handles printed text.
With it, photos are read by Google Gemini, which can read handwriting.

1. Go to **https://aistudio.google.com/apikey**, sign in with a Google account, and click
   **Create API key**. Keep the key private: anyone with it can use your free quota.
2. In the SSH terminal, add it to `.env`. The key shows while you type, then the screen clears:

   ```bash
   cd ~/www/scholar_dtr
   sed -i '/^GEMINI_API_KEY=/d' .env; read -rp 'Gemini API key: ' K; printf "GEMINI_API_KEY='%s'\n" "$K" >> .env; unset K; clear
   bash deploy.sh
   ```

3. Check it: open **Add DTR**. The tip under the photo box should say
   *"Handwriting is read automatically"*.

Good to know:
- **Free tier:** Google may use the uploaded photos to improve its products. Tell scholars this,
  or cover names before the photo is taken if that matters to your group.
- Each scholar can do **10 AI reads per day** (`GEMINI_DAILY_LIMIT_PER_USER` in `.env`), which protects the free quota.
- If Google is busy or the free limit is reached, the page says so and falls back to the basic reader.
  Scholars can always type the days.
- If Google retires the model, set `GEMINI_MODEL=` in `.env` to a current free model
  (see aistudio.google.com/docs/models), then run `php artisan optimize`.

## Backups

The Free plan keeps backups for 3 days. Once a month, also download a copy yourself:
**Databases → MySQL → (your database)** has an export option, or run on the server:

```bash
mysqldump -h mysql-ACCOUNT.alwaysdata.net -u DBUSER -p ACCOUNT_scholardtr > ~/backup-$(date +%F).sql
```

## Space (1 GB)

- The app itself is under 100 MB (its packages are about 85 MB even with the developer tools, which the server skips).
- Scanned DTR photos are shrunk in the browser before upload (a 5–15 MB phone photo becomes about 300 KB–1 MB).
- Check usage in the admin panel now and then. Scholars can remove old scans from the Summary page.

## Troubleshooting

| Problem | What to check |
|---|---|
| **500 / "Server Error"** | Read the newest file in `~/www/scholar_dtr/storage/logs/`. Usually a wrong `DB_*` value in `.env`. After editing `.env`, run `php artisan optimize`. |
| **Page shows a folder list or "Forbidden"** | The site's root directory must end in `/public` (step 6). |
| **Forms don't submit / log in loops back** | Open the site with **https://**, and make sure `APP_URL` starts with `https://`. |
| **"Too Many Requests" when many scholars register at once** | The sign-up limit is 5 per minute per device. Wait a minute, or ask Claude to adjust it. |
| **Styles look broken** | The pages load Bootstrap from the internet; check the browser has a connection. |
| **`composer: command not found`** | Use `php ~/composer.phar` after downloading Composer, or ask Claude. |

See also `SECURITY.md` for the full security checklist.
