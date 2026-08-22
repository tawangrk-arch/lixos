# LixOS Dockerfile
FROM php:8.2-apache

# Install required PHP extensions
RUN docker-php-ext-install curl session

# Enable Apache mod_rewrite
RUN a2enmod rewrite

# Set working directory
WORKDIR /var/www/html

# Copy application files
COPY . /var/www/html/

# Set permissions
RUN chmod 755 /var/www/html && \
    chmod 600 /var/www/html/config/config.php && \
    chmod 644 /var/www/html/api/index.php && \
    chmod 644 /var/www/html/index.php && \
    chown -R www-data:www-data /var/www/html

# Expose port
EXPOSE 80

CMD ["apache2-foreground"]
