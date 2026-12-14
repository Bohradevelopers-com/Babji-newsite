<?php

namespace App\View\Components\Site;

use App\Models\Category;
use Illuminate\View\Component;

class Footer extends Component
{
    public function render()
    {
        return view('components.site.footer', [
            'categories' => Category::whereNull('parent_id')
                ->where('is_active', true)
                ->orderBy('sort')
                ->orderBy('name')
                ->take(6)
                ->get(),
        ]);
    }
}
