<?php
return [
    'proxmox' => [
        'host' => 'https://YOUR_PROXMOX_IP:8006',
        'username' => 'root@pam',
        'password' => 'YOUR_PASSWORD',
        'realm' => 'pam',
        'verify_ssl' => false,
        'timeout' => 30,
    ],
    'session' => [
        'name' => 'proxmox_manager_session',
        'lifetime' => 3600,
    ],
    'app' => [
        'name' => 'LixOS Proxmox Manager',
        'version' => '1.0.0',
    ],
];
