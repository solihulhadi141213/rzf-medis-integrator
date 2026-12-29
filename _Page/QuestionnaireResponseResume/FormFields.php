<?php
/**
 * FormFields.php
 * Field form questionnaire response yang dipakai bersama oleh form tambah dan edit, serta form jawaban
 * yang dibentuk dari pohon pertanyaan kuesioner (isian sesuai tipe pertanyaan).
 * Logika interaksi (Select2, kunjungan, alert informasi, memuat form jawaban, checkbox SATUSEHAT)
 * ditangani QuestionnaireResponseResume.js.
 */

// ---------- Nilai isian dari satu baris jawaban tersimpan (untuk form edit) ----------
function questionnaireResponseResumeInputValue(array $answer, array $options): string
{
    switch ((string) $answer['valueType']) {
        case 'boolean':
            return (int) $answer['valueBoolean'] === 1 ? 'true' : 'false';
        case 'integer':
            return (string) $answer['valueInteger'];
        case 'decimal':
            return questionnaireResponseResumeNumber($answer['valueDecimal']);
        case 'quantity':
            return questionnaireResponseResumeNumber($answer['valueQuantity']);
        case 'date':
            return (string) $answer['valueDate'];
        case 'dateTime':
            $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $answer['valueDateTime'], new DateTimeZone('UTC'));
            return $date ? $date->setTimezone(questionnaireResponseResumeUserTimezone())->format('Y-m-d\TH:i') : '';
        case 'time':
            return substr((string) $answer['valueTime'], 0, 5);
        case 'coding':
            foreach ($options as $option) {
                if ($option['optionCode'] === $answer['valueCodingCode'] && (string) ($option['optionSystem'] ?? '') === (string) ($answer['valueCodingSystem'] ?? '')) {
                    return (string) $option['id_questionnaire_item_option'];
                }
            }
            return '';
        case 'reference':
            return (string) $answer['valueReference'];
        default:
            return (string) $answer['valueString'];
    }
}

// ---------- Satu isian jawaban sesuai tipe (nama answer[itemId][]) ----------
function questionnaireResponseResumeRenderAnswerInput(array $item, string $value, string $inputId): string
{
    $itemId = (int) $item['id_questionnaire_item'];
    $name = 'answer[' . $itemId . '][]';
    $attributes = 'name="' . $name . '" id="' . questionnaireResponseResumeEscape($inputId) . '" value="' . questionnaireResponseResumeEscape($value) . '"';
    switch ((string) $item['itemType']) {
        case 'boolean':
            $html = '<select class="form-select" name="' . $name . '" id="' . questionnaireResponseResumeEscape($inputId) . '">';
            foreach (['' => 'Pilih', 'true' => 'Ya', 'false' => 'Tidak'] as $option => $label) {
                $html .= '<option value="' . $option . '"' . ($option === $value ? ' selected' : '') . '>' . $label . '</option>';
            }
            return $html . '</select>';
        case 'integer':
            return '<input type="text" class="form-control qr-resume-number" inputmode="numeric" data-integer="1" maxlength="16" ' . $attributes . ' placeholder="Bilangan bulat">';
        case 'decimal':
            return '<input type="text" class="form-control qr-resume-number" inputmode="decimal" maxlength="20" ' . $attributes . ' placeholder="Angka, mis. 12,5">';
        case 'quantity':
            $unit = trim((string) ($item['quantityUnit'] ?? ''));
            return '<div class="input-group"><input type="text" class="form-control qr-resume-number" inputmode="decimal" maxlength="20" ' . $attributes . ' placeholder="Angka">'
                . ($unit !== '' ? '<span class="input-group-text">' . questionnaireResponseResumeEscape($unit) . '</span>' : '') . '</div>';
        case 'date':
            return '<input type="date" class="form-control" ' . $attributes . '>';
        case 'dateTime':
            return '<input type="datetime-local" class="form-control" ' . $attributes . '>';
        case 'time':
            return '<input type="time" class="form-control" ' . $attributes . '>';
        case 'text':
            $max = !empty($item['maxLength']) ? (int) $item['maxLength'] : 5000;
            return '<textarea class="form-control" rows="3" maxlength="' . $max . '" name="' . $name . '" id="' . questionnaireResponseResumeEscape($inputId) . '">' . questionnaireResponseResumeEscape($value) . '</textarea>';
        case 'url':
            return '<input type="url" class="form-control" maxlength="2000" ' . $attributes . ' placeholder="https://...">';
        case 'reference':
            $resource = (string) ($item['referenceResource'] ?? '');
            return '<input type="text" class="form-control" maxlength="120" ' . $attributes . ' placeholder="' . questionnaireResponseResumeEscape($resource) . '/ID SATUSEHAT">';
        default:
            $max = !empty($item['maxLength']) ? (int) $item['maxLength'] : 5000;
            return '<input type="text" class="form-control" maxlength="' . $max . '" ' . $attributes . '>';
    }
}

