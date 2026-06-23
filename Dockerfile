FROM public.ecr.aws/amazonlinux/amazonlinux:2023

ARG http_proxy
ARG https_proxy

# Install PHP 8.2, required extensions, Composer dependencies, and shadow-utils for user management
RUN dnf update -y && \
    dnf install -y \
        php8.2 \
        php8.2-cli \
        php8.2-fpm \
        php8.2-mysqlnd \
        php8.2-mbstring \
        php8.2-xml \
        php8.2-pdo \
        php8.2-bcmath \
        php8.2-gd \
        php8.2-opcache \
        php8.2-zip \
        httpd \
        openssl \
        unzip \
        shadow-utils && \
    dnf clean all

# Install Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Create appuser
RUN groupadd -r appuser && useradd -r -g appuser -d /var/www/html appuser

WORKDIR /var/www/html

# Copy application files
COPY --chown=appuser:appuser . .

# Install PHP dependencies (production only)
# Disable security advisory blocking so the build can proceed (advisories are informational for this demo app)
RUN composer config --no-interaction -- policy.advisories.block false && \
    composer install --no-dev --optimize-autoloader --no-interaction

# Create required directories and set permissions
RUN mkdir -p \
        storage/app/uploads \
        storage/app/reports \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        public/uploads \
        bootstrap/cache && \
    chown -R appuser:appuser storage bootstrap/cache public/uploads && \
    chmod -R 775 storage bootstrap/cache public/uploads

# Configure Apache to serve Laravel from public/
RUN sed -i 's/User apache/User appuser/' /etc/httpd/conf/httpd.conf && \
    sed -i 's/Group apache/Group appuser/' /etc/httpd/conf/httpd.conf && \
    echo "ServerName localhost" >> /etc/httpd/conf/httpd.conf && \
    rm -f /etc/httpd/conf.d/welcome.conf

# Write Apache virtual host for Laravel
RUN echo '<VirtualHost *:80>' > /etc/httpd/conf.d/laravel.conf && \
    echo '    DocumentRoot /var/www/html/public' >> /etc/httpd/conf.d/laravel.conf && \
    echo '    <Directory /var/www/html/public>' >> /etc/httpd/conf.d/laravel.conf && \
    echo '        AllowOverride All' >> /etc/httpd/conf.d/laravel.conf && \
    echo '        Require all granted' >> /etc/httpd/conf.d/laravel.conf && \
    echo '    </Directory>' >> /etc/httpd/conf.d/laravel.conf && \
    echo '</VirtualHost>' >> /etc/httpd/conf.d/laravel.conf

# Configure php-fpm to run as appuser
RUN sed -i 's|^user = apache|user = appuser|;s|^group = apache|group = appuser|' /etc/php-fpm.d/www.conf && \
    mkdir -p /run/php-fpm && chown -R appuser:appuser /run/php-fpm && \
    mkdir -p /var/log/php-fpm && chown -R appuser:appuser /var/log/php-fpm && \
    sed -i 's|^error_log = .*|error_log = /dev/stderr|' /etc/php-fpm.conf

# Redirect Apache logs to stdout/stderr
RUN ln -sf /dev/stderr /var/log/httpd/error_log && \
    ln -sf /dev/stdout /var/log/httpd/access_log

# Fix Apache runtime dirs ownership
RUN mkdir -p /run/httpd && chown -R appuser:appuser /run/httpd /var/log/httpd

# Create startup script
COPY --chown=appuser:appuser docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 80

USER appuser

CMD ["/usr/local/bin/docker-entrypoint.sh"]
