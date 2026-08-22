# LixOS - Proxmox Manager

Aplikasi manajemen Proxmox berbasis web dengan akses penuh untuk mengelola node, VM, Container, Storage, User, Backup, dan Pool.

## Fitur

- **Dashboard** - Overview ringkasan seluruh infrastruktur
- **Node Management** - Monitor dan kelola node Proxmox
- **VM Management** - CRUD VM (Buat, Hapus, Start, Stop, Detail)
- **Container (LXC)** - CRUD Container Proxmox
- **Storage Management** - Tambah dan monitor storage
- **User Management** - Kelola pengguna Proxmox
- **Backup Management** - Backup dan restore VM/CT
- **Pool Management** - Kelola pool sumber daya
- **Task Monitoring** - Monitor task dan job Proxmox

## Prasyarat

- Web server dengan PHP 7.4+ (Apache/Nginx)
- PHP extensions: curl, json, session
- Akses ke Proxmox VE API (versi 6.0+ atau 7.0+ atau 8.0+)
- Akun Proxmox dengan hak akses admin

## Deploy

Pilih salah satu cara deploy di bawah ini sesuai environment Anda.

### Opsi 1: Apache (Production)

Cocok untuk production server dengan domain/subdomain.

```bash
# Clone atau salin project ke web root
sudo cp -r /media/tw/Download/placeai/lixos /var/www/html/lixos

# Set permission
sudo chown -R www-data:www-data /var/www/html/lixos
sudo chmod -R 755 /var/www/html/lixos
sudo chmod 600 /var/www/html/lixos/config/config.php

# Enable mod_rewrite
sudo a2enmod rewrite

# Buat virtual host (opsional, untuk domain)
sudo tee /etc/apache2/sites-available/lixos.conf <<EOF
<VirtualHost *:80>
    ServerName lixos.domainanda.com
    DocumentRoot /var/www/html/lixos
    <Directory /var/www/html/lixos>
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog \${APACHE_LOG_DIR}/lixos_error.log
    CustomLog \${APACHE_LOG_DIR}/lixos_access.log combined
</VirtualHost>
EOF

sudo a2ensite lixos.conf
sudo systemctl restart apache2
```

Akses:
- Dengan domain: `http://lixos.domainanda.com`
- Dengan IP: `http://server-ip/lixos/`

### Opsi 2: PHP Built-in Server (Development/Testing)

Cocok untuk testing cepat tanpa install web server.

```bash
cd /media/tw/Download/placeai/lixos
php -S localhost:9090
```

Akses: `http://localhost:9090`

Untuk akses dari jaringan lain:
```bash
php -S 0.0.0.0:9090
```
Akses: `http://server-ip:9090`

### Opsi 3: Docker (Isolated/Containerized)

Cocok untuk deployment terisolasi dengan Docker.

```bash
cd /media/tw/Download/placeai/lixos

# Pilih container port yang kamu inginkan, misal 9090
# Edit docker-compose.yml jika perlu ganti port:
# ports:
#   - "9090:80"

docker-compose up -d
```

Akses: `http://localhost:9090`

Untuk menghentikan:
```bash
docker-compose down
```

### Opsi 4: Nginx + PHP-FPM (Production Alternative)

Cocok untuk production dengan Nginx.

```bash
# Install PHP-FPM dan Nginx
sudo apt install nginx php-fpm php-curl php-json php-session

# Copy project
sudo cp -r /media/tw/Download/placeai/lixos /var/www/lixos
sudo chown -R www-data:www-data /var/www/lixos
sudo chmod 600 /var/www/lixos/config/config.php

# Buat Nginx config
sudo tee /etc/nginx/sites-available/lixos <<EOF
server {
    listen 80;
    server_name _;
    root /var/www/lixos;
    index index.php;

    location / {
        try_files \$uri \$uri/ /index.php?\$args;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
    }
}
EOF

sudo ln -s /etc/nginx/sites-available/lixos /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

Akses: `http://server-ip/`

## Konfigurasi

Edit file `config/config.php` sesuai dengan environment Proxmox Anda:

```php
<?php
return [
    'proxmox' => [
        'host' => 'https://192.168.1.100:8006',  // Ganti dengan IP Proxmox Anda
        'username' => 'root@pam',                // Ganti dengan username
        'password' => 'your_password',           // Ganti dengan password
        'realm' => 'pam',
        'verify_ssl' => false,                   // Set true jika menggunakan SSL valid
        'timeout' => 30,
    ],
    // ...
];
```

Kemudian atur permission:

```bash
chmod 600 config/config.php
```

## Akses Aplikasi

Buka browser dan akses sesuai method deploy yang dipilih:

```
http://localhost/lixos/
http://localhost:9090
http://lixos.domainanda.com
http://server-ip/lixos/
```

## Penggunaan

### Login

Gunakan kredensial Proxmox untuk masuk:
- **Username**: `root@pam` (atau user PVE lain)
- **Password**: Password Proxmox Anda
- **Realm**: Pilih `PAM` atau `PVE`
- **API URL**: `https://192.168.1.100:8006` (alamat Proxmox Anda)

### Fitur

