<?php
require_once __DIR__ . '/../config/crud.php';


function simpan_margin(mysqli $conn, array $data): string {
    $pilih = ($data['aksi'] ?? '') === 'aktifkan';
    $hapus = ($data['aksi'] ?? '') === 'hapus';
    $id = ($data['id'] ?? '') === '' ? null : filter_var($data['id'], FILTER_VALIDATE_INT);
    if ($id === false || (($hapus || $pilih) && !$id)) {
        throw new DomainException('ID margin tidak valid.');
    }
    if (!$pilih && !$hapus && (!in_array($data['status'] ?? '', ['0', '1'], true)
        || !is_numeric($data['persen'] ?? '') || empty($data['iduser']))) {
        throw new DomainException('Lengkapi persen, status, dan pengguna.');
    }
    $aktif = $pilih || (!$hapus && $data['status'] === '1');
    $conn->begin_transaction();
    try {
        // Kunci baris dalam urutan yang sama untuk setiap permintaan admin.
        $rows = q($conn, 'SELECT idmargin_penjualan, status FROM margin_penjualan ORDER BY idmargin_penjualan FOR UPDATE');
        if ($id !== null && !in_array($id, array_column($rows, 'idmargin_penjualan'))) {
            throw new DomainException('Margin tidak ditemukan.');
        }
        if ($aktif) {
            x($conn, 'UPDATE margin_penjualan SET status=0 WHERE status=1 AND idmargin_penjualan<>?', [$id ?? 0]);
        } else {
            $lain = array_filter($rows, fn($m) => $m['status'] == 1 && $m['idmargin_penjualan'] != $id);
            if (!$lain) {
                throw new DomainException('Harus ada satu margin aktif. Aktifkan margin pengganti terlebih dahulu.');
            }
            if (count($lain) > 1) {
                throw new DomainException('Klik Aktifkan pada satu margin terlebih dahulu.');
            }
        }

        if ($pilih) {
            x($conn, 'UPDATE margin_penjualan SET status=1 WHERE idmargin_penjualan=?', [$id]);
        } elseif ($hapus) {
            x($conn, 'UPDATE margin_penjualan SET status=0 WHERE idmargin_penjualan=?', [$id]);
        } elseif ($id !== null) {
            x($conn, 'UPDATE margin_penjualan SET persen=?, status=?, iduser=? WHERE idmargin_penjualan=?',
                [$data['persen'], (int)$aktif, $data['iduser'], $id]);
        } else {
            x($conn, 'INSERT INTO margin_penjualan (persen, status, iduser) VALUES (?, ?, ?)',
                [$data['persen'], (int)$aktif, $data['iduser']]);
        }
        $conn->commit();
        return $aktif ? 'Margin aktif disimpan. Semua margin lain nonaktif.' : 'Margin disimpan sebagai nonaktif.';
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        flash(simpan_margin($conn, $_POST));
    } catch (DomainException $e) {
        flash($e->getMessage(), 'err');
    } catch (mysqli_sql_exception $e) {
        flash('Margin gagal disimpan. Periksa data dan coba lagi.', 'err');
    }
    redirect('margin.php');
}

$jumlahAktif = (int) q($conn, 'SELECT COUNT(*) n FROM margin_penjualan WHERE status=1')[0]['n'];
if (empty($_SESSION['flash']) && $jumlahAktif !== 1) {
    flash('Pilih satu margin untuk penjualan. Klik Aktifkan pada baris yang dipilih. Margin lainnya akan otomatis nonaktif.', 'err');
}


crud_page([
  'render_cell' => [
    'status' => static function (array $row) use ($jumlahAktif) {
        if ($jumlahAktif === 1 && $row['status'] === 'Aktif') {
            echo '<span class="badge ok">Aktif</span>';
            return;
        }
        echo '<span class="badge">' . e($row['status']) . '</span> ';
        echo '<form method="post" action="margin.php" style="display:inline">
              <input type="hidden" name="aksi" value="aktifkan">
              <button type="submit" class="btn small" name="id" value="' . e($row['idmargin_penjualan']) . '"
                aria-label="Aktifkan margin ' . e($row['persen']) . '">Aktifkan</button></form>';
    },
  ],
  'title'=>'Margin Penjualan','file'=>'margin.php','table'=>'margin_penjualan','pk'=>'idmargin_penjualan','soft'=>['status',0],
  'fields'=>[
    ['name'=>'persen','label'=>'Persen Margin (%)','type'=>'number'],
    ['name'=>'status','label'=>'Status (hanya satu margin aktif)','type'=>'select','options'=>[[1,'Aktif'],[0,'Nonaktif']]],
    ['name'=>'iduser','label'=>'Dibuat Oleh','type'=>'select','sql'=>"SELECT iduser v, username l FROM user"],
  ],
  'list_sql'=>"SELECT m.idmargin_penjualan, CONCAT(m.persen,' %') AS persen, IF(m.status=1,'Aktif','Nonaktif') AS status,
               u.username, m.created_at FROM margin_penjualan m JOIN user u ON m.iduser=u.iduser",
  'columns'=>[['ID','idmargin_penjualan'],['Margin','persen'],['Status','status'],['Dibuat Oleh','username'],['Dibuat','created_at']],
]);
