@props([
    'id' => 'rich_body',
    'name' => 'body',
    'value' => '',
    'placeholder' => 'Write and format your announcement here...',
    'counterId' => null,
])

<div class="rte-wrapper" data-rte-wrapper>
    <div class="rte-toolbar" role="toolbar" aria-label="Text formatting toolbar">
        <select class="rte-select" data-rte-block aria-label="Text style">
            <option value="P">Normal</option>
            <option value="H2">Heading 2</option>
            <option value="H3">Heading 3</option>
            <option value="BLOCKQUOTE">Quote</option>
        </select>

        <span class="rte-divider" aria-hidden="true"></span>

        <button type="button" class="rte-btn" data-rte-cmd="bold" title="Bold (Ctrl+B)" aria-label="Bold"><strong>B</strong></button>
        <button type="button" class="rte-btn" data-rte-cmd="italic" title="Italic (Ctrl+I)" aria-label="Italic"><em>I</em></button>
        <button type="button" class="rte-btn" data-rte-cmd="underline" title="Underline (Ctrl+U)" aria-label="Underline"><u>U</u></button>
        <button type="button" class="rte-btn" data-rte-cmd="strikeThrough" title="Strikethrough" aria-label="Strikethrough"><s>S</s></button>

        <span class="rte-divider" aria-hidden="true"></span>

        <button type="button" class="rte-btn" data-rte-cmd="insertUnorderedList" title="Bullet list" aria-label="Bullet list">&bull; List</button>
        <button type="button" class="rte-btn" data-rte-cmd="insertOrderedList" title="Numbered list" aria-label="Numbered list">1. List</button>

        <span class="rte-divider" aria-hidden="true"></span>

        <button type="button" class="rte-btn" data-rte-cmd="justifyLeft" title="Align left" aria-label="Align left">&#8676;</button>
        <button type="button" class="rte-btn" data-rte-cmd="justifyCenter" title="Align center" aria-label="Align center">&#8596;</button>
        <button type="button" class="rte-btn" data-rte-cmd="justifyRight" title="Align right" aria-label="Align right">&#8677;</button>

        <span class="rte-divider" aria-hidden="true"></span>

        <button type="button" class="rte-btn" data-rte-link title="Insert link" aria-label="Insert link">Link</button>
        <button type="button" class="rte-btn" data-rte-cmd="removeFormat" title="Clear formatting" aria-label="Clear formatting">Clear</button>

        <span class="rte-divider" aria-hidden="true"></span>

        <button type="button" class="rte-btn" data-rte-cmd="undo" title="Undo" aria-label="Undo">&#8630;</button>
        <button type="button" class="rte-btn" data-rte-cmd="redo" title="Redo" aria-label="Redo">&#8631;</button>
    </div>

    <div class="rte-editor"
         contenteditable="true"
         role="textbox"
         aria-multiline="true"
         data-rte-editor
         data-placeholder="{{ $placeholder }}"
         @if ($counterId) data-rte-counter="{{ $counterId }}" @endif>{!! \App\Support\HtmlSanitizer::clean($value) !!}</div>

    <textarea id="{{ $id }}" name="{{ $name }}" class="sr-only" data-rte-input>{{ $value }}</textarea>
</div>

