<?php
declare(strict_types=1);

use Holomed\Cms\Cms;

require_once __DIR__ . '/CmsStore.php';
require_once __DIR__ . '/MediaStore.php';

/** Called only inside the authenticated test shop's shared transaction. */
function cmsForShop55(string $dir, array $catalog): array
{
    $base = require __DIR__ . '/content.php';
    $base['library']['images'] = mediaLibrary55($dir, $base['library']['images']);
    return cmsProjection55($dir, $catalog, $base);
}

function cmsProjection55(string $dir, array $catalog, array $base): array
{
    $routes = Cms::published($dir, $base);
    $images = $products = [];
    foreach ($routes as $route) {
        foreach ($route['page']['blocks'] as $block) {
            foreach ($block['items'] ?? [$block] as $entry) {
                if (isset($entry['image'])) {
                    $id = $entry['image'];
                    $images[$id] = array_intersect_key($base['library']['images'][$id],
                        array_flip(['src', 'width', 'height']));
                }
                if (isset($entry['group'])) {
                    $id = $entry['group'];
                    $item = $catalog['g' . $id] ?? null;
                    $link = $base['library']['products'][$id] ?? null;
                    if (($item['review'] ?? null) === false && ($link['review'] ?? null) === false) {
                        $products[$id] = array_intersect_key($item, array_flip(['name', 'cents', 'pic', 'review'])) +
                            ['paths' => $link['paths']];
                    }
                }
            }
        }
    }
    return ['routes' => $routes,
        'library' => ['images' => (object) $images, 'products' => (object) $products]];
}
