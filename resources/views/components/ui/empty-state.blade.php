@props(['title', 'message'])

<div class="empty-state">
    <span class="empty-state-mark" aria-hidden="true">BJ</span>
    <strong>{{ $title }}</strong>
    <p>{{ $message }}</p>
</div>
