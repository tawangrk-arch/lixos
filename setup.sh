#!/bin/bash
# LixOS Proxmox Manager - Quick Setup Script

echo "========================================"
echo "  LixOS Proxmox Manager Setup"
echo "========================================"
echo ""

# Check PHP
if ! command -v php &> /dev/null; then
    echo "PHP tidak terinstall. Silakan install PHP 7.4+ terlebih dahulu."
    exit 1
fi

PHP_VERSION=$(php -r "echo PHP_VERSION;")
echo "PHP terdeteksi: $PHP_VERSION"

# Check Apache
if ! command -v apache2 &> /dev/null; then
    echo "Apache tidak terinstall. Silakan install Apache terlebih dahulu."
    echo "Atau gunakan Nginx/PHP-FPM sesuai konfigurasi Anda."
    exit 1
fi

# Set permissions
echo ""
echo "Mengatur permission..."
chmod 755 .
chmod -R 755 assets/
chmod 600 config/config.php
chmod 644 api/index.php
chmod 644 index.php

# Detect web root
WEBROOT="/var/www/html/lixos"
read -p "Path web root (default: $WEBROOT): " INPUT_WEBROOT
WEBROOT=${INPUT_WEBROOT:-$WEBROOT}

# Create virtual host if not exists
read -p "Buat Virtual Host Apache? (y/n): " CREATE_VHOST
if [ "$CREATE_VHOST" = "y" ]; then
    VHOST_FILE="/etc/apache2/sites-available/lixos.conf"
    read -p "ServerName (default: lixos.local): " SERVERNAME
    SERVERNAME=${SERVERNAME:-lixos.local}

    cat > $VHOST_FILE << EOF
<VirtualHost *:80>
    ServerName $SERVERNAME
    DocumentRoot $WEBROOT
    <Directory $WEBROOT>
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog \${APACHE_LOG_DIR}/lixos_error.log
    CustomLog \${APACHE_LOG_DIR}/lixos_access.log combined
</VirtualHost>
EOF

    echo "Mengaktifkan mod_rewrite..."
    sudo a2enmod rewrite > /dev/null 2>&1

    echo "Mengaktifkan virtual host..."
    sudo a2ensite lixos.conf > /dev/null 2>&1

    echo "Restart Apache..."
    sudo systemctl restart apache2

    echo ""
    echo "Virtual host dibuat. Tambahkan ke /etc/hosts jika diperlukan:"
    echo "  127.0.0.1 $SERVERNAME"
fi

echo ""
echo "========================================"
echo "  Setup Selesai!"
echo "========================================"
echo ""
echo "Selanjutnya:"
echo "1. Edit config/config.php dengan kredensial Proxmox"
echo "2. Akses aplikasi di browser"
echo "3. Login dengan akun Proxmox Anda"
echo ""
echo "Jika menggunakan virtual host: http://$SERVERNAME"
echo "Jika menggunakan direktori: http://localhost/lixos"
echo ""
