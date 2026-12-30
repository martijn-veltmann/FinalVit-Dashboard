<?php
declare(strict_types=1);
// This portal installation serves a single organisation. Scope never comes from a browser.
const FV_WEB_SCOPE = 'holomed/finalvit/new.finalvit.com';
function fv_web_access(array $user, string $dir, string $host): array {
    if (($user['role']??'')!=='admin' || (int)($user['must_change']??1)!==0 || (int)($user['id']??0)<1) return [];
    $file=$dir.'/finalvit-workspace.json';
    if (!is_file($file) || is_link($file) || !is_readable($file) || filesize($file)>32768) return [];
    $cfg=json_decode((string)file_get_contents($file),true,8);
    if (!is_array($cfg) || ($cfg['enabled']??false)!==true || ($cfg['scope']??null)!==FV_WEB_SCOPE
        || !in_array($cfg['portal']??null,['mijn.finalvit.com','portal.holomed.nl'],true)
        || !in_array(strtolower($host),[$cfg['portal'],$cfg['portal'].':443'],true)) return [];
    $rights=$cfg['users'][(int)$user['id']]??null;
    if (!is_array($rights) || !array_is_list($rights) || !in_array('view',$rights,true)) return [];
    return array_values(array_filter(['view','edit','withdraw'],
        static fn($right)=>in_array($right,$rights,true)));
}
function fv_web_permit(array $rights,string $action): void {
    if (!in_array($action,['view','edit','withdraw'],true) ||
        !in_array('view',$rights,true) || !in_array($action,$rights,true)) throw new RuntimeException('forbidden');
}
