<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesPerPage;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Page;
use Illuminate\Http\Request;

class PageController extends Controller
{
    use ResolvesPerPage;

    public function index(Request $request)
    {
        return view('admin.pages.index', [
            'pageTitle' => 'Pages and menu',
            'pages' => Page::orderBy('position')->orderBy('id')->paginate($this->perPage($request, 25))->withQueryString(),
        ]);
    }

    public function toggleStatus(Page $page)
    {
        $page->status = $page->isPublished() ? 'draft' : 'published';
        $page->save();

        ActivityLog::record($page->title . ' page ' . $page->status);

        return back()->with('toast', 'Updated');
    }

    public function toggleNav(Request $request, Page $page)
    {
        $page->nav = $request->input('nav') === '1';
        $page->save();

        ActivityLog::record('Menu updated');

        return back()->with('toast', 'Menu updated');
    }

    public function move(Page $page, string $dir)
    {
        $pages = Page::orderBy('position')->orderBy('id')->get()->values();
        $index = $pages->search(fn ($p) => $p->id === $page->id);

        if ($index === false) {
            return back();
        }

        $target = $dir === 'down' ? $index + 1 : $index - 1;

        if ($target >= 0 && $target < $pages->count()) {
            $items = $pages->all();
            [$items[$index], $items[$target]] = [$items[$target], $items[$index]];

            foreach ($items as $position => $item) {
                $item->position = $position;
                $item->save();
            }

            ActivityLog::record('Menu reordered');
        }

        return back()->with('toast', 'Menu reordered');
    }
}
