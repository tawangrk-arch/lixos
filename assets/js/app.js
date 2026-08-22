const App = {
    apiBase: 'api/index.php',
    config: {
        apiUrl: '',
        csrfToken: '',
    },
    currentPage: 'dashboard',
    vmType: 'vm',
    nodes: [],
    selectedNode: null,

    init() {
        this.bindEvents();
        this.checkAuth();
    },

    bindEvents() {
        document.getElementById('login-form')?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.login();
        });

        document.querySelectorAll('.nav-item').forEach(item => {
            item.addEventListener('click', (e) => {
                e.preventDefault();
                const page = e.currentTarget.dataset.page;
                this.navigateTo(page);
            });
        });

        document.getElementById('logout-btn')?.addEventListener('click', () => {
            this.logout();
        });
    },

    checkAuth() {
        const username = localStorage.getItem('pve_username');
        const apiUrl = localStorage.getItem('pve_api_url');

        if (username && apiUrl) {
            this.config.apiUrl = apiUrl;
            this.config.csrfToken = localStorage.getItem('pve_csrf_token') || '';
            this.showMainApp();
        }
    },

    async login() {
        const username = document.getElementById('login-username').value;
        const password = document.getElementById('login-password').value;
        const realm = document.getElementById('login-realm').value;
        const apiUrl = document.getElementById('login-api-url').value;

        const errorDiv = document.getElementById('login-error');
        errorDiv.style.display = 'none';

        try {
            localStorage.setItem('pve_api_url', apiUrl);
            this.config.apiUrl = apiUrl;

            const response = await this.apiCall('/api/index.php/login', 'POST', {
                username,
                password,
                realm,
            });

            if (response.success) {
                localStorage.setItem('pve_username', username);
                localStorage.setItem('pve_csrf_token', response.data.csrf_token);
                this.config.csrfToken = response.data.csrf_token;
                document.getElementById('current-user').textContent = username;
                this.showMainApp();
            } else {
                errorDiv.textContent = response.error || 'Login gagal';
                errorDiv.style.display = 'block';
            }
        } catch (error) {
            errorDiv.textContent = 'Terjadi kesalahan: ' + error.message;
            errorDiv.style.display = 'block';
        }
    },

    async logout() {
        try {
            await this.apiCall('/api/index.php/logout', 'POST');
        } catch (e) {}

        localStorage.removeItem('pve_username');
        localStorage.removeItem('pve_csrf_token');
        localStorage.removeItem('pve_api_url');
        this.config.apiUrl = '';
        this.config.csrfToken = '';

        document.getElementById('login-page').classList.add('active');
        document.getElementById('main-app').classList.remove('active');
    },

    showMainApp() {
        document.getElementById('login-page').classList.remove('active');
        document.getElementById('main-app').classList.add('active');
        this.refreshDashboard();
    },

    navigateTo(page) {
        this.currentPage = page;
        document.querySelectorAll('.nav-item').forEach(item => {
            item.classList.toggle('active', item.dataset.page === page);
        });
        document.querySelectorAll('.page-content').forEach(content => {
            content.classList.remove('active');
        });
        document.getElementById('page-' + page)?.classList.add('active');

        switch (page) {
            case 'dashboard': this.refreshDashboard(); break;
            case 'nodes': this.refreshNodes(); break;
            case 'vms': this.refreshVMs(); break;
            case 'storage': this.refreshStorage(); break;
            case 'users': this.refreshUsers(); break;
            case 'backups': this.refreshBackups(); break;
            case 'pools': this.refreshPools(); break;
            case 'tasks': this.refreshTasks(); break;
            case 'lxc-knowledge': this.refreshLXCPage(); break;
            case 'diagnostics': this.refreshDiagnosticsPage(); break;
        }
    },

    async apiCall(endpoint, method = 'GET', data = null) {
        const headers = {
            'Content-Type': 'application/json',
        };

        if (this.config.csrfToken) {
            headers['Authorization'] = 'PVEAPIToken=' + this.config.csrfToken;
        }

        const options = {
            method,
            headers,
        };

        if (data && method !== 'GET') {
            options.body = JSON.stringify(data);
        }

        const response = await fetch(this.config.apiUrl + endpoint, options);
        const result = await response.json();
        return result;
    },

    formatBytes(bytes) {
        if (bytes === 0) return '0 B';
        const k = 1024;
        const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    },

    formatUptime(seconds) {
        if (!seconds || seconds === 0) return '-';
        const days = Math.floor(seconds / 86400);
        const hours = Math.floor((seconds % 86400) / 3600);
        const mins = Math.floor((seconds % 3600) / 60);
        if (days > 0) return `${days}d ${hours}h ${mins}m`;
        if (hours > 0) return `${hours}h ${mins}m`;
        return `${mins}m`;
    },

    getStatusClass(status) {
        const s = (status || '').toLowerCase();
        if (s === 'running') return 'status-running';
        if (s === 'stopped') return 'status-stopped';
        if (s === 'paused') return 'status-paused';
        return 'status-unknown';
    },

    async loadNodes() {
        try {
            const result = await this.apiCall('/api/index.php/nodes');
            if (result.success && result.data) {
                this.nodes = result.data.data || [];
                if (this.nodes.length > 0 && !this.selectedNode) {
                    this.selectedNode = this.nodes[0].node;
                }
            }
        } catch (e) {
            console.error('Load nodes error:', e);
        }
    },

    async refreshDashboard() {
        try {
            const result = await this.apiCall('/api/index.php/dashboard');
            if (result.success) {
                document.getElementById('stat-nodes').textContent = result.data.nodes || 0;
                document.getElementById('stat-vms').textContent = result.data.vms || 0;
                document.getElementById('stat-containers').textContent = result.data.containers || 0;
                document.getElementById('stat-storage').textContent = result.data.storage || 0;
            }
        } catch (e) {
            console.error('Dashboard error:', e);
        }
        await this.refreshNodes();
    },

    async refreshNodes() {
        if (!this.nodes.length) {
            await this.loadNodes();
        }

        const tbody = document.getElementById('nodes-list') || document.getElementById('nodes-table');
        if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="text-center"><div class="spinner"></div></td></tr>';

        try {
            const result = await this.apiCall('/api/index.php/nodes');
            if (result.success && result.data) {
                const nodes = result.data.data || [];
                this.nodes = nodes;
                if (nodes.length > 0 && !this.selectedNode) {
                    this.selectedNode = nodes[0].node;
                }
                const tbody = document.getElementById('nodes-list') || document.getElementById('nodes-table');
                if (tbody) {
                    if (nodes.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="7" class="text-center">Tidak ada node</td></tr>';
                        return;
                    }
                    tbody.innerHTML = nodes.map(node => `
                        <tr>
                            <td><strong>${node.node}</strong></td>
                            <td><span class="status-badge ${this.getStatusClass(node.status)}">${node.status || 'unknown'}</span></td>
                            <td>${(node.cpu * 100).toFixed(1)}%</td>
                            <td>${this.formatBytes((node.mem || 0) * 1024 * 1024)} / ${this.formatBytes((node.maxmem || 0) * 1024 * 1024)}</td>
                            <td>${this.formatBytes((node.disk || 0) * 1024 * 1024)} / ${this.formatBytes((node.maxdisk || 0) * 1024 * 1024)}</td>
                            <td>${this.formatUptime(node.uptime)}</td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn btn-info" onclick="app.showNodeDetails('${node.node}')" title="Detail"><i class="fas fa-eye"></i></button>
                                ${node.node === this.selectedNode ? '<button class="btn btn-success" disabled title="Dipilih"><i class="fas fa-check"></i></button>' : `<button class="btn btn-primary" onclick="app.selectNode('${node.node}')" title="Pilih"><i class="fas fa-server"></i></button>`}
                                </div>
                            </td>
                        </tr>
                    `).join('');
                }
            }
        } catch (e) {
            console.error('Nodes error:', e);
        }
    },

    selectNode(nodeName) {
        this.selectedNode = nodeName;
        this.refreshNodes();
        this.refreshVMs();
        this.refreshStorage();
        this.refreshBackups();
        this.refreshTasks();
        alert('Node dipilih: ' + nodeName);
    },

    async showNodeDetails(nodeName) {
        try {
            const [statusResult, qemuResult, lxcResult, storageResult] = await Promise.all([
                this.apiCall(`/api/index.php/nodes/${nodeName}/status`),
                this.apiCall(`/api/index.php/nodes/${nodeName}/qemu`),
                this.apiCall(`/api/index.php/nodes/${nodeName}/lxc`),
                this.apiCall(`/api/index.php/nodes/${nodeName}/storage`),
            ]);

            let html = '<div class="form-group"><label>Status</label><p>' + (statusResult.data?.status || 'unknown') + '</p></div>';
            html += '<div class="form-group"><label>CPU</label><p>' + ((statusResult.data?.cpu || 0) * 100).toFixed(1) + '%</p></div>';
            html += '<div class="form-group"><label>Memory</label><p>' + this.formatBytes((statusResult.data?.mem || 0)) + ' / ' + this.formatBytes((statusResult.data?.maxmem || 0)) + '</p></div>';
            html += '<div class="form-group"><label>VM</label><p>' + (qemuResult.data?.data?.length || 0) + '</p></div>';
            html += '<div class="form-group"><label>Container</label><p>' + (lxcResult.data?.data?.length || 0) + '</p></div>';
            html += '<div class="form-group"><label>Storage</label><p>' + (storageResult.data?.data?.length || 0) + '</p></div>';

            this.showModal(`Detail Node: ${nodeName}`, html);
        } catch (e) {
            alert('Gagal memuat detail node');
        }
    },

    async refreshVMs() {
        const tbody = document.getElementById('vms-list');
        if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="text-center"><div class="spinner"></div></td></tr>';

        if (!this.nodes.length) {
            await this.loadNodes();
        }

        if (!this.selectedNode && this.nodes.length > 0) {
            this.selectedNode = this.nodes[0].node;
        }

        const node = this.selectedNode || 'pve2';

        try {
            const [qemuResult, lxcResult] = await Promise.all([
                this.apiCall(`/api/index.php/vms/${node}`),
                this.apiCall(`/api/index.php/containers/${node}`),
            ]);

            let allVMs = [];
            if (qemuResult.success && qemuResult.data) {
                const vms = (qemuResult.data.data || []).map(vm => ({ ...vm, type: 'qemu' }));
                allVMs = allVMs.concat(vms);
            }
            if (lxcResult.success && lxcResult.data) {
                const cts = (lxcResult.data.data || []).map(ct => ({ ...ct, type: 'lxc' }));
                allVMs = allVMs.concat(cts);
            }

            if (allVMs.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center">Tidak ada VM/Container</td></tr>';
                return;
            }

            tbody.innerHTML = allVMs.map(vm => `
                <tr>
                    <td><strong>${vm.vmid}</strong></td>
                    <td>${vm.name}</td>
                    <td>${vm.node}</td>
                    <td><span class="status-badge ${this.getStatusClass(vm.status)}">${vm.status || 'unknown'}</span></td>
                    <td>${(vm.cpu * 100).toFixed(1)}%</td>
                    <td>${this.formatBytes(vm.mem * 1024 * 1024)} / ${this.formatBytes((vm.maxmem || 0) * 1024 * 1024)}</td>
                    <td>
                            <div class="action-buttons">
                                <button class="btn btn-primary" onclick="app.startVM('${vm.node}', ${vm.vmid}, '${vm.status}', '${vm.type}')" title="Start"><i class="fas fa-play"></i></button>
                                <button class="btn btn-warning" onclick="app.stopVM('${vm.node}', ${vm.vmid}, '${vm.type}')" title="Stop"><i class="fas fa-stop"></i></button>
                                <button class="btn btn-danger" onclick="app.deleteVM('${vm.node}', ${vm.vmid}, '${vm.type}')" title="Delete"><i class="fas fa-trash"></i></button>
                                <button class="btn btn-info" onclick="app.showVMDetails('${vm.node}', ${vm.vmid}, '${vm.type}')" title="Detail"><i class="fas fa-eye"></i></button>
                            </div>
                    </td>
                </tr>
            `).join('');
        } catch (e) {
            console.error('VMs error:', e);
        }
    },

    async startVM(node, vmid, currentStatus, type) {
        if (currentStatus === 'running') {
            alert('VM sudah berjalan');
            return;
        }
        const endpoint = type === 'lxc' ? 'containers' : 'vms';
        try {
            const result = await this.apiCall(`/api/index.php/${endpoint}/${node}/${vmid}/status`, 'POST', { command: 'start' });
            if (result.success) {
                alert('VM berhasil dijalankan');
                this.refreshVMs();
            } else {
                alert('Gagal: ' + (result.error || 'Unknown error'));
            }
        } catch (e) {
            alert('Terjadi kesalahan');
        }
    },

    async stopVM(node, vmid, type) {
        if (!confirm('Yakin ingin menghentikan VM ini?')) return;
        const endpoint = type === 'lxc' ? 'containers' : 'vms';
        try {
            const result = await this.apiCall(`/api/index.php/${endpoint}/${node}/${vmid}/status`, 'POST', { command: 'stop' });
            if (result.success) {
                alert('VM berhasil dihentikan');
                this.refreshVMs();
            } else {
                alert('Gagal: ' + (result.error || 'Unknown error'));
            }
        } catch (e) {
            alert('Terjadi kesalahan');
        }
    },

    async deleteVM(node, vmid, type) {
        if (!confirm(`Yakin ingin menghapus ${type === 'qemu' ? 'VM' : 'Container'} ${vmid}? Aksi ini tidak dapat dibatalkan!`)) return;
        try {
            const endpoint = type === 'qemu' ? 'vms' : 'containers';
            const result = await this.apiCall(`/api/index.php/${endpoint}/${node}/${vmid}`, 'DELETE');
            if (result.success) {
                alert('Berhasil dihapus');
                this.refreshVMs();
            } else {
                alert('Gagal: ' + (result.error || 'Unknown error'));
            }
        } catch (e) {
            alert('Terjadi kesalahan');
        }
    },

    async showVMDetails(node, vmid, type) {
        const endpoint = type === 'qemu' ? 'vms' : 'containers';
        try {
            const result = await this.apiCall(`/api/index.php/${endpoint}/${node}/${vmid}`);
            if (result.success && result.data) {
                const vm = result.data.data || result.data;
                let html = '<div class="form-group"><label>ID</label><p>' + (vm.vmid || vmid) + '</p></div>';
                html += '<div class="form-group"><label>Nama</label><p>' + (vm.name || '-') + '</p></div>';
                html += '<div class="form-group"><label>Status</label><p>' + (vm.status || '-') + '</p></div>';
                html += '<div class="form-group"><label>CPU</label><p>' + ((vm.cpu || 0) * 100).toFixed(1) + '%</p></div>';
                html += '<div class="form-group"><label>Memory</label><p>' + this.formatBytes((vm.mem || 0)) + ' / ' + this.formatBytes((vm.maxmem || 0)) + '</p></div>';
                html += '<div class="form-group"><label>Disk</label><p>' + this.formatBytes((vm.disk || 0)) + ' / ' + this.formatBytes((vm.maxdisk || 0)) + '</p></div>';
                html += '<div class="form-group"><label>Boot</label><p>' + (vm.boot || '-') + '</p></div>';
                html += '<div class="form-group"><label>OS Type</label><p>' + (vm.ostype || '-') + '</p></div>';

                if (type === 'qemu') {
                    html += '<div class="form-group"><label>NIC</label><p>' + (vm.net?.net0 || '-') + '</p></div>';
                }

                this.showModal(`Detail ${type === 'qemu' ? 'VM' : 'Container'} ${vmid}`, html);
            }
        } catch (e) {
            alert('Gagal memuat detail');
        }
    },

    showCreateVM() {
        const node = this.selectedNode || 'pve2';
        const html = `
            <form id="create-vm-form" onsubmit="app.submitCreateVM(event)">
                <div class="form-group">
                    <label>Node</label>
                    <select name="node" required>
                        ${this.nodes.map(n => `<option value="${n.node}" ${n.node === node ? 'selected' : ''}>${n.node}</option>`).join('')}
                    </select>
                </div>
                <div class="form-group">
                    <label>VM ID</label>
                    <input type="number" name="vmid" required placeholder="Contoh: 100">
                </div>
                <div class="form-group">
                    <label>Nama</label>
                    <input type="text" name="name" required placeholder="Contoh: webserver">
                </div>
                <div class="form-group">
                    <label>Memory (MB)</label>
                    <input type="number" name="memory" value="2048" required>
                </div>
                <div class="form-group">
                    <label>CPU Core</label>
                    <input type="number" name="cores" value="2" required>
                </div>
                <div class="form-group">
                    <label>Disk (GB)</label>
                    <input type="number" name="disk" value="20" required>
                </div>
                <div class="form-group">
                    <label>Storage</label>
                    <input type="text" name="storage" value="local-lvm" required>
                </div>
                <div class="form-group">
                    <label>ISO Image</label>
                    <input type="text" name="iso" placeholder="local:iso/debian-12.iso">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="app.closeModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Buat VM</button>
                </div>
            </form>
        `;
        this.showModal('Buat VM Baru', html);
    },

    async submitCreateVM(e) {
        e.preventDefault();
        const form = e.target;
        const node = form.node.value;
        const data = {
            node: node,
            vmid: form.vmid.value,
            name: form.name.value,
            memory: form.memory.value,
            cores: form.cores.value,
            disk: form.disk.value,
            storage: form.storage.value,
            iso: form.iso.value || 'local:iso/debian-12.iso',
            ostype: 'l26',
            net0: 'virtio,bridge=vmbr0',
            boot: 'dc',
        };

        try {
            const result = await this.apiCall(`/api/index.php/vms/${node}`, 'POST', data);
            if (result.success) {
                alert('VM berhasil dibuat');
                this.closeModal();
                this.refreshVMs();
            } else {
                alert('Gagal: ' + (result.error || 'Unknown error'));
            }
        } catch (e) {
            alert('Terjadi kesalahan');
        }
    },

    showCreateCT() {
        const node = this.selectedNode || 'pve2';
        const html = `
            <form id="create-ct-form" onsubmit="app.submitCreateCT(event)">
                <div class="form-group">
                    <label>Node</label>
                    <select name="node" required>
                        ${this.nodes.map(n => `<option value="${n.node}" ${n.node === node ? 'selected' : ''}>${n.node}</option>`).join('')}
                    </select>
                </div>
                <div class="form-group">
                    <label>CT ID</label>
                    <input type="number" name="vmid" required placeholder="Contoh: 100">
                </div>
                <div class="form-group">
                    <label>Hostname</label>
                    <input type="text" name="hostname" required placeholder="Contoh: ctr-app">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Root password">
                </div>
                <div class="form-group">
                    <label>Memory (MB)</label>
                    <input type="number" name="memory" value="512" required>
                </div>
                <div class="form-group">
                    <label>Disk (GB)</label>
                    <input type="number" name="disk" value="8" required>
                </div>
                <div class="form-group">
                    <label>Storage</label>
                    <input type="text" name="storage" value="local-lvm" required>
                </div>
                <div class="form-group">
                    <label>Template</label>
                    <input type="text" name="ostemplate" placeholder="local:vztmpl/debian-12-standard_12.3-1_amd64.tar.zst" required>
                </div>
                <div class="form-group">
                    <label>Bridge</label>
                    <input type="text" name="net0" value="virtio,bridge=vmbr0">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="app.closeModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Buat Container</button>
                </div>
            </form>
        `;
        this.showModal('Buat Container Baru', html);
    },

    async submitCreateCT(e) {
        e.preventDefault();
        const form = e.target;
        const node = form.node.value;
        const data = {
            node: node,
            vmid: form.vmid.value,
            hostname: form.hostname.value,
            password: form.password.value,
            memory: form.memory.value,
            disk: form.disk.value,
            storage: form.storage.value,
            ostemplate: form.ostemplate.value,
            net0: form.net0.value,
            cores: 1,
        };

        try {
            const result = await this.apiCall(`/api/index.php/containers/${node}`, 'POST', data);
            if (result.success) {
                alert('Container berhasil dibuat');
                this.closeModal();
                this.refreshVMs();
            } else {
                alert('Gagal: ' + (result.error || 'Unknown error'));
            }
        } catch (e) {
            alert('Terjadi kesalahan');
        }
    },

    async refreshStorage() {
        const tbody = document.getElementById('storage-list');
        if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="text-center"><div class="spinner"></div></td></tr>';

        if (!this.nodes.length) {
            await this.loadNodes();
        }

        if (!this.selectedNode && this.nodes.length > 0) {
            this.selectedNode = this.nodes[0].node;
        }

        const node = this.selectedNode || 'pve2';

        try {
            const result = await this.apiCall(`/api/index.php/nodes/${node}/storage`);
            if (result.success && result.data) {
                const storages = result.data.data || [];
                if (storages.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center">Tidak ada storage</td></tr>';
                    return;
                }
                tbody.innerHTML = storages.map(st => {
                    const total = st.total || 0;
                    const used = st.used || 0;
                    const usage = total > 0 ? ((used / total) * 100).toFixed(1) : 0;
                    return `
                        <tr>
                            <td>${st.node || '-'}</td>
                            <td><strong>${st.storage}</strong></td>
                            <td>${st.type}</td>
                            <td>${this.formatBytes(total)}</td>
                            <td>${this.formatBytes(used)} (${usage}%)</td>
                            <td><span class="status-badge status-running">Aktif</span></td>
                            <td>
                                <button class="btn btn-info" onclick="app.showStorageDetails('${st.storage}')" title="Detail"><i class="fas fa-eye"></i></button>
                            </td>
                        </tr>
                    `;
                }).join('');
            }
        } catch (e) {
            console.error('Storage error:', e);
        }
    },

    async showStorageDetails(storageName) {
        const node = this.selectedNode || 'pve2';
        try {
            const result = await this.apiCall(`/api/index.php/storage/${node}/${storageName}`);
            if (result.success && result.data) {
                const st = result.data.data;
                let html = '<div class="form-group"><label>Nama</label><p>' + (st.storage || storageName) + '</p></div>';
                html += '<div class="form-group"><label>Tipe</label><p>' + (st.type || '-') + '</p></div>';
                html += '<div class="form-group"><label>Total</label><p>' + this.formatBytes(st.total || 0) + '</p></div>';
                html += '<div class="form-group"><label>Digunakan</label><p>' + this.formatBytes(st.used || 0) + '</p></div>';
                html += '<div class="form-group"><label>Available</label><p>' + this.formatBytes(st.avail || 0) + '</p></div>';
                html += '<div class="form-group"><label>Content</label><p>' + (st.content || '-') + '</p></div>';
                this.showModal(`Detail Storage: ${storageName}`, html);
            }
        } catch (e) {
            alert('Gagal memuat detail storage');
        }
    },

    showCreateStorage() {
        const node = this.selectedNode || 'pve2';
        const html = `
            <form id="create-storage-form" onsubmit="app.submitCreateStorage(event)">
                <div class="form-group">
                    <label>Node</label>
                    <select name="node" required>
                        ${this.nodes.map(n => `<option value="${n.node}" ${n.node === node ? 'selected' : ''}>${n.node}</option>`).join('')}
                    </select>
                </div>
                <div class="form-group">
                    <label>ID Storage</label>
                    <input type="text" name="storage" required placeholder="Contoh: storage-nfs">
                </div>
                <div class="form-group">
                    <label>Tipe</label>
                    <select name="type" required>
                        <option value="nfs">NFS</option>
                        <option value="cifs">CIFS</option>
                        <option value="iscsi">iSCSI</option>
                        <option value="lvm">LVM</option>
                        <option value="dir">Directory</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Server (untuk NFS/CIFS)</label>
                    <input type="text" name="server" placeholder="192.168.1.100">
                </div>
                <div class="form-group">
                    <label>Export/Path</label>
                    <input type="text" name="export" placeholder="/mnt/data">
                </div>
                <div class="form-group">
                    <label>Content</label>
                    <input type="text" name="content" value="images,rootdir,backup,vztmpl,iso" placeholder="images,rootdir,backup,vztmpl,iso">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="app.closeModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah Storage</button>
                </div>
            </form>
        `;
        this.showModal('Tambah Storage', html);
    },

    async submitCreateStorage(e) {
        e.preventDefault();
        const form = e.target;
        const node = form.node.value;
        const data = {
            node: node,
            storage: form.storage.value,
            type: form.type.value,
            content: form.content.value,
        };

        if (form.server.value) data.server = form.server.value;
        if (form.export.value) data.export = form.export.value;

        try {
            const result = await this.apiCall(`/api/index.php/storage/${node}`, 'POST', data);
            if (result.success) {
                alert('Storage berhasil ditambahkan');
                this.closeModal();
                this.refreshStorage();
            } else {
                alert('Gagal: ' + (result.error || 'Unknown error'));
            }
        } catch (e) {
            alert('Terjadi kesalahan');
        }
    },

    async refreshUsers() {
        const tbody = document.getElementById('users-list');
        if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="text-center"><div class="spinner"></div></td></tr>';

        try {
            const result = await this.apiCall('/api/index.php/users');
            if (result.success && result.data) {
                const users = result.data.data || [];
                if (users.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" class="text-center">Tidak ada pengguna</td></tr>';
                    return;
                }
                tbody.innerHTML = users.map(user => `
                    <tr>
                        <td><strong>${user.userid}</strong></td>
                        <td>${user.group || '-'}</td>
                        <td>${user.email || '-'}</td>
                        <td>${user.expire ? new Date(user.expire * 1000).toLocaleDateString() : '-'}</td>
                        <td><span class="status-badge ${user.enable ? 'status-running' : 'status-stopped'}">${user.enable ? 'Aktif' : 'Nonaktif'}</span></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-danger" onclick="app.deleteUser('${user.userid}')" title="Hapus"><i class="fas fa-trash"></i></button>
                            </div>
                        </td>
                    </tr>
                `).join('');
            }
        } catch (e) {
            console.error('Users error:', e);
        }
    },

    showCreateUser() {
        const html = `
            <form id="create-user-form" onsubmit="app.submitCreateUser(event)">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="userid" required placeholder="newuser@pam">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-group">
                    <label>Group</label>
                    <select name="group">
                        <option value="admin">admin</option>
                        <option value="users">users</option>
                        <option value="nogroup">nogroup</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="email@example.com">
                </div>
                <div class="form-group">
                    <label>Expire (hari)</label>
                    <input type="number" name="expire" placeholder="Kosongkan untuk tanpa expired">
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="enable" checked> Aktif</label>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="app.closeModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah User</button>
                </div>
            </form>
        `;
        this.showModal('Tambah Pengguna', html);
    },

    async submitCreateUser(e) {
        e.preventDefault();
        const form = e.target;
        const data = {
            userid: form.userid.value,
            password: form.password.value,
            group: form.group.value,
            enable: form.enable.checked ? 1 : 0,
        };

        if (form.email.value) data.email = form.email.value;
        if (form.expire.value) data.expire = parseInt(form.expire.value) * 86400;

        try {
            const result = await this.apiCall('/api/index.php/users', 'POST', data);
            if (result.success) {
                alert('User berhasil dibuat');
                this.closeModal();
                this.refreshUsers();
            } else {
                alert('Gagal: ' + (result.error || 'Unknown error'));
            }
        } catch (e) {
            alert('Terjadi kesalahan');
        }
    },

    async deleteUser(userid) {
        if (!confirm(`Yakin ingin menghapus user ${userid}?`)) return;
        try {
            const result = await this.apiCall(`/api/index.php/users/${userid}`, 'DELETE');
            if (result.success) {
                alert('User berhasil dihapus');
                this.refreshUsers();
            } else {
                alert('Gagal: ' + (result.error || 'Unknown error'));
            }
        } catch (e) {
            alert('Terjadi kesalahan');
        }
    },

    async refreshBackups() {
        const tbody = document.getElementById('backups-list');
        if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="text-center"><div class="spinner"></div></td></tr>';

        if (!this.nodes.length) {
            await this.loadNodes();
        }

        if (!this.selectedNode && this.nodes.length > 0) {
            this.selectedNode = this.nodes[0].node;
        }

        const node = this.selectedNode || 'pve2';

        try {
            const result = await this.apiCall(`/api/index.php/backups/${node}`);
            if (result.success && result.data) {
                const backups = result.data.data || [];
                if (backups.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center">Tidak ada backup</td></tr>';
                    return;
                }
                tbody.innerHTML = backups.map(backup => `
                    <tr>
                        <td>${backup.node || '-'}</td>
                        <td>${backup.upid || '-'}</td>
                        <td>${backup.type || '-'}</td>
                        <td><span class="status-badge ${backup.status === 'OK' ? 'status-running' : 'status-stopped'}">${backup.status || '-'}</span></td>
                        <td>${backup.starttime ? new Date(parseInt(backup.starttime) * 1000).toLocaleString() : '-'}</td>
                        <td>${backup.endtime ? new Date(parseInt(backup.endtime) * 1000).toLocaleString() : '-'}</td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-danger" onclick="app.deleteBackup('${backup.upid}')" title="Hapus"><i class="fas fa-trash"></i></button>
                            </div>
                        </td>
                    </tr>
                `).join('');
            }
        } catch (e) {
            console.error('Backups error:', e);
        }
    },

    showCreateBackup() {
        const node = this.selectedNode || 'pve2';
        const html = `
            <form id="create-backup-form" onsubmit="app.submitCreateBackup(event)">
                <div class="form-group">
                    <label>Node</label>
                    <select name="node" required>
                        ${this.nodes.map(n => `<option value="${n.node}" ${n.node === node ? 'selected' : ''}>${n.node}</option>`).join('')}
                    </select>
                </div>
                <div class="form-group">
                    <label>Tipe</label>
                    <select name="type">
                        <option value="qemu">VM</option>
                        <option value="lxc">Container</option>
                        <option value="all">Semua</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>VMID (opsional)</label>
                    <input type="text" name="vmid" placeholder="Kosongkan untuk semua">
                </div>
                <div class="form-group">
                    <label>Storage</label>
                    <input type="text" name="storage" value="local" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="app.closeModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Mulai Backup</button>
                </div>
            </form>
        `;
        this.showModal('Buat Backup', html);
    },

    async submitCreateBackup(e) {
        e.preventDefault();
        const form = e.target;
        const node = form.node.value;
        const data = {
            node: node,
            type: form.type.value,
            storage: form.storage.value,
        };

        if (form.vmid.value) data.vmid = form.vmid.value;

        try {
            const result = await this.apiCall(`/api/index.php/backups/${node}`, 'POST', data);
            if (result.success) {
                alert('Backup job dibuat');
                this.closeModal();
                this.refreshBackups();
            } else {
                alert('Gagal: ' + (result.error || 'Unknown error'));
            }
        } catch (e) {
            alert('Terjadi kesalahan');
        }
    },

    async deleteBackup(upid) {
        const node = this.selectedNode || 'pve2';
        if (!confirm('Yakin ingin menghapus backup ini?')) return;
        try {
            const result = await this.apiCall(`/api/index.php/backups/${node}/0/status/${upid}`, 'DELETE');
            if (result.success) {
                alert('Backup berhasil dihapus');
                this.refreshBackups();
            } else {
                alert('Gagal: ' + (result.error || 'Unknown error'));
            }
        } catch (e) {
            alert('Terjadi kesalahan');
        }
    },

    async refreshPools() {
        const tbody = document.getElementById('pools-list');
        if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="text-center"><div class="spinner"></div></td></tr>';

        try {
            const result = await this.apiCall('/api/index.php/pools');
            if (result.success && result.data) {
                const pools = result.data.data || [];
                if (pools.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" class="text-center">Tidak ada pool</td></tr>';
                    return;
                }
                tbody.innerHTML = pools.map(pool => `
                    <tr>
                        <td><strong>${pool.poolid || pool.pool}</strong></td>
                        <td>${(pool.nodes || []).length}</td>
                        <td>${(pool.storage || []).length}</td>
                        <td>${(pool.vms || []).length}</td>
                        <td>${(pool.cts || []).length}</td>
                        <td>
                            <button class="btn btn-danger" onclick="app.deletePool('${pool.pool}')" title="Hapus"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                `).join('');
            }
        } catch (e) {
            console.error('Pools error:', e);
        }
    },

    showCreatePool() {
        const html = `
            <form id="create-pool-form" onsubmit="app.submitCreatePool(event)">
                <div class="form-group">
                    <label>Pool ID</label>
                    <input type="text" name="poolid" required placeholder="Contoh: marketing">
                </div>
                <div class="form-group">
                    <label>Nodes (pisah dengan koma)</label>
                    <input type="text" name="nodes" placeholder="pve2, pve3">
                </div>
                <div class="form-group">
                    <label>Storage (pisah dengan koma)</label>
                    <input type="text" name="storage" placeholder="storage-nfs">
                </div>
                <div class="form-group">
                    <label>VMID (pisah dengan koma)</label>
                    <input type="text" name="vms" placeholder="100, 101">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="app.closeModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Buat Pool</button>
                </div>
            </form>
        `;
        this.showModal('Buat Pool', html);
    },

    async submitCreatePool(e) {
        e.preventDefault();
        const form = e.target;
        const data = {
            poolid: form.poolid.value,
        };

        if (form.nodes.value) data.nodes = form.nodes.value.split(',').map(s => s.trim()).filter(Boolean);
        if (form.storage.value) data.storage = form.storage.value.split(',').map(s => s.trim()).filter(Boolean);
        if (form.vms.value) data.vms = form.vms.value.split(',').map(s => s.trim()).filter(Boolean);

        try {
            const result = await this.apiCall('/api/index.php/pools', 'POST', data);
            if (result.success) {
                alert('Pool berhasil dibuat');
                this.closeModal();
                this.refreshPools();
            } else {
                alert('Gagal: ' + (result.error || 'Unknown error'));
            }
        } catch (e) {
            alert('Terjadi kesalahan');
        }
    },

    async deletePool(poolId) {
        if (!confirm(`Yakin ingin menghapus pool ${poolId}?`)) return;
        try {
            const result = await this.apiCall(`/api/index.php/pools/${poolId}`, 'DELETE');
            if (result.success) {
                alert('Pool berhasil dihapus');
                this.refreshPools();
            } else {
                alert('Gagal: ' + (result.error || 'Unknown error'));
            }
        } catch (e) {
            alert('Terjadi kesalahan');
        }
    },

    async refreshTasks() {
        const tbody = document.getElementById('tasks-list');
        if (tbody) tbody.innerHTML = '<tr><td colspan="5" class="text-center"><div class="spinner"></div></td></tr>';

        if (!this.nodes.length) {
            await this.loadNodes();
        }

        if (!this.selectedNode && this.nodes.length > 0) {
            this.selectedNode = this.nodes[0].node;
        }

        const node = this.selectedNode || 'pve2';

        try {
            const result = await this.apiCall(`/api/index.php/tasks/${node}`);
            if (result.success && result.data) {
                const tasks = result.data.data || [];
                if (tasks.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" class="text-center">Tidak ada task</td></tr>';
                    return;
                }
                tbody.innerHTML = tasks.slice(0, 50).map(task => `
                    <tr>
                        <td>${task.node || '-'}</td>
                        <td><code>${task.upid || '-'}</code></td>
                        <td>${task.type || '-'}</td>
                        <td><span class="status-badge ${task.status === 'running' ? 'status-running' : task.status === 'stopped' ? 'status-stopped' : 'status-unknown'}">${task.status || '-'}</span></td>
                        <td>${task.starttime ? new Date(parseInt(task.starttime) * 1000).toLocaleString() : '-'}</td>
                    </tr>
                `).join('');
            }
        } catch (e) {
            console.error('Tasks error:', e);
        }
    },

    showModal(title, bodyHtml) {
        document.getElementById('modal-title').textContent = title;
        document.getElementById('modal-body').innerHTML = bodyHtml;
        document.getElementById('modal-overlay').style.display = 'flex';
    },

    closeModal() {
        document.getElementById('modal-overlay').style.display = 'none';
    },

    switchVMTab(type) {
        this.vmType = type;
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        event.target.classList.add('active');
        this.refreshVMs();
    },

    async refreshDiagnosticsPage() {
        await this.runDiagnostics('full');
    },

    async refreshLXCPage() {
        await Promise.all([
            this.loadLXCContainers(),
            this.loadLXCPorts(),
        ]);
    },

    async loadLXCContainers() {
        if (!this.nodes.length) {
            await this.loadNodes();
        }

        const node = this.selectedNode || (this.nodes.length > 0 ? this.nodes[0].node : 'pve2');
        const vmidSelects = document.querySelectorAll('#port-vmid, #rootpass-vmid');

        try {
            const result = await this.apiCall(`/api/index.php/lxc-containers/${node}`);
            if (result.success && result.data) {
                const containers = result.data.data || [];
                vmidSelects.forEach(select => {
                    const current = select.value;
                    select.innerHTML = '<option value="">Pilih Container</option>' +
                        containers.map(ct => `<option value="${ct.vmid}">${ct.vmid} - ${ct.name}</option>`).join('');
                    if (current) select.value = current;
                });
            }
        } catch (e) {
            console.error('Load LXC containers error:', e);
        }
    },

    async addLXCPort(e) {
        e.preventDefault();
        const form = e.target;
        const node = this.selectedNode || (this.nodes.length > 0 ? this.nodes[0].node : 'pve2');
        const vmid = form.vmid.value;

        const data = {
            host_port: form.host_port.value,
            ct_port: form.ct_port.value,
            protocol: form.protocol.value,
        };

        try {
            const allPorts = JSON.parse(localStorage.getItem('lxc_ports') || '{}');
            if (!allPorts[vmid]) allPorts[vmid] = [];

            const newPort = {
                id: Date.now().toString(),
                ...data,
                node: node,
            };

            allPorts[vmid].push(newPort);
            localStorage.setItem('lxc_ports', JSON.stringify(allPorts));

            alert('Port forward berhasil ditambahkan');
            form.reset();
            this.loadLXCPorts();
        } catch (err) {
            alert('Terjadi kesalahan: ' + err.message);
        }
    },

    async loadLXCPorts() {
        if (!this.nodes.length) {
            await this.loadNodes();
        }

        const node = this.selectedNode || (this.nodes.length > 0 ? this.nodes[0].node : 'pve2');
        const tbody = document.getElementById('lxc-ports-list');

        try {
            const result = await this.apiCall(`/api/index.php/lxc-containers/${node}`);
            if (result.success && result.data) {
                const containers = result.data.data || [];
                if (containers.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" class="text-center">Tidak ada container</td></tr>';
                    return;
                }

                let html = '';
                containers.forEach(ct => {
                    html += `<tr><td colspan="5" style="background:#f8fafc;font-weight:600;">${ct.vmid} - ${ct.name}</td></tr>`;
                    const portResult = this.getCachedPorts(ct.vmid) || [];
                    portResult.forEach(port => {
                        html += `
                            <tr>
                                <td>${ct.vmid} - ${ct.name}</td>
                                <td><span class="lxc-port-badge">${port.host_port || '-'}</span></td>
                                <td>${port.ct_port || '-'}</td>
                                <td>${port.protocol || 'tcp'}</td>
                                <td>
                                    <button class="btn btn-danger" onclick="app.deleteLXCPort('${ct.vmid}', '${port.id}')" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        `;
                    });
                });

                tbody.innerHTML = html;
            }
        } catch (e) {
            console.error('Load ports error:', e);
        }
    },

    getCachedPorts(vmid) {
        const ports = JSON.parse(localStorage.getItem('lxc_ports') || '{}');
        return ports[vmid] || [];
    },

    savePorts(vmid, ports) {
        const allPorts = JSON.parse(localStorage.getItem('lxc_ports') || '{}');
        allPorts[vmid] = ports;
        localStorage.setItem('lxc_ports', JSON.stringify(allPorts));
    },

    async deleteLXCPort(vmid, portId) {
        if (!confirm('Yakin ingin menghapus port forward ini?')) return;

        const allPorts = JSON.parse(localStorage.getItem('lxc_ports') || '{}');
        if (allPorts[vmid]) {
            allPorts[vmid] = allPorts[vmid].filter(p => p.id !== portId);
            localStorage.setItem('lxc_ports', JSON.stringify(allPorts));
        }

        alert('Port forward berhasil dihapus');
        this.loadLXCPorts();
    },

    async changeLXCRootPassword(e) {
        e.preventDefault();
        const form = e.target;

        if (form.password.value !== form.password_confirm.value) {
            alert('Password dan konfirmasi tidak cocok');
            return;
        }

        const node = this.selectedNode || (this.nodes.length > 0 ? this.nodes[0].node : 'pve2');

        try {
            const result = await this.apiCall(`/api/index.php/lxc-root-password/${node}/${form.vmid.value}`, 'POST', {
                password: form.password.value
            });

            if (result.success) {
                alert('Password root berhasil diubah');
                form.reset();
            } else {
                alert('Gagal: ' + (result.error || 'Unknown error'));
            }
        } catch (err) {
            alert('Terjadi kesalahan: ' + err.message);
        }
    },

    async runDiagnostics(type) {
        const resultsDiv = document.getElementById('diagnostics-results');
        resultsDiv.innerHTML = '<div class="loading"><div class="spinner"></div><p>Running diagnostics...</p></div>';

        try {
            const result = await this.apiCall(`/api/index.php/diagnostics/${type}`);
            if (result.success && result.data) {
                this.renderDiagnostics(result.data);
            } else {
                resultsDiv.innerHTML = '<div class="alert alert-error">Gagal menjalankan diagnostics</div>';
            }
        } catch (e) {
            resultsDiv.innerHTML = '<div class="alert alert-error">Terjadi kesalahan: ' + e.message + '</div>';
        }
    },

    renderDiagnostics(data) {
        document.getElementById('diag-passed').textContent = data.summary.passed;
        document.getElementById('diag-warnings').textContent = data.summary.warnings;
        document.getElementById('diag-failed').textContent = data.summary.failed;
        document.getElementById('diag-total').textContent = data.summary.total;

        const resultsDiv = document.getElementById('diagnostics-results');
        if (!data.checks || data.checks.length === 0) {
            resultsDiv.innerHTML = '<div class="empty-state"><p>Tidak ada hasil diagnostics</p></div>';
            return;
        }

        let html = '';
        data.checks.forEach(check => {
            const statusClass = check.status === 'passed' ? 'status-running' : (check.status === 'failed' ? 'status-stopped' : 'status-warning');
            const statusLabel = check.status === 'passed' ? 'PASS' : (check.status === 'failed' ? 'FAIL' : 'WARN');

            html += `
                <div class="diagnostic-item ${check.status}">
                    <div class="diagnostic-header">
                        <div class="diagnostic-title">
                            <span class="status-badge ${statusClass}">${statusLabel}</span>
                            <strong>${check.name}</strong>
                        </div>
                        <div class="diagnostic-message">${check.message}</div>
                    </div>
                    ${check.details && check.details.length > 0 ? `
                        <div class="diagnostic-details">
                            <table class="data-table">
                                <thead><tr><th>Check</th><th>Value</th><th>Status</th></tr></thead>
                                <tbody>
                                    ${check.details.map(d => `
                                        <tr>
                                            <td>${d.name}</td>
                                            <td>${d.value}</td>
                                            <td><span class="status-badge ${d.status === 'passed' ? 'status-running' : (d.status === 'failed' ? 'status-stopped' : 'status-warning')}">${d.status.toUpperCase()}</span></td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    ` : ''}
                </div>
            `;
        });

        resultsDiv.innerHTML = html;
    },

    async runMaintenance(task) {
        if (!confirm(`Run maintenance task: ${task}?`)) return;

        try {
            const result = await this.apiCall(`/api/index.php/maintenance/${task}`, 'POST');
            if (result.success) {
                alert('Maintenance task completed: ' + result.message);
            } else {
                alert('Gagal: ' + (result.error || 'Unknown error'));
            }
        } catch (e) {
            alert('Terjadi kesalahan: ' + e.message);
        }
    },

    async generateDocumentation() {
        try {
            const result = await this.apiCall('/api/index.php/documentation');
            if (result.success && result.data) {
                document.getElementById('doc-content').textContent = result.data.content;
                document.getElementById('doc-preview').style.display = 'block';
                this.currentDoc = result.data.content;
                this.currentDocFilename = result.data.filename;
            } else {
                alert('Gagal generate dokumentasi');
            }
        } catch (e) {
            alert('Terjadi kesalahan: ' + e.message);
        }
    },

    downloadDocumentation() {
        if (!this.currentDoc) return;

        const blob = new Blob([this.currentDoc], { type: 'text/markdown' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = this.currentDocFilename || 'proxmox-docs.md';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    },

    sendAIMessage() {
        const input = document.getElementById('ai-input');
        const message = input.value.trim();
        if (!message) return;

        const chat = document.getElementById('ai-chat');

        const userMsg = document.createElement('div');
        userMsg.className = 'ai-message ai-message-user';
        userMsg.innerHTML = `<div class="ai-text">${message}</div><div class="ai-avatar"><i class="fas fa-user"></i></div>`;
        chat.appendChild(userMsg);

        input.value = '';

        setTimeout(() => {
            const response = this.getAIResponse(message);
            const aiMsg = document.createElement('div');
            aiMsg.className = 'ai-message ai-message-system';
            aiMsg.innerHTML = `<div class="ai-avatar"><i class="fas fa-robot"></i></div><div class="ai-text">${response}</div>`;
            chat.appendChild(aiMsg);
            chat.scrollTop = chat.scrollHeight;
        }, 500);

        chat.scrollTop = chat.scrollHeight;
    },

    getAIResponse(message) {
        const lower = message.toLowerCase();

        if (lower.includes('lxc') || lower.includes('container')) {
            return 'LXC (Linux Container) adalah teknologi virtualisasi ringan yang berbagi kernel dengan host. Untuk membuat container, gunakan perintah: <code>pct create &lt;id&gt; &lt;template&gt; hostname=&lt;name&gt; memory=&lt;mb&gt; cores=&lt;n&gt; rootfs=&lt;storage&gt;</code>. Untuk masuk ke container: <code>pct enter &lt;id&gt;</code>';
        }
        if (lower.includes('vm') || lower.includes('virtual machine')) {
            return 'VM (Virtual Machine) menggunakan QEMU di Proxmox. Untuk membuat VM baru, buka menu VM & Container dan klik "Buat VM". Pastikan untuk menentukan VMID, nama, memory, CPU core, disk, dan storage.';
        }
        if (lower.includes('backup')) {
            return 'Backup sangat penting untuk disaster recovery. Gunakan vzdump untuk backup: <code>vzdump &lt;vmid&gt; --mode snapshot --compress zstd</code>. Untuk restore: <code>pct restore &lt;vmid&gt; /path/to/backup.tar.zst</code>';
        }
        if (lower.includes('storage') || lower.includes('disk')) {
            return 'Storage di Proxmox bisa berupa LVM, ZFS, NFS, CIFS, atau Directory. Untuk menambah storage, buka menu Storage dan klik "Tambah Storage". Pastikan storage ter-mount dengan benar dan memiliki cukup space.';
        }
        if (lower.includes('network') || lower.includes('port') || lower.includes('firewall')) {
            return 'Untuk konfigurasi network, pastikan bridge (vmbr0) sudah dikonfigurasi. Untuk port forwarding, gunakan firewall rules di Proxmox. Aktifkan firewall dengan <code>pct set &lt;id&gt; -firewall 1</code>';
        }
        if (lower.includes('problem') || lower.includes('error') || lower.includes('issue') || lower.includes('gagal')) {
            return 'Untuk troubleshooting, cek: 1) Log di /var/log/syslog dan /var/log/pve, 2) Status node dengan <code>pveversion -v</code>, 3) Status container dengan <code>pct status &lt;id&gt;</code>, 4) Network connectivity, 5) Storage status.';
        }
        if (lower.includes('performance') || lower.includes('cepat') || lower.includes('lambat')) {
            return 'Untuk optimalisasi performa: 1) Gunakan SSD untuk storage, 2) Alokasikan memory yang cukup, 3) Gunakan virtio driver untuk VM, 4) Aktifkan ballooning, 5) Monitor CPU usage dan pindahkan VM ke node yang kurang loaded.';
        }
        if (lower.includes('security') || lower.includes('keamanan')) {
            return 'Tips keamanan Proxmox: 1) Gunakan HTTPS untuk API, 2) Batasi akses SSH, 3) Aktifkan firewall, 4) Update secara rutin, 5) Gunakan strong password, 6) Implementasi 2FA, 7) Backup rutin, 8) Monitor log.';
        }
        if (lower.includes('hello') || lower.includes('hi') || lower.includes('halo')) {
            return 'Halo! Saya adalah AI Assistant untuk LixOS Proxmox Manager. Saya bisa membantu Anda dengan pertanyaan seputar Proxmox, LXC, VM, storage, backup, network, troubleshooting, dan best practices. Silakan tanyakan apa saja!';
        }
        if (lower.includes('terima kasih') || lower.includes('thanks')) {
            return 'Sama-sama! Jangan ragu untuk bertanya jika ada yang perlu dibantu. Semoga infrastruktur Proxmox Anda berjalan lancar!';
        }

        return 'Terima kasih atas pertanyaannya. Untuk pertanyaan yang lebih spesifik tentang Proxmox, silakan tanyakan tentang: LXC/Container, VM, backup, storage, network, firewall, troubleshooting, performance, atau security. Saya akan berusaha membantu sebaik mungkin!';
    },
};

document.addEventListener('DOMContentLoaded', () => {
    App.init();
});
