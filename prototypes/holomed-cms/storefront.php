<?php
declare(strict_types=1);

use Holomed\Cms\Cms;
use Holomed\Cms\LayoutStore;

require_once __DIR__ . '/CmsStore.php';
require_once __DIR__ . '/LayoutStore.php';
require_once __DIR__ . '/MediaStore.php';

/** Called only inside the authenticated test shop's shared transaction. */
function cmsForShop59(string $dir, array $catalog): array
{
    $base = require __DIR__ . '/content.php';
    if (!isset($base['layout'])) {
        throw new RuntimeException('Missing site settings');
    }
    $base['library']['images'] = mediaLibrary59($dir, $base['library']['images']);
    return cmsProjection59($dir, $catalog, $base);
}

function cmsProjection59(string $dir, array $catalog, array $base): array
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
    $projection = ['routes' => $routes];
    if (isset($base['layout'])) {
        $projection['layout'] = LayoutStore::published($dir, $base);
        foreach ($projection['layout'] as $page) {
            foreach ([$page['header']['logo'], $page['footer']['logo']] as $id) {
                if ($id !== '') {
                    $images[$id] = array_intersect_key($base['library']['images'][$id],
                        array_flip(['src', 'width', 'height']));
                }
            }
        }
    }
    return $projection + [
        'library' => ['images' => (object) $images, 'products' => (object) $products]];
}
