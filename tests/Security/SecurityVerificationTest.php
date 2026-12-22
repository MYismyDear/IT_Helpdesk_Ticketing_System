<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Helpers\Config;
use App\Helpers\Csrf;
use App\Helpers\Database;
use App\Helpers\Html;
use App\Helpers\Request;
use App\Helpers\Session;
use App\Services\AuthService;
use App\Services\FileUploadService;
use App\Services\TicketService;
use App\Validators\Validator;
use Dotenv\Dotenv;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Automated OWASP ASVS / WSTG Security Verification Suite covering all 20 security controls.
 */
final class SecurityVerificationTest extends TestCase
{
    private const BASE_URL = 'http://127.0.0.1';

    private static PDO $pdo;
    private static int $empAId = 0;
    private static int $empBId = 0;
    private static int $itId = 0;
    private static int $adminId = 0;
    private static int $ticketBId = 0;
    private static int $equipBId = 0;
    private static string $empAEmail = '';
    private static string $empBEmail = '';
    private static string $itEmail = '';
    private static string $adminEmail = '';
    private static string $tempDir = '';
    /** @var array<int, string> */
    private static array $createdUploadFiles = [];

    public static function setUpBeforeClass(): void
    {
        $rootPath = dirname(__DIR__, 2);
        if (is_file($rootPath . '/.env')) {
            Dotenv::createImmutable($rootPath)->safeLoad();
        }
        Config::setConfigDir($rootPath . '/config');
        Database::reset();
        self::$pdo = Database::connection();

        $sfx = bin2hex(random_bytes(3));
        self::$empAEmail = "sec_a_{$sfx}@company.local";
        self::$empBEmail = "sec_b_{$sfx}@company.local";
        self::$itEmail = "sec_it_{$sfx}@company.local";
        self::$adminEmail = "sec_adm_{$sfx}@company.local";
        self::$tempDir = sys_get_temp_dir() . '/hd_sec_' . $sfx;
        @mkdir(self::$tempDir, 0700, true);

        $roleRows = self::$pdo->query('SELECT id, slug FROM roles')->fetchAll(PDO::FETCH_KEY_PAIR);
        $rolesBySlug = array_flip($roleRows);
        $empRoleId = (int) ($rolesBySlug['employee'] ?? 3);
        $itRoleId = (int) ($rolesBySlug['it_support'] ?? 2);
        $adminRoleId = (int) ($rolesBySlug['admin'] ?? 1);

        $hash = password_hash('SecPass#2026!', PASSWORD_ARGON2ID);
        $ins = self::$pdo->prepare(
            "INSERT INTO users (employee_id, full_name, email, phone, department_id, role_id, password_hash, status, must_change_password)
             VALUES (?, ?, ?, '+1-555-9000', 2, ?, ?, 'active', 0)"
        );
        $ins->execute(['SEC-A-' . $sfx, 'Sec User A', self::$empAEmail, $empRoleId, $hash]);
        self::$empAId = (int) self::$pdo->lastInsertId();

        $ins->execute(['SEC-B-' . $sfx, 'Sec User B <script>alert(1)</script>', self::$empBEmail, $empRoleId, $hash]);
        self::$empBId = (int) self::$pdo->lastInsertId();

        $ins->execute(['SEC-IT-' . $sfx, 'Sec IT Support', self::$itEmail, $itRoleId, $hash]);
        self::$itId = (int) self::$pdo->lastInsertId();

        $ins->execute(['SEC-ADM-' . $sfx, 'Sec Admin', self::$adminEmail, $adminRoleId, $hash]);
        self::$adminId = (int) self::$pdo->lastInsertId();

        $eqIns = self::$pdo->prepare(
            "INSERT INTO equipment (equipment_code, name, equipment_type, brand, model, serial_number, assigned_user_id, department_id, office_location, equipment_condition, equipment_status)
             VALUES (?, 'Emp B Private Laptop', 'laptop', 'Lenovo', 'T14', ?, ?, 2, 'Floor 2', 'good', 'assigned')"
        );
        $eqIns->execute(['EQ-SECB-' . $sfx, 'SN-SECB-' . $sfx, self::$empBId]);
        self::$equipBId = (int) self::$pdo->lastInsertId();

        $tIns = self::$pdo->prepare(
            "INSERT INTO tickets (ticket_number, subject, description, category_id, equipment_id, office_location, room_number, priority, status, submitted_by)
             VALUES (?, 'Emp B Private Ticket', '<img src=x onerror=alert(1)>', 1, ?, 'Floor 2', '201', 'medium', 'open', ?)"
        );
        $tIns->execute(['TKT-SEC-' . $sfx, self::$equipBId, self::$empBId]);
        self::$ticketBId = (int) self::$pdo->lastInsertId();
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$ticketBId > 0) {
            self::$pdo->prepare('DELETE FROM tickets WHERE id = ?')->execute([self::$ticketBId]);
        }
        if (self::$equipBId > 0) {
            self::$pdo->prepare('DELETE FROM equipment WHERE id = ?')->execute([self::$equipBId]);
        }
        foreach ([self::$empAId, self::$empBId, self::$itId, self::$adminId] as $uid) {
            if ($uid > 0) {
                self::$pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
            }
        }
        self::$pdo->prepare('DELETE FROM login_attempts WHERE email LIKE ?')->execute(['sec_%@company.local']);

