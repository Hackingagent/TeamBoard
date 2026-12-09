@props(['type' => 'info', 'message'])

<div role="alert" class="alert alert-{{ $type }}">
    <span>{{ $message }}</span>
    <button type="button"
            class="alert-dismiss"
            data-alert-dismiss
            aria-label="Dismiss notification">
        &times;
    </button>
</div>
