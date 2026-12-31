<?php
declare(strict_types=1);

use Holomed\Cms\Cms;
require_once __DIR__.'/CmsStore.php';

function cmsForShop54(string $dir, array $catalog): array {
    $base = require __DIR__.'/content.php';
    $snapshot = Cms::published($dir);
    $pages = $snapshot['active'] ?? $base['pages'];
    $images = $products = [];
    foreach ($pages as $page) {
        foreach ($page['blocks'] as $block) {
            if (isset($block['image'])) {
                $id = $block['image'];
                if (isset($base['library']['images'][$id])) {
                    $images[$id] = $base['library']['images'][$id];
                }
            }
            if ($block['type'] === 'product') {
                $id = $block['group'];
                $item = $catalog['g'.$id] ?? null;
                $link = $base['library']['products'][$id] ?? null;
                if ($item && $link && $item['review'] === false && $link['review'] === false) {
                    $products[$id] = array_intersect_key($item, array_flip(['name','cents','pic','review'])) +
                        ['paths' => $link['paths']];
                }
            }
        }
    }
    return ['revision' => $snapshot['revision'], 'pages' => $pages,
        'library' => ['images' => (object)$images,'products' => (object)$products]];
}
