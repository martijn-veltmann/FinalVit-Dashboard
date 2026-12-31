<?php
declare(strict_types=1);

use Holomed\Shipping\Assortment;

require_once __DIR__ . '/Assortment.php';

// Run with PHP 8.3. All identifiers, rates, thresholds and weights are invented.
$checks = 0;
$equal = static function (mixed $actual, mixed $expected, string $label) use (&$checks): void {
    if ($actual !== $expected) {
        throw new RuntimeException($label . ' — onverwacht resultaat: ' . var_export($actual, true));
    }
    ++$checks;
};
$reject = static function (callable $attempt, string $label) use (&$checks): void {
    try {
        $attempt();
    } catch (DomainException $error) {
        ++$checks;
        return;
    }
    throw new RuntimeException('Ten onrechte geaccepteerd: ' . $label);
};

// Numeric strings mirror the JSON unit identifiers seen by the PHP host.
$goods = [
    '99001' => [380, 14, 1234, [2, 4]],
    '99002' => [799, 14, 2266, []],
    '99003' => [null, 18, 1357, []],
];
$fixed = [
    'tax' => 1350, 'rule' => 'fixed', 'bands' => [[null, 444]], 'freeFrom' => 9990,
    'hold' => ['99002'], 'exempt' => false,
];
$tiers = [
    'tax' => 0, 'rule' => 'grams', 'bands' => [[1300, 511], [3300, 861], [5400, 1255]],
    'freeFrom' => null, 'hold' => [], 'exempt' => true,
];
$channels = [
    'paper' => ['XA' => $fixed, 'XB' => $tiers, 'XC' => ['tax' => null] + $fixed],
    'canvas' => ['XA' => ['bands' => [[null, 333]], 'tax' => 700] + $fixed, 'XB' => $tiers],
    'ink' => ['XA' => $fixed, 'XB' => $tiers],
];
$reference = static fn(string $channel): array => [
    'goods' => $goods, 'rates' => $channels[$channel], 'sale' => ['99002'],
];
$change = static fn(array $state, array $request): array =>
    Assortment::change($state, $request + ['version' => $state['version']], $goods, $channels);
$weight = ['op' => 'weight', 'unit' => '99001', 'source' => 'scale', 'grams' => 412];
$price = [
    'op' => 'tariff', 'channel' => 'paper', 'country' => 'XA',
    'bands' => [[null, 625]], 'freeFrom' => 7643,
];
$byWeight = [
    'op' => 'tariff', 'channel' => 'canvas', 'country' => 'XB',
    'bands' => [[1450, 0], [3500, 789], [5400, 1379]], 'freeFrom' => null,
];
$initial = Assortment::initial();
foreach (['publish', 'discard', 'undo', 'unsupported'] as $op) {
    $reject(fn() => $change($initial, ['op' => $op]), 'start met ' . $op);
}

// One edit is shared by all three channels only after publication.
$one = $change($initial, $weight);
$equal([$one['version'], $one['revision']], [1, 0], 'eerste concept');
$equal(count($one['draft']['units']), 1, 'één centrale registratie');
$equal($one['draft']['units']['99001']['source'], 'scale', 'bron van het gewicht');
$equal($one['active'], $initial['active'], 'actieve versie tijdens bewerken');
$reject(fn() => $change($one, ['version' => 0] + $price), 'verouderde bewerking');
$reject(fn() => $change($one, ['op' => 'publish', 'version' => 0]), 'verouderde publicatie');
$first = $change($one, ['op' => 'publish']);
$equal([$first['version'], $first['revision'], $first['draft']], [2, 1, null], 'eerste publicatie');
$expectedGoods = $goods;
$expectedGoods['99001'][0] = 412;
foreach ($channels as $channel => $rates) {
    $ref = $reference($channel);
    $equal(Assortment::project($one, $channel, $ref), $ref + ['revision' => 0], 'concept afgeschermd ' . $channel);
    $view = Assortment::project($first, $channel, $ref);
    $equal($view['goods'], $expectedGoods, 'los artikel gewijzigd, duopak en variant intact ' . $channel);
    $equal($view['rates'], $rates, 'tarieven na gewichtsaanpassing ' . $channel);
    $equal($ref['goods'], $goods, 'bron intact ' . $channel);
}

