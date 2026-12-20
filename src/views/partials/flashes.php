<?php
/** @var list<array{type:string,message:string}> $flashes */
foreach ($flashes as $item):
    $tone = in_array($item['type'], ['success', 'error', 'info'], true) ? $item['type'] : 'info';
    ?>
    <div class="alert alert-<?= e($tone) ?>" role="<?= $tone === 'error' ? 'alert' : 'status' ?>">
        <span class="alert-mark" aria-hidden="true"><?= $tone === 'error' ? '!' : '›' ?></span>
        <p><?= e($item['message']) ?></p>
    </div>
<?php endforeach; ?>
