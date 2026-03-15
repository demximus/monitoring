<?php
/**
 * api.php
 */

/**
 * API
 * 
 * @author demx <demx@demx.info>
 * @version 1.0
 */

header('Content-Type: application/json');

$dataFile = __DIR__ . '/data.json';
if (!file_exists($dataFile)) {
    file_put_contents($dataFile, json_encode([]));
}

$action = $_GET['action'] ?? 'list';

$data = json_decode(file_get_contents($dataFile), true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if ($action === 'add') {
        $url = trim($input['url'] ?? '');
        $name = trim($input['name'] ?? '');
        
        if (empty($url) || empty($name)) {
            http_response_code(400);
            echo json_encode(['error' => 'URL and Name are required']);
            exit;
        }

        $parsed = parse_url($url);
        if (!isset($parsed['scheme'])) {
            $url = 'https://' . $url; // assume https if no scheme
        }
        
        $newSite = [
            'id' => uniqid(),
            'url' => $url,
            'name' => $name,
            'status' => 'unknown',
            'last_check' => null,
            'last_code' => null,
            'response_time' => null
        ];
        
        $data[] = $newSite;
        file_put_contents($dataFile, json_encode($data, JSON_PRETTY_PRINT));
        echo json_encode(['success' => true, 'site' => $newSite]);
        exit;
    }
    
    if ($action === 'delete') {
        $id = $input['id'] ?? '';
        $data = array_filter($data, function($site) use ($id) {
            return $site['id'] !== $id;
        });
        
        $data = array_values($data); // reindex
        file_put_contents($dataFile, json_encode($data, JSON_PRETTY_PRINT));
        echo json_encode(['success' => true]);
        exit;
    }
}

if ($action === 'list') {
    echo json_encode($data);
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'Invalid action']);