// The twin pack and variant each get their own weight, unrelated to the single unit.
$draft = $change($first, ['unit' => '99002', 'grams' => 851, 'source' => 'manufacturer'] + $weight);
$draft = $change($draft, ['unit' => '99003', 'grams' => 423] + $weight);
$draft = $change($draft, $price);
$draft = $change($draft, $byWeight);
$equal(count($draft['draft']['units']), 3, 'aparte gewichten');
$equal($draft['draft']['units']['99002']['source'], 'manufacturer', 'bron duopak');
$equal($draft['active'], $first['active'], 'tweede concept niet actief');
$reject(fn() => $change($draft, ['op' => 'undo']), 'terugdraaien met open concept');
$second = $change($draft, ['op' => 'publish']);
$equal([$second['version'], $second['revision']], [7, 2], 'twee publicaties');
$equal($second['previous'], $first['active'], 'vorige publicatie bewaard');
$expectedGoods['99002'][0] = 851;
$expectedGoods['99003'][0] = 423;
$canonicalRates = static function (array $rates): array {
    foreach ($rates as $country => $row) {
        ksort($rates[$country]);
    }
    return $rates;
};
$expectedRates = $channels;
$expectedRates['paper']['XA']['bands'] = [[null, 625]];
$expectedRates['paper']['XA']['freeFrom'] = 7643;
$expectedRates['canvas']['XB']['bands'] = [[1450, 0], [3500, 789], [5400, 1379]];
foreach ($channels as $channel => $rates) {
    $ref = $reference($channel);
    $equal(Assortment::project($draft, $channel, $ref), Assortment::project($first, $channel, $ref),
        'tariefconcept afgeschermd ' . $channel);
    $view = Assortment::project($second, $channel, $ref);
    $equal($view['goods'], $expectedGoods, 'gewichten, artikelprijzen en btw ' . $channel);
    $equal($canonicalRates($view['rates']), $canonicalRates($expectedRates[$channel]),
        'eigen staffels, btw, vrijstelling en blokkades ' . $channel);
    $equal([$view['revision'], $view['sale']], [2, ['99002']], 'revisie en duopak ' . $channel);
}

// Changing the tariff may not alter the referenced VAT or carrier metadata.
$foreign = ['tax' => 9300, 'hold' => [], 'rule' => 'grams', 'exempt' => true] + $price;
try {
    $request = $change($initial, $foreign);
} catch (DomainException $error) {
    $request = null; // Rejecting protected input is also safe.
}
if ($request !== null) {
    $published = $change($request, ['op' => 'publish']);
    $view = Assortment::project($published, 'paper', $reference('paper'));
    $equal($canonicalRates($view['rates']), $canonicalRates($expectedRates['paper']), 'beschermde velden genegeerd');
}

// Unknown is a deliberate value. It must not be cast to zero or revert to the old weight.
$unknown = $change($second, ['source' => 'unknown', 'grams' => null] + $weight);
$unknownActive = $change($unknown, ['op' => 'publish']);
$equal(Assortment::project($unknownActive, 'ink', $reference('ink'))['goods']['99001'][0], null, 'onbekend gewicht');
$discarded = $change($unknown, ['op' => 'discard']);
$equal([$discarded['draft'], $discarded['revision'], $discarded['active']], [null, 2, $second['active']],
    'concept weggooien behoudt actieve revisie');
