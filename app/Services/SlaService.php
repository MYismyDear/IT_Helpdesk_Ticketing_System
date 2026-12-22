<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Database;
use App\Repositories\SlaRepository;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

/**
 * Calculates SLA deadlines honoring business hours and company holidays, and flags overdue/escalated tickets.
 */
final class SlaService
{
    private SlaRepository $slaRepo;
    private NotificationService $notifications;
    private PDO $pdo;

    public function __construct(
        ?SlaRepository $slaRepo = null,
        ?NotificationService $notifications = null,
        ?PDO $pdo = null
    ) {
        $this->pdo = $pdo ?? Database::connection();
        $this->slaRepo = $slaRepo ?? new SlaRepository($this->pdo);
        $this->notifications = $notifications ?? new NotificationService(null, $this->pdo);
    }

    /**
     * @return array{response_due_at: string, resolution_due_at: string}
     */
    public function calculateDueDates(string $priority, ?DateTimeImmutable $startUtc = null): array
    {
        $start = ($startUtc ?? new DateTimeImmutable('now', new DateTimeZone('UTC')));
        $rule = $this->slaRepo->findRuleByPriority($priority);

        if ($rule === null) {
            return [
                'response_due_at' => $start->add(new DateInterval('PT4H'))->format('Y-m-d H:i:s'),
                'resolution_due_at' => $start->add(new DateInterval('PT48H'))->format('Y-m-d H:i:s'),
            ];
        }

        $respMinutes = max(1, (int) $rule['initial_response_minutes']);
        $resMinutes = max(1, (int) $rule['resolution_minutes']);
        $businessOnly = (int) $rule['business_hours_only'] === 1;

        if (!$businessOnly) {
            return [
                'response_due_at' => $start->modify("+{$respMinutes} minutes")->format('Y-m-d H:i:s'),
                'resolution_due_at' => $start->modify("+{$resMinutes} minutes")->format('Y-m-d H:i:s'),
            ];
        }

        $holidays = $this->slaRepo->allHolidays();
        $workStart = (string) ($rule['work_start_time'] ?? '09:00:00');
        $workEnd = (string) ($rule['work_end_time'] ?? '18:00:00');

        return [
            'response_due_at' => $this->addBusinessMinutes($start, $respMinutes, $workStart, $workEnd, $holidays)->format('Y-m-d H:i:s'),
            'resolution_due_at' => $this->addBusinessMinutes($start, $resMinutes, $workStart, $workEnd, $holidays)->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Evaluates active unresolved tickets for SLA breach / escalation and notifies assignees & admins.
     */
    public function evaluateOverdueAndEscalations(): int
    {
        $stmt = $this->pdo->query(
            "SELECT t.id, t.ticket_number, t.subject, t.priority, t.assigned_to, t.sla_resolution_due_at, t.created_at, t.is_overdue, t.escalated_at
             FROM tickets t
             WHERE t.status IN ('open', 'assigned', 'in_progress', 'pending', 'reopened')
               AND t.sla_resolution_due_at IS NOT NULL"
        );
        $tickets = $stmt->fetchAll();
        $nowUtc = gmdate('Y-m-d H:i:s');
        $updated = 0;

        foreach ($tickets as $t) {
            $ticketId = (int) $t['id'];
            $dueAt = (string) $t['sla_resolution_due_at'];

            if ((int) $t['is_overdue'] === 0 && $dueAt < $nowUtc) {
                $upd = $this->pdo->prepare('UPDATE tickets SET is_overdue = 1 WHERE id = :id');
                $upd->execute([':id' => $ticketId]);
                $updated++;

                $this->notifications->notifyAdminsAndAssignee(
                    $ticketId,
                    $t['assigned_to'] !== null ? (int) $t['assigned_to'] : null,
                    'ticket_overdue',
                    "Overdue Ticket: {$t['ticket_number']}",
                    "Ticket {$t['ticket_number']} ({$t['subject']}) has exceeded its SLA resolution target."
                );
            } elseif ((int) $t['is_overdue'] === 0 && strtotime($dueAt) - time() <= 3600 && strtotime($dueAt) > time()) {
                // Approaching SLA within 60 minutes: notify once if not already notified
                $check = $this->pdo->prepare(
                    "SELECT 1 FROM notifications WHERE ticket_id = :tid AND event_type = 'sla_approaching' LIMIT 1"
                );
                $check->execute([':tid' => $ticketId]);
                if ($check->fetchColumn() === false && $t['assigned_to'] !== null) {
                    $this->notifications->notifyUser(
                        (int) $t['assigned_to'],
                        $ticketId,
                        'sla_approaching',
                        "SLA Deadline Approaching: {$t['ticket_number']}",
                        "Ticket {$t['ticket_number']} is due within 60 minutes."
                    );
                }
            }

            // Escalate unresolved critical tickets or severely overdue tickets
            if ($t['escalated_at'] === null && $t['priority'] === 'critical') {
                $rule = $this->slaRepo->findRuleByPriority('critical');
                $escMins = $rule !== null ? (int) $rule['escalation_minutes'] : 120;
                if ((time() - strtotime((string) $t['created_at'])) >= ($escMins * 60)) {
                    $escUpd = $this->pdo->prepare('UPDATE tickets SET escalated_at = UTC_TIMESTAMP() WHERE id = :id');
                    $escUpd->execute([':id' => $ticketId]);
                    $this->notifications->notifyAdminsAndAssignee(
                        $ticketId,
                        $t['assigned_to'] !== null ? (int) $t['assigned_to'] : null,
                        'ticket_escalated',
                        "Critical Ticket Escalated: {$t['ticket_number']}",
                        "Critical ticket {$t['ticket_number']} remains unresolved beyond {$escMins} minutes and has been escalated."
                    );
                }
            }
        }

        return $updated;
    }

    /**
     * @param array<int, array<string, mixed>> $holidays
     */
    private function addBusinessMinutes(
        DateTimeImmutable $start,
        int $minutesToAdd,
        string $workStartTime,
        string $workEndTime,
        array $holidays
    ): DateTimeImmutable {
        $holidayDates = [];
        $recurringMonthDays = [];
        foreach ($holidays as $h) {
            $d = (string) $h['holiday_date'];
            $holidayDates[$d] = true;
            if ((int) ($h['is_recurring'] ?? 0) === 1 && strlen($d) === 10) {
                $recurringMonthDays[substr($d, 5)] = true;
            }
        }

        $cursor = $start;
        $remaining = $minutesToAdd;
        $guard = 0;

        while ($remaining > 0 && $guard < 3650) {
            $guard++;
            $dateStr = $cursor->format('Y-m-d');
            $dayOfWeek = (int) $cursor->format('N'); // 6=Sat, 7=Sun
            $isHoliday = isset($holidayDates[$dateStr]) || isset($recurringMonthDays[$cursor->format('m-d')]);

            if ($dayOfWeek >= 6 || $isHoliday) {
                $cursor = new DateTimeImmutable($dateStr . ' ' . $workStartTime, new DateTimeZone('UTC'));
                $cursor = $cursor->modify('+1 day');
                continue;
            }

            $windowStart = new DateTimeImmutable($dateStr . ' ' . $workStartTime, new DateTimeZone('UTC'));
            $windowEnd = new DateTimeImmutable($dateStr . ' ' . $workEndTime, new DateTimeZone('UTC'));

            if ($cursor < $windowStart) {
                $cursor = $windowStart;
            }

            if ($cursor >= $windowEnd) {
                $cursor = (new DateTimeImmutable($dateStr . ' ' . $workStartTime, new DateTimeZone('UTC')))->modify('+1 day');
                continue;
            }

            $availableMinutes = (int) floor(($windowEnd->getTimestamp() - $cursor->getTimestamp()) / 60);
            if ($availableMinutes <= 0) {
                $cursor = (new DateTimeImmutable($dateStr . ' ' . $workStartTime, new DateTimeZone('UTC')))->modify('+1 day');
                continue;
            }

            if ($remaining <= $availableMinutes) {
                return $cursor->modify("+{$remaining} minutes");
            }

            $remaining -= $availableMinutes;
            $cursor = (new DateTimeImmutable($dateStr . ' ' . $workStartTime, new DateTimeZone('UTC')))->modify('+1 day');
        }

        return $cursor;
    }
}
