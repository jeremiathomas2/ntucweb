<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesPerPage;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Content;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContentController extends Controller
{
    use ResolvesPerPage;

    /**
     * Resolve the module metadata from the "type" route default.
     */
    protected function module(Request $request): array
    {
        $type = $request->route('type');
        $meta = Content::meta($type);

        abort_if($meta === null, 404);

        return ['type' => $type] + $meta;
    }

    protected function redirectBack(array $module, string $toast)
    {
        return redirect()->route('admin.' . $module['segment'] . '.index')->with('toast', $toast);
    }

    public function index(Request $request)
    {
        $m = $this->module($request);
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');

        $items = $this->filtered($m['type'], $q, $status)
            ->paginate($this->perPage($request, 10))
            ->withQueryString();

        $user = Auth::user();

        return view('admin.content.index', [
            'pageTitle' => $m['label'],
            'type' => $m['type'],
            'meta' => $m,
            'items' => $items,
            'q' => $q,
            'status' => $status,
            'canCreate' => $user?->hasPermission('content.create') ?? false,
            'canUpdate' => $user?->hasPermission('content.update') ?? false,
            'canPublish' => $user?->hasPermission('content.publish') ?? false,
            'canDelete' => $user?->hasPermission('content.delete') ?? false,
        ]);
    }

    /**
     * Base query for a content module with the active filters applied.
     */
    protected function filtered(string $type, string $q, string $status)
    {
        return Content::ofType($type)
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('title', 'like', "%{$q}%")
                        ->orWhere('category', 'like', "%{$q}%")
                        ->orWhere('author', 'like', "%{$q}%");
                });
            })
            ->when(in_array($status, ['draft', 'published'], true), fn ($query) => $query->where('status', $status))
            ->orderByDesc('date')
            ->orderByDesc('id');
    }

    public function export(Request $request): StreamedResponse
    {
        $m = $this->module($request);
        $items = $this->filtered(
            $m['type'],
            trim((string) $request->query('q', '')),
            (string) $request->query('status', 'all'),
        )->get();

        return response()->streamDownload(function () use ($items, $m) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Title', $m['field'], 'Date', 'Status', 'Author', 'Featured']);

            foreach ($items as $item) {
                fputcsv($out, [
                    $item->title,
                    $item->category,
                    optional($item->date)->format('Y-m-d'),
                    $item->status,
                    $item->author,
                    $item->featured ? 'Yes' : 'No',
                ]);
            }

            fclose($out);
        }, $m['segment'].'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function bulk(Request $request)
    {
        $m = $this->module($request);

        $data = $request->validate([
            'action' => 'required|in:publish,unpublish,delete',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $user = $request->user();

        if ($data['action'] === 'delete' && ! $user->hasPermission('content.delete')) {
            abort(403);
        }

        if ($data['action'] !== 'delete' && ! $user->hasPermission('content.publish')) {
            abort(403);
        }

        $items = Content::ofType($m['type'])->whereIn('id', $data['ids'])->get();

        if ($items->isEmpty()) {
            return $this->redirectBack($m, 'No items selected');
        }

        $count = $items->count();

        if ($data['action'] === 'delete') {
            $items->each->delete();
            ActivityLog::record("Deleted {$count} {$m['label']} item(s)", ['type' => 'danger']);

            return $this->redirectBack($m, "Deleted {$count} item(s)");
        }

        $status = $data['action'] === 'publish' ? 'published' : 'draft';
        Content::ofType($m['type'])->whereIn('id', $data['ids'])->update(['status' => $status]);

        ActivityLog::record(ucfirst($status).' '.$count.' '.$m['label'].' item(s)', ['type' => 'success']);

        return $this->redirectBack($m, "{$count} item(s) updated");
    }

    public function store(Request $request)
    {
        $m = $this->module($request);
        $data = $this->validated($request);
        $data['type'] = $m['type'];

        $item = Content::create($data);
        ActivityLog::record('Created: ' . $item->title);

        return $this->redirectBack($m, 'Saved');
    }

    public function edit(Request $request, int $id)
    {
        $m = $this->module($request);
        $item = Content::ofType($m['type'])->findOrFail($id);

        return response()->json([
            'item' => [
                'title' => $item->title,
                'category' => $item->category,
                'date' => optional($item->date)->format('Y-m-d'),
                'status' => $item->status,
                'author' => $item->author,
                'body' => $item->body,
                'featured' => $item->featured,
            ],
            'action' => route('admin.' . $m['segment'] . '.update', $item->id),
            'field' => $m['field'],
            'singular' => $m['singular'],
        ]);
    }

    public function update(Request $request, int $id)
    {
        $m = $this->module($request);
        $item = Content::ofType($m['type'])->findOrFail($id);
        $item->update($this->validated($request));

        ActivityLog::record('Edited: ' . $item->title);

        return $this->redirectBack($m, 'Saved');
    }

    public function destroy(Request $request, int $id)
    {
        $m = $this->module($request);
        $item = Content::ofType($m['type'])->findOrFail($id);
        $title = $item->title;
        $item->delete();

        ActivityLog::record('Deleted: ' . $title);

        return $this->redirectBack($m, 'Deleted');
    }

    public function toggle(Request $request, int $id)
    {
        $m = $this->module($request);
        $item = Content::ofType($m['type'])->findOrFail($id);
        $item->status = $item->isPublished() ? 'draft' : 'published';
        $item->save();

        ActivityLog::record(($item->isPublished() ? 'Published: ' : 'Unpublished: ') . $item->title);

        return $this->redirectBack($m, $item->isPublished() ? 'Published' : 'Moved to drafts');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'nullable|string|max:255',
            'date' => 'nullable|date',
            'status' => 'required|in:draft,published',
            'author' => 'nullable|string|max:255',
            'body' => 'nullable|string',
        ]);

        $data['featured'] = $request->boolean('featured');

        return $data;
    }
}