$reject(fn() => $change($discarded, ['op' => 'undo', 'version' => $second['version']]), 'verouderde undo');
$undo = $change($discarded, ['op' => 'undo']);
$equal([$undo['version'], $undo['revision'], $undo['previous']], [10, 3, null], 'terugdraaien maakt een nieuwe revisie');
$equal($undo['active'], $first['active'], 'terug naar de eerste publicatie');
$equal($undo['history'][0]['action'], 'undo', 'nieuwste actie bovenaan');
$reject(fn() => $change($undo, ['op' => 'undo']), 'dubbele undo');
foreach ($channels as $channel => $rates) {
    $ref = $reference($channel);
    $prior = Assortment::project($first, $channel, $ref);
    $prior['revision'] = 3;
    $equal(Assortment::project($undo, $channel, $ref), $prior, 'herstel per kanaal ' . $channel);
}

// Boundary checks do not depend on PHP assertions or the server clock.
$reject(fn() => Assortment::change($initial, $weight, $goods, $channels), 'ontbrekende versie');
foreach ([['version' => '0'], ['unit' => 99001], ['unit' => 'missing'], ['channel' => 'paper'],
          ['source' => 'estimate'], ['source' => 'unknown']] as $i => $invalid) {
    $reject(fn() => $change($initial, $invalid + $weight), 'ongeldige gewichtsaanvraag ' . $i);
}
foreach ([0, -1, 10001, 2.5, '250', true, null] as $grams) {
    $reject(fn() => $change($initial, ['grams' => $grams] + $weight), 'gewicht ' . var_export($grams, true));
}
foreach ([1, 10000] as $grams) {
    $edge = $change($initial, ['grams' => $grams] + $weight);
    $equal($edge['draft']['units']['99001']['grams'], $grams, 'grensgewicht');
}
$reject(fn() => $change($initial, array_diff_key($price, ['freeFrom' => 1])), 'ontbrekende gratisgrens');
foreach ([['channel' => 'missing'], ['country' => 'XZ'], ['country' => 'XC'], ['bands' => []],
          ['bands' => [[100, 222]]], ['bands' => [[null, 1, 1]]], ['bands' => [['max' => null, 'cost' => 42]]]]
         as $i => $invalid) {
    $reject(fn() => $change($initial, $invalid + $price), 'ongeldig vast tarief ' . $i);
}
foreach ([-1, 100001, 1.5, '200', null] as $cost) {
    $reject(fn() => $change($initial, ['bands' => [[null, $cost]]] + $price), 'prijs ' . var_export($cost, true));
}
foreach ([0, -1, 10000001, 1234.5, '4312'] as $limit) {
    $reject(fn() => $change($initial, ['freeFrom' => $limit] + $price), 'gratisgrens ' . var_export($limit, true));
}
$reject(fn() => $change($initial, ['freeFrom' => 1500] + $byWeight), 'gratisgrens bij gewichtstarief');
foreach ([[200, 200, 5400], [200, 199, 5400], [0, 1000, 5400], [5.2, 2000, 5400],
          [500, 3000, 5401], [500, 3000, null], [null, 3000, 5400]] as [$a, $b, $c]) {
    $bands = [[$a, 100], [$b, 200], [$c, 300]];
    $reject(fn() => $change($initial, ['bands' => $bands] + $byWeight), 'staffelgrenzen ' . json_encode($bands));
}
$missingUnit = $reference('paper');
unset($missingUnit['goods']['99001']);
$reject(fn() => Assortment::project($second, 'paper', $missingUnit), 'verwijderde eenheid');
$missingCountry = $reference('paper');
unset($missingCountry['rates']['XA']);
$reject(fn() => Assortment::project($second, 'paper', $missingCountry), 'verwijderd land');
$changedLimit = $reference('canvas');
$changedLimit['rates']['XB']['bands'][2][0] = 4900;
$reject(fn() => Assortment::project($second, 'canvas', $changedLimit), 'gewijzigde limiet vervoerder');

echo "Assortment: {$checks} controles geslaagd.\n";
