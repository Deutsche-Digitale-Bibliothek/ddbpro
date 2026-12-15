# DDBpro

Portal für Datenpartner der Deutschen Digitalen Bibliothek auf Basis von
Drupal 11. Das Container-Image enthält PHP 8.5, nginx und Supercronic;
MySQL/MariaDB und optional Redis werden extern bereitgestellt.

## Voraussetzungen

- Docker mit BuildKit
- Für die lokale Entwicklung werden PHP 8.5, Composer 2, MySQL/MariaDB,
  Node.js 26 LTS und Yarn 4 über Corepack benötigt.

## Konfiguration

```shell
cp .env.example .env
```

[`.env.example`](.env.example) enthält alle unterstützten Variablen und
containergeeignete Beispielwerte. `CHANGE_ME` und `example.org` sind vor der
Verwendung zu ersetzen. Secrets gehören in OpenShift Secrets und nicht in
versionierte Dateien.

| Bereich | Variablen |
| --- | --- |
| Datenbank | `MYSQL_DATABASE`, `MYSQL_HOSTNAME`, `MYSQL_PORT`, `MYSQL_USER`, `MYSQL_PASSWORD` |
| Drupal | `HASH_SALT`, `TRUSTED_HOST_PATTERNS`, `FILE_PUBLIC_PATH`, `FILE_PRIVATE_PATH`, `TMP` |
| Redis | `USE_REDIS`, `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD` |
| SMTP | `SMTP_ENABLED`, `SMTP_HOST`, `SMTP_PORT`, `SMTP_PROTOCOL`, `SMTP_USERNAME`, `SMTP_PASSWORD`, `SMTP_FROM` |
| Startaufgaben | `UPDATEDB_ON_STARTUP`, `CONFIG_IMPORT_ON_STARTUP`, `CACHEREBUILD_ON_STARTUP` |
| HTTP Basic Auth | `HTPASSWD_USER`, `HTPASSWD_PWD`, `HTPASSWD_GREETING` |

`localhost` bezeichnet im Container den Container selbst. Externe Datenbank-,
Redis- und SMTP-Hosts müssen über das Container-/OpenShift-Netzwerk erreichbar
sein.

Redis wird mit `USE_REDIS=yes`, SMTP mit `SMTP_ENABLED=yes` aktiviert. Für SMTP
ist `SMTP_HOST` erforderlich; `SMTP_PROTOCOL` akzeptiert `standard`, `tls` oder
`ssl`. Passwörter werden zur Laufzeit aus ENV gelesen und bleiben aus dem
Drupal-Config-Export ausgeschlossen.

Die Beispielpfade `/var/www/html/private` und `/tmp` gelten für den Container
und müssen lokal angepasst werden. Nach Änderungen an Redis- oder SMTP-Werten
den Pod neu starten und `php vendor/bin/dr cache:rebuild --no-interaction`
ausführen.

## Container

```shell
docker build -t ddbpro .

docker run --rm \
  --env-file .env \
  --publish 8080:8080 \
  --publish 4430:4430 \
  ddbpro
```

Die Anwendung ist unter `http://localhost:8080` beziehungsweise mit
selbstsigniertem Zertifikat unter `https://localhost:4430` erreichbar.

## Lokale Entwicklung

`package.json` definiert die Build-Befehle, die benötigten Pakete und die
Yarn-Version. `yarn.lock` hält die aufgelösten Versionen einschließlich der
indirekten Abhängigkeiten fest. Beide Dateien gehören ins Repository.
Lokal und im Docker-Build installiert Yarn die Projektpakete. Dafür ist
keine `package-lock.json` von npm erforderlich.

Falls Corepack noch fehlt, einmalig für die verwendete Node-Version einrichten.

```shell
npm install --global corepack@0.37.0
corepack enable
```

Anschließend im Projektverzeichnis ausführen.

```shell
composer install
yarn install --immutable
yarn build-dev
```

