<?php
/**
 * FormFields.php
 * Field form kuesioner (vertikal) yang dipakai bersama oleh form Tambah dan Edit.
 * Sumber Kemenkes: kode wajib diketik dan URL terisi otomatis dari kode (tetap dapat diubah).
 * Sumber Internal: kode dibuat sistem (QI-XXXXXXXX, K4) dan URL tidak dipakai.
 * Kuesioner yang sudah dijawab: sumber, kode, dan URL hanya ditampilkan (K3).
 */

require_once __DIR__ . '/Common.php';

// ---------- Render field form; $prefix membedakan ID elemen Tambah dan Edit ----------
function questionnaireReferenceRenderFormFields(string $prefix, array $data = [], bool $locked = false): void
{
    $id = static fn(string $name): string => $name . '_' . $prefix;
    $value = static fn(string $key): string => questionnaireReferenceEscape($data[$key] ?? '');
    $source = (string) ($data['questionnaireSource'] ?? 'Internal');
    $status = (string) ($data['status'] ?? 'active');
    $isKemenkes = $source === 'Kemenkes';
    ?>
    <div class="qn-ref-fields" data-locked="<?= $locked ? '1' : '0' ?>">
        <?php if ($locked): ?>
            <div class="alert alert-info mb-3">
                <small>Kuesioner ini sudah dijawab, sehingga <b>sumber</b>, <b>kode</b>, dan <b>URL</b> tidak dapat diubah.</small>
            </div>
            <div class="mb-3">
                <label class="form-label" for="<?= $id('source_view') ?>">Sumber Kuesioner</label>
                <input type="text" class="form-control" id="<?= $id('source_view') ?>" value="<?= questionnaireReferenceEscape(questionnaireReferenceSources()[$source] ?? $source) ?>" readonly>
            </div>
            <div class="mb-3">
                <label class="form-label" for="<?= $id('code_view') ?>">Kode Kuesioner</label>
                <input type="text" class="form-control" id="<?= $id('code_view') ?>" value="<?= $value('questionnaireCode') ?>" readonly>
            </div>
            <?php if ($isKemenkes): ?>
                <div class="mb-3">
                    <label class="form-label" for="<?= $id('url_view') ?>">URL Kanonik</label>
                    <input type="text" class="form-control" id="<?= $id('url_view') ?>" value="<?= $value('questionnaireUrl') ?>" readonly>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="mb-3">
                <label class="form-label" for="<?= $id('questionnaireSource') ?>">Sumber Kuesioner <span class="text-danger">*</span></label>
                <select name="questionnaireSource" id="<?= $id('questionnaireSource') ?>" class="form-select qn-ref-source" required>
                    <?php foreach (questionnaireReferenceSources() as $option => $label): ?>
                        <option value="<?= questionnaireReferenceEscape($option) ?>"<?= $option === $source ? ' selected' : '' ?>><?= questionnaireReferenceEscape($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted">Jawaban kuesioner Kemenkes dapat dikirim ke SATUSEHAT. Jawaban kuesioner Internal hanya disimpan lokal.</small>
            </div>
            <div class="mb-3 qn-ref-kemenkes-only<?= $isKemenkes ? '' : ' d-none' ?>">
                <label class="form-label" for="<?= $id('questionnaireCode') ?>">Kode Kuesioner <span class="text-danger">*</span></label>
                <input type="text" name="questionnaireCode" id="<?= $id('questionnaireCode') ?>" class="form-control qn-ref-code" maxlength="50" pattern="[A-Za-z0-9.\-_]+" value="<?= $isKemenkes ? $value('questionnaireCode') : '' ?>" placeholder="Contoh: Q0013">
                <small class="text-muted">Kode resmi sesuai panduan Kemenkes (huruf, angka, titik, tanda hubung, garis bawah).</small>
            </div>
            <div class="mb-3 qn-ref-kemenkes-only<?= $isKemenkes ? '' : ' d-none' ?>">
                <label class="form-label" for="<?= $id('questionnaireUrl') ?>">URL Kanonik <span class="text-danger">*</span></label>
                <input type="url" name="questionnaireUrl" id="<?= $id('questionnaireUrl') ?>" class="form-control qn-ref-url" maxlength="255" value="<?= $isKemenkes ? $value('questionnaireUrl') : '' ?>" placeholder="<?= questionnaireReferenceEscape(questionnaireReferenceKemenkesUrlPrefix()) ?>Q0013" data-prefix="<?= questionnaireReferenceEscape(questionnaireReferenceKemenkesUrlPrefix()) ?>">
                <small class="text-muted">Terisi otomatis dari kode; tetap dapat diubah. Dikirim sebagai <code>QuestionnaireResponse.questionnaire</code>.</small>
            </div>
            <div class="mb-3 qn-ref-internal-only<?= $isKemenkes ? ' d-none' : '' ?>">
                <label class="form-label" for="<?= $id('code_internal') ?>">Kode Kuesioner</label>
                <input type="text" class="form-control" id="<?= $id('code_internal') ?>" value="<?= !$isKemenkes && ($data['questionnaireCode'] ?? '') !== '' ? $value('questionnaireCode') : 'Dibuat otomatis saat disimpan (QI-XXXXXXXX)' ?>" readonly>
            </div>
        <?php endif; ?>
        <div class="mb-3">
            <label class="form-label" for="<?= $id('questionnaireTitle') ?>">Judul Kuesioner <span class="text-danger">*</span></label>
            <input type="text" name="questionnaireTitle" id="<?= $id('questionnaireTitle') ?>" class="form-control" maxlength="255" required value="<?= $value('questionnaireTitle') ?>" placeholder="Contoh: Skrining Nyeri">
        </div>
        <div class="mb-3">
            <label class="form-label" for="<?= $id('questionnaireVersion') ?>">Versi</label>
            <input type="text" name="questionnaireVersion" id="<?= $id('questionnaireVersion') ?>" class="form-control" maxlength="50" value="<?= $value('questionnaireVersion') ?>" placeholder="Contoh: 1.0">
        </div>
        <div class="mb-3">
            <label class="form-label" for="<?= $id('description') ?>">Keterangan</label>
            <textarea name="description" id="<?= $id('description') ?>" class="form-control" rows="3" maxlength="5000" placeholder="Kegunaan, sasaran, atau catatan kuesioner (opsional)"><?= $value('description') ?></textarea>
        </div>
        <div class="mb-0">
            <label class="form-label" for="<?= $id('status') ?>">Status <span class="text-danger">*</span></label>
            <select name="status" id="<?= $id('status') ?>" class="form-select" required>
                <?php foreach (questionnaireReferenceStatuses() as $option => $label): ?>
                    <option value="<?= questionnaireReferenceEscape($option) ?>"<?= $option === $status ? ' selected' : '' ?>><?= questionnaireReferenceEscape($label) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="text-muted">Hanya kuesioner berstatus Aktif yang dapat dipilih pada pengisian Questionnaire Response.</small>
        </div>
    </div>
    <?php
}
