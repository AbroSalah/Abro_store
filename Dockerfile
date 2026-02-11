# Use official PHP image with Apache
FROM php:8.2-apache

# Install mysqli and PDO extensions
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Enable Apache mod_rewrite (optional, but common for PHP apps)
RUN a2enmod rewrite

# Copy all app files to the Apache web root
COPY . /var/www/html/

# Set permissions (optional, but recommended for uploads/logs)
RUN chown -R www-data:www-data /var/www/html

# Expose port 80 (default for Apache)
EXPOSE 80

# Start Apache in the foreground
CMD ["apache2-foreground"]
