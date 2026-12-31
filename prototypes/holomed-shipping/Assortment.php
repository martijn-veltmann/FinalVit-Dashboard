<?php
declare(strict_types=1);

namespace Holomed\Shipping;

use DomainException;

/** Pure rules. The host scopes storage and access to a single organisation.
 * Weights belong to sellable units. Only price schedules have a channel key. */
final class Assortment
{
    private static function check(bool $valid, string $reason = 'Controleer de invoer.'): void
    {
        if (!$valid) {
            throw new DomainException($reason);
        }
    }

    public static function initial(): array
    {
        return [
            'version' => 0, 'revision' => 0,
            'active' => ['units' => [], 'channels' => []],
            'draft' => null, 'previous' => null, 'history' => [],
        ];
    }

    private static function tariff(array $base, array $input): array
    {
        self::check($base['tax'] !== null && array_key_exists('freeFrom', $input));
        $bands = $input['bands'] ?? null;
        $free = $input['freeFrom'];
        $fixed = $base['rule'] === 'fixed';
        self::check(is_array($bands) && array_is_list($bands) && count($bands) === count($base['bands']));
        self::check($free === null || ($fixed && is_int($free) && $free > 0 && $free <= 10000000),
            'Controleer het minimumbedrag voor gratis verzending.');
        $last = 0;
        foreach ($bands as $i => $pair) {
            self::check(is_array($pair) && array_is_list($pair) && count($pair) === 2);
            [$max, $cost] = $pair;
            self::check(is_int($cost) && $cost >= 0 && $cost <= 100000, 'Gebruik een prijs van 0 tot 1.000 euro.');
            if ($i === count($bands) - 1) {
                self::check($max === $base['bands'][$i][0], 'De bovengrens van de vervoerder ligt vast.');
            }
            self::check($max !== null || $i === count($bands) - 1);
            if ($max !== null) {
                self::check(is_int($max) && $max > $last && $max <= 100000,
                    'Gewichtsgrenzen moeten oplopen in hele grammen.');
                $last = $max;
            }
        }
        return ['bands' => $bands, 'freeFrom' => $free];
    }

    public static function change(array $state, array $request, array $goods, array $channels): array
    {
        self::check(($request['version'] ?? null) === $state['version'],
            'Een ander scherm heeft iets gewijzigd. Laad de gegevens opnieuw.');
        $op = $request['op'] ?? '';
        $draft = $state['draft'] ?? $state['active'];
        $subject = '';
        switch ($op) {
            case 'weight':
                $unit = $request['unit'] ?? null;
                self::check(is_string($unit) && isset($goods[$unit]) && !isset($request['channel']));
                $grams = $request['grams'] ?? null;
                $source = $request['source'] ?? '';
                self::check(in_array($source, ['scale', 'manufacturer', 'unknown'], true));
                self::check($source === 'unknown' ? $grams === null : is_int($grams) && $grams >= 1 && $grams <= 10000,
                    'Gebruik 1 tot 10.000 hele grammen of kies Onbekend.');
                $draft['units'][$unit] = ['grams' => $grams, 'source' => $source, 'time' => time()];
                $state['draft'] = $draft;
                $subject = $unit;
                break;
            case 'tariff':
                $channel = $request['channel'] ?? null;
                $country = $request['country'] ?? null;
                self::check(is_string($channel) && is_string($country) && isset($channels[$channel][$country]));
                $draft['channels'][$channel][$country] = self::tariff($channels[$channel][$country], $request);
                $state['draft'] = $draft;
                $subject = $channel . ' · ' . $country;
                break;
            case 'discard':
                self::check($state['draft'] !== null);
                $state['draft'] = null;
                break;
            case 'publish':
            case 'undo':
                $next = $op === 'publish' ? $state['draft'] : $state['previous'];
                self::check(is_array($next) && ($op === 'publish' || $state['draft'] === null));
                $state['previous'] = $op === 'publish' ? $state['active'] : null;
                $state['active'] = $next;
                $state['draft'] = null;
                ++$state['revision'];
                break;
            default:
                throw new DomainException('Onbekende actie.');
        }
        ++$state['version'];
        array_unshift($state['history'], ['action' => $op, 'subject' => $subject,
            'time' => time(), 'revision' => $state['revision']]);
        $state['history'] = array_slice($state['history'], 0, 40);
        return $state;
    }

    public static function project(array $state, string $channel, array $reference): array
    {
        $active = $state['active'];
        foreach ($active['units'] as $unit => $row) {
            self::check(isset($reference['goods'][$unit]));
            $reference['goods'][$unit][0] = $row['grams'];
        }
        foreach ($active['channels'][$channel] ?? [] as $country => $patch) {
            self::check(isset($reference['rates'][$country]));
            $base = $reference['rates'][$country];
            $reference['rates'][$country] = self::tariff($base, $patch) + $base;
        }
        $reference['revision'] = $state['revision'];
        return $reference;
    }
}
