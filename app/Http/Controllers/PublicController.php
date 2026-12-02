<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Message;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function home()
    {
        $upcoming = Content::ofType('event')
            ->where('status', 'published')
            ->whereDate('date', '>=', now()->toDateString())
            ->orderBy('date')
            ->first();

        return view('home', ['upcomingEvent' => $upcoming]);
    }

    public function events()
    {
        return view('events', [
            'events' => Content::ofType('event')
                ->where('status', 'published')
                ->orderBy('date')
                ->get(),
        ]);
    }

    public function news()
    {
        $published = Content::ofType('news')
            ->where('status', 'published')
            ->orderByDesc('date')
            ->get();

        $featured = $published->firstWhere('featured', true) ?? $published->first();

        return view('news', [
            'featured' => $featured,
            'news' => $featured
                ? $published->reject(fn (Content $item) => $item->is($featured))->values()
                : $published,
        ]);
    }

    public function articles()
    {
        return view('articles', [
            'articles' => Content::ofType('article')
                ->where('status', 'published')
                ->orderByDesc('date')
                ->get(),
        ]);
    }

    public function blog()
    {
        return view('blog', [
            'posts' => Content::ofType('blog')
                ->where('status', 'published')
                ->orderByDesc('date')
                ->get(),
        ]);
    }

    public function about()
    {
        return view('about');
    }

    public function contacts()
    {
        return view('contacts');
    }

    public function contactSubmit(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        Message::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'body' => $data['body'],
            'is_read' => false,
        ]);

        return redirect()
            ->route('contacts')
            ->with('contact_status', 'Thank you — your message has been sent. We will be in touch soon.');
    }
}
