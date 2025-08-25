<?php
// Bootstrap & common helpers

$config = require __DIR__ . '/config.php';

// Allow CORS for local development (reflect origin when present)
$requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($requestOrigin) {
	header('Access-Control-Allow-Origin: ' . $requestOrigin);
	header('Vary: Origin');
	header('Access-Control-Allow-Credentials: true');
} else {
	// Same-origin requests: reflect current host to avoid mismatches (localhost vs 127.0.0.1)
	$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
	$selfOrigin = ($isHttps ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
	header('Access-Control-Allow-Origin: ' . $selfOrigin);
	header('Access-Control-Allow-Credentials: true');
}
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
	http_response_code(204);
	exit;
}

// JSON helper
function json_response($data, int $status = 200): void {
	http_response_code($status);
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode($data, JSON_UNESCAPED_UNICODE);
	exit;
}

// Database connection (PDO)
function db(): PDO {
	static $pdo = null;
	if ($pdo) return $pdo;
	$cfg = require __DIR__ . '/config.php';
	$dsn = sprintf('%s:host=%s;dbname=%s;charset=%s',
		$cfg['db']['driver'], $cfg['db']['host'], $cfg['db']['database'], $cfg['db']['charset']);
	$pdo = new PDO($dsn, $cfg['db']['username'], $cfg['db']['password'], [
		PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
	]);
	return $pdo;
}

// Session setup
function start_app_session(): void {
	$cfg = require __DIR__ . '/config.php';
	if (session_status() === PHP_SESSION_NONE) {
		session_name($cfg['session']['name']);
		session_set_cookie_params([
			'lifetime' => $cfg['session']['cookie_lifetime'],
			'path' => '/',
			'secure' => $cfg['session']['secure'],
			'httponly' => $cfg['session']['httponly'],
			'samesite' => $cfg['session']['samesite'],
		]);
		session_start();
	}
}

function current_user() {
	start_app_session();
	return $_SESSION['user'] ?? null;
}

function require_auth(): array {
	$user = current_user();
	if (!$user) json_response(['error' => 'Unauthorized'], 401);
	return $user;
}

function is_admin(): bool {
	$user = current_user();
	return $user && !empty($user['is_admin']);
}

// Ensure database schema exists (runs once lazily)
function ensure_database_initialized(): void {
	$cfg = require __DIR__ . '/config.php';
	try {
		$pdo = db();
		// Probe for a core table
		$pdo->query('SELECT 1 FROM users LIMIT 1');
	} catch (Throwable $e) {
		// If database is missing, attempt to create it using a server-level connection
		$needsReconnect = false;
		if ($e instanceof PDOException) {
			// MySQL unknown database error code is 1049
			if ((int)$e->errorInfo[1] === 1049 || stripos($e->getMessage(), 'Unknown database') !== false) {
				$serverDsn = sprintf('%s:host=%s;charset=%s', $cfg['db']['driver'], $cfg['db']['host'], $cfg['db']['charset']);
				$serverPdo = new PDO($serverDsn, $cfg['db']['username'], $cfg['db']['password'], [
					PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
				]);
				$dbName = preg_replace('/[^a-zA-Z0-9_]+/', '_', $cfg['db']['database']);
				$collation = $cfg['db']['collation'] ?? 'utf8mb4_unicode_ci';
				$charset = $cfg['db']['charset'] ?? 'utf8mb4';
				$serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET {$charset} COLLATE {$collation}");
				$needsReconnect = true;
			}
		}
		if ($needsReconnect) {
			// Reconnect to the newly created database
			$pdo = db();
		} else {
			// If other connection error, rethrow
			// to be handled by caller (and surfaced in debug)
			throw $e;
		}

		// Apply schema
		$schemaPath = __DIR__ . '/schema.sql';
		if (is_file($schemaPath)) {
			$sql = file_get_contents($schemaPath) ?: '';
			// Remove single-line comments
			$sql = preg_replace('/^--.*$/m', '', $sql);
			// Split by semicolons while keeping statements
			$statements = array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql)));
			foreach ($statements as $stmt) {
				if ($stmt !== '') {
					$pdo->exec($stmt);
				}
			}
		}
	}
}

