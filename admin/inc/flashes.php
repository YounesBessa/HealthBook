<?php $adminFlashes = take_flashes(); ?>
<?php if ($adminFlashes): ?>
<div class="container-fluid">
    <?php foreach ($adminFlashes as $flashMessage): ?>
        <div class="alert alert-<?= $flashMessage['type'] === 'error' ? 'danger' : e($flashMessage['type']) ?> alert-dismissible fade show" role="status">
            <?= e($flashMessage['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
