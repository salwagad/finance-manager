#!/bin/bash
# Adapte le port d'écoute d'Apache au port fourni par Render ($PORT)
set -e
PORT="${PORT:-80}"
sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf
exec apache2-foreground
