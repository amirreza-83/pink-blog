<?php
// ============================================================
// pink blog - version 1.0 PB amirreza83
// ============================================================

// ========== Database setting ==========
define('DB_HOST', 'localhost');
define('DB_NAME', 'blog83');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');
// ========== admin account ==========
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', '123456');
// ========== seo setting ==========
define('SITE_NAME', 'AmirReza83');
define('SITE_DESCRIPTION', 'AmirReza83 - Professional blog about technology, programming and digital world');
define('SITE_KEYWORDS', 'AmirReza83, blog, technology, programming, digital, anime, minecraft, minestar');
define('SITE_AUTHOR', 'AmirReza83');
define('SITE_URL', 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']));
// ========== upload setting ==========
define('UPLOAD_DIR', 'uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024);
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']);
// ========== Session Security Settings ==========
define('SESSION_TIMEOUT', 3600);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900);
// ========== start session ==========
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0);
    ini_set('session.cookie_samesite', 'Strict');
    session_start();
}
// ========== upload folder ==========
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
    file_put_contents(UPLOAD_DIR . 'index.html', '');
    file_put_contents(UPLOAD_DIR . '.htaccess', "Options -Indexes\n<FilesMatch \"\.(php|phtml|php3|php4|php5|php7|phps|cgi|pl|asp|aspx|jsp|py|rb|sh)$\">\n    Order Deny,Allow\n    Deny from all\n</FilesMatch>");
}
// ========== database connection ==========
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die('❌ Database connection error.');
}
// ========== create db structure ==========
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS posts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        image VARCHAR(500) NOT NULL,
        excerpt VARCHAR(255) NOT NULL,
        content LONGTEXT NOT NULL,
        seo_title VARCHAR(255) DEFAULT NULL,
        seo_description VARCHAR(300) DEFAULT NULL,
        seo_keywords VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_created (created_at DESC)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (PDOException $e) {}
