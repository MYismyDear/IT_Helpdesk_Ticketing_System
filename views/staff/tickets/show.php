<?php

use App\Helpers\Auth;
use App\Helpers\Html;
use App\Helpers\I18n;
use App\Helpers\Icon;

$t = $ticket ?? [];
$tid = (int) ($t['id'] ?? 0);
$isOwner = (int) ($t['submitted_by'] ?? 0) === Auth::id();
$isStaffOrAdmin = Auth::isAdmin() || Auth::isItSupport();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <span class="badge bg-dark me-1"><?= Html::e($t['ticket_number'] ?? '') ?></span>
        <span class="badge <?= Html::priorityBadge((string) ($t['priority'] ?? 'medium')) ?> me-1"><?= Html::e(Html::label((string) ($t['priority'] ?? ''))) ?></span>
        <span class="badge <?= Html::statusBadge((string) ($t['status'] ?? 'open')) ?>"><?= Html::e(Html::label((string) ($t['status'] ?? ''))) ?></span>
        <?php if ((int) ($t['is_overdue'] ?? 0) === 1): ?>
            <span class="badge bg-danger ms-1">SLA OVERDUE</span>
        <?php endif; ?>
        <?php if (!empty($t['escalated_at'])): ?>
            <span class="badge bg-warning text-dark ms-1">ESCALATED</span>
        <?php endif; ?>
    </div>
    <a href="/tickets" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1"><?= Icon::svg('arrow-left') ?><span><?= Html::e(I18n::t('Back to Tickets')) ?></span></a>
</div>

