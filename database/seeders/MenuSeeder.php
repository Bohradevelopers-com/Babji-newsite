<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Support\HomepageContent;
use Illuminate\Database\Seeder;

/**
 * Creates main-menu + footer-menu from existing HomepageContent when empty.
 * Footer columns become parent items (No Link); each link is a child.
 */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $main = Menu::query()->firstOrCreate(
            ['slug' => 'main-menu'],
            ['name' => 'Main Menu']
        );

        $footer = Menu::query()->firstOrCreate(
            ['slug' => 'footer-menu'],
            ['name' => 'Footer Menu']
        );

        if (! $main->items()->exists()) {
            $this->seedMain($main);
        }

        if (! $footer->items()->exists()) {
            $this->seedFooter($footer);
        }

        Menu::flushCache();
    }

    protected function seedMain(Menu $main): void
    {
        $nav = SiteSetting::query()->where('key', 'nav')->value('value');
        if (! is_array($nav) || $nav === []) {
            $nav = HomepageContent::defaults()['nav'] ?? [];
        }

        $sort = 0;
        foreach ($nav as $item) {
            $item = HomepageContent::normalizeNavItem(is_array($item) ? $item : []);
            [$type, $pageId, $url] = $this->resolveLink(
                ($item['type'] ?? '') === 'page' ? 'page' : 'custom',
                $item['page_slug'] ?? null,
                $item['url'] ?? '/'
            );

            MenuItem::query()->create([
                'menu_id' => $main->id,
                'parent_id' => null,
                'title' => $item['label'] ?? 'Link',
                'type' => $type,
                'url' => $url,
                'page_id' => $pageId,
                'category_id' => null,
                'target' => ! empty($item['new_tab']) ? '_blank' : '_self',
                'is_active' => true,
                'css_class' => null,
                'sort' => $sort++,
            ]);
        }
    }

    protected function seedFooter(Menu $footer): void
    {
        $footerSettings = SiteSetting::query()->where('key', 'footer')->value('value');
        $columns = is_array($footerSettings['columns'] ?? null)
            ? $footerSettings['columns']
            : (HomepageContent::defaults()['footer']['columns'] ?? []);

        $colSort = 0;
        foreach ($columns as $column) {
            if (! is_array($column)) {
                continue;
            }
            $parent = MenuItem::query()->create([
                'menu_id' => $footer->id,
                'parent_id' => null,
                'title' => (string) ($column['title'] ?? 'Links'),
                'type' => 'none',
                'url' => null,
                'page_id' => null,
                'category_id' => null,
                'target' => '_self',
                'is_active' => true,
                'css_class' => null,
                'sort' => $colSort++,
            ]);

            $linkSort = 0;
            foreach ($column['links'] ?? [] as $link) {
                if (! is_array($link)) {
                    continue;
                }
                [$type, $pageId, $url] = $this->resolveLink('custom', null, $link['url'] ?? '/');

                // Prefer CMS page when URL matches a known page path.
                $path = trim((string) (parse_url((string) ($link['url'] ?? ''), PHP_URL_PATH) ?: ''), '/');
                if ($path !== '') {
                    $matched = Page::query()->where('slug', $path)->first()
                        ?? Page::query()->get()->first(fn (Page $p) => trim(HomepageContent::pagePath($p->slug), '/') === $path);
                    if ($matched) {
                        $type = 'page';
                        $pageId = $matched->id;
                        $url = null;
                    }
                }

                MenuItem::query()->create([
                    'menu_id' => $footer->id,
                    'parent_id' => $parent->id,
                    'title' => (string) ($link['label'] ?? 'Link'),
                    'type' => $type,
                    'url' => $url,
                    'page_id' => $pageId,
                    'category_id' => null,
                    'target' => '_self',
                    'is_active' => true,
                    'css_class' => null,
                    'sort' => $linkSort++,
                ]);
            }
        }
    }

    /** @return array{0: string, 1: ?int, 2: ?string} */
    protected function resolveLink(string $type, ?string $pageSlug, mixed $url): array
    {
        $pageId = null;
        $url = (string) ($url ?? '/');
        if ($type === 'page' && filled($pageSlug)) {
            $pageId = Page::query()->where('slug', $pageSlug)->value('id');
            if (! $pageId) {
                return ['custom', null, $url];
            }

            return ['page', (int) $pageId, null];
        }

        return ['custom', null, $url];
    }
}