// ---------- Form jawaban bertingkat dari pohon pertanyaan; $answersByItem berisi jawaban tersimpan (edit) ----------
function questionnaireResponseResumeRenderAnswerForm(array $tree, array $optionsByItem, array $answersByItem, int $parentId = 0): void
{
    foreach ($tree[$parentId] ?? [] as $item) {
        $itemId = (int) $item['id_questionnaire_item'];
        $type = (string) $item['itemType'];
        $repeats = (int) $item['isRepeats'] === 1;
        $required = (int) $item['isRequired'] === 1 ? ' <span class="text-danger">*</span>' : '';
        $title = '<code>' . questionnaireResponseResumeEscape($item['linkId']) . '</code> ' . nl2br(questionnaireResponseResumeEscape($item['itemText']));

        if ($type === 'group') {
            echo '<fieldset class="qr-resume-group mb-3"><legend class="qr-resume-group-title">' . $title . '</legend>';
            questionnaireResponseResumeRenderAnswerForm($tree, $optionsByItem, $answersByItem, $itemId);
            echo '</fieldset>';
            continue;
        }
        if ($type === 'display') {
            echo '<div class="alert alert-light border small mb-3">' . $title . '</div>';
            continue;
        }

        $stored = $answersByItem[$itemId] ?? [];
        $options = $optionsByItem[$itemId] ?? [];
        $baseId = 'qr_answer_' . $itemId;
        echo '<div class="mb-3 qr-resume-question" data-item-id="' . $itemId . '" data-required="' . ((int) $item['isRequired']) . '">';
        echo '<label class="form-label d-block" for="' . $baseId . '_0">' . $title . $required . '</label>';

        if ($type === 'choice' || $type === 'open-choice') {
            // Pilihan: radio (satu jawaban) atau checkbox (berulang); isian bebas untuk open-choice
            $selected = [];
            $other = '';
            foreach ($stored as $answer) {
                if ((string) $answer['valueType'] === 'coding') {
                    $selected[] = questionnaireResponseResumeInputValue($answer, $options);
                } else {
                    $other = (string) $answer['valueString'];
                }
            }
            if (!$options) {
                echo '<div class="small text-danger">Pertanyaan ini belum memiliki pilihan jawaban.</div>';
            }
            foreach ($options as $index => $option) {
                $optionId = (string) $option['id_questionnaire_item_option'];
                $inputId = $baseId . '_' . $index;
                $label = trim((string) ($option['optionLabel'] ?? '')) !== '' ? $option['optionLabel'] : $option['optionDisplay'];
                echo '<div class="form-check">'
                    . '<input class="form-check-input" type="' . ($repeats ? 'checkbox' : 'radio') . '" name="answer[' . $itemId . '][]" id="' . $inputId . '" value="' . questionnaireResponseResumeEscape($optionId) . '"' . (in_array($optionId, $selected, true) ? ' checked' : '') . '>'
                    . '<label class="form-check-label" for="' . $inputId . '">' . questionnaireResponseResumeEscape($label) . ' <small class="text-muted">(' . questionnaireResponseResumeEscape($option['optionCode']) . ')</small></label>'
                    . '</div>';
            }
            if (!$repeats && $options) {
                echo '<button type="button" class="btn btn-link btn-sm p-0 qr-resume-clear-choice" data-item-id="' . $itemId . '">Kosongkan pilihan</button>';
            }
            if ($type === 'open-choice') {
                echo '<input type="text" class="form-control mt-2" name="answer_other[' . $itemId . ']" maxlength="1000" value="' . questionnaireResponseResumeEscape($other) . '" placeholder="Jawaban lain (isian bebas)" aria-label="Jawaban lain">';
            }
        } else {
            // Isian biasa; pertanyaan berulang dapat ditambah baris isiannya
            $values = [];
            foreach ($stored as $answer) {
                $values[] = questionnaireResponseResumeInputValue($answer, $options);
            }
            if (!$values) {
                $values = [''];
            }
            echo '<div class="qr-resume-answer-inputs">';
            foreach ($values as $index => $value) {
                echo '<div class="qr-resume-answer-input mb-2">' . questionnaireResponseResumeRenderAnswerInput($item, $value, $baseId . '_' . $index) . '</div>';
            }
            echo '</div>';
            if ($repeats) {
                echo '<button type="button" class="btn btn-sm btn-outline-primary qr-resume-answer-add"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Jawaban</button>';
            }
            if ($type === 'reference') {
                echo '<small class="form-text text-muted d-block">Tulis sebagai <code>' . questionnaireResponseResumeEscape($item['referenceResource']) . '/ID</code> resource SATUSEHAT.</small>';
            }
        }
        echo '</div>';
    }
}

