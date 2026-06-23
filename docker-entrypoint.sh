#!/bin/sh
set -e

# Start php-fpm as daemon
php-fpm --daemonize

# Start Apache in foreground
exec httpd -D FOREGROUND
