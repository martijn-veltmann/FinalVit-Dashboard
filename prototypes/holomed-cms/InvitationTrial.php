<?php
declare(strict_types=1);

namespace Holomed\Cms;

use DomainException;
use Throwable;

/**
 * WebwinkelKeur invitation rehearsal. A shipment schedules one private snapshot.
 * There is no provider client, key, network transport, real address or mailer.
 * https://docs.webwinkelkeur.nl/api/invitations/add/
 */
final class InvitationTrial
{
    public const DELAY_DAYS = 7;
    private const MAILBOX = 'finalvit-60@example.invalid';
    private const STORE = 'https://new.finalvit.com/v6-0';

    private static function eligible(array $order): bool
    {
        return ($order['method'] ?? null) === 'internal'
            && ($order['paid'] ?? null) === true
            && ($order['source'] ?? null) === 'internal'
            && ($order['state'] ?? null) === 'shipped'
            && empty($order['refundStatus'])
            && in_array($order['lang'] ?? null, ['nl', 'en'], true);
    }

    private static function products(array $order, array $catalog, array $map): array
    {
        $items = $order['quote']['lines'] ?? [];
        if (!is_array($items) || !$items || !array_is_list($items)) {
            throw new DomainException();
        }
        $language = $order['lang'];
        $prefix = $language === 'nl' ? '/nl/product/' : '/product/';
        $products = [];
        foreach ($items as $item) {
            $key = $item['key'] ?? null;
            $name = $catalog[$key]['name'][$language] ?? null;
            $id = $map[$key]['reviewIds'][$language] ?? null;
            $url = $map[$key]['paths'][$language] ?? null;
            if (!is_string($key) || !preg_match('/^g[0-9]+$/D', $key)
                || !is_int($item['n'] ?? null) || $item['n'] < 1
                || !is_string($name) || trim($name) === ''
                || !is_string($id) || !preg_match('/^[1-9][0-9]{0,15}$/D', $id)
                || !is_string($url) || !str_starts_with($url, $prefix)) {
                throw new DomainException();
            }
            // The profile uses variation IDs for flavours. Scope the URL and review target together.
            $path = explode('?', $url, 2)[0];
            $slug = rawurldecode(substr($path, strlen($prefix)));
            if (!preg_match('~^[\pL\pN_-]+/$~uD', $slug)) {
                throw new DomainException();
            }
            $url = self::STORE . $path;
            if (!empty($map[$key]['variants'])) {
                $id = $map[$key]['variants'][$language] ?? null;
                $taste = $map[$key]['tastes'][$language] ?? null;
                if (!is_string($id) || !preg_match('/^[1-9][0-9]{0,15}$/D', $id)
                    || !is_string($taste) || !preg_match('/^[a-z0-9-]{1,32}$/D', $taste)) {
                    throw new DomainException();
                }
                $url .= '?attribute_pa_taste=' . $taste;
            } else {
                $name = explode(' · ', $name, 2)[0];
            }
            if (isset($products[$id]) && $products[$id]['url'] !== $url) {
                throw new DomainException();
            }
            $products[$id] ??= ['id' => $id, 'name' => $name, 'url' => $url];
        }
        return array_values($products);
    }

    /** Called under the same exclusive lock as the order transition. */
    public static function schedule(array &$order, string $number, int $now, array $catalog, array $map, int $days = self::DELAY_DAYS): void
    {
        if (isset($order['invitation']) || !self::eligible($order)) {
            return;
        }
        try {
            if ($days < 0 || $days > 90 || !preg_match('/^FV-[1-9]\d+$/D', $number)) {
                throw new DomainException();
            }
            $products = self::products($order, $catalog, $map);
            $order['invitation'] = [
                'status' => 'scheduled', 'language' => $order['lang'],
                'delay' => $days, 'dueAt' => $now + 86400 * $days,
                'products' => count($products),
                // Delay is applied in this private ledger so a return can still cancel it.
                'body' => [
                    'email' => self::MAILBOX, 'order' => $number, 'language' => $order['lang'], 'delay' => 0,
                    'order_data' => ['products' => $products],
                ],
            ];
        } catch (Throwable) {
            $order['invitation'] = ['status' => 'blocked', 'language' => $order['lang']];
        }
    }

    public static function cancel(array &$order): void
    {
        if (($order['invitation']['status'] ?? '') === 'scheduled') {
            $order['invitation']['status'] = 'cancelled';
            unset($order['invitation']['body']);
        }
    }

    /** Local contract test. Virtual time and mock responses never come from the browser. */
    public static function simulate(array &$order, int $now, ?array $mock = null): void
    {
        if (($order['invitation']['status'] ?? '') !== 'scheduled') {
            return;
        }
        if (!self::eligible($order)) {
            self::cancel($order);
            return;
        }
        $job = &$order['invitation'];
        if ($now < $job['dueAt']) {
            return;
        }
        $body = $job['body'] ?? [];
        unset($job['body']);
        $job['status'] = 'error';
        if (($body['email'] ?? null) !== self::MAILBOX || ($body['language'] ?? '') !== $order['lang']
            || ($body['delay'] ?? null) !== 0 || empty($body['order_data']['products'])) {
            return;
        }
        $response = $mock ?? ['status' => 'success', 'message' => 'Invite successfully added to queue!'];
        if (($response['status'] ?? null) === 'success') {
            $job['status'] = match ($response['message'] ?? null) {
                'Invite successfully added to queue!', 'Invitation successfully added to queue!' => 'simulated',
                'Invitation already sent for this order.' => 'duplicate',
                default => 'error',
            };
        }
    }

    /** Return only operational fields to an authenticated tester. */
    public static function summary(array $order): ?array
    {
        $job = $order['invitation'] ?? null;
        if ($job === null) {
            return null;
        }
        return [
            'status' => $job['status'], 'language' => $job['language'],
            'delay' => $job['delay'] ?? self::DELAY_DAYS, 'dueAt' => $job['dueAt'] ?? null,
            'products' => $job['products'] ?? 0, 'external' => false,
        ];
    }
}
