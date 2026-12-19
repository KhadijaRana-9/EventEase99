# EventEase on Vercel (or any Docker host)
# FrankenPHP = PHP 8.4 + Caddy web server in one image.
FROM dunglas/frankenphp:1-php8.4-alpine

# The only extra PHP extension the project needs: MongoDB
RUN install-php-extensions mongodb

# Project files go to /app (the web root)
COPY . /app
COPY Caddyfile /etc/caddy/Caddyfile

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
