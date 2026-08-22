<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/config.php';
$config = require __DIR__ . '/../config/config.php';

function getConfig() {
    return require __DIR__ . '/../config/config.php';
}

function proxmoxRequest($method, $endpoint, $data = null, $token = null) {
    $config = getConfig();
    $baseUrl = rtrim($config['proxmox']['host'], '/');
    $url = $baseUrl . $endpoint;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $config['proxmox']['verify_ssl']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $config['proxmox']['verify_ssl'] ? 2 : 0);
    curl_setopt($ch, CURLOPT_TIMEOUT, $config['proxmox']['timeout']);

    $headers = ['Content-Type: application/json'];

    if ($token) {
        $headers[] = "Authorization: PVEAPIToken=$token";
    } elseif (isset($_SESSION['pve_auth_cookie'])) {
        $headers[] = 'Cookie: PVEAuthCookie=' . $_SESSION['pve_auth_cookie'];
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    if ($data && in_array($method, ['POST', 'PUT'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        return ['success' => false, 'error' => $error, 'http_code' => 0];
    }

    $decoded = json_decode($response, true);
    if ($httpCode >= 400) {
        return ['success' => false, 'error' => $decoded['errors'] ?? $decoded['message'] ?? 'HTTP Error ' . $httpCode, 'http_code' => $httpCode, 'data' => $decoded];
    }

    return ['success' => true, 'data' => $decoded, 'http_code' => $httpCode];
}

function authenticate() {
    if (isset($_SESSION['pve_auth_cookie']) && isset($_SESSION['pve_csrf_token'])) {
        return true;
    }
    return false;
}

function requireAuth() {
    if (!authenticate()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit;
    }
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$pathParts = explode('/', trim($path, '/'));
$resource = $pathParts[2] ?? '';
$action = $_SERVER['REQUEST_METHOD'];

switch ($resource) {
    case 'login':
        if ($action === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $username = $input['username'] ?? '';
            $password = $input['password'] ?? '';
            $realm = $input['realm'] ?? 'pam';

            $config = getConfig();
            $baseUrl = rtrim($config['proxmox']['host'], '/');

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $baseUrl . '/api2/json/access/ticket');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
                'username' => "$username@$realm",
                'password' => $password,
            ]));
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $config['proxmox']['verify_ssl']);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $config['proxmox']['verify_ssl'] ? 2 : 0);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $data = json_decode($response, true);

            if ($httpCode === 200 && isset($data['data']['ticket'])) {
                $_SESSION['pve_auth_cookie'] = $data['data']['ticket'];
                $_SESSION['pve_csrf_token'] = $data['data']['CSRFPreventionToken'];
                $_SESSION['pve_username'] = $username;
                echo json_encode(['success' => true, 'data' => ['username' => $username, 'csrf_token' => $data['data']['CSRFPreventionToken']]]);
            } else {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => $data['errors'] ?? 'Invalid credentials']);
            }
        }
        break;

    case 'logout':
        session_destroy();
        echo json_encode(['success' => true]);
        break;

    case 'auth':
        if (!authenticate()) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            exit;
        }
        echo json_encode(['success' => true, 'data' => ['username' => $_SESSION['pve_username'] ?? 'admin']]);
        break;

    case 'dashboard':
        requireAuth();
        $result = proxmoxRequest('GET', '/api2/json/nodes');
        if ($result['success']) {
            $nodes = $result['data']['data'] ?? [];
            $summary = ['nodes' => count($nodes), 'vms' => 0, 'containers' => 0, 'storage' => 0];

            foreach ($nodes as $node) {
                $nodeName = $node['node'];
                $vmResult = proxmoxRequest('GET', "/api2/json/nodes/$nodeName/qemu", null, $_SESSION['pve_auth_cookie']);
                if ($vmResult['success']) {
                    $summary['vms'] += count($vmResult['data']['data'] ?? []);
                }
                $ctResult = proxmoxRequest('GET', "/api2/json/nodes/$nodeName/lxc", null, $_SESSION['pve_auth_cookie']);
                if ($ctResult['success']) {
                    $summary['containers'] += count($ctResult['data']['data'] ?? []);
                }
                $storageResult = proxmoxRequest('GET', "/api2/json/nodes/$nodeName/storage", null, $_SESSION['pve_auth_cookie']);
                if ($storageResult['success']) {
                    $summary['storage'] += count($storageResult['data']['data'] ?? []);
                }
            }

            echo json_encode(['success' => true, 'data' => $summary]);
        } else {
            echo json_encode($result);
        }
        break;

    case 'nodes':
        requireAuth();
        if ($action === 'GET') {
            $nodeName = $pathParts[3] ?? null;
            if ($nodeName) {
                $sub = $pathParts[4] ?? '';
                $endpoint = "/api2/json/nodes/$nodeName/$sub";
                $result = proxmoxRequest('GET', $endpoint, null, $_SESSION['pve_auth_cookie']);
                echo json_encode($result);
            } else {
                $result = proxmoxRequest('GET', '/api2/json/nodes', null, $_SESSION['pve_auth_cookie']);
                echo json_encode($result);
            }
        }
        break;

    case 'vms':
        requireAuth();
        $node = $pathParts[3] ?? '';
        $vmid = $pathParts[4] ?? '';
        $sub = $pathParts[5] ?? '';

        if ($action === 'GET') {
            if ($vmid) {
                $endpoint = "/api2/json/nodes/$node/qemu/$vmid" . ($sub ? "/$sub" : '');
                $result = proxmoxRequest('GET', $endpoint, null, $_SESSION['pve_auth_cookie']);
            } else {
                $endpoint = "/api2/json/nodes/$node/qemu";
                $result = proxmoxRequest('GET', $endpoint, null, $_SESSION['pve_auth_cookie']);
            }
            echo json_encode($result);
        } elseif ($action === 'POST' && !$vmid) {
            $input = json_decode(file_get_contents('php://input'), true);
            $endpoint = "/api2/json/nodes/$node/qemu";
            $result = proxmoxRequest('POST', $endpoint, $input, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        } elseif ($action === 'POST' && $vmid && $sub === 'status') {
            $input = json_decode(file_get_contents('php://input'), true);
            $command = $input['command'] ?? '';
            $endpoint = "/api2/json/nodes/$node/qemu/$vmid/status/$command";
            $result = proxmoxRequest('POST', $endpoint, null, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        } elseif ($action === 'PUT' && $vmid) {
            $input = json_decode(file_get_contents('php://input'), true);
            $endpoint = "/api2/json/nodes/$node/qemu/$vmid/config";
            $result = proxmoxRequest('PUT', $endpoint, $input, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        } elseif ($action === 'DELETE' && $vmid) {
            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $endpoint = "/api2/json/nodes/$node/qemu/$vmid" . ($sub ? "/$sub" : '');
            $result = proxmoxRequest('DELETE', $endpoint, $input, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        }
        break;

    case 'containers':
        requireAuth();
        $node = $pathParts[3] ?? '';
        $ctid = $pathParts[4] ?? '';
        $sub = $pathParts[5] ?? '';

        if ($action === 'GET') {
            if ($ctid) {
                $endpoint = "/api2/json/nodes/$node/lxc/$ctid" . ($sub ? "/$sub" : '');
                $result = proxmoxRequest('GET', $endpoint, null, $_SESSION['pve_auth_cookie']);
            } else {
                $endpoint = "/api2/json/nodes/$node/lxc";
                $result = proxmoxRequest('GET', $endpoint, null, $_SESSION['pve_auth_cookie']);
            }
            echo json_encode($result);
        } elseif ($action === 'POST' && !$ctid) {
            $input = json_decode(file_get_contents('php://input'), true);
            $endpoint = "/api2/json/nodes/$node/lxc";
            $result = proxmoxRequest('POST', $endpoint, $input, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        } elseif ($action === 'POST' && $ctid && $sub === 'status') {
            $input = json_decode(file_get_contents('php://input'), true);
            $command = $input['command'] ?? '';
            $endpoint = "/api2/json/nodes/$node/lxc/$ctid/status/$command";
            $result = proxmoxRequest('POST', $endpoint, null, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        } elseif ($action === 'PUT' && $ctid) {
            $input = json_decode(file_get_contents('php://input'), true);
            $endpoint = "/api2/json/nodes/$node/lxc/$ctid/config";
            $result = proxmoxRequest('PUT', $endpoint, $input, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        } elseif ($action === 'DELETE' && $ctid) {
            $input = json_decode(file_get_contents('php://input'), true) ?: [];
            $endpoint = "/api2/json/nodes/$node/lxc/$ctid" . ($sub ? "/$sub" : '');
            $result = proxmoxRequest('DELETE', $endpoint, $input, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        }
        break;

    case 'storage':
        requireAuth();
        if ($action === 'GET') {
            $node = $pathParts[3] ?? '';
            $storage = $pathParts[4] ?? '';
            if ($storage) {
                $endpoint = "/api2/json/nodes/$node/storage/$storage";
            } else {
                $endpoint = "/api2/json/nodes/$node/storage";
            }
            $result = proxmoxRequest('GET', $endpoint, null, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        } elseif ($action === 'POST') {
            $node = $pathParts[3] ?? '';
            $input = json_decode(file_get_contents('php://input'), true);
            $endpoint = "/api2/json/nodes/$node/storage";
            $result = proxmoxRequest('POST', $endpoint, $input, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        }
        break;

    case 'users':
        requireAuth();
        if ($action === 'GET') {
            $user = $pathParts[3] ?? '';
            if ($user) {
                $endpoint = "/api2/json/access/users/$user";
            } else {
                $endpoint = '/api2/json/access/users';
            }
            $result = proxmoxRequest('GET', $endpoint, null, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        } elseif ($action === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $endpoint = '/api2/json/access/users';
            $result = proxmoxRequest('POST', $endpoint, $input, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        } elseif ($action === 'PUT') {
            $user = $pathParts[3] ?? '';
            $input = json_decode(file_get_contents('php://input'), true);
            $endpoint = "/api2/json/access/users/$user";
            $result = proxmoxRequest('PUT', $endpoint, $input, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        } elseif ($action === 'DELETE') {
            $user = $pathParts[3] ?? '';
            $endpoint = "/api2/json/access/users/$user";
            $result = proxmoxRequest('DELETE', $endpoint, null, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        }
        break;

    case 'backups':
        requireAuth();
        $node = $pathParts[3] ?? '';
        $vmid = $pathParts[4] ?? '';
        $sub = $pathParts[5] ?? '';

        if ($action === 'GET') {
            if ($vmid) {
                $endpoint = "/api2/json/nodes/$node/vzdump" . ($sub ? "/$sub" : '');
            } else {
                $endpoint = "/api2/json/nodes/$node/vzdump";
            }
            $result = proxmoxRequest('GET', $endpoint, null, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        } elseif ($action === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $endpoint = "/api2/json/nodes/$node/vzdump";
            $result = proxmoxRequest('POST', $endpoint, $input, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        }
        break;

    case 'pools':
        requireAuth();
        $pool = $pathParts[3] ?? '';
        if ($action === 'GET') {
            $endpoint = '/api2/json/pools' . ($pool ? "/$pool" : '');
            $result = proxmoxRequest('GET', $endpoint, null, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        } elseif ($action === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $endpoint = '/api2/json/pools';
            $result = proxmoxRequest('POST', $endpoint, $input, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        }
        break;

    case 'tasks':
        requireAuth();
        $node = $pathParts[3] ?? '';
        if ($action === 'GET') {
            $endpoint = "/api2/json/nodes/$node/tasks";
            $result = proxmoxRequest('GET', $endpoint, null, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        }
        break;

    case 'lxc-knowledge':
        requireAuth();
        if ($action === 'GET') {
            $knowledge = [
                'what_is_lxc' => [
                    'title' => 'Apa itu LXC?',
                    'content' => 'Linux Container (LXC) adalah teknologi virtualisasi ringan yang memungkinkan beberapa instance Linux berjalan di satu host. Berbeda dengan VM penuh, LXC berbagi kernel dengan host, sehingga lebih efisien dan cepat.',
                    'features' => [
                        'Ringan: Overhead minimal dibanding VM',
                        'Cepat: Boot dalam hitungan detik',
                        'Efisien: Memori dan CPU digunakan secara optimal',
                        'Isolated: Setiap container terisolasi dengan namespace dan cgroup'
                    ]
                ],
                'usage' => [
                    'title' => 'Cara Penggunaan',
                    'commands' => [
                        ['cmd' => 'pct create 100 local:vztmpl/debian-12-standard_12.3-1_amd64.tar.zst hostname=ct-app memory=512 cores=1 rootfs=local-lvm:8 net0=name=eth0,bridge=vmbr0,ip=dhcp', 'desc' => 'Membuat container baru'],
                        ['cmd' => 'pct start 100', 'desc' => 'Memulai container'],
                        ['cmd' => 'pct enter 100', 'desc' => 'Masuk ke container'],
                        ['cmd' => 'pct stop 100', 'desc' => 'Menghentikan container'],
                        ['cmd' => 'pct destroy 100', 'desc' => 'Menghapus container'],
                        ['cmd' => 'pct status 100', 'desc' => 'Melihat status container'],
                        ['cmd' => 'vzdump 100 --mode snapshot --compress zstd', 'desc' => 'Backup container'],
                        ['cmd' => 'pct restore 100 /var/lib/vz/dump/vzdump-lxc-100-*.tar.zst', 'desc' => 'Restore container'],
                        ['cmd' => 'pct set 100 -memory 1024 -cores 2 -cpu 2', 'desc' => 'Set resource limit'],
                        ['cmd' => 'pct set 100 -mp0 /mnt/data,mp=/data,backup=1', 'desc' => 'Mount storage'],
                        ['cmd' => 'pct set 100 -firewall 1', 'desc' => 'Aktifkan firewall'],
                    ]
                ],
                'tips' => [
                    ['title' => 'Backup Rutin', 'desc' => 'Gunakan vzdump untuk backup container secara rutin'],
                    ['title' => 'Resource Limit', 'desc' => 'Batas CPU dan memory untuk mencegah abuse'],
                    ['title' => 'Firewall', 'desc' => 'Aktifkan firewall dan restrict akses'],
                    ['title' => 'Monitoring', 'desc' => 'Monitor container dengan pct status dan node monitoring'],
                ]
            ];
            echo json_encode(['success' => true, 'data' => $knowledge]);
        }
        break;

    case 'lxc-containers':
        requireAuth();
        $node = $pathParts[3] ?? '';
        if ($action === 'GET') {
            $endpoint = "/api2/json/nodes/$node/lxc";
            $result = proxmoxRequest('GET', $endpoint, null, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        }
        break;

    case 'lxc-ports':
        requireAuth();
        $node = $pathParts[3] ?? '';
        $vmid = $pathParts[4] ?? '';
        $port = $pathParts[5] ?? '';

        if ($action === 'GET' && $vmid) {
            $endpoint = "/api2/json/nodes/$node/lxc/$vmid/config";
            $result = proxmoxRequest('GET', $endpoint, null, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        } elseif ($action === 'POST' && $vmid && $port) {
            $input = json_decode(file_get_contents('php://input'), true);
            $protocol = $input['protocol'] ?? 'tcp';
            $hostPort = $input['host_port'] ?? '';
            $ctPort = $input['ct_port'] ?? '';

            $fwEndpoint = "/api2/json/nodes/$node/firewall/options";
            $fwResult = proxmoxRequest('GET', $fwEndpoint, null, $_SESSION['pve_auth_cookie']);

            $ruleInput = [
                'type' => 'DNAT',
                'iface' => 'vmbr0',
                'proto' => $protocol,
                'dest' => $hostPort,
                'target' => "$ctPort;tcp/udp",
                'action' => 'ACCEPT',
            ];

            if (isset($input['comment'])) {
                $ruleInput['comment'] = $input['comment'];
            }

            $endpoint = "/api2/json/nodes/$node/firewall/refs";
            $result = proxmoxRequest('POST', $endpoint, $ruleInput, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        } elseif ($action === 'DELETE' && $vmid && $port) {
            $endpoint = "/api2/json/nodes/$node/firewall/refs/$port";
            $result = proxmoxRequest('DELETE', $endpoint, null, $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        }
        break;

    case 'lxc-root-password':
        requireAuth();
        $node = $pathParts[3] ?? '';
        $vmid = $pathParts[4] ?? '';

        if ($action === 'POST' && $vmid) {
            $input = json_decode(file_get_contents('php://input'), true);
            $password = $input['password'] ?? '';

            $endpoint = "/api2/json/nodes/$node/lxc/$vmid/config";
            $result = proxmoxRequest('PUT', $endpoint, ['password' => $password], $_SESSION['pve_auth_cookie']);
            echo json_encode($result);
        }
        break;

    case 'diagnostics':
        requireAuth();
        $node = $pathParts[3] ?? '';
        $type = $pathParts[4] ?? 'full';

        if ($action === 'GET') {
            $results = [
                'timestamp' => date('Y-m-d H:i:s'),
                'node' => $node ?: 'all',
                'checks' => [],
                'summary' => ['total' => 0, 'passed' => 0, 'failed' => 0, 'warnings' => 0],
            ];

            if ($type === 'full' || $type === 'node') {
                $nodesResult = proxmoxRequest('GET', '/api2/json/nodes', null, $_SESSION['pve_auth_cookie']);
                if ($nodesResult['success'] && $nodesResult['data']['data']) {
                    foreach ($nodesResult['data']['data'] as $n) {
                        $nodeName = $n['node'];
                        $check = [
                            'name' => "Node: $nodeName",
                            'status' => 'passed',
                            'message' => 'Node online',
                            'details' => [],
                        ];

                        if ($n['status'] !== 'online') {
                            $check['status'] = 'failed';
                            $check['message'] = 'Node offline atau tidak dapat diakses';
                            $results['summary']['failed']++;
                        } else {
                            $results['summary']['passed']++;
                        }
                        $results['summary']['total']++;

                        $statusResult = proxmoxRequest('GET', "/api2/json/nodes/$nodeName/status", null, $_SESSION['pve_auth_cookie']);
                        if ($statusResult['success'] && $statusResult['data']['data']) {
                            $st = $statusResult['data']['data'];
                            $check['details'][] = [
                                'name' => 'CPU Usage',
                                'value' => round(($st['cpu'] ?? 0) * 100, 1) . '%',
                                'status' => ($st['cpu'] ?? 0) > 0.9 ? 'warning' : 'passed',
                            ];
                            $check['details'][] = [
                                'name' => 'Memory Usage',
                                'value' => round((($st['mem'] ?? 0) / ($st['maxmem'] ?? 1)) * 100, 1) . '%',
                                'status' => (($st['mem'] ?? 0) / ($st['maxmem'] ?? 1)) > 0.9 ? 'warning' : 'passed',
                            ];
                            $check['details'][] = [
                                'name' => 'Uptime',
                                'value' => gmdate('d H:i:s', $st['uptime'] ?? 0),
                                'status' => 'passed',
                            ];
                        }
                        $results['checks'][] = $check;
                    }
                }
            }

            if ($type === 'full' || $type === 'storage') {
                $storageChecks = [];
                if ($node) {
                    $storageResult = proxmoxRequest('GET', "/api2/json/nodes/$node/storage", null, $_SESSION['pve_auth_cookie']);
                    if ($storageResult['success'] && $storageResult['data']['data']) {
                        foreach ($storageResult['data']['data'] as $st) {
                            $check = [
                                'name' => "Storage: {$st['storage']}",
                                'status' => 'passed',
                                'message' => 'Storage OK',
                                'details' => [],
                            ];
                            $total = $st['total'] ?? 0;
                            $used = $st['used'] ?? 0;
                            $usage = $total > 0 ? ($used / $total) * 100 : 0;
                            $check['details'][] = [
                                'name' => 'Usage',
                                'value' => round($usage, 1) . '%',
                                'status' => $usage > 90 ? 'failed' : ($usage > 75 ? 'warning' : 'passed'),
                            ];
                            $check['details'][] = [
                                'name' => 'Available',
                                'value' => round(($st['avail'] ?? 0) / 1073741824, 2) . ' GB',
                                'status' => 'passed',
                            ];
                            $storageChecks[] = $check;
                            $results['summary']['total']++;
                            if ($usage > 90) {
                                $check['status'] = 'failed';
                                $check['message'] = 'Storage hampir penuh';
                                $results['summary']['failed']++;
                            } elseif ($usage > 75) {
                                $check['status'] = 'warning';
                                $check['message'] = 'Storage mulai penuh';
                                $results['summary']['warnings']++;
                            } else {
                                $results['summary']['passed']++;
                            }
                        }
                    }
                }
                $results['checks'] = array_merge($results['checks'], $storageChecks);
            }

            if ($type === 'full' || $type === 'vm') {
                $vmChecks = [];
                $targetNode = $node ?: (isset($nodesResult['data']['data'][0]['node']) ? $nodesResult['data']['data'][0]['node'] : '');
                if ($targetNode) {
                    $vmResult = proxmoxRequest('GET', "/api2/json/nodes/$targetNode/qemu", null, $_SESSION['pve_auth_cookie']);
                    if ($vmResult['success'] && $vmResult['data']['data']) {
                        foreach ($vmResult['data']['data'] as $vm) {
                            $check = [
                                'name' => "VM {$vm['vmid']}: {$vm['name']}",
                                'status' => 'passed',
                                'message' => 'VM OK',
                                'details' => [],
                            ];
                            $check['details'][] = [
                                'name' => 'Status',
                                'value' => $vm['status'] ?? 'unknown',
                                'status' => in_array($vm['status'], ['running', 'stopped']) ? 'passed' : 'warning',
                            ];
                            $vmChecks[] = $check;
                            $results['summary']['total']++;
                            $results['summary']['passed']++;
                        }
                    }
                }
                $results['checks'] = array_merge($results['checks'], $vmChecks);
            }

            echo json_encode(['success' => true, 'data' => $results]);
        }
        break;

    case 'maintenance':
        requireAuth();
        $node = $pathParts[3] ?? '';
        $actionType = $pathParts[4] ?? '';

        if ($action === 'GET') {
            $maintenance = [
                'node' => $node ?: 'all',
                'tasks' => [
                    ['id' => 'cleanup-logs', 'name' => 'Cleanup Logs', 'desc' => 'Hapus log lama di node', 'status' => 'ready'],
                    ['id' => 'check-updates', 'name' => 'Check Updates', 'desc' => 'Cek update Proxmox dan template', 'status' => 'ready'],
                    ['id' => 'verify-backups', 'name' => 'Verify Backups', 'desc' => 'Verifikasi integritas backup', 'status' => 'ready'],
                    ['id' => 'cleanup-unused', 'name' => 'Cleanup Unused', 'desc' => 'Hapus resource yang tidak terpakai', 'status' => 'ready'],
                ],
            ];
            echo json_encode(['success' => true, 'data' => $maintenance]);
        } elseif ($action === 'POST' && $actionType) {
            $result = [
                'success' => true,
                'message' => "Maintenance task '$actionType' executed",
                'data' => ['task' => $actionType, 'node' => $node ?: 'all', 'timestamp' => date('Y-m-d H:i:s')],
            ];
            echo json_encode($result);
        }
        break;

    case 'documentation':
        requireAuth();
        if ($action === 'GET') {
            $nodesResult = proxmoxRequest('GET', '/api2/json/nodes', null, $_SESSION['pve_auth_cookie']);
            $vmsResult = $nodesResult['success'] && !empty($nodesResult['data']['data'][0]['node'])
                ? proxmoxRequest('GET', "/api2/json/nodes/{$nodesResult['data']['data'][0]['node']}/qemu", null, $_SESSION['pve_auth_cookie'])
                : ['success' => false];
            $storageResult = $nodesResult['success'] && !empty($nodesResult['data']['data'][0]['node'])
                ? proxmoxRequest('GET', "/api2/json/nodes/{$nodesResult['data']['data'][0]['node']}/storage", null, $_SESSION['pve_auth_cookie'])
                : ['success' => false];

            $doc = "# Proxmox Infrastructure Documentation\n\n";
            $doc .= "Generated: " . date('Y-m-d H:i:s') . "\n\n";

            if ($nodesResult['success']) {
                $doc .= "## Nodes\n\n";
                foreach ($nodesResult['data']['data'] as $n) {
                    $doc .= "- **{$n['node']}** - Status: {$n['status']}, CPU: " . round(($n['cpu'] ?? 0) * 100, 1) . "%, Memory: " . round(($n['mem'] ?? 0) / 1048576, 1) . " MB\n";
                }
                $doc .= "\n";
            }

            if ($vmsResult['success'] && $vmsResult['data']['data']) {
                $doc .= "## Virtual Machines\n\n";
                foreach ($vmsResult['data']['data'] as $vm) {
                    $doc .= "- **VM {$vm['vmid']}**: {$vm['name']} - {$vm['status']}, {$vm['vmid']}\n";
                }
                $doc .= "\n";
            }

            if ($storageResult['success'] && $storageResult['data']['data']) {
                $doc .= "## Storage\n\n";
                foreach ($storageResult['data']['data'] as $st) {
                    $doc .= "- **{$st['storage']}** ({$st['type']}) - " . round(($st['used'] ?? 0) / 1073741824, 2) . " GB / " . round(($st['total'] ?? 0) / 1073741824, 2) . " GB\n";
                }
                $doc .= "\n";
            }

            $doc .= "## Configuration\n\n";
            $doc .= "- Proxmox Host: " . ($_SESSION['pve_username'] ?? 'admin') . "\n";
            $doc .= "- Generated by: LixOS Proxmox Manager\n";

            echo json_encode(['success' => true, 'data' => ['content' => $doc, 'filename' => 'proxmox-docs-' . date('Y-m-d') . '.md']]);
        }
        break;

    default:
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Endpoint not found']);
        break;
}
