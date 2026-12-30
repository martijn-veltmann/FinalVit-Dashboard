<?php
declare(strict_types=1);

namespace Holomed\FinalVit;

/**
 * Read-only H02/H03 calculation for an isolated rehearsal. No stock writes,
 * order actions, configuration lookup, clock or database connections here.
 * One coherent cut of the physical ledger + open sales commitments is required.
 */
final class Supply
{
    public static function check(bool $valid,string $reason): void
    {
        if (!$valid) throw new \DomainException($reason);
    }

    public static function count(mixed $n): bool
    {
        return is_int($n) && $n>=0 && $n<=1000000;
    }

    public static function key(mixed $key): bool
    {
        return is_string($key) && preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.-]{0,95}$/D',$key)===1;
    }

    // Preserve the original component lines outside this view. A pack of two
    // can be encoded as two source lines referring to the same physical item.
    public static function recipes(array $bindings): array
    {
        $byId=[]; $stocks=[]; $recipes=[];
        foreach ($bindings as $b) {
            $id=$b['unitId']??null;
            self::check(self::key($id) && !isset($byId[$id]),'unit');
            $byId[$id]=$b;
            $kind=$b['bundleType']??'';
            self::check(in_array($kind,['simple','prepacked','virtual'],true),'kind');
            self::check(is_array($b['components']??null) && array_is_list($b['components']),'recipe');
            if ($kind==='virtual') {
                self::check(array_key_exists('stockUnit',$b) && $b['stockUnit']===null && $b['components']!==[],'virtual');
            } else {
                $stock=$b['stockUnit']??null;
                self::check(self::key($stock) && !isset($stocks[$stock]) && !$b['components'],'stock');
                $stocks[$stock]=true;
            }
        }
        foreach ($bindings as $b) {
            $totals=[];
            foreach ($b['components'] as $line) {
                $part=$line['unitId']??null;
                $qty=$line['quantity']??null;
                self::check(self::key($part) && isset($byId[$part]) && $byId[$part]['bundleType']!=='virtual','component');
                self::check(self::count($qty) && $qty>0,'factor');
                $totals[$part]=($totals[$part]??0)+$qty;
                self::check(self::count($totals[$part]),'factor');
            }
            ksort($totals,SORT_STRING);
            $recipes[$b['unitId']]=[];
            foreach ($totals as $part=>$n) $recipes[$b['unitId']][]=['unitId'=>(string)$part,'quantity'=>$n];
        }
        return $recipes;
    }

    /** Fold whole-order lines once, independently of locale. Only count the
     * unposted part of the cut. Incomplete coverage never means no reservations.
     * Each line is already split at the posted boundary by the upstream owner. */
    public static function commitments(array $recipes,array $holds): array
    {
        self::check(array_is_list($holds),'coverage');
        $seen=[]; $pending=array_fill_keys(array_keys($recipes),0);
        foreach ($holds as $h) {
            $line=$h['line']??null; $unit=$h['unit']??null; $qty=$h['quantity']??null;
            self::check(self::key($line) && self::key($unit) && isset($recipes[$unit])
                && self::count($qty) && $qty>0 && is_bool($h['posted']??null),'hold');
            $identity=[$unit,$qty,$h['posted']];
            if (isset($seen[$line])) {
                self::check($seen[$line]===$identity,'conflicting_hold');
                continue;
            }
            $seen[$line]=$identity;
            if ($h['posted']) continue;
            $pending[$unit]+=$qty;
            foreach ($recipes[$unit] as $part) {
                $pending[$part['unitId']]+=$part['quantity']*$qty;
            }
        }
        foreach ($pending as $n) self::check(self::count($n),'hold_total');
        return $pending;
    }

    // Limits are caps on the offer after open commitments. A virtual pack
    // has no second stock balance. Its own limit will be capped by components.
    public static function balances(array $units,array $recipes,array $cut): array
    {
        $result=[];
        $complete=($cut['complete']??false)===true && is_array($cut['holds']??null)
            && self::key($cut['id']??null) && is_int($cut['observed']??null);
        $pending=$complete?self::commitments($recipes,$cut['holds']):[];
        foreach ($recipes as $id=>$parts) {
            $u=$units[$id]??null;
            self::check(is_array($u),'missing_unit');
            $limits=[];
            foreach (['channelLimit','groupLimit'] as $limit) {
                self::check(array_key_exists($limit,$u),'limit');
                if ($u[$limit]===null) continue;
                self::check(self::count($u[$limit]),'limit');
                $limits[]=$u[$limit];
            }
            $proof=$cut['proof'][$id]??null;
            $result[$id]=null;
            if (!$complete || !is_array($proof) || ($proof['basis']??'')!=='physical-ledger'
                || ($proof['unit']??null)!==(string)$id || ($proof['cut']??null)!==$cut['id']
                || ($proof['revision']??null)!==$u['revision']) continue;
            if ($parts) {
                self::check(($u['physical']??null)===null,'virtual_balance');
                if (!$limits) continue;
            } else {
                if (!self::count($u['physical']??null) || ($proof['physical']??null)!==$u['physical']
                    || ($u['asOf']??null)!==($proof['asOf']??null)
                    || ($u['asOf']??null)!==gmdate('Y-m-d H:i:s',$cut['observed'])) continue;
                $limits[]=max(0,$u['physical']-$pending[$id]);
            }
            $result[$id]=min($limits);
        }
        // Resolve after all physical units, independent of catalogue order.
        // Never announce a virtual maximum above the shared component balance.
        foreach ($recipes as $id=>$parts) {
            if (!$parts || $result[$id]===null) continue;
            foreach ($parts as $part) {
                $stock=$result[$part['unitId']];
                if ($stock===null) { $result[$id]=null;break; }
                $result[$id]=min($result[$id],intdiv($stock,$part['quantity']));
            }
        }
        return $result;
    }

    /** Compare one proposed basket to the same observation without reserving
     * anything. Counting displayed loose and pack maxima together is unsafe. */
    public static function fits(array $units,array $recipes,array $cut,int $at,array $basket): bool
    {
        if (!is_int($cut['observed']??null) || !is_int($cut['until']??null)
            || $at<$cut['observed'] || $at>=$cut['until'] || $cut['until']-$cut['observed']>180
            || !$basket || !array_is_list($basket)) return false;
        $balances=self::balances($units,$recipes,$cut);
        $required=self::commitments($recipes,array_map(
            static fn($line)=>['posted'=>false]+$line,$basket
        ));
        foreach ($required as $id=>$n) {
            if ($n>0 && (!self::count($balances[$id]??null) || $n>$balances[$id])) return false;
        }
        return true;
    }
}
