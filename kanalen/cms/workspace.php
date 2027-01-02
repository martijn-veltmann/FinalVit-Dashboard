<?php
declare(strict_types=1);
// Reuse the validators, version checks and media encoder only. Catalogues,
// credentials, store settings and website content are never included here.
ini_set('display_errors', '0');
umask(0077);
require_once dirname(__DIR__).'/sites.php';
const HM_EDITOR = __DIR__.'/../../proef-60/';
require_once HM_EDITOR.'portal.php';
require_once HM_EDITOR.'CmsStore.php';
require_once HM_EDITOR.'LayoutStore.php';
require_once HM_EDITOR.'MediaStore.php';

function hm42_workspace(mixed $id): array
{
    if (!is_string($id) || !preg_match('/\A[a-z0-9.-]{3,253}\z/D', $id) ||
        in_array($id, ['finalvit.com','new.finalvit.com','levertraan.nl'], true)) {
        portalReply53(['error'=>'Geen toegang tot deze website.'],403);
    }
    $site = hm42_site($id);
    if ($site['id'] !== $id || !is_string($site['dir']) || !is_dir($site['dir']) ||
        realpath($site['dir']) !== $site['dir'] || (fileperms($site['dir']) & 0077) ||
        is_link($site['dir'].'/cms.lock')) {
        throw new RuntimeException('Invalid workspace');
    }
    return $site;
}

function hm42_cmslock(string $dir, callable $fn): array
{
    $file = fopen($dir.'/cms.lock', 'c+b');
    if (!$file || !flock($file, LOCK_EX)) throw new RuntimeException('Storage unavailable');
    try {
        return $fn();
    } finally {
        flock($file, LOCK_UN);
        fclose($file);
    }
}

function hm42_page(string $id, string $kind, string $nl, string $en, string $nlPath, string $enPath): array
{
    $item = ['id'=>$id,'kind'=>$kind,'label'=>['nl'=>$nl,'en'=>$en],'paths'=>['nl'=>$nlPath,'en'=>$enPath]];
    foreach ($item['label'] as $lang=>$title) {
        $item['pages'][$lang] = [
            'title'=>$title, 'seoTitle'=>$title, 'description'=>$title,
            'blocks'=>[['id'=>'page-title','type'=>'title']],
        ];
    }
    return $item;
}

function hm42_layout(string $brand, array $items, string $lang): array
{
    $nl = $lang === 'nl';
    $link = static fn(string $id) => ['label'=>$items[$id]['label'][$lang],
        'path'=>$items[$id]['paths'][$lang], 'children'=>[]];
    $menu = [$link('home'),$link('about'),$link('contact')];
    return [
        'header'=>[
            'logo'=>'','alt'=>$brand,'search'=>$nl?'Zoeken':'Search','account'=>'Account',
            'cart'=>$nl?'Winkelwagen':'Shopping cart','notice'=>'','noticePath'=>'',
            'showSearch'=>false,'showAccount'=>false,'top'=>[],
        ],
        'menu'=>['desktop'=>$menu,'mobile'=>$menu],
        'footer'=>[
            'logo'=>'','alt'=>$brand,'newsletter'=>$nl?'Nieuwsbrief':'Newsletter','intro'=>'',
            'email'=>'E-mail','subscribe'=>$nl?'Aanmelden':'Subscribe',
            'infoTitle'=>$nl?'Informatie':'Information','serviceTitle'=>'Service',
            'member'=>$nl?'Lid van':'Member of','copyright'=>'© '.$brand,
            'rights'=>$nl?'Alle rechten voorbehouden':'All rights reserved',
            'showNewsletter'=>false,'showPayments'=>false,'showMember'=>false,
            'info'=>[$link('about')],'service'=>[$link('contact')],'legal'=>[$link('privacy')],'social'=>[],
        ],
    ];
}

function hm42_cmsbase(array $site, ?array $create=null): array
{
    $registry = $site['dir'].'/pages.json';
    if (is_link($registry) || (file_exists($registry) && (!is_file($registry) || filesize($registry)>2097152))) {
        throw new RuntimeException('Page registry unavailable');
    }
    $rows = is_file($registry) ? json_decode(file_get_contents($registry),true,12,JSON_THROW_ON_ERROR) : [];
    if (!is_array($rows) || !array_is_list($rows)) throw new RuntimeException('Page registry unavailable');
    if ($create !== null) {
        if (count($create)!==5 || count($rows)>=1000) throw new DomainException('Controleer de nieuwe pagina.');
        $row = ['id'=>'page-'.bin2hex(random_bytes(10))];
        foreach (['nl','en'] as $lang) {
            $title = $create[$lang] ?? '';
            $slug = $create[$lang.'Slug'] ?? '';
            if (!is_string($title) || !preg_match('/\A[^\p{C}<>]{1,100}\z/uD', trim($title)) ||
                !preg_match('/[^\p{Z}\s]/u', $title)) throw new DomainException('Vul voor beide talen een titel van maximaal 100 tekens in.');
            if (!is_string($slug) || strlen($slug)>100 || !preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/D',$slug) ||
                ($lang==='en' && $slug==='nl')) throw new DomainException('Gebruik kleine letters, cijfers en verbindingsstreepjes in het adres.');
            $row[$lang] = trim($title);
            $row[$lang.'Slug'] = $slug;
        }
        $rows[] = $row;
    }

    $items = [
        'home'=>hm42_page('home','home','Startpagina','Home','/nl/','/'),
        'about'=>hm42_page('about','about','Over ons','About us','/nl/over-ons/','/about-us/'),
        'contact'=>hm42_page('contact','page','Contact','Contact','/nl/contact/','/contact/'),
        'privacy'=>hm42_page('privacy','page','Privacybeleid','Privacy policy','/nl/privacybeleid/','/privacy-policy/'),
    ];
    foreach ($rows as $record) {
        $key = $record['id'];
        if (!preg_match('/\Apage-[a-f0-9]{20}\z/',$key) || isset($items[$key])) throw new RuntimeException('Invalid page ID');
        $items[$key] = hm42_page($key,'page',$record['nl'],$record['en'],'/nl/'.$record['nlSlug'].'/','/'.$record['enSlug'].'/');
    }
    $paths = [];
    foreach ($items as $item) {
        foreach ($item['paths'] as $path) {
            if (isset($paths[$path])) throw new DomainException('Het adres '.$path.' bestaat al op deze website.');
            $paths[$path] = true;
        }
    }
    if ($create !== null) {
        $temp = $registry.'.'.bin2hex(random_bytes(12));
        $data = json_encode($rows, JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        if (file_put_contents($temp,$data)!==strlen($data) || !rename($temp,$registry)) {
            @unlink($temp);
            throw new RuntimeException('Unable to write registry');
        }
        return ['id'=>$row['id']];
    }
    $brand = preg_match('/\A[^\p{C}<>]{1,100}\z/uD',$site['name']) ? $site['name'] : substr($site['domain'],0,100);
    return [
        'items'=>$items,'alias'=>[],
        'library'=>['images'=>mediaLibrary60($site['dir'],[]),'products'=>[],'paths'=>$paths],
        'layout'=>['nl'=>hm42_layout($brand,$items,'nl'),'en'=>hm42_layout($brand,$items,'en')],
    ];
}

