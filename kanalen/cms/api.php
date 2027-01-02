<?php
declare(strict_types=1);

use Holomed\Cms\Cms;
use Holomed\Cms\LayoutStore;
require_once __DIR__.'/workspace.php';

try {
    $payload = portalPost53('mijn.finalvit.com', 2900000);
    $site = hm42_workspace($payload['website'] ?? null);
    $request = $payload['request'] ?? null;
    if (count($payload)!==2 || !is_array($request) || array_is_list($request)) {
        portalReply53(['error'=>'Ongeldige aanvraag.'],400);
    }
    $dir = $site['dir'];
    $result = hm42_cmslock($dir, static function() use ($dir,$request,$site) {
        $section = $request['section'] ?? '';
        if ($section === 'media') {
            $input = $request;
            unset($input['section']);
            return MediaStore60::request($dir, $input, []);
        }
        if (!in_array($section,['','layout'],true)) throw new DomainException('Onbekend onderdeel.');
        if ($section==='' && ($request['op']??'')==='create') {
            return hm42_cmsbase($site,$request);
        }
        $base = hm42_cmsbase($site);
        if ($section==='layout') return LayoutStore::request($dir,$request,$base);
        if (($request['op']??'')==='preview') {
            if (count($request)!==2 || !is_string($request['path']??null)) throw new DomainException('Kies een pagina.');
            foreach ($base['items'] as $item) {
                $language = array_search($request['path'],$item['paths'],true);
                if ($language===false) continue;
                $page = Cms::request($dir,['op'=>'read','id'=>$item['id']],$base);
                $layout = LayoutStore::published($dir,$base);
                return ['id'=>$item['id'],'lang'=>$language,'paths'=>$item['paths'],'library'=>$base['library'],
                    'page'=>$page['state']['active'][$language], 'layout'=>$layout[$language],
                    'revision'=>$page['state']['revision']];
            }
            throw new DomainException('Deze pagina bestaat niet op deze website.');
        }
        return Cms::request($dir,$request,$base);
    });
    portalReply53($result);
} catch (DomainException $e) {
    portalReply53(['error'=>$e->getMessage()],409);
} catch (Throwable $e) {
    portalReply53(['error'=>'De editor is tijdelijk niet beschikbaar.'],503);
}
