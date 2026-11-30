<?php /** Markdown-Textarea mit kleiner Toolbar. @var string $name @var string $value */ ?>
<div class="editor">
    <div class="editor-bar" role="toolbar">
        <button type="button" data-md="**|**" title="Fett"><b>B</b></button>
        <button type="button" data-md="*|*" title="Kursiv"><i>I</i></button>
        <button type="button" data-md="`|`" title="Code">&lt;/&gt;</button>
        <button type="button" data-md="```\n|\n```" title="Codeblock">{ }</button>
        <button type="button" data-md="[|](https://)" title="Link">🔗</button>
        <button type="button" data-md="- |" title="Liste">•</button>
        <button type="button" data-md="> |" title="Zitat">❝</button>
        <button type="button" data-preview title="Vorschau" class="editor-prev-btn">Vorschau</button>
    </div>
    <textarea name="<?= e($name) ?>" rows="<?= (int)($rows ?? 8) ?>" <?= !empty($required) ? 'required' : '' ?>><?= e($value) ?></textarea>
    <div class="editor-preview prose" hidden></div>
    <div class="muted small">Formatierung: **fett**, *kursiv*, `code`, [Link](https://…), - Liste, &gt; Zitat</div>
</div>