1. **Dashboard**: Melihat ringkasan seluruh infrastruktur
2. **Node**: Monitor status, CPU, Memory, Uptime setiap node
3. **VM & Container**: 
   - Buat VM/Container baru
   - Start/Stop/Restart VM/CT
   - Hapus VM/CT
   - Lihat detail konfigurasi
4. **Storage**: Monitor penggunaan storage, tambah storage baru
5. **User**: Kelola pengguna, buat/ubah/hapus user
6. **Backup**: Buat dan kelola backup VM/CT
7. **Pool**: Kelompokkan sumber daya
8. **Task**: Monitor running tasks Proxmox

## Struktur Project

```
lixos/
├── config/
│   └── config.php          # Konfigurasi aplikasi
├── api/
│   └── index.php           # Backend API proxy ke Proxmox
├── assets/
│   ├── css/
│   │   └── style.css       # Styling aplikasi
│   └── js/
│       └── app.js          # Frontend JavaScript
├── views/                  # (Opsional - untuk views tambahan)
├── index.php               # Entry point utama
└── .htaccess               # Konfigurasi Apache
```

## API Endpoints

Backend API menggunakan Proxmox REST API sebagai proxy:

- `POST /api/index.php/login` - Autentikasi
- `POST /api/index.php/logout` - Logout
- `GET /api/index.php/auth` - Cek status autentikasi
- `GET /api/index.php/dashboard` - Data dashboard
- `GET /api/index.php/nodes` - Daftar node
- `GET /api/index.php/nodes/{node}/status` - Detail node
- `GET /api/index.php/nodes/{node}/qemu` - Daftar VM
- `POST /api/index.php/vms/{node}/{vmid}/status` - Control VM (start/stop/reboot)
- `DELETE /api/index.php/vms/{node}/{vmid}` - Hapus VM
- `GET /api/index.php/nodes/{node}/lxc` - Daftar Container
- `POST /api/index.php/containers/{node}/{ctid}/status` - Control CT
- `GET /api/index.php/storage/{node}` - Daftar storage
- `GET /api/index.php/users` - Daftar user
- `GET /api/index.php/backups/{node}` - Daftar backup
- `GET /api/index.php/pools` - Daftar pool
- `GET /api/index.php/tasks/{node}` - Daftar task

## Keamanan

- **Jangan expose ke internet** tanpa protection tambahan (VPN/Reverse Proxy dengan auth)
- Gunakan HTTPS untuk koneksi API Proxmox
- File `config/config.php` berisi kredensial sensitif
- Batasi akses IP jika memungkinkan

## Troubleshooting

### Error "Unauthorized"

Pastikan kredensial di `config/config.php` benar dan user memiliki hak admin.

### Error "Cannot connect"

- Periksa alamat Proxmox di `config/config.php`
- Pastikan firewall mengizinkan koneksi
- Coba set `verify_ssl` ke `false` untuk testing

### CSRF Token Error

Pastikan session PHP berfungsi dengan benar dan cookie tidak diblokir browser.

## Fitur Diagnostik & AI Assistant

Aplikasi dilengkapi dengan pusat diagnostik dan asisten AI untuk membantu maintenance Proxmox:

### Diagnostics
- **Full Diagnostics** - Cek keseluruhan kesehatan infrastruktur (node, storage, VM)
- **Node Check** - Monitor status dan kesehatan node
- **Storage Check** - Deteksi storage yang hampir penuh (>75% warning, >90% critical)
- **VM Check** - Verifikasi status VM dan container

### Maintenance Tools
- **Cleanup Logs** - Hapus log lama untuk membebaskan disk
- **Check Updates** - Cek update Proxmox VE dan template
- **Verify Backups** - Verifikasi integritas backup
- **Cleanup Unused** - Hapus resource yang tidak terpakai

### Auto Documentation
- Generate dokumentasi otomatis dalam format Markdown
- Include daftar node, VM, storage, dan konfigurasi
- Download langsung sebagai file `.md`

### AI Assistant
- Chat interface untuk bantuan konfigurasi
- Tips troubleshooting dan best practices
- Rekomendasi performa dan keamanan

## Kilo Integration

Aplikasi ini didesain untuk dikembangkan dan dimaintain dengan bantuan **Kilo** (AI coding assistant). Kilo dapat membantu:

- **Membuat fitur baru** - Scaffold API endpoint, UI page, dan styling
- **Menambahkan modul** - Tambah management untuk network, firewall, HA, dll
- **Mendiagnosa masalah** - Analisa log, error API, dan konfigurasi
- **Menghapus/memperbaiki bug** - Refactor code, fix security issues
- **Memaintenance aplikasi** - Update dependency, optimize performance
- **Mendokumentasikan** - Generate README, API docs, inline comments

### Contoh penggunaan Kilo untuk maintenance:

```
Kilo, tambahkan fitur monitoring network bandwidth
Kilo, perbaiki error handling di api/index.php
Kilo, buat dokumentasi API endpoints
Kilo, optimize query di diagnostics
Kilo, tambahkan support untuk ZFS storage
```

## License

MIT License - Silakan digunakan dan dimodifikasi sesuai kebutuhan.

## Kontribusi

Pull request sangat diterima untuk improvement fitur dan bug fix.
# lixos
