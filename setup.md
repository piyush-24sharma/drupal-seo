# Drupal 11 - Bulk Import Tool

## Overview

This project is a Drupal 11 custom module used to import:

* URL Redirects
* Node hreflang updates

The project uses:

* Drupal 11
* PHP 8.3
* MariaDB 11
* Podman Compose
* Composer
* Drush 13

---

# Prerequisites

Ensure the following software is installed:

* Podman
* Podman Compose
* Composer
* Git

Verify installation:

```bash
podman --version
podman compose version
composer --version
git --version
```

---

# Project Structure

```
drupal11-import-tool/

├── compose.yml
├── php/
│   └── Dockerfile
├── composer.json
├── composer.lock
├── vendor/
├── web/
├── database/
└── README.md
```

---

# Initial Setup

Navigate to the project directory.

```bash
cd /var/www/html/drupal11-import-tool
```

---

## Build Containers

```bash
podman compose up -d --build
```

Verify containers:

```bash
podman ps
```

Expected containers:

* drupal11_php
* drupal11_db

---

## Enter PHP Container

```bash
podman exec -it drupal11_php bash
```

---

## Install Composer Dependencies

Inside the container:

```bash
composer install
```

---

## Install Additional Packages

```bash
composer require drush/drush
composer require phpoffice/phpspreadsheet
composer require drupal/redirect
composer require drupal/token
composer require drupal/pathauto
```

---

# Install Drupal

Inside the PHP container:

```bash
vendor/bin/drush site:install \
--db-url=mysql://drupal:drupal123@db/drupal11 \
--account-name=admin \
--account-pass=admin \
-y
```

---

# Enable Required Modules

```bash
vendor/bin/drush en redirect token pathauto -y
```

---

# Enable Custom Module

After development:

```bash
vendor/bin/drush en bulk_import_tools -y
```

---

# Clear Cache

```bash
vendor/bin/drush cr
```

---

# Login

URL:

```
http://localhost:8080
```

Credentials:

```
Username: admin
Password: admin
```

---

# Updating Dependencies

```bash
composer install
composer update
```

---

# Container Commands

Start:

```bash
podman compose up -d
```

Stop:

```bash
podman compose down
```

Restart:

```bash
podman compose restart
```

Rebuild:

```bash
podman compose up -d --build
```

View logs:

```bash
podman compose logs -f
```

---

# Drush Commands

Clear cache:

```bash
vendor/bin/drush cr
```

List modules:

```bash
vendor/bin/drush pml
```

Check status:

```bash
vendor/bin/drush status
```

Database updates:

```bash
vendor/bin/drush updb -y
```

Import configuration:

```bash
vendor/bin/drush cim -y
```

Export configuration:

```bash
vendor/bin/drush cex -y
```

---

# Development Workflow

1. Pull the latest project changes.
2. Run `composer install`.
3. Start the Podman containers.
4. Make code changes.
5. Clear Drupal cache after changes.
6. Commit only project source files.
7. Do not commit vendor changes unless intentionally updating dependencies.

---

# Troubleshooting

## Rebuild Containers

```bash
podman compose down
podman compose up -d --build
```

---

## Reinstall Composer Dependencies

```bash
rm -rf vendor
composer install
```

---

## Clear Drupal Cache

```bash
vendor/bin/drush cr
```

---

## Check Container Logs

```bash
podman compose logs -f
```

---

# Notes

* PHP version: 8.3
* Drupal version: 11.x
* Database: MariaDB 11
* Document Root: `web/`
* Custom modules: `web/modules/custom`
* Contributed modules: `web/modules/contrib`

---

# Maintainers

Project Team