// Lightweight runtime migrations for incremental columns
function ensure_runtime_migrations(): void {
	try {
		$pdo = db();
        // Ensure core tables exist (minimal schemas) so public endpoints don't 500 on fresh installs
        $pdo->exec("CREATE TABLE IF NOT EXISTS products (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            description TEXT NULL,
            price INT NOT NULL,
            category VARCHAR(64) DEFAULT 'other',
            icon VARCHAR(128) NULL,
            image_url TEXT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS gifts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            description TEXT NULL,
            price INT NOT NULL,
            category VARCHAR(64) DEFAULT 'other',
            is_super TINYINT(1) NOT NULL DEFAULT 0,
            status VARCHAR(32) NOT NULL DEFAULT 'created',
            sender_id INT NULL,
            receiver_id INT NULL,
            owner_id INT NULL,
            recipient_name VARCHAR(255) NULL,
            recipient_email VARCHAR(255) NULL,
            image_url TEXT NULL,
            sent_at DATETIME NULL,
            received_at DATETIME NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Orders tables for checkout
        $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            total_amount INT NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'paid',
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            product_id INT NULL,
            quantity INT NOT NULL,
            price INT NOT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        // users.avatar_url
        $col = $pdo->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'avatar_url'");
        $col->execute();
        $exists = (int)$col->fetch()['c'] > 0;
        if (!$exists) {
            $pdo->exec("ALTER TABLE users ADD COLUMN avatar_url TEXT NULL");
        }
        // products.image_url
        $col2 = $pdo->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'image_url'");
        $col2->execute();
        $exists2 = (int)$col2->fetch()['c'] > 0;
        if (!$exists2) {
            $pdo->exec("ALTER TABLE products ADD COLUMN image_url TEXT NULL");
        }

        // gifts.image_url
        $col3 = $pdo->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'gifts' AND COLUMN_NAME = 'image_url'");
        $col3->execute();
        $exists3 = (int)$col3->fetch()['c'] > 0;
        if (!$exists3) {
            $pdo->exec("ALTER TABLE gifts ADD COLUMN image_url TEXT NULL");
        }

        // users.gifts_sent
        $u1 = $pdo->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'gifts_sent'");
        $u1->execute();
        if ((int)$u1->fetch()['c'] === 0) {
            $pdo->exec("ALTER TABLE users ADD COLUMN gifts_sent INT NOT NULL DEFAULT 0");
        }
        // users.gifts_received
        $u2 = $pdo->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'gifts_received'");
        $u2->execute();
        if ((int)$u2->fetch()['c'] === 0) {
            $pdo->exec("ALTER TABLE users ADD COLUMN gifts_received INT NOT NULL DEFAULT 0");
        }
        // users.receive_rights
        $u3 = $pdo->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'receive_rights'");
        $u3->execute();
        if ((int)$u3->fetch()['c'] === 0) {
            $pdo->exec("ALTER TABLE users ADD COLUMN receive_rights INT NOT NULL DEFAULT 5");
        }
        // users.membership_level
        $u4 = $pdo->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'membership_level'");
        $u4->execute();
        if ((int)$u4->fetch()['c'] === 0) {
            $pdo->exec("ALTER TABLE users ADD COLUMN membership_level VARCHAR(32) NOT NULL DEFAULT 'basic'");
        }

        // Company management tables
        $pdo->exec("CREATE TABLE IF NOT EXISTS companies (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            description TEXT NULL,
            logo_url TEXT NULL,
            website_url VARCHAR(255) NULL,
            contact_email VARCHAR(255) NULL,
            contact_phone VARCHAR(64) NULL,
            status ENUM('active', 'inactive', 'pending') NOT NULL DEFAULT 'pending',
            admin_user_id INT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Company gift feedback table
        $pdo->exec("CREATE TABLE IF NOT EXISTS gift_feedback (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            gift_id INT NOT NULL,
            user_id INT NOT NULL,
            company_id INT NULL,
            rating TINYINT NOT NULL CHECK (rating >= 1 AND rating <= 5),
            comment TEXT NULL,
            status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_gift_id (gift_id),
            INDEX idx_user_id (user_id),
            INDEX idx_company_id (company_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // users.is_company_admin
        $u5 = $pdo->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'is_company_admin'");
        $u5->execute();
        if ((int)$u5->fetch()['c'] === 0) {
            $pdo->exec("ALTER TABLE users ADD COLUMN is_company_admin TINYINT(1) NOT NULL DEFAULT 0");
        }

        // users.company_id
        $u6 = $pdo->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'company_id'");
        $u6->execute();
        if ((int)$u6->fetch()['c'] === 0) {
            $pdo->exec("ALTER TABLE users ADD COLUMN company_id INT NULL");
        }

        // gifts.company_id
        $g1 = $pdo->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'gifts' AND COLUMN_NAME = 'company_id'");
        $g1->execute();
        if ((int)$g1->fetch()['c'] === 0) {
            $pdo->exec("ALTER TABLE gifts ADD COLUMN company_id INT NULL");
        }

        // gifts.rejection_reason
        $g2 = $pdo->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'gifts' AND COLUMN_NAME = 'rejection_reason'");
        $g2->execute();
        if ((int)$g2->fetch()['c'] === 0) {
            $pdo->exec("ALTER TABLE gifts ADD COLUMN rejection_reason TEXT NULL");
        }
	} catch (Throwable $e) {
		// Best-effort; ignore in production path
	}
}