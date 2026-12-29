FROM node:22-alpine AS css
WORKDIR /build
COPY package.json ./
RUN npm install --no-audit --no-fund
COPY assets ./assets
COPY public ./public
COPY src ./src
RUN npm run build

FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql && a2enmod headers \
 && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY src /var/www/src
COPY public /var/www/html
COPY --from=css /build/public/assets/app.css /var/www/html/assets/app.css
COPY docker/start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh
CMD ["start.sh"]
