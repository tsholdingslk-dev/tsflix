<?php
// admin/fetch_bunny_videos.php
// Fetches all videos from the user's Bunny.net Stream Library.
// Called via AJAX from the admin dashboard.

session_start();
require_once '../config.php';
require_once '../database.php';

header('Content-Type: application/json');

$db = new Database();
$user = $db->selectOne("SELECT * FROM users WHERE id = :id", ['id' => $_SESSION['user_id']]);

if (!$user || $user['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// --- Bunny.net Configuration ---
$BUNNY_API_KEY    = 'f352ad7c-7098-469e-a02fb72667ab-fca8-4277';
$BUNNY_LIBRARY_ID = '622673';
$BUNNY_CDN_HOSTNAME = 'iframe.mediadelivery.net'; // Standard Bunny embed hostname

// GET action
$action = $_GET['action'] ?? 'list';

if ($action === 'list') {
    // Fetch video list from Bunny Stream
    $page     = intval($_GET['page'] ?? 1);
    $perPage  = 50;
    $itemsUrl = "https://video.bunnycdn.com/library/{$BUNNY_LIBRARY_ID}/videos?page={$page}&itemsPerPage={$perPage}&orderBy=date";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $itemsUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "AccessKey: {$BUNNY_API_KEY}",
        "accept: application/json"
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        echo json_encode(['success' => false, 'message' => "Bunny API Error (HTTP {$httpCode}): {$response}"]);
        exit;
    }

    $data = json_decode($response, true);
    $videos = $data['items'] ?? [];

    // Build array with embed URLs
    $result = [];
    foreach ($videos as $v) {
        $guid     = $v['guid'];
        $embedUrl = "https://{$BUNNY_CDN_HOSTNAME}/embed/{$BUNNY_LIBRARY_ID}/{$guid}";
        $thumbUrl = "https://vz-{$BUNNY_LIBRARY_ID}.b-cdn.net/{$guid}/thumbnail.jpg";

        $result[] = [
            'guid'        => $guid,
            'title'       => $v['title'] ?? 'Untitled',
            'duration'    => $v['length'] ?? 0,
            'embed_url'   => $embedUrl,
            'thumb_url'   => $thumbUrl,
            'created_at'  => $v['dateUploaded'] ?? '',
            'views'       => $v['views'] ?? 0,
        ];
    }

    echo json_encode([
        'success'     => true,
        'videos'      => $result,
        'total'       => $data['totalItems'] ?? count($result),
        'current_page'=> $page,
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action']);
exit;
