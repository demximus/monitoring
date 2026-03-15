<?php
/**
 * config.php
 */

/**
 * CONFIG
 * 
 * @author demx <demx@demx.info>
 * @version 1.0
 */

return [
    // Email for notifications
    'admin_email' => '',

    // Email sender
    'mail_from' => '',

    // Timeout for the curl check
    'timeout' => 10,

    // SMTP Settings
    'smtp' => [
        'enabled' => false,
        'host' => '',
        'port' => 587, // 465 for SSL, 587 for TLS
        'encryption' => 'tls', // 'ssl' or 'tls'
        'username' => '',
        'password' => '', // Use an App Password if using Gmail with 2FA
    ]
];