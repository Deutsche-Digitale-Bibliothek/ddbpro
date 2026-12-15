#!/bin/sh
set -eu

UPDATEDB_ON_STARTUP="${UPDATEDB_ON_STARTUP:-no}";
CONFIG_IMPORT_ON_STARTUP="${CONFIG_IMPORT_ON_STARTUP:-no}";
CACHEREBUILD_ON_STARTUP="${CACHEREBUILD_ON_STARTUP:-no}";

if [ "$UPDATEDB_ON_STARTUP" = "yes" ]; then
  echo "Start Drupal Update DB...";
  php /var/www/html/vendor/bin/dr updatedb --no-interaction
fi;

if [ "$CONFIG_IMPORT_ON_STARTUP" = "yes" ]; then
  echo "Start Drupal Config Import...";
  php /var/www/html/vendor/bin/dr config:import --no-interaction
fi;

if [ "$CACHEREBUILD_ON_STARTUP" = "yes" ]; then
  echo "Start Drupal Cache Rebuild...";
  php /var/www/html/vendor/bin/dr cache:rebuild --no-interaction
fi;