// ---------- Isi form jawaban lengkap untuk satu kuesioner (dipakai FormJawaban dan form edit) ----------
function questionnaireResponseResumeRenderAnswerSection(array $questionnaire, array $answersByItem = []): void
{
    $questionnaireId = (int) $questionnaire['id_questionnaire'];
    $items = questionnaireResponseResumeItems($questionnaireId);
    echo '<div class="qr-resume-answer-root" data-source="' . questionnaireResponseResumeEscape($questionnaire['questionnaireSource']) . '">';
    if (!$items) {
        echo '<div class="alert alert-warning mb-0 small">Kuesioner ini belum memiliki pertanyaan. Tambahkan pertanyaan melalui Referensi Kuesioner.</div>';
    } else {
        echo '<div class="small text-muted mb-2">Tanda <span class="text-danger">*</span> wajib dijawab bila status Selesai atau Diubah.</div>';
        questionnaireResponseResumeRenderAnswerForm(questionnaireResponseResumeItemTree($items), questionnaireResponseResumeOptions($questionnaireId), $answersByItem);
    }
    echo '</div>';
}

// ---------- Render field form; $prefix membedakan id antara form tambah dan edit ----------
function questionnaireResponseResumeRenderFormFields(string $prefix, array $data = [], array $answersByItem = []): void
{
    $id = static function (string $field) use ($prefix): string {
        return questionnaireResponseResumeEscape($prefix . '_' . $field);
    };
    $value = static function (string $field) use ($data): string {
        return questionnaireResponseResumeEscape($data[$field] ?? '');
    };
    $isEdit = $prefix === 'edit';
    $isKemenkes = (string) ($data['questionnaireSource'] ?? '') === 'Kemenkes';
    $hasSatusehatId = trim((string) ($data['SatuSehatCode'] ?? '')) !== '';
    $currentStatus = (string) ($data['status'] ?? questionnaireResponseResumeDefaultStatus());
    $currentSource = (string) ($data['sourceType'] ?? 'Patient');

    // Waktu pengisian dalam zona waktu pengguna (tambah: waktu sekarang)
    $timezone = questionnaireResponseResumeUserTimezone();
    $authored = $isEdit
        ? DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) ($data['authored'] ?? ''), new DateTimeZone('UTC'))
        : new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $authoredDate = $authored ? $authored->setTimezone($timezone)->format('Y-m-d') : '';
    $authoredTime = $authored ? $authored->setTimezone($timezone)->format('H:i') : '';
    ?>
    <div class="row g-3">
        <!-- ========== Pasien, Kunjungan, dan Kuesioner (readonly saat edit) ========== -->
        <?php if ($isEdit): ?>
            <div class="col-12">
                <label class="form-label" for="<?= $id('patient') ?>">Pasien</label>
                <input type="text" class="form-control" id="<?= $id('patient') ?>" value="<?= questionnaireResponseResumeEscape($data['noMedicalRecord'] . ' - ' . $data['patientName']) ?>" readonly>
                <div class="qr-resume-info mt-2" data-info="pasien" data-id="<?= (int) $data['patientId'] ?>"></div>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounter') ?>">Kunjungan</label>
                <input type="text" class="form-control" id="<?= $id('encounter') ?>" value="<?= questionnaireResponseResumeEscape($data['EncounterCode'] . ' - ' . questionnaireResponseResumeEncounterLabel($data['registrationDatetime'], $data['destination'])) ?>" readonly>
                <div class="qr-resume-info mt-2" data-info="kunjungan" data-id="<?= (int) $data['encounterId'] ?>"></div>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('questionnaire') ?>">Kuesioner</label>
                <input type="text" class="form-control" id="<?= $id('questionnaire') ?>" value="<?= questionnaireResponseResumeEscape($data['questionnaireTitle'] . ' (' . $data['questionnaireCode'] . ')') ?>" readonly>
                <div class="qr-resume-info mt-2" data-info="kuesioner" data-id="<?= (int) $data['id_questionnaire'] ?>"></div>
                <small class="form-text text-muted">Pasien, kunjungan, dan kuesioner tidak dapat diubah.</small>
            </div>
        <?php else: ?>
            <div class="col-12">
                <label class="form-label" for="<?= $id('patientId') ?>">Pasien <span class="text-danger">*</span></label>
                <div class="qr-resume-select2">
                    <select class="form-select qr-resume-select-patient" id="<?= $id('patientId') ?>" name="patientId" required></select>
                </div>
                <small class="form-text text-muted">Cari berdasarkan nama, NIK, atau No.RM pasien.</small>
                <div class="qr-resume-info mt-2" data-info="pasien" data-id=""></div>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('encounterId') ?>">Kunjungan <span class="text-danger">*</span></label>
                <select class="form-select qr-resume-select-encounter" id="<?= $id('encounterId') ?>" name="encounterId" required disabled>
                    <option value="">Pilih pasien terlebih dahulu</option>
                </select>
                <div class="qr-resume-info mt-2" data-info="kunjungan" data-id=""></div>
            </div>
            <div class="col-12">
                <label class="form-label" for="<?= $id('id_questionnaire') ?>">Kuesioner <span class="text-danger">*</span></label>
                <div class="qr-resume-select2">
                    <select class="form-select qr-resume-select-questionnaire" id="<?= $id('id_questionnaire') ?>" name="id_questionnaire" required></select>
                </div>
                <small class="form-text text-muted">Hanya kuesioner Aktif. Kuesioner Internal ditampilkan lebih dulu, lalu kuesioner Kemenkes.</small>
                <div class="qr-resume-info mt-2" data-info="kuesioner" data-id=""></div>
            </div>
        <?php endif; ?>

        <!-- ========== Tenaga Kesehatan (author, opsional) dan Sumber Jawaban ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicalPersonelId') ?>">Tenaga Kesehatan</label>
            <div class="qr-resume-select2">
                <select class="form-select qr-resume-select-personel" id="<?= $id('medicalPersonelId') ?>" name="medicalPersonelId">
                    <?php if (!empty($data['medicalPersonelId'])): ?>
                        <option value="<?= (int) $data['medicalPersonelId'] ?>" selected><?= questionnaireResponseResumeEscape($data['personelName'] . (!empty($data['medicalPersonelCategory']) ? ' (' . $data['medicalPersonelCategory'] . ')' : '')) ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <?php if ($isEdit && empty($data['medicalPersonelId']) && trim((string) ($data['medicalPersonelName'] ?? '')) !== ''): ?>
                <small class="form-text text-danger d-block">Tenaga kesehatan tersimpan (<?= questionnaireResponseResumeEscape($data['medicalPersonelName']) ?>) sudah tidak ada. Pilih ulang bila diperlukan.</small>
            <?php endif; ?>
            <small class="form-text text-muted">Opsional. Petugas yang mencatat jawaban; dikirim sebagai <i>author</i>. Wajib bila sumber jawaban Tenaga Kesehatan.</small>
            <div class="qr-resume-info mt-2" data-info="nakes" data-id="<?= (int) ($data['medicalPersonelId'] ?? 0) ?: '' ?>"></div>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('sourceType') ?>">Sumber Jawaban <span class="text-danger">*</span></label>
            <select class="form-select" id="<?= $id('sourceType') ?>" name="sourceType" required>
                <?php foreach (questionnaireResponseResumeSourceTypes() as $option => $label): ?>
                    <option value="<?= questionnaireResponseResumeEscape($option) ?>"<?= $option === $currentSource ? ' selected' : '' ?>><?= questionnaireResponseResumeEscape($label) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="form-text text-muted">Siapa yang memberikan jawaban. Keluarga/Pendamping disimpan lokal, tetapi elemen <i>source</i> tidak dikirim ke SATUSEHAT.</small>
        </div>

        <!-- ========== Waktu Pengisian ========== -->
        <div class="col-md-6">
            <label class="form-label" for="<?= $id('authored_date') ?>">Tanggal Pengisian <span class="text-danger">*</span></label>
            <input type="date" class="form-control" id="<?= $id('authored_date') ?>" name="authored_date" required min="<?= questionnaireResponseResumeEscape(questionnaireResponseResumeMinimumDate()) ?>" value="<?= questionnaireResponseResumeEscape($authoredDate) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="<?= $id('authored_time') ?>">Jam Pengisian <span class="text-danger">*</span></label>
            <input type="time" class="form-control" id="<?= $id('authored_time') ?>" name="authored_time" required value="<?= questionnaireResponseResumeEscape($authoredTime) ?>">
        </div>
        <div class="col-12 mt-1">
            <small class="form-text text-muted">Zona waktu <?= questionnaireResponseResumeEscape($timezone->getName()) ?>; tidak boleh di masa depan. Dikirim ke SATUSEHAT dalam UTC.</small>
        </div>

        <!-- ========== Status dan Catatan ========== -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('status') ?>">Status <span class="text-danger">*</span></label>
            <select class="form-select" id="<?= $id('status') ?>" name="status" required>
                <?php foreach (questionnaireResponseResumeStatuses($isEdit) as $option => $label): ?>
                    <option value="<?= questionnaireResponseResumeEscape($option) ?>"<?= $option === $currentStatus ? ' selected' : '' ?>><?= questionnaireResponseResumeEscape($label) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="form-text text-muted">Status Sedang Diisi boleh menyimpan jawaban yang belum lengkap.<?= $isEdit && $hasSatusehatId ? ' Data ini sudah terkirim: status Selesai disimpan sebagai Diubah (amended).' : '' ?></small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('note') ?>">Catatan</label>
            <textarea class="form-control" id="<?= $id('note') ?>" name="note" rows="2" maxlength="5000" placeholder="Catatan lokal (tidak dikirim ke SATUSEHAT)"><?= $value('note') ?></textarea>
        </div>

        <!-- ========== Jawaban ========== -->
        <div class="col-12">
            <h6 class="fw-semibold mt-2 mb-2 pb-1 border-bottom">Jawaban</h6>
            <div class="qr-resume-answers">
                <?php if ($isEdit): ?>
                    <?php questionnaireResponseResumeRenderAnswerSection(['id_questionnaire' => $data['id_questionnaire'], 'questionnaireSource' => $data['questionnaireSource']], $answersByItem); ?>
                <?php else: ?>
                    <div class="alert alert-secondary mb-0 small">Pilih kuesioner terlebih dahulu untuk menampilkan pertanyaan.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ========== SATUSEHAT (hanya kuesioner Kemenkes) ========== -->
        <div class="col-12 qr-resume-send-wrap<?= $isKemenkes ? '' : ' d-none' ?>">
            <label class="form-label" for="<?= $id('SatuSehatCode') ?>">ID Questionnaire Response</label>
            <input type="text" class="form-control qr-resume-satusehat-id" id="<?= $id('SatuSehatCode') ?>" name="SatuSehatCode" maxlength="255" value="<?= $value('SatuSehatCode') ?>" data-original="<?= $value('SatuSehatCode') ?>">
            <div class="form-check mt-2">
                <input class="form-check-input qr-resume-send-satusehat" type="checkbox" value="1" id="<?= $id('send_satusehat') ?>" name="send_satusehat">
                <label class="form-check-label" for="<?= $id('send_satusehat') ?>">
                    <?= $hasSatusehatId ? 'Perbarui data pada' : 'Kirim data ke' ?> <i>resource QuestionnaireResponse</i> SATUSEHAT
                </label>
            </div>
            <small class="form-text text-muted d-block">Jika dicentang, ID Questionnaire Response dikosongkan dan diisi otomatis dari SATUSEHAT<?= $hasSatusehatId ? ' (ID yang sudah ada tetap dipakai untuk pembaruan)' : '' ?>. Jika tidak, data tidak dikirim dan ID dapat diisi manual.</small>
        </div>
        <div class="col-12 qr-resume-local-note<?= ($isEdit && !$isKemenkes) ? '' : ' d-none' ?>">
            <div class="alert alert-secondary mb-0 small">Kuesioner Internal: jawaban hanya disimpan lokal dan tidak dikirim ke SATUSEHAT.</div>
        </div>
    </div>
    <?php
}
