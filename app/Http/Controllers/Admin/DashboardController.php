<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Content;
use App\Support\Analytics;

class DashboardController extends Controller
{
    public function index(Analytics $analytics)
    {
        $max = 1;
        $bars = [];

        foreach (Content::TYPES as $type => $meta) {
            $total = Content::ofType($type)->count();
            $pub = Content::ofType($type)->where('status', 'published')->count();

            $max = max($max, $total);

            $bars[] = ['label' => $meta['label'], 'total' => $total, 'published' => $pub, 'draft' => $total - $pub];
        }

        return view('admin.dashboard', [
            'pageTitle' => 'Overview',
            'bars' => $bars,
            'max' => $max,
            'activity' => ActivityLog::latest('id')->take(6)->get(),
            // Filter-aware analytics for the initial (server-rendered) load.
            'analytics' => $analytics->cached($analytics->params(request())),
        ]);
    }
}