<div class="row g-4">
    <!-- Left Column: Ticket Details, Comments, History -->
    <div class="col-lg-8">
        <div class="hd-card p-4 mb-4">
            <h2 class="h4 fw-bold mb-2"><?= Html::e($t['subject'] ?? '') ?></h2>
            <p class="text-muted small mb-3">
                Submitted by <strong><?= Html::e($t['submitted_by_name'] ?? '') ?></strong> (<?= Html::e($t['submitter_department'] ?? '') ?>)
                on <?= Html::e($t['created_at'] ?? '') ?> UTC
            </p>
            <div class="p-3 bg-light rounded border hd-prewrap mb-3"><?= Html::e($t['description'] ?? '') ?></div>

            <?php if (!empty($t['diagnosis']) || !empty($t['resolution_details'])): ?>
                <div class="row g-3 mt-2">
                    <?php if (!empty($t['diagnosis'])): ?>
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-white">
                                <div class="small fw-bold text-uppercase text-muted mb-1">Technical Diagnosis</div>
                                <div class="hd-prewrap small"><?= Html::e($t['diagnosis']) ?></div>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($t['resolution_details'])): ?>
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-success-subtle">
                                <div class="small fw-bold text-uppercase text-success mb-1">Resolution Details</div>
                                <div class="hd-prewrap small"><?= Html::e($t['resolution_details']) ?></div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (($isOwner || Auth::isAdmin()) && in_array($t['status'] ?? '', ['resolved', 'closed'], true)): ?>
                <div class="mt-3 pt-3 border-top d-flex gap-2">
                    <?php if (($t['status'] ?? '') === 'resolved'): ?>
                        <form method="POST" action="/tickets/<?= $tid ?>/close" data-confirm="Confirm this issue is resolved and close the ticket?">
                            <?= Html::csrfField() ?>
                            <button type="submit" class="btn btn-success btn-sm">Confirm Resolution &amp; Close</button>
                        </form>
                    <?php endif; ?>
                    <form method="POST" action="/tickets/<?= $tid ?>/reopen" data-confirm="Reopen this ticket for further investigation?">
                        <?= Html::csrfField() ?>
                        <button type="submit" class="btn btn-outline-danger btn-sm">Reopen Ticket</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($isOwner && ($t['status'] ?? '') === 'open'): ?>
            <div class="hd-card p-4 mb-4">
                <h3 class="h6 fw-bold mb-3">Edit Open Ticket Details</h3>
                <form method="POST" action="/tickets/<?= $tid ?>/edit">
                    <?= Html::csrfField() ?>
                    <div class="row g-2">
                        <div class="col-md-7">
                            <label class="form-label small">Subject</label>
                            <input type="text" class="form-control form-control-sm" name="subject" value="<?= Html::e($t['subject'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small">Category</label>
                            <select class="form-select form-select-sm" name="category_id" required>
                                <?php foreach ($categories ?? [] as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>" <?= (int) ($t['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= Html::e($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Equipment Name</label>
                            <input type="text" class="form-control form-control-sm" name="equipment_name" value="<?= Html::e($t['equipment_name'] ?? '') ?>">
                            <input type="hidden" name="equipment_id" value="<?= Html::e($t['equipment_id'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Office Location</label>
                            <input type="text" class="form-control form-control-sm" name="office_location" value="<?= Html::e($t['office_location'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Room Number</label>
                            <input type="text" class="form-control form-control-sm" name="room_number" value="<?= Html::e($t['room_number'] ?? '') ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small">Description</label>
                            <textarea class="form-control form-control-sm" name="description" rows="3" required><?= Html::e($t['description'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-outline-primary mt-2">Save Ticket Changes</button>
                </form>
            </div>
        <?php endif; ?>

        <!-- Attachments -->
        <div class="hd-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('paperclip', 'text-primary') ?><span><?= Html::e(I18n::t('Attachments')) ?> (<?= count($attachments ?? []) ?>)</span></h3>
            <?php if (empty($attachments)): ?>
                <p class="small text-muted mb-0">No attachments uploaded for this ticket.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($attachments as $att): ?>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <?= Icon::svg('paperclip', 'text-muted') ?>
                                <span class="fw-medium"><?= Html::e($att['original_filename']) ?></span>
                                <span class="small text-muted">(<?= number_format(((int) $att['file_size']) / 1024, 1) ?> KB · <?= Html::e($att['uploader_name']) ?>)</span>
                            </div>
                            <a href="/attachments/<?= (int) $att['id'] ?>/download" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1"><?= Icon::svg('download') ?><span><?= Html::e(I18n::t('Download')) ?></span></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <!-- Communication -->
        <div class="hd-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('chat', 'text-primary') ?><span><?= Html::e(I18n::t('Ticket Communication')) ?></span></h3>
            <?php if (empty($comments)): ?>
                <p class="small text-muted">No replies posted yet.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-3 mb-4">
                    <?php foreach ($comments as $cm): ?>
                        <div class="p-3 rounded border <?= ($cm['comment_type'] ?? '') === 'internal_note' ? 'hd-internal-note' : 'bg-white' ?>">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div>
                                    <strong><?= Html::e($cm['author_name']) ?></strong>
                                    <span class="badge bg-light text-dark border ms-1"><?= Html::e($cm['author_role']) ?></span>
                                    <?php if (($cm['comment_type'] ?? '') === 'internal_note'): ?>
                                        <span class="badge bg-warning text-dark ms-1">Internal IT Note</span>
                                    <?php endif; ?>
                                </div>
                                <span class="small text-muted"><?= Html::e($cm['created_at']) ?> UTC</span>
                            </div>
                            <div class="hd-prewrap small"><?= Html::e($cm['body']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="/tickets/<?= $tid ?>/comments" enctype="multipart/form-data" class="hd-loading-form">
                <?= Html::csrfField() ?>
                <div class="mb-2">
                    <label for="comment_body" class="form-label small fw-semibold">Add Reply<?= $isStaffOrAdmin ? ' or Internal Note' : '' ?></label>
                    <textarea class="form-control" id="comment_body" name="body" rows="3" required maxlength="5000" placeholder="Write a message..."></textarea>
                </div>
                <div class="row g-2 align-items-center">
                    <?php if ($isStaffOrAdmin): ?>
                        <div class="col-md-4">
                            <select class="form-select form-select-sm" name="comment_type">
                                <option value="reply">Public Reply (Visible to Employee)</option>
                                <option value="internal_note">Internal IT Note (IT/Admin Only)</option>
                            </select>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="comment_type" value="reply">
                    <?php endif; ?>
                    <div class="col-md-5">
                        <input type="file" class="form-control form-control-sm" name="attachment" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                    <div class="col-md-3 d-grid">
                        <button type="submit" class="btn btn-sm btn-primary">Post Message</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Ticket History -->
        <div class="hd-card p-4">
            <h3 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('clock-history', 'text-primary') ?><span><?= Html::e(I18n::t('Ticket Activity History')) ?></span></h3>
            <div class="table-responsive">
                <table class="table table-sm mb-0 small">
                    <thead>
                    <tr>
                        <th>Timestamp (UTC)</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Changes / Notes</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($history ?? [] as $h): ?>
                        <tr>
                            <td><?= Html::e($h['created_at']) ?></td>
                            <td><?= Html::e($h['actor_name'] ?? 'System') ?></td>
                            <td><span class="badge bg-light text-dark border"><?= Html::e($h['action']) ?></span></td>
                            <td>
                                <?php if (!empty($h['field_name'])): ?>
                                    <?= Html::e($h['field_name']) ?>: <?= Html::e($h['old_value'] ?? '—') ?> → <strong><?= Html::e($h['new_value'] ?? '—') ?></strong>
                                <?php endif; ?>
                                <?php if (!empty($h['notes'])): ?>
                                    <div class="text-muted"><?= Html::e($h['notes']) ?></div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column: Metadata, SLA & Support Controls -->
    <div class="col-lg-4">
        <div class="hd-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-3 d-flex align-items-center gap-2"><?= Icon::svg('info', 'text-primary') ?><span><?= Html::e(I18n::t('Ticket Metadata')) ?></span></h3>
            <dl class="row small mb-0">
                <dt class="col-5 text-muted">Category</dt>
                <dd class="col-7"><?= Html::e($t['category_name'] ?? '') ?></dd>
                <dt class="col-5 text-muted">Location</dt>
                <dd class="col-7"><?= Html::e($t['office_location'] ?? '') ?> (<?= Html::e($t['room_number'] ?? '') ?>)</dd>
                <dt class="col-5 text-muted">Equipment</dt>
                <dd class="col-7">
                    <?php if (!empty($t['equipment_id'])): ?>
                        <a href="/equipment/<?= (int) $t['equipment_id'] ?>"><?= Html::e($t['equipment_code'] ?? '') ?> · <?= Html::e($t['equipment_name'] ?? '') ?></a>
                    <?php else: ?>
                        <?= Html::e($t['equipment_name'] ?? 'None') ?>
                    <?php endif; ?>
                </dd>
                <dt class="col-5 text-muted">Assigned IT</dt>
                <dd class="col-7"><?= Html::e($t['assigned_to_name'] ?? 'Unassigned') ?></dd>
                <dt class="col-5 text-muted">Response Target</dt>
                <dd class="col-7"><?= Html::e($t['sla_response_due_at'] ?? '—') ?> UTC</dd>
                <dt class="col-5 text-muted">Resolution Target</dt>
                <dd class="col-7"><?= Html::e($t['sla_resolution_due_at'] ?? '—') ?> UTC</dd>
                <dt class="col-5 text-muted">Last Updated</dt>
                <dd class="col-7"><?= Html::e($t['updated_at'] ?? '') ?> UTC</dd>
            </dl>
        </div>

        <?php if (Auth::isItSupport() && ($t['assigned_to'] ?? null) === null): ?>
            <div class="hd-card p-4 mb-4">
                <h3 class="h6 fw-bold mb-2">Accept Unassigned Ticket</h3>
                <p class="small text-muted mb-3">Assign this ticket to yourself to begin technical investigation.</p>
                <form method="POST" action="/tickets/<?= $tid ?>/assign">
                    <?= Html::csrfField() ?>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Accept &amp; Assign to Me</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if (Auth::isAdmin()): ?>
            <div class="hd-card p-4 mb-4">
                <h3 class="h6 fw-bold mb-3">Assign / Reassign Ticket</h3>
                <form method="POST" action="/tickets/<?= $tid ?>/assign">
                    <?= Html::csrfField() ?>
                    <div class="mb-2">
                        <select class="form-select form-select-sm" name="assigned_to" required>
                            <option value="">Select IT Personnel...</option>
                            <?php foreach ($supportStaff ?? [] as $staff): ?>
                                <option value="<?= (int) $staff['id'] ?>" <?= (int) ($t['assigned_to'] ?? 0) === (int) $staff['id'] ? 'selected' : '' ?>>
                                    <?= Html::e($staff['full_name']) ?> (<?= Html::e($staff['employee_id']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-outline-primary btn-sm w-100">Assign Ticket</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if (Auth::isAdmin() || (Auth::isItSupport() && (int) ($t['assigned_to'] ?? 0) === Auth::id())): ?>
            <div class="hd-card p-4">
                <h3 class="h6 fw-bold mb-3">IT Investigation &amp; Status</h3>
                <form method="POST" action="/tickets/<?= $tid ?>/status" class="hd-loading-form">
                    <?= Html::csrfField() ?>
                    <div class="mb-2">
                        <label class="form-label small">Status</label>
                        <select class="form-select form-select-sm" name="status" required>
                            <?php foreach (['open', 'assigned', 'in_progress', 'pending', 'resolved', 'closed', 'reopened'] as $st): ?>
                                <option value="<?= Html::e($st) ?>" <?= ($t['status'] ?? '') === $st ? 'selected' : '' ?>>
                                    <?= Html::e(Html::label($st)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Priority</label>
                        <select class="form-select form-select-sm" name="priority" required>
                            <?php foreach (['low', 'medium', 'high', 'critical'] as $pr): ?>
                                <option value="<?= Html::e($pr) ?>" <?= ($t['priority'] ?? '') === $pr ? 'selected' : '' ?>>
                                    <?= Html::e(Html::label($pr)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Diagnosis</label>
                        <textarea class="form-control form-control-sm" name="diagnosis" rows="3" placeholder="Root cause / inspection findings"><?= Html::e($t['diagnosis'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Resolution Details (Required to Resolve)</label>
                        <textarea class="form-control form-control-sm" name="resolution_details" rows="3" placeholder="Steps taken to resolve the issue"><?= Html::e($t['resolution_details'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Update Ticket</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
