<?php

require __DIR__ . '/../../app/config/mainconfig.php';
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) and strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    require __DIR__ . '/../../app/middlewares/check_session_ajax_admin.php';
    if (!isset($_GET['id'])) {
        exit(header("HTTP/1.1 403 No direct script access allowed!"));
    } elseif (empty($_GET['id'])) {
        exit(header("HTTP/1.1 403 No direct script access allowed!"));
    }
    $data_target = $model->db_query($db, "*", "withdraws", "id = '" . protect($_GET['id']) . "'");
    if ($data_target['count'] == 0) {
        $result_msg = ['response' => 'error', 'msg' => 'Data tidak ditemukan.'];
        require __DIR__ . '/../../app/services/result.php';
        exit();
    }
    if ($_POST) {
        if ($data_target['rows']['status'] == 'Canceled') {
            $data = array('description');
            if (!check_input($_POST, $data)) {
                $result_msg = ['response' => 'error', 'msg' => 'Input tidak sesuai.'];
            } elseif (!$csrf_token) {
                $result_msg = ['response' => 'error', 'msg' => 'Permintaan tidak diterima.'];
            } else {
                $input_post = array(
                    'description' => protect(trim($_POST['description']))
                );
                if (check_empty($input_post)) {
                    $result_msg = ['response' => 'error', 'msg' => 'Mohon isi semua input.', 'no_act'];
                } else {
                    if ($model->db_update($db, "withdraws", $input_post, "id = '" . $data_target['rows']['id'] . "'")) {
                        $result_msg = ['response' => 'success', 'msg' => 'Alasan penolakan berhasil disimpan.'];
                    } else {
                        $result_msg = ['response' => 'error', 'msg' => 'Terjadi kesalahan server.'];
                    }
                }
            }
        } elseif ($data_target['rows']['status'] == 'Success') {
            if (!$csrf_token) {
                $result_msg = ['response' => 'error', 'msg' => 'Permintaan tidak diterima.'];
            } else {
                if (!isset($_FILES['img'])) {
                    $result_msg = ['response' => 'error', 'msg' => 'Mohon isi semua input.'];
                } elseif (empty($_FILES['img']['tmp_name'])) {
                    $result_msg = ['response' => 'error', 'msg' => 'Mohon isi semua input.'];
                } else {
                    $fileName = $_FILES['img']['name'];
                    $fileTmpName = $_FILES['img']['tmp_name'];
                    $fileSize = $_FILES['img']['size'];
                    $fileError = $_FILES['img']['error'];
                    $fileType = $_FILES['img']['type'];
                    $fileExt = strtolower(pathinfo($_FILES['img']['name'], PATHINFO_EXTENSION));
                    $allowedExt = array('jpg', 'jpeg', 'png');
                    if (!in_array($fileExt, $allowedExt)) {
                        $result_msg = ['response' => 'error', 'msg' => 'Hanya file dengan ekstensi <b>(.jpg .jpeg .png)</b> yang diizinkan untuk diupload.'];
                    } elseif ($fileSize > 2097152) {
                        $result_msg = ['response' => 'error', 'msg' => 'File terlalu besar, maksimal <b>2 MB.</b>'];
                    } else {
                        $fileNameNew = str_rand(5) . time() . "." . $fileExt;
                        $fileDestination = "../../assets/payment/" . $fileNameNew;
                        if (file_exists($fileDestination)) {
                            $result_msg = ['response' => 'error', 'msg' => 'Terjadi kesalahan server, mohon ulangi permintaan.'];
                        } else {
                            if (move_uploaded_file($fileTmpName, $fileDestination)) {
                                if ($model->db_update($db, "withdraws", array('description' => $fileNameNew), "id = '" . $data_target['rows']['id'] . "'")) {
                                    $result_msg = ['response' => 'success', 'msg' => 'Bukti pembayaran berhasil disimpan.'];
                                } else {
                                    unlink($fileDestination);
                                    $result_msg = ['response' => 'error', 'msg' => 'Terjadi kesalahan server.'];
                                }
                            } else {
                                $result_msg = ['response' => 'error', 'msg' => 'Terjadi kesalahan server.'];
                            }
                        }
                    }
                }
            }
        }
        require __DIR__ . '/../../app/services/result.php';
    } else { ?>
        <style>
            .withdraw-upload-form{display:grid;gap:13px;color:#fff}.withdraw-upload-card{padding:14px;border-radius:21px;background:linear-gradient(135deg,rgba(56,189,248,.12),rgba(124,58,237,.1));border:1px solid rgba(125,211,252,.18);color:#bfdbfe;font-size:13px;font-weight:800;line-height:1.5}.withdraw-upload-field{display:block;margin:0;padding:13px;border-radius:19px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1);box-shadow:inset 0 1px 0 rgba(255,255,255,.055)}.withdraw-upload-field span{display:block;margin-bottom:9px;color:#dbeafe;font-size:12px;font-weight:950;text-transform:uppercase}.withdraw-upload-field small{display:block;margin-top:7px;color:#8da1c4;font-size:12px;font-weight:750}.withdraw-upload-field textarea,.withdraw-upload-field input[type=file]{width:100%;border:1px solid rgba(125,211,252,.18)!important;border-radius:15px!important;background:rgba(255,255,255,.08)!important;color:#fff!important;box-shadow:none!important;font-size:14px!important;font-weight:850!important}.withdraw-upload-field textarea{min-height:130px;padding:12px!important;resize:vertical}.withdraw-upload-field input[type=file]{padding:12px!important}.withdraw-upload-preview{overflow:hidden;border-radius:20px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1)}.withdraw-upload-preview img{display:block;width:100%;max-height:360px;object-fit:cover}.withdraw-upload-current{padding:13px;border-radius:18px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);color:#dbeafe;font-size:13px;font-weight:850;word-break:break-word}.withdraw-upload-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px}.withdraw-upload-actions button{height:46px;border:0;border-radius:15px;color:#fff;font-weight:950}.withdraw-upload-reset{background:rgba(255,255,255,.1)}.withdraw-upload-submit{background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 16px 34px rgba(37,99,235,.34)}@media(max-width:620px){.withdraw-upload-actions{grid-template-columns:1fr}}
        </style>
        <?php if ($data_target['rows']['status'] == 'Canceled') { ?>
            <form class="withdraw-upload-form" id="form">
                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                <div class="withdraw-upload-card">
                    Simpan catatan penolakan yang rapi agar admin berikutnya bisa membaca alasan canceled dengan cepat.
                </div>
                <label class="withdraw-upload-field">
                    <span>Catatan Canceled</span>
                    <textarea class="form-control" name="description" rows="5" placeholder="Contoh: Nomor tujuan tidak valid."><?= $data_target['rows']['description'] ?></textarea>
                    <small>Catatan ini tersimpan di kolom description withdraw.</small>
                </label>
                <div id="modal-result"></div>
                <div class="withdraw-upload-actions">
                    <button type="reset" class="withdraw-upload-reset">Ulangi</button>
                    <button type="button" class="withdraw-upload-submit" onclick="btn_post('#form', '<?= admin_url('withdraw/upload?id=' . $data_target['rows']['id']); ?>');">Simpan Catatan</button>
                </div>
            </form>
        <?php
        } elseif ($data_target['rows']['status'] == 'Success') {
            $proof_file = (string)($data_target['rows']['description'] ?? '');
            $proof_is_image = preg_match('/\.(jpg|jpeg|png)$/i', $proof_file) === 1;
            ?>
            <form class="withdraw-upload-form" enctype="multipart/form-data" id="form" onSubmit="return false;">
                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                <label class="withdraw-upload-field">
                    <span>Bukti Pembayaran Baru</span>
                    <input type="file" class="form-control" name="img" id="file" accept=".jpg,.jpeg,.png">
                    <small id="file-name">Belum ada file dipilih.</small>
                </label>
                <?php if ($proof_file !== '' && $proof_is_image) { ?>
                    <div class="withdraw-upload-preview">
                        <img src="<?= base_url('assets/payment/' . $proof_file); ?>" alt="Bukti pembayaran saat ini">
                    </div>
                <?php } elseif ($proof_file !== '') { ?>
                    <div class="withdraw-upload-current">
                        Catatan saat ini: <?= htmlspecialchars($proof_file, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php } ?>
                <div id="modal-result"></div>
                <div class="withdraw-upload-actions">
                    <button type="reset" class="withdraw-upload-reset">Ulangi</button>
                    <button type="submit" class="withdraw-upload-submit" id="submit">Simpan Bukti</button>
                </div>
            </form>
            <script type="text/javascript">
                $("#file").change(function(t) {
                    var fileName = t.target.files[0] ? t.target.files[0].name : 'Belum ada file dipilih.';
                    $("#file-name").text(fileName);
                });
                $('#form').on('submit', (function(e) {
                    e.preventDefault();
                    var formData = new FormData(this);
                    $.ajax({
                        type: 'POST',
                        url: '<?= admin_url('withdraw/upload?id=' . $data_target['rows']['id']); ?>',
                        data: formData,
                        cache: false,
                        contentType: false,
                        processData: false,
                        success: function(data) {
                            $('#block').removeClass('block');
                            $('#modal-result').html(data);
                        },
                        error: function() {
                            $('#block').removeClass('block');
                            $('#modal-result').html('<div class="alert alert-danger alert-dismissable"><button aria-hidden="true" data-dismiss="alert" class="close" type="button">×</button>Terjadi kesalahan!</div>');
                        },
                        beforeSend: function() {
                            $('#block').addClass('block');
                            $('#modal-result').html('<div class="progress mb-4"><div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100" style="width: 100%">Loading...</div></div');
                        }
                    });
                }));
            </script>
        <?php
        } ?>
<?php
    }
} else {
    exit(header("HTTP/1.1 403 No direct script access allowed!"));
}
