<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Message;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $results = [];

        if ($q !== '') {
            foreach (Content::TYPES as $type => $meta) {
                Content::ofType($type)
                    ->where(function ($w) use ($q) {
                        $w->where('title', 'like', "%{$q}%")->orWhere('category', 'like', "%{$q}%");
                    })
                    ->limit(5)
                    ->get()
                    ->each(function ($item) use (&$results, $meta) {
                        $results[] = [
                            'title' => $item->title,
                            'subtitle' => $meta['label'],
                            'url' => route('admin.' . $meta['segment'] . '.index', ['q' => $item->title]),
                        ];
                    });
            }

            Page::where('title', 'like', "%{$q}%")->limit(5)->get()->each(function ($page) use (&$results) {
                $results[] = ['title' => $page->title, 'subtitle' => 'Page', 'url' => route('admin.pages.index')];
            });

            Message::where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")->orWhere('body', 'like', "%{$q}%");
            })->limit(5)->get()->each(function ($message) use (&$results) {
                $results[] = [
                    'title' => $message->name . ': ' . Str::limit($message->body, 40),
                    'subtitle' => 'Message',
                    'url' => route('admin.inbox.index'),
                ];
            });
        }

        return response()->json(['results' => array_slice($results, 0, 8)]);
    }
}
