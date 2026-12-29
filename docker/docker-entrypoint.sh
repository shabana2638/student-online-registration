#!/bin/sh
set -eu

# Render assigns the listening port via the PORT environment variable (default 10000)
PORT="${PORT:-10000}"

# Ensure PORT is strictly numeric
case "$PORT" in
    ''|*[!0-9]*)
        echo "Invalid PORT value '${PORT}', falling back to 10000" >&2
        PORT=10000
        ;;
esac

# Reconfigure Apache to listen on Render's assigned PORT
sed -i "s/^Listen [0-9][0-9]*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9][0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure runtime directories exist and remain writable by www-data
# (Important if a Render Persistent Disk is mounted at /var/www/html/uploads)
mkdir -p /var/www/html/uploads /var/lib/php/sessions
chown www-data:www-data /var/www/html/uploads /var/lib/php/sessions
chmod 755 /var/www/html/uploads
chmod 700 /var/lib/php/sessions

# Keep .htaccess and index.html protected inside uploads/ if present
if [ -f /var/www/html/uploads/.htaccess ]; then
    chown root:www-data /var/www/html/uploads/.htaccess
    chmod 644 /var/www/html/uploads/.htaccess
fi
if [ -f /var/www/html/uploads/index.html ]; then
    chown root:www-data /var/www/html/uploads/index.html
    chmod 644 /var/www/html/uploads/index.html
fi

echo "Starting Apache on port ${PORT}..."
exec apache2-foreground
