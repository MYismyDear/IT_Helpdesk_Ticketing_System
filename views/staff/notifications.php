<?php

use App\Helpers\Html;
use App\Helpers\I18n;
use App\Helpers\Icon;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <p class="text-muted mb-0"><?= Html::e(I18n::t('System notifications for your account.')) ?></p>
    <form method="POST" action="/notifications/read-all">
        <?= Html::csrfField() ?>
        <button type="submit" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1"><?= Icon::svg('check-all') ?><span><?= Html::e(I18n::t('Mark All as Read')) ?></span></button>
    </form>
</div>

<div class="hd-card overflow-hidden">
    <?php if (empty($notifications)): ?>
        <div class="p-5 text-center text-muted">
            <div class="hd-empty-icon mx-auto mb-3"><?= Icon::svg('bell') ?></div>
            <div><?= Html::e(I18n::t('You have no notifications yet.')) ?></div>
        </div>
    <?php else: ?>
        <div class="list-group list-group-flush">
            <?php foreach ($notifications as $n): ?>
                <div class="list-group-item d-flex justify-content-between align-items-start gap-3 <?= (int) $n['is_read'] === 0 ? 'bg-primary-subtle' : '' ?>">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <?php if ((int) $n['is_read'] === 0): ?>
                                <span class="badge bg-primary"><?= Html::e(I18n::t('Unread')) ?></span>
                            <?php endif; ?>
                            <strong><?= Html::e($n['title']) ?></strong>
                            <span class="small text-muted"><?= Html::e($n['created_at']) ?> UTC</span>
                        </div>
                        <p class="mb-1 small"><?= Html::e($n['message']) ?></p>
                        <?php if (!empty($n['ticket_id'])): ?>
                            <a href="/tickets/<?= (int) $n['ticket_id'] ?>" class="small text-decoration-none"><?= Html::e(I18n::t('View')) ?> <?= Html::e($n['ticket_number'] ?? '') ?></a>
                        <?php endif; ?>
                    </div>
                    <?php if ((int) $n['is_read'] === 0): ?>
                        <form method="POST" action="/notifications/<?= (int) $n['id'] ?>/read">
                            <?= Html::csrfField() ?>
                            <button type="submit" class="btn btn-sm btn-outline-secondary"><?= Html::e(I18n::t('Mark Read')) ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
