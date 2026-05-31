<?php 

require __DIR__ . '/../../app/config/mainconfig.php';
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) and strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    require __DIR__ . '/../../app/middlewares/check_session_ajax_admin.php';
    if ($_POST) {
        // Data yang WAJIB ada di POST (sesuai kolom NOT NULL pada DB, dan yang perlu diisi manual)
        $data = array('user_id', 'no_rek', 'name_rek', 'amount'); 

        if (!check_input($_POST, $data)) {
            $result_msg = ['response' => 'error', 'msg' => 'Input tidak sesuai.'];
        } elseif (!$csrf_token) {
            $result_msg = ['response' => 'error', 'msg' => 'Permintaan tidak diterima.'];
        } else {

            // Ambil dan bersihkan data POST yang relevan untuk withdraw
            $input_post = array(
                'user_id'    => protect(trim($_POST['user_id'])),
                'method'     => 'DANA',
                'bank_code'  => '10002', // Kolom 'bank_code' boleh NULL, tapi dimasukkan jika ada
                'no_rek'     => protect(trim($_POST['no_rek'])),
                'name_rek'   => protect(trim($_POST['name_rek'])),
                'komisi'     => '1000',
                'amount'     => protect(trim($_POST['amount'])),
                'fee'        => '1000', // Kolom 'fee' boleh NULL, tapi dimasukkan jika ada
                'description'=> 'WD FAKE' 
            );

            // Cek jika ada input wajib yang kosong
            if (check_empty($input_post, ['bank_code', 'fee'])) { // Abaikan 'bank_code' dan 'fee' karena boleh NULL
                $result_msg = ['response' => 'error', 'msg' => 'Mohon isi semua input yang wajib.'];
            } elseif (!is_numeric($input_post['user_id']) || $input_post['user_id'] <= 0) {
                 $result_msg = ['response' => 'error', 'msg' => 'ID Pengguna tidak valid.'];
            } elseif (!is_numeric($input_post['amount']) || $input_post['amount'] <= 0) {
                 $result_msg = ['response' => 'error', 'msg' => 'Jumlah (Amount) tidak valid.'];
            } elseif (!is_numeric($input_post['komisi']) || $input_post['komisi'] < 0) {
                 $result_msg = ['response' => 'error', 'msg' => 'Komisi tidak valid.'];
            } else {

                // Konversi ke tipe data yang sesuai
                $user_id  = (int)$input_post['user_id'];
                $amount   = (double)$input_post['amount'];
                $komisi   = (double)$input_post['komisi']; 
                $fee      = (isset($input_post['fee']) && is_numeric($input_post['fee'])) ? (int)$input_post['fee'] : NULL;
                
                // Data yang akan dimasukkan ke database 'withdraws'
                $input_data = array(
                    'user_id'     => $user_id,
                    'method'      => 'DANA', 
                    'bank_code'   => '10002', 
                    'no_rek'      => $input_post['no_rek'],
                    'name_rek'    => $input_post['name_rek'],
                    'komisi'      => '1000',
                    'amount'      => $amount,
                    'fee'         => $fee,
                    'status'      => 'Success', // Status awal, bisa disesuaikan
                    'description' => 'WD FAKE',
                    'created_at'  => date('Y-m-d H:i:s')
                    // Kolom lain seperti provider, order_id, plat_order_num dibiarkan NULL atau diisi sesuai kebutuhan
                );


                if ($model->db_insert($db, "withdraws", $input_data)) {
                    $result_msg = ['response' => 'success', 'msg' => 'Data Withdraw berhasil ditambahkan.', 'path' => admin_url('withdraw/')];
                } else {
                    $result_msg = ['response' => 'error', 'msg' => 'Terjadi kesalahan server saat menyimpan data.'];
                }
            }
        }
        require __DIR__ . '/../../app/services/result.php';
    } else { 
?>

        <style>
            .withdraw-add-form{display:grid;gap:13px;color:#fff}.withdraw-add-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.withdraw-add-field{display:block;margin:0;padding:13px;border-radius:19px;background:rgba(4,8,20,.72);border:1px solid rgba(255,255,255,.1);box-shadow:inset 0 1px 0 rgba(255,255,255,.055)}.withdraw-add-field span{display:block;margin-bottom:9px;color:#dbeafe;font-size:12px;font-weight:950;text-transform:uppercase}.withdraw-add-field small{display:block;margin-top:7px;color:#8da1c4;font-size:12px;font-weight:750}.withdraw-add-field input{height:48px!important;width:100%;border:1px solid rgba(125,211,252,.18)!important;border-radius:15px!important;background:rgba(255,255,255,.08)!important;color:#fff!important;box-shadow:none!important;font-size:14px!important;font-weight:850!important}.withdraw-add-field input::placeholder{color:#6f7f9d}.withdraw-add-wide{grid-column:1/-1}.withdraw-add-note{padding:13px;border-radius:19px;background:linear-gradient(135deg,rgba(56,189,248,.12),rgba(124,58,237,.1));border:1px solid rgba(125,211,252,.18);color:#bfdbfe;font-size:13px;font-weight:800;line-height:1.5}.withdraw-add-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:2px}.withdraw-add-actions button{height:46px;border:0;border-radius:15px;color:#fff;font-weight:950}.withdraw-add-reset{background:rgba(255,255,255,.1)}.withdraw-add-submit{background:linear-gradient(135deg,#38bdf8,#2563eb 58%,#7c3aed);box-shadow:0 16px 34px rgba(37,99,235,.34)}@media(max-width:620px){.withdraw-add-grid,.withdraw-add-actions{grid-template-columns:1fr}.withdraw-add-wide{grid-column:auto}}
        </style>
        <form class="withdraw-add-form" id="form">
            <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

            <div class="withdraw-add-note">
                Input manual untuk membuat data withdraw tampil di ledger admin. Default metode dibuat sebagai DANA dengan status Success.
            </div>

            <div class="withdraw-add-grid">
                <label class="withdraw-add-field">
                    <span>ID Pengguna</span>
                    <input type="number" class="form-control" name="user_id" placeholder="Contoh: 100" required>
                    <small>Masukkan ID akun yang menerima catatan withdraw.</small>
                </label>
                <label class="withdraw-add-field">
                    <span>Nomor Rekening / Akun</span>
                    <input type="text" class="form-control" name="no_rek" placeholder="Nomor DANA / rekening" required>
                    <small>Gunakan nomor tujuan yang valid.</small>
                </label>
                <label class="withdraw-add-field">
                    <span>Nama Pemilik</span>
                    <input type="text" class="form-control" name="name_rek" placeholder="Nama pemilik rekening" required>
                    <small>Nama tampil di detail payout.</small>
                </label>
                <label class="withdraw-add-field">
                    <span>Nominal Withdraw</span>
                    <input type="number" step="0.01" class="form-control" name="amount" placeholder="50000" required>
                    <small>Nominal disimpan sebagai total withdraw.</small>
                </label>
            </div>

            <div id="modal-result"></div>
            <div class="withdraw-add-actions">
                <button type="reset" class="withdraw-add-reset">Ulangi</button>
                <button type="button" class="withdraw-add-submit" onclick="btn_post('#form', '<?= admin_url('withdraw/add'); ?>');">Tambah Withdraw</button>
            </div>
        </form>
<?php
    }
} else {
    exit(header("HTTP/1.1 403 No direct script access allowed!"));
}
