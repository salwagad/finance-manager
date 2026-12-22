FROM php:8.3-apache

# Extensions nécessaires : PostgreSQL (pdo_pgsql) et mbstring
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libonig-dev \
    && docker-php-ext-install pdo_pgsql mbstring \
    && rm -rf /var/lib/apt/lists/*

# Éviter l'avertissement ServerName
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Document root = racine du projet (index.php, pages/, api/, assets/...)
COPY . /var/www/html/
# Le service Python n'est pas servi par Apache (il a son propre service Render)
RUN rm -rf /var/www/html/ai-service

EXPOSE 80
# Adapte le port d'écoute d'Apache au port fourni par Render ($PORT)
CMD ["sh", "-c", "sed -i \"s/^Listen 80$/Listen ${PORT:-80}/\" /etc/apache2/ports.conf && sed -i \"s/:80>/:${PORT:-80}>/\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
