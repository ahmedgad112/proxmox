<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have a
    | conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Proxmox VE API (PVE)
    |--------------------------------------------------------------------------
    */
    'proxmox' => [
        'url' => env('PROXMOX_URL', 'https://127.0.0.1:8006/api2/json'),
        'token_id' => env('PROXMOX_TOKEN_ID'),
        'secret' => env('PROXMOX_SECRET'),
        'node' => env('PROXMOX_NODE', 'pve'),
        'timeout' => (int) env('PROXMOX_HTTP_TIMEOUT', 60),
        /** Target storage pools for full clone / disks (match your PVE storage IDs). */
        'storage_pools' => [
            'ssd' => env('PROXMOX_STORAGE_SSD', 'ceph-ssd'),
            'hdd' => env('PROXMOX_STORAGE_HDD', 'ceph-hdd'),
            'local' => env('PROXMOX_STORAGE_LOCAL', 'local-lvm'),
        ],
        /** Source template VMIDs on the node (QEMU / LXC). */
        'templates' => [
            'qemu' => [
                'ubuntu' => (int) env('PROXMOX_TEMPLATE_QEMU_UBUNTU', 9000),
                'debian' => (int) env('PROXMOX_TEMPLATE_QEMU_DEBIAN', 9001),
                'windows' => (int) env('PROXMOX_TEMPLATE_QEMU_WINDOWS', 9002),
            ],
            'lxc' => [
                'ubuntu' => (int) env('PROXMOX_TEMPLATE_LXC_UBUNTU', 9010),
                'debian' => (int) env('PROXMOX_TEMPLATE_LXC_DEBIAN', 9011),
                'windows' => (int) env('PROXMOX_TEMPLATE_LXC_WINDOWS', 9012),
            ],
        ],
        /** Disk interface to resize after clone (depends on template). */
        'provision_disk_qemu' => env('PROXMOX_PROVISION_DISK_QEMU', 'scsi0'),
        'provision_disk_lxc' => env('PROXMOX_PROVISION_DISK_LXC', 'rootfs'),
    ],

];
