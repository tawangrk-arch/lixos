<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LixOS - Proxmox Manager</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div id="app">
        <div id="login-page" class="page active">
            <div class="login-container">
                <div class="login-header">
                    <i class="fas fa-server"></i>
                    <h1>LixOS</h1>
                    <p>Proxmox Manager</p>
                </div>
                <form id="login-form" class="login-form">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" id="login-username" placeholder="root@pam" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" id="login-password" placeholder="Password" required>
                    </div>
                    <div class="form-group">
                        <label>Realm</label>
                        <select id="login-realm">
                            <option value="pam">PAM</option>
                            <option value="pve">PVE</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Proxmox API URL</label>
                        <input type="text" id="login-api-url" placeholder="https://192.168.1.100:8006" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-sign-in-alt"></i> Masuk
                    </button>
                </form>
                <div id="login-error" class="alert alert-error" style="display:none;"></div>
            </div>
        </div>

        <div id="main-app" class="page">
            <aside id="sidebar">
                <div class="sidebar-header">
                    <i class="fas fa-server"></i>
                    <span>LixOS</span>
                </div>
                <nav class="sidebar-nav">
                    <a href="#" class="nav-item active" data-page="dashboard">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a href="#" class="nav-item" data-page="nodes">
                        <i class="fas fa-network-wired"></i> Node
                    </a>
                    <a href="#" class="nav-item" data-page="vms">
                        <i class="fas fa-desktop"></i> VM & Container
                    </a>
                    <a href="#" class="nav-item" data-page="storage">
                        <i class="fas fa-hdd"></i> Storage
                    </a>
                    <a href="#" class="nav-item" data-page="users">
                        <i class="fas fa-users"></i> Pengguna
                    </a>
                    <a href="#" class="nav-item" data-page="backups">
                        <i class="fas fa-database"></i> Backup
                    </a>
                    <a href="#" class="nav-item" data-page="pools">
                        <i class="fas fa-layer-group"></i> Pool
                    </a>
                    <a href="#" class="nav-item" data-page="tasks">
                        <i class="fas fa-tasks"></i> Task
                    </a>
                    <a href="#" class="nav-item" data-page="lxc-knowledge">
                        <i class="fas fa-book"></i> LXC Knowledge
                    </a>
                    <a href="#" class="nav-item" data-page="diagnostics">
                        <i class="fas fa-stethoscope"></i> Diagnostics
                    </a>
                </nav>
                <div class="sidebar-footer">
                    <div class="user-info">
                        <i class="fas fa-user-circle"></i>
                        <span id="current-user">admin</span>
                    </div>
                    <button id="logout-btn" class="btn btn-icon" title="Keluar">
                        <i class="fas fa-sign-out-alt"></i>
                    </button>
                </div>
            </aside>

            <main id="main-content">
                <div id="page-dashboard" class="page-content active">
                    <header class="page-header">
                        <h2>Dashboard</h2>
                        <div class="header-actions">
                            <button class="btn btn-primary" onclick="app.refreshDashboard()">
                                <i class="fas fa-sync-alt"></i> Refresh
                            </button>
                        </div>
                    </header>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-server"></i></div>
                            <div class="stat-info">
                                <h3 id="stat-nodes">0</h3>
                                <p>Node</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-desktop"></i></div>
                            <div class="stat-info">
                                <h3 id="stat-vms">0</h3>
                                <p>VM Aktif</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-box"></i></div>
                            <div class="stat-info">
                                <h3 id="stat-containers">0</h3>
                                <p>Container</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-hdd"></i></div>
                            <div class="stat-info">
                                <h3 id="stat-storage">0</h3>
                                <p>Storage</p>
                            </div>
                        </div>
                    </div>
                    <div class="content-section">
                        <h3>Daftar Node</h3>
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Node</th>
                                        <th>Status</th>
                                        <th>CPU</th>
                                        <th>Memory</th>
                                        <th>Uptime</th>
                                    </tr>
                                </thead>
                                <tbody id="nodes-table">
                                    <tr><td colspan="5" class="text-center">Memuat data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="page-nodes" class="page-content">
                    <header class="page-header">
                        <h2>Manajemen Node</h2>
                        <div class="header-actions">
                            <button class="btn btn-primary" onclick="app.refreshNodes()">
                                <i class="fas fa-sync-alt"></i> Refresh
                            </button>
                        </div>
                    </header>
                    <div class="content-section">
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Node</th>
                                        <th>Status</th>
                                        <th>CPU</th>
                                        <th>Memory</th>
                                        <th>Disk</th>
                                        <th>Uptime</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="nodes-list">
                                    <tr><td colspan="7" class="text-center">Memuat data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="page-vms" class="page-content">
                    <header class="page-header">
                        <h2>Manajemen VM & Container</h2>
                        <div class="header-actions">
                            <button class="btn btn-primary" onclick="app.showCreateVM()">
                                <i class="fas fa-plus"></i> Buat VM
                            </button>
                            <button class="btn btn-secondary" onclick="app.showCreateCT()">
                                <i class="fas fa-plus"></i> Buat Container
                            </button>
                        </div>
                    </header>
                    <div class="content-section">
                        <div class="tabs">
                            <button class="tab active" onclick="app.switchVMTab('vm')">Virtual Machine</button>
                            <button class="tab" onclick="app.switchVMTab('ct')">Container (LXC)</button>
                        </div>
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nama</th>
                                        <th>Node</th>
                                        <th>Status</th>
                                        <th>CPU</th>
                                        <th>Memory</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="vms-list">
                                    <tr><td colspan="7" class="text-center">Memuat data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="page-storage" class="page-content">
                    <header class="page-header">
                        <h2>Manajemen Storage</h2>
                        <div class="header-actions">
                            <button class="btn btn-primary" onclick="app.showCreateStorage()">
                                <i class="fas fa-plus"></i> Tambah Storage
                            </button>
                        </div>
                    </header>
                    <div class="content-section">
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Node</th>
                                        <th>Storage</th>
                                        <th>Tipe</th>
                                        <th>Total</th>
                                        <th>Digunakan</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="storage-list">
                                    <tr><td colspan="7" class="text-center">Memuat data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="page-users" class="page-content">
                    <header class="page-header">
                        <h2>Manajemen Pengguna</h2>
                        <div class="header-actions">
                            <button class="btn btn-primary" onclick="app.showCreateUser()">
                                <i class="fas fa-plus"></i> Tambah User
                            </button>
                        </div>
                    </header>
                    <div class="content-section">
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Username</th>
                                        <th>Group</th>
                                        <th>Email</th>
                                        <th>Expire</th>
                                        <th>Enabled</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="users-list">
                                    <tr><td colspan="6" class="text-center">Memuat data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="page-backups" class="page-content">
                    <header class="page-header">
                        <h2>Manajemen Backup</h2>
                        <div class="header-actions">
                            <button class="btn btn-primary" onclick="app.showCreateBackup()">
                                <i class="fas fa-plus"></i> Backup Sekarang
                            </button>
                        </div>
                    </header>
                    <div class="content-section">
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Node</th>
                                        <th>Job ID</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Start Time</th>
                                        <th>End Time</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="backups-list">
                                    <tr><td colspan="7" class="text-center">Memuat data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="page-pools" class="page-content">
                    <header class="page-header">
                        <h2>Manajemen Pool</h2>
                        <div class="header-actions">
                            <button class="btn btn-primary" onclick="app.showCreatePool()">
                                <i class="fas fa-plus"></i> Buat Pool
                            </button>
                        </div>
                    </header>
                    <div class="content-section">
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Pool</th>
                                        <th>Nodes</th>
                                        <th>Storage</th>
                                        <th>VMs</th>
                                        <th>CTs</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="pools-list">
                                    <tr><td colspan="6" class="text-center">Memuat data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="page-tasks" class="page-content">
                    <header class="page-header">
                        <h2>Task & Job</h2>
                        <div class="header-actions">
                            <button class="btn btn-primary" onclick="app.refreshTasks()">
                                <i class="fas fa-sync-alt"></i> Refresh
                            </button>
                        </div>
                    </header>
                    <div class="content-section">
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Node</th>
                                        <th>ID</th>
                                        <th>Type</th>
                                        <th>Status</th>
                                        <th>Start Time</th>
                                    </tr>
                                </thead>
                                <tbody id="tasks-list">
                                    <tr><td colspan="5" class="text-center">Memuat data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div id="page-lxc-knowledge" class="page-content">
                    <header class="page-header">
                        <h2>Pusat Pengetahuan LXC</h2>
                        <div class="header-actions">
                            <button class="btn btn-primary" onclick="app.refreshLXCPage()">
                                <i class="fas fa-sync-alt"></i> Refresh
                            </button>
                        </div>
                    </header>

                    <div class="content-section">
                        <h3><i class="fas fa-info-circle"></i> Apa itu LXC?</h3>
                        <div class="knowledge-content">
                            <p><strong>Linux Container (LXC)</strong> adalah teknologi virtualisasi ringan yang memungkinkan beberapa instance Linux berjalan di satu host. Berbeda dengan VM penuh, LXC berbagi kernel dengan host, sehingga lebih efisien dan cepat.</p>
                            <ul>
                                <li><strong>Ringan:</strong> Overhead minimal dibanding VM</li>
                                <li><strong>Cepat:</strong> Boot dalam hitungan detik</li>
                                <li><strong>Efisien:</strong> Memori dan CPU digunakan secara optimal</li>
                                <li><strong>Isolated:</strong> Setiap container terisolasi dengan namespace dan cgroup</li>
                            </ul>
                        </div>
                    </div>

                    <div class="content-section">
                        <h3><i class="fas fa-book"></i> Cara Penggunaan LXC</h3>
                        <div class="knowledge-content">
                            <h4>1. Membuat Container Baru</h4>
                            <pre>pct create 100 local:vztmpl/debian-12-standard_12.3-1_amd64.tar.zst \\
  hostname=ct-app \\
  memory=512 \\
  cores=1 \\
  rootfs=local-lvm:8 \\
  net0=name=eth0,bridge=vmbr0,ip=dhcp</pre>

                            <h4>2. Memulai Container</h4>
                            <pre>pct start 100</pre>

                            <h4>3. Masuk ke Container</h4>
                            <pre>pct enter 100</pre>

                            <h4>4. Menghentikan Container</h4>
                            <pre>pct stop 100</pre>

                            <h4>5. Menghapus Container</h4>
                            <pre>pct destroy 100</pre>

                            <h4>6. Melihat Status Container</h4>
                            <pre>pct status 100</pre>
                        </div>
                    </div>

                    <div class="content-section">
                        <h3><i class="fas fa-network-wired"></i> Manajemen Port LXC</h3>
                        <p style="margin-bottom: 15px;">Kelola port forwarding untuk container LXC Anda. Port forwarding memungkinkan akses dari luar ke service di dalam container.</p>

                        <div class="lxc-tools">
                            <div class="tool-section">
                                <h4><i class="fas fa-plus-circle"></i> Tambah Port Forward</h4>
                                <form id="add-port-form" onsubmit="app.addLXCPort(event)">
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label>Container</label>
                                            <select name="vmid" id="port-vmid" required>
                                                <option value="">Pilih Container</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Port Host</label>
                                            <input type="number" name="host_port" placeholder="Contoh: 8080" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Port Container</label>
                                            <input type="number" name="ct_port" placeholder="Contoh: 80" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Protocol</label>
                                            <select name="protocol">
                                                <option value="tcp">TCP</option>
                                                <option value="udp">UDP</option>
                                            </select>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-plus"></i> Tambah Port Forward
                                    </button>
                                </form>
                            </div>

                            <div class="tool-section" style="margin-top: 20px;">
                                <h4><i class="fas fa-list"></i> Daftar Port Forward</h4>
                                <div class="table-container">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Container</th>
                                                <th>Host Port</th>
                                                <th>Container Port</th>
                                                <th>Protocol</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody id="lxc-ports-list">
                                            <tr><td colspan="5" class="text-center">Memuat data...</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="content-section">
                        <h3><i class="fas fa-user-shield"></i> Manajemen User Root LXC</h3>
                        <p style="margin-bottom: 15px;">Kelola password root untuk setiap container LXC.</p>

                        <div class="lxc-tools">
                            <div class="tool-section">
                                <h4><i class="fas fa-key"></i> Ganti Password Root</h4>
                                <form id="change-root-password-form" onsubmit="app.changeLXCRootPassword(event)">
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label>Container</label>
                                            <select name="vmid" id="rootpass-vmid" required>
                                                <option value="">Pilih Container</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Password Baru</label>
                                            <input type="password" name="password" placeholder="Password root baru" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Konfirmasi Password</label>
                                            <input type="password" name="password_confirm" placeholder="Ulangi password" required>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Ganti Password
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="content-section">
                        <h3><i class="fas fa-lightbulb"></i> Tips & Trik LXC</h3>
                        <div class="knowledge-content">
                            <div class="tip-card">
                                <h4><i class="fas fa-check-circle"></i> Backup Container</h4>
                                <p>Gunakan <code>vzdump</code> untuk backup container secara rutin:</p>
                                <pre>vzdump 100 --mode snapshot --compress zstd</pre>
                            </div>

                            <div class="tip-card">
                                <h4><i class="fas fa-check-circle"></i> Restore Container</h4>
                                <p>Restore dari backup:</p>
                                <pre>pct restore 100 /var/lib/vz/dump/vzdump-lxc-100-*.tar.zst</pre>
                            </div>

                            <div class="tip-card">
                                <h4><i class="fas fa-check-circle"></i> Resource Limit</h4>
                                <p>Batasi resource container melalui config:</p>
                                <pre>pct set 100 -memory 1024 -cores 2 -cpu 2</pre>
                            </div>

                            <div class="tip-card">
                                <h4><i class="fas fa-check-circle"></i> Mount Storage</h4>
                                <p>Mount storage tambahan ke container:</p>
                                <pre>pct set 100 -mp0 /mnt/data,mp=/data,backup=1</pre>
                            </div>

                            <div class="tip-card">
                                <h4><i class="fas fa-check-circle"></i> Firewall</h4>
                                <p>Aktifkan firewall untuk container:</p>
                                <pre>pct set 100 -firewall 1</pre>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="page-diagnostics" class="page-content">
                    <header class="page-header">
                        <h2>Diagnostics & AI Assistant</h2>
                        <div class="header-actions">
                            <button class="btn btn-primary" onclick="app.runDiagnostics('full')">
                                <i class="fas fa-heartbeat"></i> Run Full Diagnostics
                            </button>
                            <button class="btn btn-secondary" onclick="app.runDiagnostics('node')">
                                <i class="fas fa-server"></i> Check Nodes
                            </button>
                            <button class="btn btn-secondary" onclick="app.runDiagnostics('storage')">
                                <i class="fas fa-hdd"></i> Check Storage
                            </button>
                            <button class="btn btn-secondary" onclick="app.runDiagnostics('vm')">
                                <i class="fas fa-desktop"></i> Check VMs
                            </button>
                        </div>
                    </header>

                    <div class="content-section">
                        <h3><i class="fas fa-chart-line"></i> Diagnostics Summary</h3>
                        <div class="diagnostics-summary" id="diagnostics-summary">
                            <div class="diagnostic-stat">
                                <div class="diagnostic-icon passed"><i class="fas fa-check-circle"></i></div>
                                <div class="diagnostic-info">
                                    <h4 id="diag-passed">0</h4>
                                    <p>Passed</p>
                                </div>
                            </div>
                            <div class="diagnostic-stat">
                                <div class="diagnostic-icon warning"><i class="fas fa-exclamation-triangle"></i></div>
                                <div class="diagnostic-info">
                                    <h4 id="diag-warnings">0</h4>
                                    <p>Warnings</p>
                                </div>
                            </div>
                            <div class="diagnostic-stat">
                                <div class="diagnostic-icon failed"><i class="fas fa-times-circle"></i></div>
                                <div class="diagnostic-info">
                                    <h4 id="diag-failed">0</h4>
                                    <p>Failed</p>
                                </div>
                            </div>
                            <div class="diagnostic-stat">
                                <div class="diagnostic-icon total"><i class="fas fa-list"></i></div>
                                <div class="diagnostic-info">
                                    <h4 id="diag-total">0</h4>
                                    <p>Total Checks</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="content-section">
                        <h3><i class="fas fa-clipboard-list"></i> Diagnostic Results</h3>
                        <div class="diagnostics-results" id="diagnostics-results">
                            <div class="empty-state">
                                <i class="fas fa-stethoscope"></i>
                                <p>Click "Run Full Diagnostics" to start checking your Proxmox infrastructure</p>
                            </div>
                        </div>
                    </div>

                    <div class="content-section">
                        <h3><i class="fas fa-wrench"></i> Maintenance Tools</h3>
                        <div class="maintenance-tools">
                            <div class="tool-card" onclick="app.runMaintenance('cleanup-logs')">
                                <div class="tool-icon"><i class="fas fa-trash-alt"></i></div>
                                <div class="tool-info">
                                    <h4>Cleanup Logs</h4>
                                    <p>Hapus log lama di node untuk membebaskan disk space</p>
                                </div>
                                <button class="btn btn-primary">Run</button>
                            </div>
                            <div class="tool-card" onclick="app.runMaintenance('check-updates')">
                                <div class="tool-icon"><i class="fas fa-download"></i></div>
                                <div class="tool-info">
                                    <h4>Check Updates</h4>
                                    <p>Cek update Proxmox VE dan template yang tersedia</p>
                                </div>
                                <button class="btn btn-primary">Run</button>
                            </div>
                            <div class="tool-card" onclick="app.runMaintenance('verify-backups')">
                                <div class="tool-icon"><i class="fas fa-check-double"></i></div>
                                <div class="tool-info">
                                    <h4>Verify Backups</h4>
                                    <p>Verifikasi integritas file backup yang ada</p>
                                </div>
                                <button class="btn btn-primary">Run</button>
                            </div>
                            <div class="tool-card" onclick="app.runMaintenance('cleanup-unused')">
                                <div class="tool-icon"><i class="fas fa-broom"></i></div>
                                <div class="tool-info">
                                    <h4>Cleanup Unused</h4>
                                    <p>Hapus resource yang tidak terpakai (unused disks, ISOs, dll)</p>
                                </div>
                                <button class="btn btn-primary">Run</button>
                            </div>
                        </div>
                    </div>

                    <div class="content-section">
                        <h3><i class="fas fa-file-alt"></i> Auto Documentation</h3>
                        <p style="margin-bottom: 15px;">Generate dokumentasi otomatis dari infrastruktur Proxmox Anda dalam format Markdown.</p>
                        <button class="btn btn-primary" onclick="app.generateDocumentation()">
                            <i class="fas fa-magic"></i> Generate Documentation
                        </button>
                        <div id="doc-preview" style="margin-top: 20px; display: none;">
                            <h4>Documentation Preview</h4>
                            <pre id="doc-content" style="background: var(--dark); color: #e2e8f0; padding: 20px; border-radius: 8px; overflow-x: auto; max-height: 400px; overflow-y: auto;"></pre>
                            <button class="btn btn-success" onclick="app.downloadDocumentation()" style="margin-top: 10px;">
                                <i class="fas fa-download"></i> Download Markdown
                            </button>
                        </div>
                    </div>

                    <div class="content-section">
                        <h3><i class="fas fa-robot"></i> AI Assistant</h3>
                        <div class="ai-assistant">
                            <div class="ai-chat" id="ai-chat">
                                <div class="ai-message ai-message-system">
                                    <div class="ai-avatar"><i class="fas fa-robot"></i></div>
                                    <div class="ai-text">Halo! Saya adalah AI Assistant untuk Proxmox Manager. Saya bisa membantu Anda dengan pertanyaan seputar konfigurasi, troubleshooting, dan best practices. Apa yang bisa saya bantu?</div>
                                </div>
                            </div>
                            <div class="ai-input">
                                <input type="text" id="ai-input" placeholder="Ketik pertanyaan Anda..." onkeypress="if(event.key==='Enter') app.sendAIMessage()">
                                <button class="btn btn-primary" onclick="app.sendAIMessage()">
                                    <i class="fas fa-paper-plane"></i> Kirim
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <div id="modal-overlay" class="modal-overlay" style="display:none;">
        <div class="modal">
            <div class="modal-header">
                <h3 id="modal-title">Modal</h3>
                <button class="btn btn-icon" onclick="app.closeModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="modal-body">
            </div>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
</body>
</html>
