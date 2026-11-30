<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../src/AuthService.php';
require_once __DIR__ . '/../src/ReportService.php';
require_once __DIR__ . '/../src/ClaimService.php';

$pdo = null;
$userIds = [];
$reportIds = [];
$passed = 0;
$failure = null;
$check = function (bool $condition, string $label) use (&$passed): void {
    if (!$condition) {
        throw new RuntimeException($label);
    }
    $passed++;
    echo 'PASS: ' . $label . PHP_EOL;
};
$rejects = function (callable $action, string $class, int $code, string $label) use ($check): void {
    try {
        $action();
    } catch (Throwable $error) {
        $check($error instanceof $class && $error->getCode() === $code, $label);
        return;
    }
    throw new RuntimeException($label);
};

try {
    $pdo = Database::connect();
    $engines = $pdo->query("SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('users', 'item_reports', 'claims')")->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach (['users', 'item_reports', 'claims'] as $table) {
        if (strtolower($engines[$table] ?? '') !== 'innodb') {
            throw new RuntimeException('The ' . $table . ' table must use InnoDB.');
        }
    }
    $prefix = 'ClaimCheck-' . bin2hex(random_bytes(8));
    foreach (['finder', 'first', 'second'] as $name) {
        $userIds[] = AuthService::register('Claim check ' . $name,
            $prefix . '-' . $name . '@example.test', bin2hex(random_bytes(16)));
    }
    [$finder, $first, $second] = $userIds;
    $reports = new ReportService($pdo);
    $claims = new ClaimService($pdo);
    $data = ['item_name' => $prefix, 'description' => 'Temporary claim check',
        'location' => 'Library', 'event_date' => '2026-01-01', 'report_type' => 'found'];
    $reportIds[] = $found = $reports->create($finder, $data);
    $reportIds[] = $lost = $reports->create($finder, array_replace($data, ['report_type' => 'lost']));
    $claimStatus = function (int $id) use ($pdo): string {
        $query = $pdo->prepare('SELECT status FROM claims WHERE claim_id = ?');
        $query->execute([$id]);
        return (string) $query->fetchColumn();
    };

    $firstClaim = $claims->submit($found, $first, 'First private identifying detail');
    $check($firstClaim > 0 && $claimStatus($firstClaim) === 'pending', 'A valid claim starts pending');
    $rejects(fn() => $claims->submit($found, $finder, 'Own report evidence'), DomainException::class, 403,
        'A finder cannot claim their own report');
    $rejects(fn() => $claims->submit($lost, $first, 'Lost report evidence'), DomainException::class, 409,
        'Lost reports do not accept claims');
    $rejects(fn() => $claims->submit($found, $first, 'Duplicate identifying detail'), DomainException::class, 409,
        'A duplicate pending claim is rejected');
    $rejects(fn() => $claims->submit($found, $second, 'short'), InvalidArgumentException::class, 0,
        'Short identifying details are rejected');
    $rejects(fn() => $claims->listForReport($found, $second), DomainException::class, 403,
        'Another student cannot read the finder review');

    $secondClaim = $claims->submit($found, $second, 'Second private identifying detail');
    $own = $claims->listByClaimant($first);
    $check(count($own) === 1 && (int) $own[0]['claim_id'] === $firstClaim,
        'A claimant sees only their own claim');
    $check(count($claims->listForReport($found, $finder)) === 2, 'The finder sees both claims');
    $rejects(fn() => $claims->approve($firstClaim, $second), DomainException::class, 403,
        'Another student cannot approve a claim');
    $rejects(fn() => $claims->reject($firstClaim, $second), DomainException::class, 403,
        'Another student cannot reject a claim');
    $rejects(fn() => $claims->markReturned($found, $finder), DomainException::class, 409,
        'An open item cannot be marked returned');

    $claims->reject($secondClaim, $finder);
    $check($claimStatus($secondClaim) === 'rejected' && $reports->findById($found)['status'] === 'open',
        'Rejection leaves the report open');
    $rejects(fn() => $claims->reject($secondClaim, $finder), DomainException::class, 409,
        'A decided claim cannot be rejected again');
    $replacement = $claims->submit($found, $second, 'New identifying detail after rejection');
    $check($replacement !== $secondClaim && $claimStatus($replacement) === 'pending',
        'A rejected student can submit a new claim');

    $claims->approve($firstClaim, $finder);
    $check($claimStatus($firstClaim) === 'approved', 'The selected claim becomes approved');
    $check($reports->findById($found)['status'] === 'reserved', 'Approval reserves the item');
    $check($claimStatus($replacement) === 'closed', 'Other pending claims close after approval');
    $check($claimStatus($secondClaim) === 'rejected', 'Earlier rejection stays recorded');
    $rejects(fn() => $claims->approve($replacement, $finder), DomainException::class, 409,
        'A second approval is rejected');
    $rejects(fn() => $claims->submit($found, $second, 'Evidence after reservation'), DomainException::class, 409,
        'A reserved item rejects new claims');
    $rejects(fn() => $claims->markReturned($found, $second), DomainException::class, 403,
        'Only the finder can record the return');

    $claims->markReturned($found, $finder);
    $check($reports->findById($found)['status'] === 'returned', 'The finder can confirm handover');
    $check($claimStatus($firstClaim) === 'approved', 'The approved claim remains in the history');
    $rejects(fn() => $claims->markReturned($found, $finder), DomainException::class, 409,
        'A second return is rejected');
    $rejects(fn() => $claims->submit($found, $second, 'Evidence after return'), DomainException::class, 409,
        'A returned item rejects new claims');
    $check(!$pdo->inTransaction(), 'Service transactions are finished');
} catch (Throwable $error) {
    $failure = $error;
} finally {
    if ($pdo !== null) {
        try {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($reportIds !== []) {
                $marks = implode(',', array_fill(0, count($reportIds), '?'));
                $pdo->prepare('DELETE FROM claims WHERE report_id IN (' . $marks . ')')->execute($reportIds);
                $pdo->prepare('DELETE FROM item_reports WHERE report_id IN (' . $marks . ')')->execute($reportIds);
                $verify = $pdo->prepare('SELECT COUNT(*) FROM item_reports WHERE report_id IN (' . $marks . ')');
                $verify->execute($reportIds);
                $check((int) $verify->fetchColumn() === 0, 'Temporary reports and their claims are removed');
            }
            if ($userIds !== []) {
                $marks = implode(',', array_fill(0, count($userIds), '?'));
                $pdo->prepare('DELETE FROM users WHERE user_id IN (' . $marks . ')')->execute($userIds);
                $verify = $pdo->prepare('SELECT COUNT(*) FROM users WHERE user_id IN (' . $marks . ')');
                $verify->execute($userIds);
                $check((int) $verify->fetchColumn() === 0, 'Temporary accounts are removed');
            }
        } catch (Throwable $error) {
            $failure = $failure ?? $error;
            fwrite(STDERR, 'FAIL: Cleanup: ' . $error->getMessage() . PHP_EOL);
        }
    }
}

if ($failure !== null) {
    fwrite(STDERR, 'FAIL: ' . $failure->getMessage() . PHP_EOL);
    exit(1);
}
echo $passed . ' claim and return checks passed.' . PHP_EOL;
