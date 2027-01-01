<?php
declare(strict_types=1);

namespace Holomed\Cms;

use RuntimeException;

if (isset($_SERVER['HTTP_HOST'])) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/InvitationTrial.php';

$checks = 0;
function expectTrial(bool $ok, string $reason): void
{
    global $checks;
    if (!$ok) {
        throw new RuntimeException($reason);
    }
    $checks++;
}

$now = 1800000000;
$shipped = [
    'state' => 'shipped', 'paid' => true, 'method' => 'internal', 'source' => 'internal',
    'lang' => 'nl', 'quote' => ['lines' => [['key' => 'g101', 'n' => 3], ['key' => 'g102', 'n' => 1]]],
    'email' => 'ignore@example.invalid', 'token' => 'ignore', 'attribution' => 'direct',
];
$catalog = [
    'g101' => ['name' => ['nl' => 'Olie · Citroen', 'en' => 'Oil · Lemon']],
    'g102' => ['name' => ['nl' => 'Olie · Sinaasappel', 'en' => 'Oil · Orange']],
];
$mapping = [
    'reviewIds' => ['nl' => '18049', 'en' => '10684'],
    'paths' => ['nl' => '/nl/product/olie/?smaak=citroen', 'en' => '/product/oil/?flavour=lemon'],
];
$map = ['g101' => $mapping, 'g102' => $mapping];
expectTrial(InvitationTrial::summary($shipped) === null, 'No invented job');

foreach (['nl', 'en'] as $lang) {
    $order = ['lang' => $lang] + $shipped;
    InvitationTrial::schedule($order, 'FV-20001', $now, $catalog, $map);
    $due = $now + 7 * 86400;
    expectTrial(InvitationTrial::summary($order) === [
        'status' => 'scheduled', 'language' => $lang, 'delay' => 7, 'dueAt' => $due,
        'products' => 1, 'external' => false,
    ], 'Tester sees only the operational summary');
    $path = $lang === 'nl' ? '/nl/product/olie/' : '/product/oil/';
    expectTrial($order['invitation']['body'] === [
        'email' => 'finalvit-60@example.invalid', 'order' => 'FV-20001', 'language' => $lang, 'delay' => 0,
        'order_data' => ['products' => [[
            'id' => $mapping['reviewIds'][$lang], 'name' => $lang === 'nl' ? 'Olie' : 'Oil',
            'url' => 'https://new.finalvit.com/v6-0' . $path,
        ]]],
    ], 'Localized order, no customer fields, one product per parent');
    $before = $order;
    InvitationTrial::schedule($order, 'FV-19999', $now + 900, [], []);
    InvitationTrial::simulate($order, $due - 1);
    expectTrial($order === $before, 'No reschedule or early simulation');

    foreach ([
        ['simulated', ['status' => 'success', 'message' => 'Invite successfully added to queue!']],
        ['duplicate', ['status' => 'success', 'message' => 'Invitation already sent for this order.']],
        ['error', ['status' => 'error', 'message' => 'Invite successfully added to queue!']],
        ['error', ['status' => 'success', 'message' => 'Unexpected provider response']],
        ['error', []],
    ] as [$expected, $response]) {
        $copy = $before;
        InvitationTrial::simulate($copy, $due, $response);
        expectTrial($copy['invitation']['status'] === $expected && !isset($copy['invitation']['body']), 'Closed ' . $expected);
        $closed = $copy;
        InvitationTrial::simulate($copy, $due + 1);
        InvitationTrial::cancel($copy);
        InvitationTrial::schedule($copy, 'FV-20001', $now, $catalog, $map);
        expectTrial($copy === $closed, 'Closed job is never sent twice');
    }
    foreach (['email' => 'unexpected@example.invalid', 'language' => 'de', 'delay' => 7] as $key => $value) {
        $copy = $before;
        $copy['invitation']['body'][$key] = $value;
        InvitationTrial::simulate($copy, $due);
        expectTrial($copy['invitation']['status'] === 'error', 'Reject changed request ' . $key);
    }

    $copy = $before;
    InvitationTrial::cancel($copy);
    InvitationTrial::simulate($copy, $due);
    expectTrial($copy['invitation']['status'] === 'cancelled' && !isset($copy['invitation']['body']), 'Return before due');
}
foreach ([
    ['paid' => false], ['state' => 'paid'], ['state' => 'failed'], ['state' => 'canceled'], ['state' => 'inspecting'],
    ['state' => 'returned'], ['refundStatus' => 'pending'], ['lang' => 'fr'], ['method' => 'mollie'], ['source' => 'poll'],
] as $change) {
    $order = $change + $shipped;
    InvitationTrial::schedule($order, 'FV-20001', $now, $catalog, $map);
    expectTrial(!isset($order['invitation']), 'Ineligible shipment');
    $copy = $change + $before;
    InvitationTrial::simulate($copy, $due);
    expectTrial($copy['invitation']['status'] === 'cancelled', 'Eligibility is rechecked at simulated send time');
}

foreach ([0, 3, 14] as $delay) {
    $order = $shipped;
    InvitationTrial::schedule($order, 'FV-20001', $now, $catalog, $map, $delay);
    $due = $now + $delay * 86400;
    expectTrial($order['invitation']['dueAt'] === $due && $order['invitation']['body']['delay'] === 0, 'One local delay');
    InvitationTrial::simulate($order, $due);
    expectTrial($order['invitation']['status'] === 'simulated', 'Time reached');
}
foreach ([
    ['reviewIds', ''], ['reviewIds', '0'], ['reviewIds', 'SKU-9'], ['paths', 'https://example.invalid/'],
    ['paths', '/product/olie/'], ['paths', '/nl/product/%2e%2e/'], ['paths', '/nl/product/ander/'],
] as [$key, $value]) {
    $bad = $map;
    $bad['g102'][$key]['nl'] = $value;
    $order = $shipped;
    InvitationTrial::schedule($order, 'FV-20001', $now, $catalog, $bad);
    expectTrial($order['invitation']['status'] === 'blocked' && !isset($order['invitation']['body']), 'No partial product list');
}
foreach ([['FV-20001', -1, $map], ['FV-20001', 91, $map], ['token', 7, $map], ['FV-20001', 7, []]] as [$number, $delay, $table]) {
    $order = $shipped;
    InvitationTrial::schedule($order, $number, $now, $catalog, $table, $delay);
    expectTrial($order === $shipped + ['invitation' => ['status' => 'blocked', 'language' => 'nl']], 'Block only invitation');
}
echo "InvitationTrial · $checks controles geslaagd.\n";
