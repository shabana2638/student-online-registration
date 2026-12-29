# Official PHP + Apache image (includes fileinfo, session, mbstring, and getimagesize)
FROM php:8.2-apache

# Enable mod_headers so security headers (e.g., X-Content-Type-Options) are active
RUN a2enmod headers

# Apply custom PHP configuration (upload limits, sessions, error logging, timezone)
COPY docker/php.ini /usr/local/etc/php/conf.d/custom.ini

# Apply Apache configuration (AllowOverride, security rules, block /includes)
COPY docker/apache.conf /etc/apache2/conf-available/portal.conf
RUN a2enconf portal

# Copy startup entrypoint that binds Apache to Render's assigned PORT
COPY docker/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod 755 /usr/local/bin/docker-entrypoint.sh

# Set working directory and copy application files (see .dockerignore)
WORKDIR /var/www/html
COPY . /var/www/html/

# Set safe ownership and permissions:
# - Application source files: readable by Apache, not writable by www-data
# - uploads/ and PHP session dir: writable by www-data
RUN mkdir -p /var/www/html/uploads /var/lib/php/sessions \
    && chown -R root:www-data /var/www/html \
    && find /var/www/html -type d -exec chmod 755 {} \; \
    && find /var/www/html -type f -exec chmod 644 {} \; \
    && chown www-data:www-data /var/www/html/uploads /var/lib/php/sessions \
    && chmod 755 /var/www/html/uploads \
    && chmod 700 /var/lib/php/sessions \
    && chown root:www-data /var/www/html/uploads/.htaccess /var/www/html/uploads/index.html \
    && chmod 644 /var/www/html/uploads/.htaccess /var/www/html/uploads/index.html

# Default port for local Docker runs; Render overrides PORT at runtime
ENV PORT=10000
EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
