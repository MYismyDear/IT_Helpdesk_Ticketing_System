<?php

use App\Helpers\Html;
use App\Helpers\I18n;
use App\Helpers\Icon;
?>
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="hd-card p-4">
            <h2 class="h5 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('plus-circle', 'text-primary') ?><span><?= Html::e(I18n::t('Submit New IT Support / Equipment Ticket')) ?></span></h2>
            <form method="POST" action="/tickets" enctype="multipart/form-data" class="hd-loading-form">
                <?= Html::csrfField() ?>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="subject" class="form-label"><?= Html::e(I18n::t('Ticket Subject')) ?></label>
                        <input type="text" class="form-control" id="subject" name="subject" required maxlength="200" placeholder="Brief summary of the issue or inspection request">
                    </div>
                    <div class="col-md-4">
                        <label for="category_id" class="form-label"><?= Html::e(I18n::t('Category')) ?></label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <option value="">Select category...</option>
                            <?php foreach ($categories ?? [] as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"><?= Html::e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="ticketEquipmentSelect" class="form-label"><?= Html::e(I18n::t('Registered Equipment (Optional)')) ?></label>
                        <select class="form-select" id="ticketEquipmentSelect" name="equipment_id">
                            <option value="">None / Not Listed</option>
                            <?php foreach ($equipmentList ?? [] as $eq): ?>
                                <option value="<?= (int) $eq['id'] ?>" data-equipment-name="<?= Html::e($eq['name']) ?>">
                                    <?= Html::e($eq['equipment_code']) ?> — <?= Html::e($eq['name']) ?> (<?= Html::e(Html::label((string) $eq['equipment_type'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="ticketEquipmentName" class="form-label"><?= Html::e(I18n::t('Equipment Name')) ?></label>
                        <input type="text" class="form-control" id="ticketEquipmentName" name="equipment_name" maxlength="150" placeholder="Auto-filled or enter device name">
                    </div>
                    <div class="col-md-5">
                        <label for="office_location" class="form-label"><?= Html::e(I18n::t('Office Location')) ?></label>
                        <input type="text" class="form-control" id="office_location" name="office_location" required maxlength="120" placeholder="e.g. HQ Building A - Floor 2">
                    </div>
                    <div class="col-md-4">
                        <label for="room_number" class="form-label"><?= Html::e(I18n::t('Room / Desk Number')) ?></label>
                        <input type="text" class="form-control" id="room_number" name="room_number" required maxlength="40" placeholder="e.g. Room 204">
                    </div>
                    <div class="col-md-3">
                        <label for="priority" class="form-label"><?= Html::e(I18n::t('Requested Priority')) ?></label>
                        <select class="form-select" id="priority" name="priority" required>
                            <option value="low"><?= Html::e(Html::label('low')) ?></option>
                            <option value="medium" selected><?= Html::e(Html::label('medium')) ?></option>
                            <option value="high"><?= Html::e(Html::label('high')) ?></option>
                            <option value="critical"><?= Html::e(Html::label('critical')) ?></option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="description" class="form-label"><?= Html::e(I18n::t('Detailed Description')) ?></label>
                        <textarea class="form-control" id="description" name="description" rows="5" required maxlength="5000" placeholder="Describe error messages, symptoms, equipment abnormalities, or inspection requirements..."></textarea>
                    </div>
                    <div class="col-12">
                        <label for="attachment" class="form-label"><?= Html::e(I18n::t('Supporting Attachment (Optional — JPG, PNG, PDF up to 5 MB)')) ?></label>
                        <input type="file" class="form-control" id="attachment" name="attachment" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-1"><?= Icon::svg('check-circle') ?><span><?= Html::e(I18n::t('Submit Ticket')) ?></span></button>
                    <a href="/tickets" class="btn btn-outline-secondary"><?= Html::e(I18n::t('Cancel')) ?></a>
                </div>
            </form>
        </div>
    </div>
</div>
