<?php
session_start();
header('Content-Type: application/json');

$dbFile = __DIR__ . '/data/db.json';
$uploadDir = __DIR__ . '/uploads/';
$ADMIN_PASSCODE = "kingfresh2026";

if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}
if (!file_exists(dirname($dbFile))) {
    mkdir(dirname($dbFile), 0755, true);
}
if (!file_exists($dbFile)) {
    file_put_contents($dbFile, json_encode(['songs' => [], 'news' => [], 'artists' => []], JSON_PRETTY_PRINT));
}

function readDB($file) {
    $content = file_get_contents($file);
    $data = json_decode($content, true);
    if (!is_array($data)) {
        $data = ['songs' => [], 'news' => [], 'artists' => []];
    }
    return $data;
}

function writeDB($file, $data) {
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function handleUpload($fileInputName, $uploadDir, $allowedTypes) {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $tmpName = $_FILES[$fileInputName]['tmp_name'];
    $origName = basename($_FILES[$fileInputName]['name']);
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    
    if (!in_array($ext, $allowedTypes)) {
        return false;
    }
    
    $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
    $dest = $uploadDir . $safeName;
    if (move_uploaded_file($tmpName, $dest)) {
        return 'uploads/' . $safeName;
    }
    return false;
}

$action = $_REQUEST['action'] ?? '';

if ($action === 'get_all') {
    echo json_encode(['status' => 'success', 'data' => readDB($dbFile), 'isAdmin' => ($_SESSION['is_admin'] ?? false)]);
    exit;
}

if ($action === 'admin_login') {
    $pass = $_POST['password'] ?? '';
    if ($pass === $ADMIN_PASSCODE) {
        $_SESSION['is_admin'] = true;
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Incorrect admin password.']);
    }
    exit;
}

if ($action === 'admin_logout') {
    $_SESSION['is_admin'] = false;
    echo json_encode(['status' => 'success']);
    exit;
}

if ($action === 'increment_stat') {
    $id = intval($_POST['id'] ?? 0);
    $type = $_POST['type'] ?? 'streams';
    $db = readDB($dbFile);
    foreach ($db['songs'] as &$song) {
        if ($song['id'] == $id) {
            if ($type === 'downloads') {
                $song['downloads'] = ($song['downloads'] ?? 0) + 1;
            } else {
                $song['streams'] = ($song['streams'] ?? 0) + 1;
            }
            break;
        }
    }
    writeDB($dbFile, $db);
    echo json_encode(['status' => 'success']);
    exit;
}

// Protected Admin Routes
if (!($_SESSION['is_admin'] ?? false)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized. Please log in as Admin first.']);
    exit;
}

if ($action === 'add_song') {
    $title = trim($_POST['title'] ?? '');
    $artist = trim($_POST['artist'] ?? '');
    $genre = trim($_POST['genre'] ?? 'Afrobeats');

    if (!$title || !$artist) {
        echo json_encode(['status' => 'error', 'message' => 'Title and Artist are required.']);
        exit;
    }

    $audioPath = handleUpload('audioFile', $uploadDir, ['mp3', 'wav', 'ogg', 'm4a']);
    if (!$audioPath) {
        echo json_encode(['status' => 'error', 'message' => 'Valid audio file (MP3, WAV, M4A, OGG) is required.']);
        exit;
    }

    $coverPath = handleUpload('coverFile', $uploadDir, ['jpg', 'jpeg', 'png', 'webp', 'gif']);
    if ($coverPath === false || $coverPath === null) {
        $coverPath = "https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&w=600&q=80";
    }

    $db = readDB($dbFile);
    $newSong = [
        'id' => time() . rand(10, 99),
        'title' => $title,
        'artist' => $artist,
        'genre' => $genre,
        'cover' => $coverPath,
        'audioFile' => $audioPath,
        'streams' => 1,
        'downloads' => 0
    ];
    array_unshift($db['songs'], $newSong);
    writeDB($dbFile, $db);

    echo json_encode(['status' => 'success', 'song' => $newSong]);
    exit;
}

if ($action === 'delete_song') {
    $id = $_POST['id'] ?? '';
    $db = readDB($dbFile);
    $updated = [];
    foreach ($db['songs'] as $song) {
        if ((string)$song['id'] === (string)$id) {
            if (strpos($song['audioFile'], 'uploads/') === 0 && file_exists(__DIR__ . '/' . $song['audioFile'])) {
                @unlink(__DIR__ . '/' . $song['audioFile']);
            }
            if (strpos($song['cover'], 'uploads/') === 0 && file_exists(__DIR__ . '/' . $song['cover'])) {
                @unlink(__DIR__ . '/' . $song['cover']);
            }
            continue;
        }
        $updated[] = $song;
    }
    $db['songs'] = $updated;
    writeDB($dbFile, $db);
    echo json_encode(['status' => 'success']);
    exit;
}

if ($action === 'add_news') {
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'GHANA ENTERTAINMENT');
    $snippet = trim($_POST['snippet'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if (!$title || !$content) {
        echo json_encode(['status' => 'error', 'message' => 'Title and content are required.']);
        exit;
    }

    $imgPath = handleUpload('imgFile', $uploadDir, ['jpg', 'jpeg', 'png', 'webp', 'gif']);
    if ($imgPath === false || $imgPath === null) {
        $imgPath = "https://images.unsplash.com/photo-1511671782779-c97d3d27a1d4?auto=format&fit=crop&w=600&q=80";
    }

    $db = readDB($dbFile);
    $newArticle = [
        'id' => time() . rand(10, 99),
        'title' => $title,
        'category' => $category,
        'author' => 'Boligeria Editor',
        'date' => date('F j, Y'),
        'img' => $imgPath,
        'snippet' => $snippet ?: substr($content, 0, 140) . '...',
        'content' => $content
    ];
    array_unshift($db['news'], $newArticle);
    writeDB($dbFile, $db);

    echo json_encode(['status' => 'success', 'article' => $newArticle]);
    exit;
}

if ($action === 'delete_news') {
    $id = $_POST['id'] ?? '';
    $db = readDB($dbFile);
    $updated = [];
    foreach ($db['news'] as $article) {
        if ((string)$article['id'] === (string)$id) {
            if (strpos($article['img'], 'uploads/') === 0 && file_exists(__DIR__ . '/' . $article['img'])) {
                @unlink(__DIR__ . '/' . $article['img']);
            }
            continue;
        }
        $updated[] = $article;
    }
    $db['news'] = $updated;
    writeDB($dbFile, $db);
    echo json_encode(['status' => 'success']);
    exit;
}

if ($action === 'add_artist') {
    $name = trim($_POST['name'] ?? '');
    $genre = trim($_POST['genre'] ?? 'AFROBEATS ARTIST');
    $bio = trim($_POST['bio'] ?? '');

    if (!$name || !$bio) {
        echo json_encode(['status' => 'error', 'message' => 'Artist name and bio are required.']);
        exit;
    }

    $imgPath = handleUpload('imgFile', $uploadDir, ['jpg', 'jpeg', 'png', 'webp', 'gif']);
    if ($imgPath === false || $imgPath === null) {
        $imgPath = "https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=600&q=80";
    }

    $db = readDB($dbFile);
    $newArtist = [
        'id' => time() . rand(10, 99),
        'name' => $name,
        'genre' => $genre,
        'img' => $imgPath,
        'bio' => $bio,
        'socials' => [
            'facebook' => 'https://facebook.com',
            'instagram' => 'https://instagram.com'
        ]
    ];
    $db['artists'][] = $newArtist;
    writeDB($dbFile, $db);

    echo json_encode(['status' => 'success', 'artist' => $newArtist]);
    exit;
}

if ($action === 'delete_artist') {
    $id = $_POST['id'] ?? '';
    $db = readDB($dbFile);
    $updated = [];
    foreach ($db['artists'] as $artist) {
        if ((string)$artist['id'] === (string)$id) {
            if (strpos($artist['img'], 'uploads/') === 0 && file_exists(__DIR__ . '/' . $artist['img'])) {
                @unlink(__DIR__ . '/' . $artist['img']);
            }
            continue;
        }
        $updated[] = $artist;
    }
    $db['artists'] = $updated;
    writeDB($dbFile, $db);
    echo json_encode(['status' => 'success']);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
