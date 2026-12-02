@php
    // Inline stroke icons used by the row-action (kebab) menu items.
    $paths = [
        'edit' => '<path d="M4 20l1-5 11-11 4 4L9 19z"/><path d="M14 6l4 4"/>',
        'publish' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        'unpublish' => '<path d="M3 3l18 18"/><path d="M10.7 6.2A9.4 9.4 0 0 1 12 6c6.4 0 10 6 10 6a17.4 17.4 0 0 1-3.3 4.2"/><path d="M6.5 6.6A16.4 16.4 0 0 0 2 12s3.6 6 10 6a9.6 9.6 0 0 0 3.7-.7"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
        'delete' => '<path d="M4 7h16"/><path d="M9 7V4.5h6V7"/><path d="M6 7l1 13h10l1-13"/>',
        'up' => '<path d="M12 19V5"/><path d="M5 12l7-7 7 7"/>',
        'down' => '<path d="M12 5v14"/><path d="M5 12l7 7 7-7"/>',
        'activate' => '<circle cx="12" cy="12" r="9"/><path d="M8.4 12.5l2.5 2.5 4.7-5.2"/>',
        'deactivate' => '<circle cx="12" cy="12" r="9"/><path d="M8 12h8"/>',
    ];
@endphp
<svg class="ac-ic" viewBox="0 0 24 24" aria-hidden="true" focusable="false">{!! $paths[$name] ?? '' !!}</svg>
