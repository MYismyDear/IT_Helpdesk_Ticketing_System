<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Helpers\Auth;
use App\Helpers\Config;
use App\Helpers\Database;
use App\Helpers\Request;
use App\Helpers\Session;
use App\Helpers\SimplePdf;
use App\Repositories\DepartmentRepository;
use App\Repositories\EquipmentRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\TicketRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\EquipmentService;
use App\Services\ReportService;
use App\Services\SlaService;
use App\Services\TicketService;
use Dotenv\Dotenv;
use PDO;
use PHPUnit\Framework\TestCase;

final class CoreWorkflowTest extends TestCase
{
    private static PDO $pdo;
    private static int $employeeId = 0;
    private static int $itUserId = 0;
    private static int $ticketId = 0;
    private static int $equipmentId = 0;
    private static int $departmentId = 0;

    public static function setUpBeforeClass(): void
    {
        $rootPath = dirname(__DIR__, 2);
        if (is_file($rootPath . '/.env')) {
            Dotenv::createImmutable($rootPath)->safeLoad();
        }
        Config::setConfigDir($rootPath . '/config');
        Database::reset();
        self::$pdo = Database::connection();
        Session::start();
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$ticketId > 0) {
            self::$pdo->prepare('DELETE FROM tickets WHERE id = ?')->execute([self::$ticketId]);
        }
        if (self::$equipmentId > 0) {
            self::$pdo->prepare('DELETE FROM maintenance_records WHERE equipment_id = ?')->execute([self::$equipmentId]);
            self::$pdo->prepare('DELETE FROM equipment WHERE id = ?')->execute([self::$equipmentId]);
        }
        if (self::$employeeId > 0) {
            self::$pdo->prepare('DELETE FROM users WHERE id = ?')->execute([self::$employeeId]);
        }
        if (self::$itUserId > 0) {
            self::$pdo->prepare('DELETE FROM users WHERE id = ?')->execute([self::$itUserId]);
        }
        if (self::$departmentId > 0) {
            self::$pdo->prepare('DELETE FROM departments WHERE id = ?')->execute([self::$departmentId]);
        }
        Auth::clear();
    }

    public function testDepartmentCreationAndEmployeeRegistration(): void
    {
        $deptRepo = new DepartmentRepository(self::$pdo);
        $suffix = bin2hex(random_bytes(3));
        self::$departmentId = $deptRepo->create('TST' . strtoupper($suffix), 'Test Dept ' . $suffix, 'QA', 'Floor 9');
        $this->assertGreaterThan(0, self::$departmentId);

        $authService = new AuthService();
        $req = new Request();

        $res = $authService->register([
            'employee_id' => 'EMP-F-' . $suffix,
            'full_name' => 'Feature Test Employee',
            'email' => "feat_emp_{$suffix}@company.local",
            'phone' => '+1-555-8001',
            'department_id' => self::$departmentId,
            'password' => 'StrongPass#2026!',
            'confirm_password' => 'StrongPass#2026!',
            'role_id' => 1, // Attempted role injection must be ignored
        ], $req);

        $this->assertTrue($res['ok'], $res['error'] ?? '');
        self::$employeeId = (int) $res['user_id'];

        $user = (new UserRepository(self::$pdo))->findById(self::$employeeId);
        $this->assertNotNull($user);
        $this->assertSame('employee', $user['role_slug']);
    }

    public function testEquipmentAndMaintenanceLifecycle(): void
    {
        $eqService = new EquipmentService();
        $req = new Request();
        $suffix = strtoupper(bin2hex(random_bytes(3)));

        $res = $eqService->save(null, [
            'equipment_code' => 'EQ-TST-' . $suffix,
            'name' => 'Test Workstation Monitor',
            'equipment_type' => 'monitor',
            'brand' => 'Dell',
            'model' => 'UltraSharp U2724D',
            'serial_number' => 'SN-TST-' . $suffix,
            'assigned_user_id' => (string) self::$employeeId,
            'department_id' => self::$departmentId,
            'office_location' => 'HQ Floor 9',
            'purchase_date' => '2026-01-10',
            'warranty_expiry_date' => '2029-01-10',
            'equipment_condition' => 'needs_inspection',
            'equipment_status' => 'assigned',
        ], 1, $req);

        $this->assertTrue($res['ok'], $res['error'] ?? '');
        self::$equipmentId = (int) $res['id'];

        $maintRes = $eqService->recordMaintenance(self::$equipmentId, [
            'maintenance_type' => 'inspection',
            'condition_after' => 'good',
            'summary' => 'Inspected display panel and replaced DisplayPort cable.',
        ], 2, $req);
        $this->assertTrue($maintRes['ok'], $maintRes['error'] ?? '');

        $eq = (new EquipmentRepository(self::$pdo))->findById(self::$equipmentId);
        $this->assertNotNull($eq);
        $this->assertSame('good', $eq['equipment_condition']);
    }

    public function testTicketLifecycleSlaNotificationsAndInternalNotes(): void
    {
        $req = new Request();
        $ticketService = new TicketService();
        $ticketRepo = new TicketRepository(self::$pdo);

        // Create ticket as employee
        $empUser = (new UserRepository(self::$pdo))->findById(self::$employeeId);
        Auth::setUser($empUser, ['tickets.view_own', 'tickets.create', 'tickets.confirm_close', 'tickets.reopen']);

        $createRes = $ticketService->createTicket([
            'subject' => 'Monitor flickering intermittently',
            'description' => 'Display flickers every few minutes when connected to dock.',
            'category_id' => 1,
            'equipment_id' => (string) self::$equipmentId,
            'equipment_name' => '',
            'office_location' => 'HQ Floor 9',
            'room_number' => '902',
            'priority' => 'high',
        ], null, self::$employeeId, $req);

        $this->assertTrue($createRes['ok'], $createRes['error'] ?? '');
        self::$ticketId = (int) $createRes['ticket_id'];

        $ticket = $ticketRepo->findById(self::$ticketId);
        $this->assertNotNull($ticket);
        $this->assertSame('open', $ticket['status']);
        $this->assertNotEmpty($ticket['sla_response_due_at']);
        $this->assertNotEmpty($ticket['sla_resolution_due_at']);

        // Assign ticket to IT Support (seeded user id 2)
        $assignRes = $ticketService->assignTicket(self::$ticketId, 2, 2, 'it_support', $req);
        $this->assertTrue($assignRes['ok'], $assignRes['error'] ?? '');

        // Move to in_progress and add internal IT note
        $progRes = $ticketService->updateStatusAndDetails(self::$ticketId, [
            'status' => 'in_progress',
            'priority' => 'high',
            'diagnosis' => 'Suspected faulty USB-C dock firmware.',
            'resolution_details' => '',
        ], 2, 'it_support', $req);
        $this->assertTrue($progRes['ok'], $progRes['error'] ?? '');

        Auth::setUser((new UserRepository(self::$pdo))->findById(2), ['tickets.view_assigned', 'tickets.internal_note']);
        $noteRes = $ticketService->addComment(self::$ticketId, 'Internal note: check spare stock in Room 3B.', 'internal_note', null, 2, 'it_support', $req);
        $this->assertTrue($noteRes['ok'], $noteRes['error'] ?? '');

        // Internal note must NEVER be returned when includeInternal = false
        $empComments = $ticketRepo->getComments(self::$ticketId, false);
        $this->assertCount(0, $empComments);
        $itComments = $ticketRepo->getComments(self::$ticketId, true);
        $this->assertCount(1, $itComments);

        // Resolve requires resolution details
        $badResolve = $ticketService->updateStatusAndDetails(self::$ticketId, [
            'status' => 'resolved',
            'priority' => 'high',
            'diagnosis' => 'Dock firmware issue.',
            'resolution_details' => '',
        ], 2, 'it_support', $req);
        $this->assertFalse($badResolve['ok']);

        $goodResolve = $ticketService->updateStatusAndDetails(self::$ticketId, [
            'status' => 'resolved',
            'priority' => 'high',
            'diagnosis' => 'Dock firmware issue.',
            'resolution_details' => 'Updated dock firmware and verified 4K output.',
        ], 2, 'it_support', $req);
        $this->assertTrue($goodResolve['ok'], $goodResolve['error'] ?? '');

        // Employee confirms and closes, then reopens
        $closeRes = $ticketService->confirmOrReopenByOwner(self::$ticketId, 'close', self::$employeeId, 'employee', $req);
        $this->assertTrue($closeRes['ok'], $closeRes['error'] ?? '');

        $reopenRes = $ticketService->confirmOrReopenByOwner(self::$ticketId, 'reopen', self::$employeeId, 'employee', $req);
        $this->assertTrue($reopenRes['ok'], $reopenRes['error'] ?? '');

        $history = $ticketRepo->getHistory(self::$ticketId);
        $this->assertGreaterThanOrEqual(6, count($history));

        // Employee received notifications
        $notifCount = (new NotificationRepository(self::$pdo))->countUnreadForUser(self::$employeeId);
        $this->assertGreaterThanOrEqual(3, $notifCount);
    }

    public function testDashboardReportingAndPdfGeneration(): void
    {
        $reports = new ReportService(self::$pdo);
        $adminData = $reports->getAdminDashboard();
        $this->assertArrayHasKey('counts', $adminData);
        $this->assertArrayHasKey('charts', $adminData);

        $rows = $reports->queryReportRows([]);
        $this->assertNotEmpty($rows);

        $pdf = SimplePdf::buildReport(
            'Test Report',
            'Generated UTC',
            ['Ticket', 'Subject'],
            [['TKT-2026-00001', 'Sample Ticket']]
        );
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
    }

    public function testSlaCalculationHonorsWeekendsAndHolidays(): void
    {
        $sla = new SlaService(null, null, self::$pdo);
        // Saturday 2026-12-05 10:00 UTC -> High (60 mins business hours) should land Monday 2026-12-07 10:00 UTC
        $saturday = new \DateTimeImmutable('2026-12-05 10:00:00', new \DateTimeZone('UTC'));
        $due = $sla->calculateDueDates('high', $saturday);
        $this->assertSame('2026-12-07 10:00:00', $due['response_due_at']);
    }
}