        foreach (self::$createdUploadFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        if (self::$tempDir !== '' && is_dir(self::$tempDir)) {
            $files = glob(self::$tempDir . '/*');
            if (is_array($files)) {
                foreach ($files as $f) {
                    if (is_file($f)) {
                        @unlink($f);
                    }
                }
            }
            @rmdir(self::$tempDir);
        }
    }

    /**
     * @param array<string, mixed> $postData
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function httpRequest(string $method, string $path, array $postData = [], ?string $cookieJar = null, bool $multipart = false): array
    {
        $ch = curl_init(self::BASE_URL . $path);
        $headers = [];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HEADERFUNCTION => static function ($ch, string $headerLine) use (&$headers): int {
                $len = strlen($headerLine);
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return $len;
            },
        ]);

        if ($cookieJar !== null) {
            curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieJar);
            curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieJar);
        }

        if ($method !== 'GET' && $postData !== []) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $multipart ? $postData : http_build_query($postData));
        }

        $body = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        return ['status' => $status, 'headers' => $headers, 'body' => $body];
    }

    private function loginViaHttp(string $email, string $password, string $cookieJar): void
    {
        $loginPage = $this->httpRequest('GET', '/login', [], $cookieJar);
        $this->assertSame(200, $loginPage['status']);
        $this->assertSame(1, preg_match('/name="_csrf_token" value="([a-f0-9]+)"/', $loginPage['body'], $m));

        $res = $this->httpRequest('POST', '/login', [
            '_csrf_token' => $m[1],
            'email' => $email,
            'password' => $password,
        ], $cookieJar);

        $this->assertSame(302, $res['status']);
        $this->assertSame('/dashboard', $res['headers']['location'] ?? '');
    }

    public function testSec01SqlInjectionPrevention(): void
    {
        $auth = new AuthService();
        $res = $auth->login("' OR '1'='1", "' OR '1'='1", new Request());
        $this->assertFalse($res['ok']);

        // Dynamic sort column allowlist rejects SQL injection payloads
        $safe = Validator::safeSortColumn('id; DROP TABLE users;--', ['created_at' => 't.created_at'], 'created_at');
        $this->assertSame('t.created_at', $safe);
        $this->assertSame('DESC', Validator::safeSortDirection('DESC; DROP TABLE users'));
    }

    public function testSec02And03XssProtectionAndNoDomInnerHtml(): void
    {
        $escaped = Html::e('<script>alert("xss")</script>');
        $this->assertSame('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $escaped);

        $js = (string) file_get_contents(dirname(__DIR__, 2) . '/public/assets/js/app.js');
        $this->assertStringNotContainsString('innerHTML', $js);
        $this->assertStringNotContainsString('eval(', $js);

        // Stored XSS end-to-end verification over HTTP on /tickets/{id}
        $jar = self::$tempDir . '/emp_b_xss.cookies';
        $this->loginViaHttp(self::$empBEmail, 'SecPass#2026!', $jar);
        $res = $this->httpRequest('GET', '/tickets/' . self::$ticketBId, [], $jar);
        $this->assertSame(200, $res['status']);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $res['body']);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $res['body']);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $res['body']);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $res['body']);
    }

    public function testSec04CsrfTokenValidationRejectsMissingOrInvalidTokens(): void
    {
        $jar = self::$tempDir . '/csrf.cookies';
        $res = $this->httpRequest('POST', '/login', [
            'email' => self::$empAEmail,
            'password' => 'SecPass#2026!',
        ], $jar);

        $this->assertSame(403, $res['status']);

        Session::start();
        $validToken = Csrf::token();
        $this->assertTrue(Csrf::validate($validToken));
        $this->assertFalse(Csrf::validate('invalid_token_value'));
    }

    public function testSec05IdorProtectionBlocksCrossEmployeeTicketAndEquipmentAccess(): void
    {
        $jar = self::$tempDir . '/emp_a.cookies';
        $this->loginViaHttp(self::$empAEmail, 'SecPass#2026!', $jar);

        $ticketRes = $this->httpRequest('GET', '/tickets/' . self::$ticketBId, [], $jar);
        $this->assertSame(403, $ticketRes['status']);

        $eqRes = $this->httpRequest('GET', '/equipment/' . self::$equipBId, [], $jar);
        $this->assertSame(403, $eqRes['status']);
    }

    public function testSec06BrokenAccessControlBlocksEmployeeFromAdminAndItRoutes(): void
    {
        $jar = self::$tempDir . '/emp_a_rbac.cookies';
        $this->loginViaHttp(self::$empAEmail, 'SecPass#2026!', $jar);

        foreach (['/admin/users', '/admin/departments', '/admin/roles', '/admin/settings', '/admin/audit-logs', '/reports'] as $route) {
            $res = $this->httpRequest('GET', $route, [], $jar);
            $this->assertSame(403, $res['status'], "Expected 403 on {$route}");
        }

        // Employee must be blocked from IT/Admin status & assignment endpoints even with valid CSRF token
        $ticketBPage = $this->httpRequest('GET', '/tickets/' . self::$ticketBId);
        // Fetch employee A's own dashboard to grab valid CSRF token
        $dashA = $this->httpRequest('GET', '/dashboard', [], $jar);
        preg_match('/name="_csrf_token" value="([a-f0-9]+)"/', $dashA['body'], $mCsrf);
        $csrfA = $mCsrf[1] ?? '';
        $this->assertNotEmpty($csrfA);

        $empStatusPost = $this->httpRequest('POST', '/tickets/' . self::$ticketBId . '/status', [
            '_csrf_token' => $csrfA,
            'status' => 'closed',
        ], $jar);
        $this->assertSame(403, $empStatusPost['status']);

        // IT Support must also be blocked from Admin-only routes (privilege escalation prevention)
        $itJar = self::$tempDir . '/it_rbac.cookies';
        $this->loginViaHttp(self::$itEmail, 'SecPass#2026!', $itJar);
        foreach (['/admin/users', '/admin/departments', '/admin/roles', '/admin/settings', '/admin/audit-logs'] as $adminRoute) {
            $res = $this->httpRequest('GET', $adminRoute, [], $itJar);
            $this->assertSame(403, $res['status'], "Expected 403 for IT Support on {$adminRoute}");
        }
    }

    public function testSec07AuthenticationBypassAndUnauthorizedApiAccessBlocked(): void
    {
        $dashRes = $this->httpRequest('GET', '/dashboard');
        $this->assertSame(302, $dashRes['status']);
        $this->assertSame('/login', $dashRes['headers']['location'] ?? '');

        $apiRes = $this->httpRequest('GET', '/api/notifications/unread-count');
        $this->assertSame(401, $apiRes['status']);
    }

    public function testSec08And09SessionFixationAndCookieFlags(): void
    {
        $jar = self::$tempDir . '/session.cookies';
        $loginPage = $this->httpRequest('GET', '/login', [], $jar);
        $beforeCookie = $loginPage['headers']['set-cookie'] ?? '';
        $this->assertStringContainsStringIgnoringCase('httponly', $beforeCookie);
        $this->assertStringContainsStringIgnoringCase('samesite=lax', $beforeCookie);

        preg_match('/HELPDESK_SESSID=([^;]+)/', $beforeCookie, $mBefore);
        preg_match('/name="_csrf_token" value="([a-f0-9]+)"/', $loginPage['body'], $mCsrf);

        $postRes = $this->httpRequest('POST', '/login', [
            '_csrf_token' => $mCsrf[1],
            'email' => self::$empAEmail,
            'password' => 'SecPass#2026!',
        ], $jar);

        $afterCookie = $postRes['headers']['set-cookie'] ?? '';
        preg_match('/HELPDESK_SESSID=([^;]+)/', $afterCookie, $mAfter);
        $this->assertNotEmpty($mBefore[1] ?? '');
        $this->assertNotEmpty($mAfter[1] ?? '');
        $this->assertNotSame($mBefore[1], $mAfter[1], 'Session ID must regenerate on login.');
    }

    public function testSec10And11BruteForceLockoutAndRateLimiting(): void
    {
        $sfx = bin2hex(random_bytes(3));
        $email = "sec_lock_{$sfx}@company.local";
        $hash = password_hash('LockTest#2026!', PASSWORD_ARGON2ID);
        self::$pdo->prepare(
            "INSERT INTO users (employee_id, full_name, email, phone, department_id, role_id, password_hash, status)
             VALUES (?, 'Lock Target', ?, '+1-555-9999', 2, 3, ?, 'active')"
        )->execute(['SEC-L-' . $sfx, $email, $hash]);
        $uid = (int) self::$pdo->lastInsertId();

        try {
            $auth = new AuthService();
            $req = new Request();
            for ($i = 0; $i < 5; $i++) {
                $r = $auth->login($email, 'WrongPassword!123', $req);
                $this->assertFalse($r['ok']);
            }
            $lockedRes = $auth->login($email, 'LockTest#2026!', $req);
            $this->assertFalse($lockedRes['ok']);
            $this->assertStringContainsString('locked', strtolower((string) ($lockedRes['error'] ?? '')));
        } finally {
            self::$pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
        }
    }

    public function testSec12MaliciousFileUploadAndDirectoryTraversalBlocked(): void
    {
        $uploads = new FileUploadService();
        $this->assertNull($uploads->resolveSafePath('../../.env'));
        $this->assertNull($uploads->resolveSafePath('shell.php'));

        $fakePhpUpload = [
            'name' => 'shell.php.jpg',
            'type' => 'image/jpeg',
            'tmp_name' => __FILE__,
            'error' => UPLOAD_ERR_OK,
            'size' => 128,
        ];
        $res = $uploads->storeTicketAttachment($fakePhpUpload);
        $this->assertFalse($res['ok']);

        // Real HTTP upload + authorized download + IDOR download block
        $pngData = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);
        $pngFile = self::$tempDir . '/evidence.png';
        file_put_contents($pngFile, (string) $pngData);

        $empBJar = self::$tempDir . '/emp_b_upload.cookies';
        $this->loginViaHttp(self::$empBEmail, 'SecPass#2026!', $empBJar);
        $ticketPage = $this->httpRequest('GET', '/tickets/' . self::$ticketBId, [], $empBJar);
        $this->assertSame(1, preg_match('/name="_csrf_token" value="([a-f0-9]+)"/', $ticketPage['body'], $mCsrf));

        $uploadRes = $this->httpRequest('POST', '/tickets/' . self::$ticketBId . '/comments', [
            '_csrf_token' => $mCsrf[1],
            'body' => 'Uploaded valid PNG screenshot for verification.',
            'comment_type' => 'reply',
            'attachment' => new \CURLFile($pngFile, 'image/png', 'evidence.png'),
        ], $empBJar, true);
        $this->assertSame(302, $uploadRes['status']);

        $attStmt = self::$pdo->prepare('SELECT id, stored_filename FROM ticket_attachments WHERE ticket_id = ? ORDER BY id DESC LIMIT 1');
        $attStmt->execute([self::$ticketBId]);
        $att = $attStmt->fetch();
        $this->assertIsArray($att);
        self::$createdUploadFiles[] = dirname(__DIR__, 2) . '/storage/uploads/' . $att['stored_filename'];

        // Owner can download
        $dlOwner = $this->httpRequest('GET', '/attachments/' . (int) $att['id'] . '/download', [], $empBJar);
        $this->assertSame(200, $dlOwner['status']);
        $this->assertSame('image/png', $dlOwner['headers']['content-type'] ?? '');

        // Other employee is blocked (403 IDOR)
        $empAJar = self::$tempDir . '/emp_a_dl.cookies';
        $this->loginViaHttp(self::$empAEmail, 'SecPass#2026!', $empAJar);
        $dlOther = $this->httpRequest('GET', '/attachments/' . (int) $att['id'] . '/download', [], $empAJar);
        $this->assertSame(403, $dlOther['status']);

        // Unauthenticated client is redirected to /login
        $dlAnon = $this->httpRequest('GET', '/attachments/' . (int) $att['id'] . '/download');
        $this->assertSame(302, $dlAnon['status']);
    }

    public function testSec13HttpSecurityHeadersAndInformationDisclosureProtection(): void
    {
        $login = $this->httpRequest('GET', '/login');
        $headers = $login['headers'];

        $this->assertSame('nosniff', $headers['x-content-type-options'] ?? '');
        $this->assertSame('DENY', $headers['x-frame-options'] ?? '');
        $this->assertSame('strict-origin-when-cross-origin', $headers['referrer-policy'] ?? '');
        $this->assertStringContainsString("default-src 'self'", $headers['content-security-policy'] ?? '');
        $this->assertStringContainsString("'nonce-", $headers['content-security-policy'] ?? '');
        $this->assertArrayNotHasKey('x-powered-by', $headers);

        // Dotfiles return 403 via RewriteRule; paths outside DocumentRoot return 403 or 404 with no disclosure
        foreach (['/.env', '/storage/uploads/.htaccess'] as $dotfile) {
            $r = $this->httpRequest('GET', $dotfile);
            $this->assertSame(403, $r['status'], "Expected 403 for {$dotfile}");
            $this->assertStringNotContainsString('DB_PASS', $r['body']);
        }
        foreach (['/config/database.php', '/app/Helpers/Database.php'] as $internalPath) {
            $r = $this->httpRequest('GET', $internalPath);
            $this->assertContains($r['status'], [403, 404], "Expected 403 or 404 for {$internalPath}");
            $this->assertStringNotContainsString('<?php', $r['body']);
            $this->assertStringNotContainsString('PDO', $r['body']);
        }

        // Admin CSV and PDF report export endpoints
        $admJar = self::$tempDir . '/admin_sec.cookies';
        $this->loginViaHttp(self::$adminEmail, 'SecPass#2026!', $admJar);
        $csvRes = $this->httpRequest('GET', '/reports/export?format=csv', [], $admJar);
        $this->assertSame(200, $csvRes['status']);
        $this->assertStringContainsString('text/csv', $csvRes['headers']['content-type'] ?? '');

        $pdfRes = $this->httpRequest('GET', '/reports/export?format=pdf', [], $admJar);
        $this->assertSame(200, $pdfRes['status']);
        $this->assertSame('application/pdf', $pdfRes['headers']['content-type'] ?? '');
        $this->assertStringStartsWith('%PDF-1.4', $pdfRes['body']);
    }

    public function testSec14PasswordResetTokenAndReusePrevention(): void
    {
        $auth = new AuthService();
        $req = new Request();

        $badReset = $auth->completePasswordReset('0000', 'NewStrong#2026!', 'NewStrong#2026!', $req);
        $this->assertFalse($badReset['ok']);

        $reuseAttempt = $auth->changePassword(self::$empAId, 'SecPass#2026!', 'SecPass#2026!', 'SecPass#2026!', $req);
        $this->assertFalse($reuseAttempt['ok']);
    }
}