// ========== create login attempts table ==========
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(45) NOT NULL,
        attempt_time INT NOT NULL,
        INDEX idx_ip_time (ip, attempt_time)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
} catch (PDOException $e) {}
// ========== seo functions ==========
function generateSeoTitle($excerpt, $id) {
    $cleanExcerpt = trim(htmlspecialchars_decode(strip_tags($excerpt)));
    if (empty($cleanExcerpt)) {
        return SITE_NAME . ' - Article #' . $id;
    }
    return $cleanExcerpt . ' | ' . SITE_NAME;
}
function generateSeoDescription($content, $excerpt, $maxLength = 150) {
    $text = strip_tags($content);
    $text = htmlspecialchars_decode($text);
    $text = trim(preg_replace('/\s+/', ' ', $text));

    if (strlen($text) > $maxLength) {
        $text = substr($text, 0, $maxLength) . '...';
    }

    if (empty($text)) {
        $text = SITE_DESCRIPTION;
    }

    return $text;
}
function generateSeoKeywords($excerpt, $content) {
    $keywords = [SITE_NAME, 'AmirReza83', 'blog'];
    $words = explode(' ', strtolower($excerpt));
    $words = array_merge($words, explode(' ', strtolower(strip_tags($content))));

    $importantWords = ['programming', 'technology', 'digital', 'web', 'development', 'php', 'seo', 'code', 'design'];
    foreach ($importantWords as $word) {
        if (strpos(strtolower($excerpt . $content), $word) !== false) {
            $keywords[] = $word;
        }
    }

    $keywords = array_unique($keywords);
    $keywords = array_slice($keywords, 0, 10);
    return implode(', ', $keywords);
}
// ========== security functions ==========
function sanitizeInput($data) {
    $data = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $data);
    $data = preg_replace('/on\w+="[^"]*"/i', '', $data);
    $data = preg_replace('/on\w+=\'[^\']*\'/i', '', $data);
    $data = preg_replace('/javascript:/i', '', $data);
    return strip_tags($data, '<p><br><strong><b><em><i><u><span><div><h1><h2><h3><h4><h5><h6><a><ul><ol><li><blockquote><code><pre><hr><img>');
}
function validatePost($excerpt, $content) {
    $errors = [];
    if (empty($excerpt)) $errors[] = 'Excerpt cannot be empty.';
    if (empty($content)) $errors[] = 'Content cannot be empty.';
    if (strlen($excerpt) > 255) $errors[] = 'Excerpt too long.';
    if (strlen($content) > 100000) $errors[] = 'Content too long.';
    return $errors;
}
// ========== img upload functions ==========
function uploadImage($file) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload error.'];
    }

    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'error' => 'File too large (max 5MB).'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml'];
    if (!in_array($mimeType, $allowedMimes)) {
        return ['success' => false, 'error' => 'Invalid file type.'];
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ALLOWED_EXTENSIONS)) {
        return ['success' => false, 'error' => 'Invalid file extension.'];
    }

    $filename = time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $filepath = UPLOAD_DIR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => false, 'error' => 'Failed to save file.'];
    }

    return ['success' => true, 'path' => $filepath];
}
// ========== Database Functions with SEO ==========
function getPosts($pdo, $limit = null, $offset = 0) {
    try {
        $sql = "SELECT * FROM posts ORDER BY created_at DESC, id DESC";
        if ($limit !== null) {
            $sql .= " LIMIT :limit OFFSET :offset";
        }
        $stmt = $pdo->prepare($sql);
        if ($limit !== null) {
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}
function getTotalPosts($pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM posts");
        return (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}
function getPostById($pdo, $id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    } catch (PDOException $e) {
        return null;
    }
}
function addPost($pdo, $image, $excerpt, $content, $seo_title = null, $seo_description = null, $seo_keywords = null) {
    try {
        $errors = validatePost($excerpt, $content);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $excerpt = htmlspecialchars(trim($excerpt), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $content = sanitizeInput(trim($content));

        if (empty($seo_title)) {
            $seo_title = generateSeoTitle($excerpt, 0);
        }
        if (empty($seo_description)) {
            $seo_description = generateSeoDescription($content, $excerpt);
        }
        if (empty($seo_keywords)) {
            $seo_keywords = generateSeoKeywords($excerpt, $content);
        }

        $stmt = $pdo->prepare("INSERT INTO posts (image, excerpt, content, seo_title, seo_description, seo_keywords)
                               VALUES (:image, :excerpt, :content, :seo_title, :seo_description, :seo_keywords)");
        $stmt->bindValue(':image', $image, PDO::PARAM_STR);
        $stmt->bindValue(':excerpt', $excerpt, PDO::PARAM_STR);
        $stmt->bindValue(':content', $content, PDO::PARAM_STR);
        $stmt->bindValue(':seo_title', $seo_title, PDO::PARAM_STR);
        $stmt->bindValue(':seo_description', $seo_description, PDO::PARAM_STR);
        $stmt->bindValue(':seo_keywords', $seo_keywords, PDO::PARAM_STR);
        $stmt->execute();

        return ['success' => true, 'id' => $pdo->lastInsertId()];
    } catch (PDOException $e) {
        return ['success' => false, 'errors' => ['Database error: ' . $e->getMessage()]];
    }
}

function deletePost($pdo, $id) {
    try {
        $stmt = $pdo->prepare("SELECT image FROM posts WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $post = $stmt->fetch();
        if ($post && !empty($post['image'])) {
            $imagePath = $post['image'];
            if (strpos($imagePath, UPLOAD_DIR) === 0 && file_exists($imagePath)) {
                if (@unlink($imagePath)) {
                }
            }
        }
        $stmt = $pdo->prepare("DELETE FROM posts WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return ['success' => true];
    } catch (PDOException $e) {
        return ['success' => false, 'errors' => ['Delete error: ' . $e->getMessage()]];
    }
}

function resetDemoPosts($pdo) {
    try {
        $stmt = $pdo->query("SELECT image FROM posts WHERE image LIKE '" . UPLOAD_DIR . "%'");
        while ($row = $stmt->fetch()) {
            $imagePath = $row['image'];
            if (file_exists($imagePath)) {
                @unlink($imagePath);
            }
        }
        $pdo->exec("DELETE FROM posts");
        $demoPosts = [
            ['image' => 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="500" height="500" viewBox="0 0 500 500"%3E%3Crect width="500" height="500" fill="%23f3d3e0"/%3E%3Ctext x="150" y="280" font-family="Courier" font-size="50" fill="%23b3416b"%3E🌸 1%3C/text%3E%3C/svg%3E', 'excerpt' => 'AmirReza83 - First Post', 'content' => '<h3>✦ Welcome to AmirReza83 Blog</h3><p class="align-center"><span class="bold">AmirReza83</span> is the best blog for <a href="#" class="link">technology</a></p><p class="align-right">AmirReza83 - Professional Content</p><p>Follow AmirReza83 for more updates</p>'],
            ['image' => 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="500" height="500" viewBox="0 0 500 500"%3E%3Crect width="500" height="500" fill="%23ecc7d8"/%3E%3Ctext x="150" y="280" font-family="Courier" font-size="50" fill="%238f3b5a"%3E🍬 2%3C/text%3E%3C/svg%3E', 'excerpt' => 'AmirReza83 - Programming Tips', 'content' => '<p class="align-right"><span style="font-size:1.8rem;">✨ AmirReza83 Programming</span></p><p class="align-left">Follow <span style="font-weight:bold;">AmirReza83</span> for coding tips and <a href="#">tutorials</a></p>'],
            ['image' => 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="500" height="500" viewBox="0 0 500 500"%3E%3Crect width="500" height="500" fill="%23f7dbe6"/%3E%3Ctext x="150" y="280" font-family="Courier" font-size="50" fill="%23b35a7a"%3E🧁 3%3C/text%3E%3C/svg%3E', 'excerpt' => 'AmirReza83 - Digital World', 'content' => '<p class="align-center"><span style="font-size:2rem;">💗 AmirReza83 Digital</span></p><p class="align-left">Visit <span class="bold">AmirReza83</span> for <a href="#">digital content</a></p>'],
        ];

        $stmt = $pdo->prepare("INSERT INTO posts (image, excerpt, content, seo_title, seo_description, seo_keywords)
                               VALUES (:image, :excerpt, :content, :seo_title, :seo_description, :seo_keywords)");
        foreach ($demoPosts as $post) {
            $seo_title = generateSeoTitle($post['excerpt'], 1);
            $seo_description = generateSeoDescription($post['content'], $post['excerpt']);
            $seo_keywords = generateSeoKeywords($post['excerpt'], $post['content']);

            $stmt->bindValue(':image', $post['image'], PDO::PARAM_STR);
            $stmt->bindValue(':excerpt', $post['excerpt'], PDO::PARAM_STR);
            $stmt->bindValue(':content', $post['content'], PDO::PARAM_STR);
            $stmt->bindValue(':seo_title', $seo_title, PDO::PARAM_STR);
            $stmt->bindValue(':seo_description', $seo_description, PDO::PARAM_STR);
            $stmt->bindValue(':seo_keywords', $seo_keywords, PDO::PARAM_STR);
            $stmt->execute();
        }
        return ['success' => true];
    } catch (PDOException $e) {
        return ['success' => false, 'errors' => ['Reset error: ' . $e->getMessage()]];
    }
}

// ========== CSRF token ==========
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token']) || empty($_SESSION['csrf_token_time']) || (time() - $_SESSION['csrf_token_time'] > 1800)) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return !empty($_SESSION['csrf_token']) && !empty($token) && hash_equals($_SESSION['csrf_token'], $token);
}

// ========== Advanced Login Functions ==========
function checkLoginAttempts($pdo) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $now = time();
    $windowStart = $now - LOGIN_LOCKOUT_TIME;

    // حذف رکوردهای قدیمی
    $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE attempt_time < :time");
    $stmt->execute([':time' => $windowStart]);

    // شمارش تلاش‌های اخیر
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip = :ip AND attempt_time > :time");
    $stmt->execute([':ip' => $ip, ':time' => $windowStart]);
    $count = (int) $stmt->fetchColumn();

    return $count < MAX_LOGIN_ATTEMPTS;
}

function logLoginAttempt($pdo) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt = $pdo->prepare("INSERT INTO login_attempts (ip, attempt_time) VALUES (:ip, :time)");
    $stmt->execute([':ip' => $ip, ':time' => time()]);
}

function isSessionValid() {
    if (!isset($_SESSION['login_time'])) {
        return false;
    }
    $elapsed = time() - $_SESSION['login_time'];
    if ($elapsed > SESSION_TIMEOUT) {
        return false;
    }
    $currentIP = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!isset($_SESSION['login_ip']) || $_SESSION['login_ip'] !== $currentIP) {
        return false;
    }
    $currentUA = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (!isset($_SESSION['login_user_agent']) || $_SESSION['login_user_agent'] !== $currentUA) {
        return false;
    }
    return true;
}

function regenerateSession() {
    session_regenerate_id(true);
    $_SESSION['login_time'] = time();
}

// ========== Login management ==========
$isAdmin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
if ($isAdmin && !isSessionValid()) {
    session_destroy();
    $isAdmin = false;
    header('Location: ?session_expired=1');
    exit;
}


if (isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    if (!checkLoginAttempts($pdo)) {
        $loginError = '❌ Too many login attempts. Please wait 15 minutes.';
    } elseif ($username === ADMIN_USERNAME && hash_equals($password, ADMIN_PASSWORD)) {
        logLoginAttempt($pdo);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['login_time'] = time();
        $_SESSION['login_ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
        $_SESSION['login_user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        regenerateSession();
        header('Location: ?admin=1');
        exit;
    } else {
        logLoginAttempt($pdo);
        $loginError = '❌ Invalid username or password.';
        $remaining = MAX_LOGIN_ATTEMPTS - getRemainingAttempts($pdo);
        if ($remaining > 0) {
            $loginError .= ' (' . $remaining . ' attempts remaining)';
        }
    }
}

function getRemainingAttempts($pdo) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $now = time();
    $windowStart = $now - LOGIN_LOCKOUT_TIME;

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip = :ip AND attempt_time > :time");
    $stmt->execute([':ip' => $ip, ':time' => $windowStart]);
    $count = (int) $stmt->fetchColumn();

    return max(0, MAX_LOGIN_ATTEMPTS - $count);
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ?logged_out=1');
    exit;
}

// ========== Forms processing ==========
$message = '';
$messageType = 'success';
$uploadError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdmin) {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $message = '❌ Security validation failed!';
        $messageType = 'error';
    } else {
        $imagePath = '';
        $isImageUploaded = false;

        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = uploadImage($_FILES['image_file']);
            if ($uploadResult['success']) {
                $imagePath = $uploadResult['path'];
                $isImageUploaded = true;
            } else {
                $uploadError = $uploadResult['error'];
            }
        }

        if (empty($imagePath)) {
            $imagePath = trim($_POST['image_url'] ?? '');
            if (empty($imagePath)) {
                $imagePath = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="500" height="500"%3E%3Crect width="500" height="500" fill="%23f0ceda"/%3E%3Ctext x="150" y="280" font-size="44" fill="%23b35a7a"%3E📸 new%3C/text%3E%3C/svg%3E';
            }
        }

        if (isset($_POST['action']) && $_POST['action'] === 'add_post') {
            $excerpt = trim($_POST['excerpt'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $seo_title = trim($_POST['seo_title'] ?? '');
            $seo_description = trim($_POST['seo_description'] ?? '');
            $seo_keywords = trim($_POST['seo_keywords'] ?? '');

            $result = addPost($pdo, $imagePath, $excerpt, $content, $seo_title, $seo_description, $seo_keywords);
            if ($result['success']) {
                $message = '✅ Post added successfully!' . ($isImageUploaded ? ' (image uploaded)' : '');
                $messageType = 'success';
            } else {
                $message = '❌ ' . implode(' ', $result['errors']);
                $messageType = 'error';
                if ($isImageUploaded && file_exists($imagePath)) {
                    @unlink($imagePath);
                }
            }
        }

        if (isset($_POST['action']) && $_POST['action'] === 'delete_post') {
            $id = intval($_POST['post_id'] ?? 0);
            if ($id > 0) {
                $result = deletePost($pdo, $id);
                if ($result['success']) {
                    $message = '✅ Post deleted successfully!';
                    $messageType = 'success';
                } else {
                    $message = '❌ Error deleting post.';
                    $messageType = 'error';
                }
            }
        }

        if (isset($_POST['action']) && $_POST['action'] === 'reset_demo') {
            $result = resetDemoPosts($pdo);
            if ($result['success']) {
                $message = '↺ Posts reset to demo!';
                $messageType = 'success';
            } else {
                $message = '❌ ' . implode(' ', $result['errors']);
                $messageType = 'error';
            }
        }
    }
}

// ========== Receive data ==========
$csrfToken = generateCSRFToken();
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 10;
$totalPosts = getTotalPosts($pdo);
$totalPages = max(1, ceil($totalPosts / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;
$pagePosts = getPosts($pdo, $perPage, $offset);

$singlePost = null;
if (isset($_GET['view']) && is_numeric($_GET['view'])) {
    $viewId = intval($_GET['view']);
    $singlePost = getPostById($pdo, $viewId);
}

$showAdmin = isset($_GET['admin']) && $isAdmin;

// ========== Admin Pagination ==========
$adminPage = isset($_GET['admin_page']) ? max(1, intval($_GET['admin_page'])) : 1;
$adminPerPage = 20;
$adminTotalPosts = getTotalPosts($pdo);
$adminTotalPages = max(1, ceil($adminTotalPosts / $adminPerPage));
if ($adminPage > $adminTotalPages) $adminPage = $adminTotalPages;
$adminOffset = ($adminPage - 1) * $adminPerPage;
$adminPosts = getPosts($pdo, $adminPerPage, $adminOffset);

// ========== Session Timeout Message ==========
if (isset($_GET['session_expired'])) {
    $message = '⏰ Session expired. Please login again.';
    $messageType = 'error';
}

if (isset($_GET['logged_out'])) {
    $message = '👋 You have been logged out successfully.';
    $messageType = 'success';
}

// ========== SEO Headers and Security ==========
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: no-referrer-when-downgrade");

// Current page detection for SEO
$currentPage = 'home';
$pageTitle = SITE_NAME;
$pageDescription = SITE_DESCRIPTION;
$pageKeywords = SITE_KEYWORDS;

if ($singlePost) {
    $currentPage = 'post';
    $pageTitle = $singlePost['seo_title'] ?? generateSeoTitle($singlePost['excerpt'], $singlePost['id']);
    $pageDescription = $singlePost['seo_description'] ?? generateSeoDescription($singlePost['content'], $singlePost['excerpt']);
    $pageKeywords = $singlePost['seo_keywords'] ?? generateSeoKeywords($singlePost['excerpt'], $singlePost['content']);
} elseif ($page > 1) {
    $currentPage = 'page';
    $pageTitle = SITE_NAME . ' - Page ' . $page;
    $pageDescription = SITE_DESCRIPTION . ' - Page ' . $page;
    $pageKeywords = SITE_KEYWORDS;
}

?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- ===== SEO information ===== -->
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($pageDescription); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($pageKeywords); ?>">
    <meta name="author" content="<?php echo SITE_AUTHOR; ?>">
    <link rel="canonical" href="<?php echo SITE_URL . ($_SERVER['REQUEST_URI'] ?: ''); ?>">

    <!-- ===== Open Graph (Social SEO) ===== -->
    <meta property="og:title" content="<?php echo htmlspecialchars($pageTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($pageDescription); ?>">
    <meta property="og:type" content="<?php echo $currentPage === 'post' ? 'article' : 'website'; ?>">
    <meta property="og:url" content="<?php echo SITE_URL . ($_SERVER['REQUEST_URI'] ?: ''); ?>">
    <?php if ($singlePost && !empty($singlePost['image'])): ?>
    <meta property="og:image" content="<?php echo htmlspecialchars($singlePost['image']); ?>">
    <?php else: ?>
    <meta property="og:image" content="<?php echo SITE_URL . '/uploads/default-og.jpg'; ?>">
    <?php endif; ?>
    <meta property="og:site_name" content="<?php echo SITE_NAME; ?>">
    <meta property="og:locale" content="en_US">

    <!-- ===== Twitter Card ===== -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($pageTitle); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($pageDescription); ?>">
    <?php if ($singlePost && !empty($singlePost['image'])): ?>
    <meta name="twitter:image" content="<?php echo htmlspecialchars($singlePost['image']); ?>">
    <?php endif; ?>
    <meta name="twitter:site" content="@<?php echo SITE_AUTHOR; ?>">

    <!-- ===== Structured data (Schema.org) ===== -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "<?php echo $currentPage === 'post' ? 'BlogPosting' : 'WebSite'; ?>",
        "headline": "<?php echo htmlspecialchars($pageTitle); ?>",
        "description": "<?php echo htmlspecialchars($pageDescription); ?>",
        "author": {
            "@type": "Person",
            "name": "<?php echo SITE_AUTHOR; ?>"
        },
        "publisher": {
            "@type": "Organization",
            "name": "<?php echo SITE_NAME; ?>"
        },
        "datePublished": "<?php echo $singlePost ? date('Y-m-d', strtotime($singlePost['created_at'])) : date('Y-m-d'); ?>",
        "dateModified": "<?php echo $singlePost ? date('Y-m-d', strtotime($singlePost['created_at'])) : date('Y-m-d'); ?>",
        "mainEntityOfPage": "<?php echo SITE_URL . ($_SERVER['REQUEST_URI'] ?: ''); ?>"
        <?php if ($singlePost && !empty($singlePost['image'])): ?>
        ,"image": "<?php echo htmlspecialchars($singlePost['image']); ?>"
        <?php endif; ?>
    }
    </script>

    <title><?php echo htmlspecialchars($pageTitle); ?></title>

    <style>
        /* ===== All styles ===== */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', 'Courier New', monospace; }
        body { background: #fce4ec; color: #3e2c3b; padding: 0 1rem 2rem; min-height: 100vh; display: flex; flex-direction: column; align-items: center; }
        .blog-wrap { max-width: 1100px; width: 100%; background: rgba(255, 240, 245, 0.7); backdrop-filter: blur(1px); border: 3px solid #d87a9a; box-shadow: 8px 8px 0 #b35a7a; padding: 1.5rem 2rem 2rem; margin-top: 1.5rem; border-radius: 32px 8px 32px 8px; }
        h1, h2, h3 { font-weight: 700; letter-spacing: -0.02em; text-shadow: 2px 2px 0 #f0b6c6; }
        a { color: #b3416b; text-decoration: none; font-weight: 600; border-bottom: 2px dotted #d87a9a; }
        a:hover { color: #7a2a4a; border-bottom: 3px solid #b3416b; }
        .hero-image { width: 100%; height: 200px; background: #d87a9a; margin-bottom: 2rem; border: 4px solid #b35a7a; border-radius: 40px 4px 40px 4px; overflow: hidden; display: flex; align-items: center; justify-content: center; box-shadow: inset 0 0 0 2px #fce4ec, 0 6px 0 #7a4a5a; }
        .hero-image img { width: 100%; height: 100%; object-fit: cover; display: block; image-rendering: pixelated; }
        .posts-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem 1.8rem; margin: 1.8rem 0 2.5rem; }
        .post-card { background: #fff8fa; border: 3px solid #c96f8b; border-radius: 28px 4px 28px 4px; padding: 1.2rem 1.2rem 1.8rem; box-shadow: 5px 5px 0 #b35a7a; transition: 0.15s linear; cursor: pointer; }
        .post-card:hover { transform: translate(-2px, -2px); box-shadow: 8px 8px 0 #9e4e6b; }
        .post-thumb { width: 100%; aspect-ratio: 1/1; background: #f0ceda; border: 3px solid #b35a7a; border-radius: 20px 2px 20px 2px; overflow: hidden; margin-bottom: 0.7rem; }
        .post-thumb img { width: 100%; height: 100%; object-fit: cover; image-rendering: pixelated; display: block; }
        .post-excerpt { font-size: 0.95rem; line-height: 1.5; background: #ffeef3; padding: 0.4rem 0.8rem; border-radius: 40px 2px 40px 2px; border-left: 4px solid #d87a9a; margin: 0.5rem 0 0.2rem; color: #2e1f28; }
        .post-meta { display: flex; justify-content: space-between; align-items: center; margin-top: 0.8rem; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.5px; border-top: 2px dashed #e6b3c4; padding-top: 0.6rem; }
        .post-date { font-size: 0.65rem; color: #8a6a7a; text-transform: none; letter-spacing: 0.3px; }
        .read-more { background: #b3416b; color: white; padding: 0.1rem 0.8rem; border-radius: 30px 0 30px 0; border: 2px solid #7a2a4a; font-weight: 600; font-size: 0.75rem; transition: 0.1s; cursor: pointer; }
        .read-more:hover { background: #7a2a4a; color: #fce4ec; border-color: #b3416b; }
        .pagination { display: flex; gap: 0.8rem; justify-content: center; margin: 2rem 0 1rem; flex-wrap: wrap; }
        .page-btn { background: #ffe2ec; border: 3px solid #b35a7a; padding: 0.3rem 1.2rem; border-radius: 40px 0 40px 0; font-weight: 700; color: #3e1e2e; cursor: pointer; box-shadow: 3px 3px 0 #8f4b63; transition: 0.1s; }
        .page-btn.active { background: #b3416b; color: white; border-color: #6d2a46; box-shadow: 3px 3px 0 #4d1e32; }
        .page-btn:hover { transform: scale(0.96); background: #d87a9a; }
        .single-post { background: #fff8fa; border: 4px solid #b35a7a; border-radius: 40px 4px 40px 4px; padding: 2rem 2.2rem; margin: 1.5rem 0; box-shadow: 6px 6px 0 #8f4b63; }
        .single-post h2 { font-size: 2.4rem; border-left: 12px solid #d87a9a; padding-left: 1rem; }
        .single-content { font-size: 1.1rem; line-height: 1.7; background: #fff3f7; padding: 1.5rem; border-radius: 30px 0 30px 0; margin: 1rem 0; }
        .single-content p { margin: 0.8rem 0; }
        .single-content .align-center { text-align: center; }
        .single-content .align-right { text-align: right; }
        .single-content .align-left { text-align: left; }
        .single-content .bold { font-weight: 700; }
        .single-content .link { color: #b3416b; border-bottom: 2px solid; }
        .back-link { display: inline-block; margin-top: 1.2rem; background: #d87a9a; padding: 0.2rem 1.8rem; border-radius: 40px 0 40px 0; color: #1f121a; font-weight: 600; border: 3px solid #7a2a4a; cursor: pointer; }
        .admin-panel { background: #fce4ec; border: 4px solid #b35a7a; border-radius: 40px 4px 40px 4px; padding: 1.8rem 2rem; margin: 2rem 0 1rem; box-shadow: 6px 6px 0 #8f4b63; }
        .admin-panel h3 { border-bottom: 4px solid #d87a9a; padding-bottom: 0.4rem; margin-bottom: 1.2rem; }
        .admin-form input, .admin-form textarea { width: 100%; padding: 0.6rem 1rem; margin: 0.4rem 0 1rem; border: 3px solid #b35a7a; border-radius: 30px 0 30px 0; background: #fff8fa; font-family: inherit; }
        .admin-form textarea { min-height: 300px; resize: vertical; }
        .admin-form .row { display: flex; gap: 1.2rem; flex-wrap: wrap; }
        .admin-form .row > div { flex: 1 1 200px; }
        .admin-form input[type="file"] { padding: 0.4rem; border: 2px dashed #b35a7a; background: #fff; cursor: pointer; }
        .admin-form .file-upload-hint { font-size: 0.7rem; color: #888; margin-top: -0.5rem; margin-bottom: 0.5rem; }
        .btn-primary { background: #b3416b; color: white; border: 3px solid #6d2a46; padding: 0.5rem 2.5rem; border-radius: 60px 0 60px 0; font-weight: 700; font-size: 1rem; cursor: pointer; box-shadow: 4px 4px 0 #4d1e32; transition: 0.1s; }
        .btn-primary:hover { background: #7a2a4a; transform: scale(0.96); }
        .btn-danger { background: #dc3545; color: white; border: 3px solid #8b1a2b; padding: 0.3rem 1rem; border-radius: 30px 0 30px 0; font-weight: 600; cursor: pointer; box-shadow: 3px 3px 0 #6b1522; }
        .btn-danger:hover { background: #a71d2a; transform: scale(0.95); }
        .flex-between { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .message { padding: 0.7rem 1.5rem; border-radius: 40px 0; margin-bottom: 1rem; font-weight: 600; }
        .message.success { background: #d4edda; border: 3px solid #28a745; color: #155724; }
        .message.error { background: #f8d7da; border: 3px solid #dc3545; color: #721c24; }
        .login-form { max-width: 400px; margin: 2rem auto; padding: 2rem; background: #fff8fa; border: 4px solid #b35a7a; border-radius: 40px 4px; box-shadow: 6px 6px 0 #8f4b63; }
        .login-form input { width: 100%; padding: 0.8rem; margin: 0.5rem 0 1rem; border: 3px solid #b35a7a; border-radius: 30px 0; background: #fff; }
        .login-form .btn-primary { width: 100%; }
        .admin-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
        .footer-hidden-login { text-align: center; margin-top: 2rem; padding-top: 1rem; border-top: 1px solid rgba(181, 65, 107, 0.2); font-size: 0.75rem; color: #d87a9a; opacity: 0.3; transition: opacity 0.3s; user-select: none; }
        .footer-hidden-login:hover { opacity: 0.7; }
        .footer-hidden-login a { color: #d87a9a; border-bottom: none; text-decoration: none; }
        .admin-tiny-link { position: fixed; bottom: 10px; right: 10px; font-size: 8px; color: #d87a9a; opacity: 0.1; z-index: 999; background: rgba(255,255,255,0.5); padding: 2px 6px; border-radius: 10px; transition: opacity 0.5s; cursor: pointer; text-decoration: none; }
        .admin-tiny-link:hover { opacity: 0.4; color: #b3416b; }
        .upload-preview { max-width: 200px; max-height: 200px; margin: 0.5rem 0; border: 2px solid #d87a9a; border-radius: 20px 0; display: none; }
        .seo-info { background: #f5e8ef; padding: 0.5rem 1rem; border-radius: 20px 0; margin: 0.5rem 0; font-size: 0.8rem; color: #6a4a5a; border-left: 3px solid #b3416b; }
        .seo-info strong { color: #b3416b; }

        /* ===== Session info ===== */
        .session-info {
            font-size: 0.7rem;
            color: #888;
            text-align: right;
            padding: 0.3rem 0;
        }
        .session-info a {
            color: #b3416b;
            border-bottom: none;
            font-weight: 400;
        }
        .session-info a:hover {
            color: #7a2a4a;
        }

        /* ===== WYSIWYG Editor Styles ===== */
        .editor-toolbar {
            background: #f5e8ef;
            border: 3px solid #b35a7a;
            border-radius: 30px 0 30px 0;
            padding: 0.5rem;
            margin-bottom: 0.5rem;
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
        }
        .editor-toolbar button {
            background: #fff8fa;
            border: 2px solid #d87a9a;
            border-radius: 20px 0 20px 0;
            padding: 0.3rem 0.7rem;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
            color: #3e2c3b;
            transition: 0.1s;
            min-width: 32px;
        }
        .editor-toolbar button:hover {
            background: #b3416b;
            color: white;
            border-color: #6d2a46;
            transform: scale(0.95);
        }
        .editor-toolbar button.active {
            background: #b3416b;
            color: white;
            border-color: #6d2a46;
        }
        .editor-toolbar .separator {
            width: 2px;
            background: #d87a9a;
            margin: 0 4px;
        }
        .editor-toolbar select {
            background: #fff8fa;
            border: 2px solid #d87a9a;
            border-radius: 20px 0 20px 0;
            padding: 0.3rem 0.7rem;
            font-size: 0.85rem;
            font-weight: 600;
            color: #3e2c3b;
            cursor: pointer;
        }
        .editor-toolbar select:hover {
            background: #ffe2ec;
        }
        .editor-content {
            min-height: 300px;
            background: #fff8fa;
            border: 3px solid #b35a7a;
            border-radius: 30px 0 30px 0;
            padding: 1rem;
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 1rem;
            line-height: 1.8;
            outline: none;
            overflow-y: auto;
        }
        .editor-content:focus {
            border-color: #b3416b;
            box-shadow: inset 0 0 0 2px #f0b6c6;
        }
        .editor-content p { margin: 0.5rem 0; }
        .editor-content .align-center { text-align: center; }
        .editor-content .align-right { text-align: right; }
        .editor-content .align-left { text-align: left; }
        .editor-content .bold { font-weight: 700; }
        .editor-content .italic { font-style: italic; }
        .editor-content .underline { text-decoration: underline; }
        .editor-content .strike { text-decoration: line-through; }
        .editor-content .link { color: #b3416b; border-bottom: 2px solid #d87a9a; cursor: pointer; }
        .editor-content .link:hover { color: #7a2a4a; border-bottom-color: #b3416b; }
        .editor-content blockquote {
            border-left: 4px solid #b3416b;
            padding-left: 1rem;
            margin: 0.5rem 0;
            color: #5a4a5a;
            background: #f5e8ef;
            padding: 0.5rem 1rem;
            border-radius: 0 20px 0 20px;
        }
        .editor-content ul, .editor-content ol {
            padding-left: 2rem;
            margin: 0.5rem 0;
        }
        .editor-content li { margin: 0.2rem 0; }
        .editor-content h1, .editor-content h2, .editor-content h3 {
            margin: 0.8rem 0 0.3rem;
            text-shadow: none;
        }
        .editor-content h1 { font-size: 2rem; }
        .editor-content h2 { font-size: 1.6rem; }
        .editor-content h3 { font-size: 1.3rem; }
        .editor-content img { max-width: 100%; height: auto; border-radius: 20px 0; border: 2px solid #d87a9a; }
        .editor-content .link-dialog {
            background: white;
            border: 3px solid #b35a7a;
            border-radius: 20px 0;
            padding: 0.5rem 1rem;
            display: inline-block;
            margin: 0.5rem 0;
        }

        .admin-pagination {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
            margin-top: 1rem;
            flex-wrap: wrap;
        }
        .admin-pagination .page-btn {
            font-size: 0.8rem;
            padding: 0.2rem 0.8rem;
        }

        @media (max-width: 700px) {
            .posts-grid { grid-template-columns: 1fr; }
            .blog-wrap { padding: 1rem; }
            .editor-toolbar button { padding: 0.2rem 0.5rem; font-size: 0.75rem; }
        }
    </style>
</head>
<body>
<div class="blog-wrap">
    <div class="hero-image">
        <img src="uploads/baner.png">
    </div>

    <?php if ($message): ?>
        <div class="message <?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <!-- ===== login ===== -->
    <?php if (isset($_GET['admin']) && !$isAdmin): ?>
        <div class="login-form">
            <h3 style="text-align: center; margin-bottom: 1.5rem;">🔐 Admin Login</h3>
            <?php if (isset($loginError)): ?>
                <div class="message error"><?php echo htmlspecialchars($loginError); ?></div>
            <?php endif; ?>
            <form method="POST">
                <label>👤 Username</label>
                <input type="text" name="username" placeholder="admin" required autocomplete="username">
                <label>🔑 Password</label>
                <input type="password" name="password" placeholder="••••••" required autocomplete="current-password">
                <button type="submit" name="login" class="btn-primary">Login</button>
            </form>
            <div style="text-align: center; margin-top: 0.5rem; font-size: 0.7rem; color: #888;">
                <?php
                $remaining = getRemainingAttempts($pdo);
                echo $remaining . ' attempts remaining';
                ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- ===== Admin panel with WYSIWYG Editor ===== -->
    <?php if ($showAdmin): ?>
        <div class="admin-panel">
            <div class="admin-header">
                <h3>✧ Admin Panel - WYSIWYG Editor</h3>
                <div style="text-align: right;">
                    <a href="?" style="border-bottom: none;">⬅ Back to site</a>
                    <div class="session-info">
                        ⏱️ Session expires: <?php echo date('H:i:s', time() + SESSION_TIMEOUT); ?>
                        <br>
                        <a href="?logout=1">🚪 Logout</a>
                    </div>
                </div>
            </div>

            <?php if ($uploadError): ?>
                <div class="message error">❌ <?php echo htmlspecialchars($uploadError); ?></div>
            <?php endif; ?>

            <form method="POST" class="admin-form" enctype="multipart/form-data" id="postForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                <input type="hidden" name="action" value="add_post">

                <div class="row">
                    <div>
                        <label>📷 Upload Image (500x500 recommended)</label>
                        <input type="file" name="image_file" accept="image/*" id="imageFile" onchange="previewImage(this)">
                        <div class="file-upload-hint">or use image URL below</div>
                        <img id="imagePreview" class="upload-preview" src="#" alt="Preview">
                    </div>
                    <div>
                        <label>🔗 OR Image URL</label>
                        <input type="text" name="image_url" placeholder="https://example.com/image.jpg" id="imageUrl" oninput="previewUrl(this.value)">
                    </div>
                </div>

                <div>
                    <label>✏️ Excerpt (Title for post)</label>
                    <input type="text" name="excerpt" placeholder="Post title..." value="AmirReza83 - New Post" maxlength="255" id="postExcerpt" required>
                </div>

                <div>
                    <label>📄 Full Content - WYSIWYG Editor</label>

                    <!-- Editor Toolbar -->
                    <div class="editor-toolbar">
                        <button type="button" onclick="formatText('bold')" title="Bold"><b>B</b></button>
                        <button type="button" onclick="formatText('italic')" title="Italic"><i>I</i></button>
                        <button type="button" onclick="formatText('underline')" title="Underline"><u>U</u></button>
                        <button type="button" onclick="formatText('strike')" title="Strikethrough"><s>S</s></button>
                        <span class="separator"></span>
                        <button type="button" onclick="formatText('align-left')" title="Align Left">⬅</button>
                        <button type="button" onclick="formatText('align-center')" title="Align Center">⬛</button>
                        <button type="button" onclick="formatText('align-right')" title="Align Right">➡</button>
                        <span class="separator"></span>
                        <button type="button" onclick="formatText('h1')" title="Heading 1">H1</button>
                        <button type="button" onclick="formatText('h2')" title="Heading 2">H2</button>
                        <button type="button" onclick="formatText('h3')" title="Heading 3">H3</button>
                        <span class="separator"></span>
                        <button type="button" onclick="formatText('ul')" title="Bullet List">•</button>
                        <button type="button" onclick="formatText('ol')" title="Numbered List">1.</button>
                        <button type="button" onclick="formatText('blockquote')" title="Blockquote">❝</button>
                        <span class="separator"></span>
                        <button type="button" onclick="insertLink()" title="Insert Link">🔗</button>
                        <button type="button" onclick="insertImage()" title="Insert Image">🖼️</button>
                        <span class="separator"></span>
                        <button type="button" onclick="formatText('undo')" title="Undo">↩</button>
                        <button type="button" onclick="formatText('redo')" title="Redo">↪</button>
                        <span class="separator"></span>
                        <button type="button" onclick="toggleCodeView()" title="HTML Code View">&lt;/&gt;</button>
                    </div>

                    <!-- Editor Content -->
                    <div id="editor" class="editor-content" contenteditable="true">
                        <p class="align-center"><span class="bold">✦ AmirReza83 Content ✦</span></p>
                        <p>Welcome to <a href="#" class="link">AmirReza83</a> blog. This is optimized content with <span class="bold">bold</span>, <span class="italic">italic</span>, and <span class="underline">underline</span>.</p>
                        <ul>
                            <li>Easy to use WYSIWYG editor</li>
                            <li>All formatting with one click</li>
                            <li>Perfect for <span class="bold">AmirReza83</span> blog</li>
                        </ul>
                        <blockquote>This is a blockquote - AmirReza83</blockquote>
                    </div>
                </div>

                <div style="background: #f8edf2; padding: 1rem; border-radius: 20px 0; margin: 0.5rem 0;">
                    <h4 style="margin-bottom: 0.5rem; color: #b3416b;">🔍 SEO Settings (Auto-generated, but you can customize)</h4>
                    <div>
                        <label>📌 SEO Title</label>
                        <input type="text" name="seo_title" placeholder="SEO Title" value="AmirReza83 - Professional Blog Post">
                    </div>
                    <div>
                        <label>📝 SEO Description</label>
                        <input type="text" name="seo_description" placeholder="SEO Description" value="AmirReza83 - Read our latest blog post about technology and programming. Follow AmirReza83 for more content.">
                    </div>
                    <div>
                        <label>🏷️ SEO Keywords</label>
                        <input type="text" name="seo_keywords" placeholder="SEO Keywords" value="AmirReza83, blog, technology, programming, SEO, content">
                    </div>
                </div>

                <div style="display: flex; gap: 1rem; flex-wrap: wrap; margin-top: 0.5rem;">
                    <button type="submit" class="btn-primary" id="submitBtn">➕ Add New Post</button>
                    <button type="submit" name="action" value="reset_demo" class="btn-primary" style="background: #7a5a6a;">↺ Reset Demo</button>
                </div>
            </form>

            <!-- List of posts with pagination -->
            <div style="margin-top: 2rem;">
                <div class="flex-between">
                    <h4>📋 All Posts (<?php echo $adminTotalPosts; ?> total)</h4>
                    <span style="font-size: 0.8rem; color: #888;">Page <?php echo $adminPage; ?> / <?php echo $adminTotalPages; ?></span>
                </div>
                <?php if (empty($adminPosts)): ?>
                    <p style="text-align: center; padding: 1rem;">No posts yet.</p>
                <?php else: ?>
                    <?php foreach ($adminPosts as $p): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; background: #fff8fa; padding: 0.5rem 1rem; margin: 0.5rem 0; border: 2px solid #d87a9a; border-radius: 20px 0;">
                            <div style="display: flex; align-items: center; gap: 1rem;">
                                <img src="<?php echo htmlspecialchars($p['image']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 10px 0; border: 2px solid #d87a9a;" alt="thumb">
                                <div>
                                    <strong>#<?php echo (int)$p['id']; ?></strong>
                                    <span style="margin-left: 1rem;"><?php echo htmlspecialchars($p['excerpt']); ?></span>
                                    <span style="margin-left: 1rem; font-size: 0.6rem; color: #888;"><?php echo date('M d, Y', strtotime($p['created_at'])); ?></span>
                                    <div style="font-size: 0.6rem; color: #b3416b;">🔍 <?php echo htmlspecialchars($p['seo_title'] ?? 'No SEO title'); ?></div>
                                </div>
                            </div>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                <input type="hidden" name="action" value="delete_post">
                                <input type="hidden" name="post_id" value="<?php echo (int)$p['id']; ?>">
                                <button type="submit" class="btn-danger" onclick="return confirm('Are you sure?')">🗑️ Delete</button>
                            </form>
                        </div>
                    <?php endforeach; ?>

                    <!-- Admin Pagination -->
                    <?php if ($adminTotalPages > 1): ?>
                        <div class="admin-pagination">
                            <?php for ($i = 1; $i <= $adminTotalPages; $i++): ?>
                                <a href="?admin=1&admin_page=<?php echo $i; ?>" class="page-btn <?php echo $i === $adminPage ? 'active' : ''; ?>"><?php echo $i; ?></a>
                            <?php endfor; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- ===== Show original content ===== -->
    <?php if (!$showAdmin): ?>
        <?php if ($singlePost): ?>
            <!-- ===== Single post display with SEO ===== -->
            <article class="single-post" itemscope itemtype="https://schema.org/BlogPosting">
                <h1 itemprop="headline">#<?php echo (int)$singlePost['id']; ?> · <?php echo htmlspecialchars($singlePost['excerpt']); ?></h1>
                <div style="margin: 0.5rem 0 1rem; font-size: 0.8rem; color: #8a6a7a;">
                    📅 <span itemprop="datePublished"><?php echo date('F d, Y', strtotime($singlePost['created_at'])); ?></span>
                    <span style="margin-left: 1rem;">✏️ Author: <span itemprop="author"><?php echo SITE_AUTHOR; ?></span></span>
                </div>
                <div style="margin: 1rem 0; max-width: 500px; border: 4px solid #b35a7a; border-radius: 40px 0; overflow:hidden;">
                    <img src="<?php echo htmlspecialchars($singlePost['image']); ?>" alt="<?php echo htmlspecialchars($singlePost['excerpt']); ?>" style="width:100%; aspect-ratio:1/1; object-fit:cover; image-rendering:pixelated;" loading="lazy" itemprop="image">
                </div>
                <div class="single-content" itemprop="articleBody"><?php echo $singlePost['content']; ?></div>

                <!-- SEO information at the bottom of the post -->
                <div class="seo-info">
                    <strong>🔍 SEO Information:</strong><br>
                    <strong>Title:</strong> <?php echo htmlspecialchars($singlePost['seo_title'] ?? generateSeoTitle($singlePost['excerpt'], $singlePost['id'])); ?><br>
                    <strong>Description:</strong> <?php echo htmlspecialchars($singlePost['seo_description'] ?? generateSeoDescription($singlePost['content'], $singlePost['excerpt'])); ?><br>
                    <strong>Keywords:</strong> <?php echo htmlspecialchars($singlePost['seo_keywords'] ?? generateSeoKeywords($singlePost['excerpt'], $singlePost['content'])); ?>
                </div>
            </article>
            <a href="?<?php echo http_build_query(['page' => $page]); ?>" class="back-link">⬅ back to posts</a>

        <?php else: ?>
            <!-- ===== Home page ===== -->
            <div class="flex-between">
                <h1 style="border-left: 10px solid #d87a9a; padding-left: 1rem; font-size: 1.8rem;">✦ Part of amirreza83's life</h1>
                <span style="background: #ffe2ec; padding: 0.2rem 1.2rem; border-radius: 40px 0; border: 2px solid #b35a7a;">page <?php echo (int)$page; ?> / <?php echo (int)$totalPages; ?></span>
            </div>

            <div class="posts-grid">
                <?php if (empty($pagePosts)): ?>
                    <p style="grid-column:1/-1; text-align:center; padding:3rem;">✨ No posts yet. Check back later!</p>
                <?php else: ?>
                    <?php foreach ($pagePosts as $p): ?>
                        <article class="post-card" onclick="window.location.href='?view=<?php echo (int)$p['id']; ?>&page=<?php echo (int)$page; ?>'" itemscope itemtype="https://schema.org/BlogPosting">
                            <div class="post-thumb">
                                <img src="<?php echo htmlspecialchars($p['image']); ?>" alt="<?php echo htmlspecialchars($p['excerpt']); ?>" loading="lazy" itemprop="image">
                            </div>
                            <h2 class="post-excerpt" itemprop="headline"><?php echo htmlspecialchars($p['excerpt']); ?></h2>
                            <div class="post-meta">
                                <span>
                                    <span itemprop="datePublished" class="post-date">📅 <?php echo date('M d, Y', strtotime($p['created_at'])); ?></span>
                                    <span style="margin-left: 0.5rem; font-size: 0.6rem; color: #b3416b;">by <?php echo SITE_AUTHOR; ?></span>
                                </span>
                                <span class="read-more" onclick="event.stopPropagation(); window.location.href='?view=<?php echo (int)$p['id']; ?>&page=<?php echo (int)$page; ?>'">read more →</span>
                            </div>
                            <!-- Secret SEO information for search engines -->
                            <meta itemprop="description" content="<?php echo htmlspecialchars($p['seo_description'] ?? generateSeoDescription($p['content'], $p['excerpt'])); ?>">
                            <meta itemprop="author" content="<?php echo SITE_AUTHOR; ?>">
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?php echo (int)$i; ?>" class="page-btn <?php echo $i === $page ? 'active' : ''; ?>"><?php echo (int)$i; ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="footer-hidden-login">
        <?php if ($isAdmin): ?>
            <a href="?logout=1">🚪 Logout</a> ·
        <?php endif; ?>
        <a href="?admin=1" style="opacity: 0.5;">⚙️</a>
        <span style="opacity: 0.3;">· <?php echo SITE_NAME; ?> v3.0</span>
    </div>
</div>

<?php if (!$isAdmin): ?>
    <a href="?admin=1" class="admin-tiny-link" title="Admin Login">⚙</a>
<?php endif; ?>

<script>
// ===== WYSIWYG Editor Functions (همان کدهای قبلی) =====
function formatText(command) {
    var editor = document.getElementById('editor');
    editor.focus();

    switch(command) {
        case 'bold':
            document.execCommand('bold', false, null);
            break;
        case 'italic':
            document.execCommand('italic', false, null);
            break;
        case 'underline':
            document.execCommand('underline', false, null);
            break;
        case 'strike':
            document.execCommand('strikeThrough', false, null);
            break;
        case 'align-left':
            document.execCommand('justifyLeft', false, null);
            break;
        case 'align-center':
            document.execCommand('justifyCenter', false, null);
            break;
        case 'align-right':
            document.execCommand('justifyRight', false, null);
            break;
        case 'h1':
            document.execCommand('formatBlock', false, '<h1>');
            break;
        case 'h2':
            document.execCommand('formatBlock', false, '<h2>');
            break;
        case 'h3':
            document.execCommand('formatBlock', false, '<h3>');
            break;
        case 'ul':
            document.execCommand('insertUnorderedList', false, null);
            break;
        case 'ol':
            document.execCommand('insertOrderedList', false, null);
            break;
        case 'blockquote':
            document.execCommand('formatBlock', false, '<blockquote>');
            break;
        case 'undo':
            document.execCommand('undo', false, null);
            break;
        case 'redo':
            document.execCommand('redo', false, null);
            break;
        default:
            break;
    }
    editor.focus();
}

// ===== Insert Link =====
function insertLink() {
    var editor = document.getElementById('editor');
    editor.focus();
    var url = prompt('Enter the URL:', 'https://');
    if (url && url !== 'https://' && url.trim() !== '') {
        var selection = window.getSelection();
        if (selection.toString() !== '') {
            document.execCommand('createLink', false, url);
        } else {
            var linkHtml = '<a href="' + url + '" class="link" target="_blank">' + url + '</a>';
            document.execCommand('insertHTML', false, linkHtml);
        }
    }
    editor.focus();
}

// ===== Insert Image =====
function insertImage() {
    var editor = document.getElementById('editor');
    editor.focus();
    var url = prompt('Enter image URL:', 'https://example.com/image.jpg');
    if (url && url !== 'https://example.com/image.jpg' && url.trim() !== '') {
        var imgHtml = '<img src="' + url + '" alt="Image" style="max-width:100%; height:auto; border-radius:20px 0; border:2px solid #d87a9a;">';
        document.execCommand('insertHTML', false, imgHtml);
    }
    editor.focus();
}

// ===== Toggle Code View =====
function toggleCodeView() {
    var editor = document.getElementById('editor');
    var isHtml = editor.getAttribute('data-html') === 'true';

    if (!isHtml) {
        var html = editor.innerHTML;
        editor.textContent = html;
        editor.setAttribute('data-html', 'true');
        editor.style.fontFamily = 'Courier New, monospace';
        editor.style.fontSize = '0.9rem';
        document.querySelector('.editor-toolbar button:last-child').style.background = '#b3416b';
        document.querySelector('.editor-toolbar button:last-child').style.color = 'white';
    } else {
        var html = editor.textContent;
        editor.innerHTML = html;
        editor.setAttribute('data-html', 'false');
        editor.style.fontFamily = '';
        editor.style.fontSize = '';
        document.querySelector('.editor-toolbar button:last-child').style.background = '';
        document.querySelector('.editor-toolbar button:last-child').style.color = '';
    }
}

// ===== Preview Image =====
function previewImage(input) {
    var preview = document.getElementById('imagePreview');
    var urlInput = document.getElementById('imageUrl');
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
            urlInput.value = '';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.style.display = 'none';
    }
}

function previewUrl(url) {
    var preview = document.getElementById('imagePreview');
    var fileInput = document.getElementById('imageFile');
    if (url && (url.startsWith('http') || url.startsWith('data:image'))) {
        preview.src = url;
        preview.style.display = 'block';
        fileInput.value = '';
    } else {
        preview.style.display = 'none';
    }
}

// ===== Prepare submit =====
document.getElementById('submitBtn').addEventListener('click', function(e) {
    var editor = document.getElementById('editor');
    var content = editor.innerHTML;

    var hiddenInput = document.createElement('input');
    hiddenInput.type = 'hidden';
    hiddenInput.name = 'content';
    hiddenInput.value = content;
    document.getElementById('postForm').appendChild(hiddenInput);

    var excerpt = document.getElementById('postExcerpt');
    if (excerpt.value.trim() === '') {
        alert('Please enter a title/excerpt for the post.');
        e.preventDefault();
        return false;
    }
    return true;
});

// ===== Keyboard shortcuts =====
document.addEventListener('keydown', function(e) {
    var editor = document.getElementById('editor');
    if (document.activeElement !== editor) return;

    if (e.ctrlKey || e.metaKey) {
        switch(e.key) {
            case 'b':
                e.preventDefault();
                formatText('bold');
                break;
            case 'i':
                e.preventDefault();
                formatText('italic');
                break;
            case 'u':
                e.preventDefault();
                formatText('underline');
                break;
            case 'z':
                e.preventDefault();
                formatText('undo');
                break;
            case 'y':
                e.preventDefault();
                formatText('redo');
                break;
        }
    }
});

// ===== Initialize editor =====
document.addEventListener('DOMContentLoaded', function() {
    var editor = document.getElementById('editor');
    editor.setAttribute('data-html', 'false');
});

document.addEventListener('contextmenu', function(e) {
        e.preventDefault();
        return false;
    });
    document.addEventListener('keydown', function(e) {
        if (e.keyCode === 123) {
            e.preventDefault();
            return false;
        }
        if (e.ctrlKey && e.shiftKey && e.keyCode === 73) {
            e.preventDefault();
            return false;
        }
        if (e.ctrlKey && e.shiftKey && e.keyCode === 74) {
            e.preventDefault();
            return false;
        }
        if (e.ctrlKey && e.keyCode === 85) {
            e.preventDefault();
            return false;
        }
    });
    document.addEventListener('contextmenu', function(e) {
        if (e.target.tagName === 'IMG') {
            e.preventDefault();
            return false;
        }
    });
</script>
</body>
</html>

<!-- ===== download last version in my github ===== -->
<!-- ===== https://github.com/amirreza-83/pink-blog ===== -->