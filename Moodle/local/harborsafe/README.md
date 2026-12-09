# HarborSafe sessions report for Moodle (`local_harborsafe`)

A small Moodle local plugin that reads saved HarborSafe training runs from the HarborSafe API (`GET /api/sessions`) and shows them as a report inside Moodle: summary figures (recent sessions, completion rate, average score) and a table of runs.

- **Where:** *Site administration → Reports → HarborSafe sessions*
- **Who can see it:** anyone with the `local/harborsafe:viewreport` capability (site managers by default, and site administrators)
- **Moodle versions:** 4.1 to 4.5 (tested on 4.5 with PHP 8.3)

![The HarborSafe sessions report in Moodle 4.5: summary cards and a table of training runs](../../../docs/images/moodle-report.png)

The report lists all runs. It doesn't link runs to Moodle users, because the game doesn't record who played.

## Install

1. Copy this folder to your Moodle's `local/harborsafe` folder.
2. Log in as an administrator and visit *Site administration → Notifications* to install the plugin.
3. Set the API address in *Site administration → Plugins → Local plugins → HarborSafe*:
   - Moodle in Docker, API on the same Mac: `http://host.docker.internal:5080` (the default)
   - Moodle and API on the same machine, without Docker: `http://localhost:5080`
4. Allow Moodle to call the API. By default, Moodle blocks requests to local addresses and to ports other than 80 and 443. In *Site administration → General → Security → HTTP security*:
   - remove the entry that matches the API's address from **cURL blocked hosts list**. For `host.docker.internal` that's `192.168.0.0/16`; for `localhost` it's `localhost` and `127.0.0.0/8`.
   - add the API's port (`5080`) to **cURL allowed ports list**.

   Only loosen these settings on a development site. On a real site, serve the API from a proper hostname on port 443 instead.

If something is wrong, the report page says what: API address not set, request blocked by Moodle's security settings, API unreachable, or unexpected data.

## Files

| File | Purpose |
|---|---|
| `version.php` | plugin version and required Moodle version |
| `settings.php` | API address and number of sessions; adds the report under *Reports* |
| `index.php` | the report page |
| `classes/api_client.php` | calls the API through Moodle's `curl` class, checks the data, works out the summary |
| `classes/api_exception.php` | errors with messages that tell the admin what to do |
| `classes/privacy/provider.php` | privacy declaration: the plugin stores and sends no personal data |
| `db/access.php` | the `local/harborsafe:viewreport` capability |
| `lang/en/local_harborsafe.php` | all text shown on screen |
| `tests/api_client_test.php` | PHPUnit tests for reading the API data and the summary |

## Run the tests

From your Moodle folder, after setting up Moodle's PHPUnit environment (`php admin/tool/phpunit/cli/init.php`):

```bash
vendor/bin/phpunit local/harborsafe/tests/api_client_test.php
```

## Local test Moodle in Docker

This is how I ran Moodle 4.5 on my Mac to test the plugin. The plugin folder is mounted into Moodle, so code changes show up straight away.

```bash
mkdir -p ~/Documents/Unity_Game/moodle-dev/src && cd ~/Documents/Unity_Game/moodle-dev
curl -L -o moodle-4.5.tgz https://download.moodle.org/download.php/direct/stable405/moodle-latest-405.tgz
tar -xzf moodle-4.5.tgz -C src

docker network create harborsafe-moodle
docker run -d --name moodle-db --network harborsafe-moodle -e POSTGRES_USER=moodle \
  -e POSTGRES_PASSWORD=moodle -e POSTGRES_DB=moodle -v harborsafe-moodle-db:/var/lib/postgresql/data postgres:16
docker run -d --name moodle-web --network harborsafe-moodle -p 8080:80 \
  -v "$PWD/src/moodle":/var/www/html \
  -v harborsafe-moodledata:/var/www/moodledata \
  -v <path-to-this-repo>/Moodle/local/harborsafe:/var/www/html/local/harborsafe \
  moodlehq/moodle-php-apache:8.3
docker exec moodle-web chown -R www-data:www-data /var/www/moodledata

docker exec -u www-data moodle-web php /var/www/html/admin/cli/install.php --non-interactive --agree-license \
  --wwwroot=http://localhost:8080 --dataroot=/var/www/moodledata --dbtype=pgsql --dbhost=moodle-db \
  --dbname=moodle --dbuser=moodle --dbpass=moodle --fullname="HarborSafe Moodle (dev)" --shortname=harborsafe \
  --adminuser=admin --adminpass='<choose-a-password>' --adminemail=admin@example.com
```

Then open http://localhost:8080, log in as `admin`, and follow steps 3–4 above.
