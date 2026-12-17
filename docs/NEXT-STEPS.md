# Goldmember: what's left (as of 2026-10-16)

The audit and sprints 1–6 are merged into `main`, and the **code is deployed to production** (2026-10-16, about 12:50 Yerevan).
Details of the work and the deploy log are in [`PROGRESS-2026-10-16.md`](PROGRESS-2026-10-16.md).

> **Domain status:** `goldmember.am` is currently **unavailable while DNS picks up the new hosting settings**.
> The server itself (`31.22.4.234`) answers correctly. Until DNS propagates, test with
> `curl -k --resolve goldmember.am:443:31.22.4.234 https://goldmember.am/am`, or add `31.22.4.234 goldmember.am admin.goldmember.am` to `/etc/hosts`.
> When the domain resolves again, re-run the smoke test (item 6).

---

## 1. Production: waiting on the owner

| # | Task | Who | Notes |
|---|---|---|---|
| 1 | **Upload the server-only config changes** | Claude, after an explicit "yes" | Prepared and tested, not uploaded yet (the permission check asked for explicit approval). Diffs below. |
| 2 | **Run the SQL in phpMyAdmin**, in order | Owner | Files are in `database/updates/` (see below). Clear `frontend/runtime/cache/*` and `backend/runtime/cache/*` afterwards. |
| 3 | **Daily cPanel cron**: `php /home/gssamru/goldmember.am/updateExchange.php` (note: the existing cron runs `php yii metal-price/fetch <METAL> USD`; fixed 2026-12-17, it was failing with "Request Data must be a string") | Owner | Metal prices haven't updated since May: the old script on the server had a `print_r(...); die;` and never saved anything. The fixed script is already deployed. |
| 4 | **Enter current exchange rates** (Admin → Exchange Rates) | Owner | Last updated September 2025. The USD row has buy (390) higher than sell (382.68); the form now rejects that. |
| 5 | **Change the FTP password** | Owner | It was shared in a chat session. |
| 6 | **Smoke test once DNS resolves** | Owner / Claude | https://goldmember.am/am, /en, /am/auction, /sitemap.xml, the profile and change password, and the admin login. Then log into admin.goldmember.am **with a customer account** and confirm it's rejected. |

### 1a. Server config changes (item 1)
The files are gitignored and differ per server. Edited copies were checked with `php -l` and tested in prod mode locally.

| File on the server | Change |
|---|---|
| `frontend/web/index.php`, `backend/web/index.php` | `YII_DEBUG` true → **false**, `YII_ENV` `dev` → **`prod`** (visitors no longer see stack traces) |
| `backend/config/main-local.php` | `if (!YII_ENV_TEST)` → `if (YII_ENV_DEV)`. Debug and Gii `allowedIPs` go from `'*'` to localhost only. |
| `common/config/params.php` | `adminUrl` and `baseUrlHome`: `http://` → **`https://`** (admin images confirmed to load over https) |

Procedure: download a fresh copy, diff it against the backup (see the rule below), apply the edits, `put -O`, then check sizes with `cls -l`.
Edited files, ready to upload: `~/goldmember-prod-config-prepared-2026-10-16/` (see its README.txt).
Originals: `~/goldmember-prod-backup-2026-10-16.tar.gz` (folder `prodcfg/`) on the dev machine.

### 1b. SQL order (item 2)
Every file is idempotent, so running one twice is harmless.
1. `2026-05-24-bidding.sql`: probably already applied in May.
2. `2026-10-16-sprint-2.sql`: `files.title`/`link` columns. **Admin gallery upload fails until this runs.**
3. `2026-10-16-armenian-translations.sql`: 339 Armenian strings. New texts show in English until this runs.
4. `2026-10-16-sprint-5.sql`: the exchange-rate validation message.
5. *(optional)* `2026-10-16-data-cleanup.sql`: removes the junk news categories "adfasdf" and "sdfsdfg" and the "asdfasdf" blog post. The USD rate swap in it is commented out.

---

## 2. Needs an owner decision

| # | Item | What's needed |
|---|---|---|
| 7 | **Cart → checkout → online payment.** Products currently only offer "Call to Order" and "Send Enquiry". | The provider (Idram or ArCa) and a merchant account. |
| 8 | **Real email delivery.** Winner and password-reset emails currently go to `*/runtime/mail/*.eml`. | SMTP host, port, user and password, set as `SMTP_*` in the server `.env`. |
| 9 | **Native-speaker review** of the Armenian translations (Admin → Source Messages). | The owner or a translator. |

## 3. Optional / technical

| # | Item | Notes |
|---|---|---|
| 10 | Migrate Swiftmailer → `yii2-symfonymailer`. | Not urgent: the `common\components\Mailer` wrapper keeps Swiftmailer working on PHP 8.2. Needs Composer (the container has none) and uploading `vendor/` over FTP. |

---

## Rules for future deploys
- **Always diff before uploading.** Download the server copy and compare it with git using
  `diff --strip-trailing-cr -w` (server files have CRLF endings). Port any hand edits made on the server into git, then upload.
  Production is sometimes edited directly over FTP.
- Use `scripts/deploy-ftp.sh <base> [head]` (dry run), then add `--go` with `FTP_PASS` set. Production runs the code from
  commit `514c75e`. Everything after it up to merge `a1da48f` touches only `scripts/` and `docs/`, so `a1da48f` is a safe next `<base>`.
- Never upload `.env`, `common/config/db-local.php`, `.htaccess` or the root `index.php` (the script skips them).
- Back up every file you overwrite before uploading.
- The FTP password is given per session by the owner and is never stored in the repo or in memory.
