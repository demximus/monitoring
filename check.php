<?php
/**
 * check.php
 */

/**
 * CHECK
 * 
 * @author demx <demx@demx.info>
 * @version 1.0
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/lib/Exception.php';
require __DIR__ . '/lib/PHPMailer.php';
require __DIR__ . '/lib/SMTP.php';
$dataFile = __DIR__ . '/data.json';
$configFile = __DIR__ . '/config.php';

if (!file_exists($configFile)) {
    die("Configuration file not found.\n");
}
$config = require $configFile;

if (!file_exists($dataFile)) {
    die("Data file not found. Add some sites via the dashboard first.\n");
}

$sites = json_decode(file_get_contents($dataFile), true);

if (empty($sites)) {
    die("No sites to monitor.\n");
}

$mh = curl_multi_init();
$handles = [];
$faviconDir = __DIR__ . '/favicons';
if (!is_dir($faviconDir)) {
    mkdir($faviconDir, 0755, true);
}

foreach ($sites as $i => $site) {
    if (empty($site['url'])) continue;
    
    $ch = curl_init($site['url']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // Request header only initially
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, $config['timeout']);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    
    // Set a common user agent
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Simple Monitor/1.0');

    curl_multi_add_handle($mh, $ch);
    $handles[$i] = $ch;
}

$active = null;
do {
    $mrc = curl_multi_exec($mh, $active);
} while ($mrc == CURLM_CALL_MULTI_PERFORM);

while ($active && $mrc == CURLM_OK) {
    if (curl_multi_select($mh) != -1) {
        do {
            $mrc = curl_multi_exec($mh, $active);
        } while ($mrc == CURLM_CALL_MULTI_PERFORM);
    }
}

$changes = false;

// Handle the results
$retryHandles = [];

foreach ($handles as $i => $ch) {
    if (!isset($sites[$i])) continue;

    $info = curl_getinfo($ch);
    $error = curl_error($ch);
    $code = $info['http_code'];
    
    // Check if HEAD request failed (e.g. 405 Method Not Allowed, 404 Not Found, 403 Forbidden, or 0 response)
    // Some poorly configured servers (like Bitrix/Nginx often) return 404 or 403 for HEAD requests but 200 for GET.
    if (in_array($code, [403, 404, 405]) || ($code === 0 && empty($error))) {
        // We will retry this with a GET request
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
        
        $retryCh = curl_init($sites[$i]['url']);
        curl_setopt($retryCh, CURLOPT_RETURNTRANSFER, true);
        // GET request this time (NOBODY is false)
        curl_setopt($retryCh, CURLOPT_TIMEOUT, $config['timeout']);
        curl_setopt($retryCh, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($retryCh, CURLOPT_MAXREDIRS, 5);
        curl_setopt($retryCh, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($retryCh, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($retryCh, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Simple Monitor/1.0');
        
        $retryHandles[$i] = $retryCh;
        continue;
    }
    $time = round($info['total_time'] * 1000); // in ms
    
    $prevStatus = $sites[$i]['status'] ?? 'unknown';
    // Consider 2xx and 3xx as UP. Sometimes 401 is expected but let's assume standard public sites.
    $newStatus = ($code >= 200 && $code < 400) ? 'up' : 'down';
    
    $sites[$i]['last_code'] = $code;
    $sites[$i]['last_check'] = date('H:i:s d.m.Y');
    $sites[$i]['response_time'] = $time;
    $sites[$i]['status'] = $newStatus;
    
    if ($prevStatus !== 'down' && $newStatus === 'down') {
        $subject = "🔴 MONITOR ALERT: Site DOWN - " . $sites[$i]['name'];
        $message = "Your site is unreachable.\n\n"
                 . "Name: {$sites[$i]['name']}\n"
                 . "URL: {$sites[$i]['url']}\n"
                 . "HTTP Code: $code\n"
                 . "Error: $error\n"
                 . "Time: {$sites[$i]['last_check']}\n";
                 
        sendMail($config, $subject, $message);
    }
    
    if ($prevStatus === 'down' && $newStatus === 'up') {
        $subject = "🟢 MONITOR INFO: Site RECOVERED - " . $sites[$i]['name'];
        $message = "Your site is back online.\n\n"
                 . "Name: {$sites[$i]['name']}\n"
                 . "URL: {$sites[$i]['url']}\n"
                 . "HTTP Code: $code\n"
                 . "Time: {$sites[$i]['last_check']}\n";
                 
        sendMail($config, $subject, $message);
    }
    
    curl_multi_remove_handle($mh, $ch);
    curl_close($ch);
    $changes = true;
    
    // Fetch favicon optionally
    $host = parse_url($sites[$i]['url'], PHP_URL_HOST);
    if ($host) {
        $faviconPath = $faviconDir . '/' . md5($host) . '.png';
        if (!file_exists($faviconPath) || time() - filemtime($faviconPath) > 86400 * 7) { // refresh weekly
            $favUrl = "https://www.google.com/s2/favicons?domain={$host}&sz=64";
            $favData = @file_get_contents($favUrl);
            if ($favData) {
                file_put_contents($faviconPath, $favData);
            }
        }
        
        if (file_exists($faviconPath) && filesize($faviconPath) > 0) {
            $sites[$i]['favicon'] = 'favicons/' . md5($host) . '.png';
        } else {
            unset($sites[$i]['favicon']);
        }
    }

}
curl_multi_close($mh);


if (!empty($retryHandles)) {
    $retryMh = curl_multi_init();
    foreach ($retryHandles as $retryCh) {
        curl_multi_add_handle($retryMh, $retryCh);
    }
    
    $active = null;
    do {
        $mrc = curl_multi_exec($retryMh, $active);
    } while ($mrc == CURLM_CALL_MULTI_PERFORM);

    while ($active && $mrc == CURLM_OK) {
        if (curl_multi_select($retryMh) != -1) {
            do {
                $mrc = curl_multi_exec($retryMh, $active);
            } while ($mrc == CURLM_CALL_MULTI_PERFORM);
        }
    }

    foreach ($retryHandles as $i => $ch) {
        $info = curl_getinfo($ch);
        $error = curl_error($ch);
        $code = $info['http_code'];
        $time = round($info['total_time'] * 1000); // in ms
        
        $prevStatus = $sites[$i]['status'] ?? 'unknown';
        $newStatus = ($code >= 200 && $code < 400) ? 'up' : 'down';
        
        $sites[$i]['last_code'] = $code;
        $sites[$i]['last_check'] = date('H:i:s d.m.Y');
        $sites[$i]['response_time'] = $time;
        $sites[$i]['status'] = $newStatus;
        
        if ($prevStatus !== 'down' && $newStatus === 'down') {
            $subject = "🔴 MONITOR ALERT: Site DOWN - " . $sites[$i]['name'];
            $message = "Your site is unreachable.\n\n"
                     . "Name: {$sites[$i]['name']}\n"
                     . "URL: {$sites[$i]['url']}\n"
                     . "HTTP Code: $code\n"
                     . "Error: $error\n"
                     . "Time: {$sites[$i]['last_check']}\n";
                     
            sendMail($config, $subject, $message);
        }
        
        if ($prevStatus === 'down' && $newStatus === 'up') {
            $subject = "🟢 MONITOR INFO: Site RECOVERED - " . $sites[$i]['name'];
            $message = "Your site is back online.\n\n"
                     . "Name: {$sites[$i]['name']}\n"
                     . "URL: {$sites[$i]['url']}\n"
                     . "HTTP Code: $code\n"
                     . "Time: {$sites[$i]['last_check']}\n";
                     
            sendMail($config, $subject, $message);
        }
        
        curl_multi_remove_handle($retryMh, $ch);
        curl_close($ch);
        $changes = true;
        
        // Fetch favicon optionally
        $host = parse_url($sites[$i]['url'], PHP_URL_HOST);
        if ($host) {
            $faviconPath = $faviconDir . '/' . md5($host) . '.png';
            if (!file_exists($faviconPath) || time() - filemtime($faviconPath) > 86400 * 7) { // refresh weekly
                $favUrl = "https://www.google.com/s2/favicons?domain={$host}&sz=64";
                $favData = @file_get_contents($favUrl);
                if ($favData) {
                    file_put_contents($faviconPath, $favData);
                }
            }
            
            if (file_exists($faviconPath) && filesize($faviconPath) > 0) {
                $sites[$i]['favicon'] = 'favicons/' . md5($host) . '.png';
            } else {
                unset($sites[$i]['favicon']);
            }
        }
    }
    curl_multi_close($retryMh);
}


if ($changes) {
    file_put_contents($dataFile, json_encode($sites, JSON_PRETTY_PRINT));
}

echo "Check completed at " . date('H:i:s d.m.Y') . "\n";

/**
 * Send email using PHPMailer with SMTP configuration or fallback to local mail()
 */
function sendMail($config, $subject, $message) {
    if (!empty($config['smtp']) && !empty($config['smtp']['enabled'])) {
        $mail = new PHPMailer(true);
        try {
            // Server settings
            $mail->SMTPDebug  = \PHPMailer\PHPMailer\SMTP::DEBUG_SERVER;
            $mail->Timeout    = 10;
            $mail->isSMTP();
            $mail->Host       = $config['smtp']['host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $config['smtp']['username'];
            $mail->Password   = $config['smtp']['password'];
            $mail->SMTPSecure = $config['smtp']['encryption'];
            $mail->Port       = $config['smtp']['port'];
            
            // Allow self-signed certs (useful for some local dev environments)
            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );

            // Recipients
            $mail->setFrom($config['mail_from'], 'Uptime Monitor');
            $mail->addAddress($config['admin_email']);

            // Content
            $mail->isHTML(false);
            $mail->Subject = $subject;
            $mail->Body    = $message;

            $mail->send();
        } catch (Exception $e) {
            echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}\n";
        }
    } else {
        // Fallback to builtin PHP mail
        $headers = "From: " . $config['mail_from'] . "\r\n";
        mail($config['admin_email'], $subject, $message, $headers);
    }
}