Für Änderungen an den Build-Abhängigkeiten `yarn add --dev <paket>` oder
`yarn remove <paket>` verwenden und `package.json` und `yarn.lock` gemeinsam
einchecken. `yarn install --immutable` prüft, dass die Installation ohne
Änderungen an `yarn.lock` möglich ist.

Der Webserver benötigt `web/` als Document Root. Nach Code- oder
Konfigurationsänderungen im Projektverzeichnis ausführen

```shell
php vendor/bin/dr updatedb --no-interaction
php vendor/bin/dr config:import --no-interaction
php vendor/bin/dr cache:rebuild --no-interaction
```

## Theme-Assets

Webpack baut die Dateien aus `web/themes/custom/ddbp/src/` und ersetzt dabei
den Inhalt von `web/themes/custom/ddbp/assets/`. Nur die Quellen bearbeiten.
Falls noch ein globales Yarn 1 im Suchpfad steht, die Befehle mit
`corepack yarn` aufrufen. Ohne globale Corepack-Installation funktioniert
auch der Aufruf über `npx`.

```shell
npx corepack@0.37.0 yarn install --immutable
npx corepack@0.37.0 yarn build
```

| Befehl | Ergebnis |
| --- | --- |
| `yarn build-dev` | Lesbare CSS- und JavaScript-Dateien mit Source Maps |
| `yarn build-watch` | Entwicklungsbuild bei jeder Änderung an SCSS oder JavaScript |
| `yarn build` | Minifizierte Produktionsdateien ohne Source Maps und zusätzliche gzip-Dateien für größere Textdateien |

Vor dem Commit der Theme-Änderungen `yarn build` ausführen und die erzeugten
Produktionsdateien mit aufnehmen. Der Container baut die Assets unabhängig
davon aus den Quellen. Nur die fertigen Assets gelangen aus der Node-Stufe
ins PHP-Image.

Die globalen Dateien kommen aus `src/main.js` und `src/scss/app.scss`.
Die separaten Einstiegspunkte `ajax`, `progress` und `webform` stehen in
[`webpack.config.js`](webpack.config.js). Drupal lädt sie über
[`ddbp.libraries.yml`](web/themes/custom/ddbp/ddbp.libraries.yml) zusammen
mit der jeweiligen Bibliothek. Webpack löst die Bild- und Schriftpfade in
den Stylesheets auf.

Die Sass-Bausteine für das Raster, die Typografie und die responsiven
Abstände liegen im [Theme](web/themes/custom/ddbp/src/scss/mixins/_index.scss).
Für den Build genügt die öffentliche npm-Registry. Die fünf Breakpoints und
ihre Größen stehen in [`_variables.scss`](web/themes/custom/ddbp/src/scss/setup/_variables.scss).
Die Listen für Abstände, Schriftgrößen und Spalten folgen der Reihenfolge
`xs`, `s`, `m`, `l`, `xl`. Das Mixin `rsa()` verwendet den Wert `scale` des
jeweiligen Breakpoints, um zwischen Mindest- und Höchstgröße zu interpolieren.

Für neue Font-Awesome-Symbole den offiziellen Icon-Namen aus Version 6
in [`src/icons.json`](web/themes/custom/ddbp/src/icons.json) ergänzen und
den Build neu starten. Die Liste enthält auch Pseudoelemente und Symbole
aus redaktionellen Inhalten, etwa die Creative-Commons-Lizenzen. Aus der
Liste entstehen sowohl die CSS-Klassen als auch die verkleinerten WOFF2-Schriften.

## Umstellung auf das eigenständige DDBP-Theme

1. Im ersten Deployment bleiben die Dateien von Classy und Stable verfügbar.
   Der reguläre Konfigurationsimport deinstalliert beide Themes über
   `config/sync/core.extension.yml`. Im Container setzt das
   `CONFIG_IMPORT_ON_STARTUP=yes` oder einen manuellen Import voraus.
2. Sobald beide Themes auf allen Zielsystemen aus der aktiven Konfiguration
   verschwunden sind, kann `composer remove drupal/classy` im nächsten
   Release auch die Dateien entfernen. Composer entfernt Stable dabei mit.
