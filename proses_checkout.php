<?php
header('Content-Type: application/json');
require 'koneksi.php';

$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'Data kosong']);
    exit;
}

$nama    = mysqli_real_escape_string($conn, $data['nama']);
$hp      = mysqli_real_escape_string($conn, $data['hp']);
$alamat  = mysqli_real_escape_string($conn, $data['alamat']);
$ongkir  = (float) $data['ongkir'];
$total   = (float) $data['total'];
$invoice = 'INV-' . date('Y') . '-' . rand(1000, 9999);

// 1. Simpan data pelanggan
$emailDummy = strtolower(preg_replace('/\s+/', '', $nama)) . rand(10,99) . '@pembeli.id';
mysqli_query($conn, "INSERT INTO pelanggan (nama_pelanggan, email, no_hp, alamat_lengkap, kota)
                     VALUES ('$nama', '$emailDummy', '$hp', '$alamat', 'Indonesia')");
$id_pelanggan = mysqli_insert_id($conn);

// 2. Simpan header pesanan
mysqli_query($conn, "INSERT INTO pesanan (kode_invoice, id_pelanggan, ongkos_kirim, status_pembayaran, status_produksi, total_bayar)
                     VALUES ('$invoice', $id_pelanggan, $ongkir, 'LUNAS', 'PROSES_PRODUKSI', $total)");
$id_pesanan = mysqli_insert_id($conn);

// 3. Simpan item & kurangi stok produk
foreach ($data['items'] as $item) {
    $id_produk = (int) $item['id'];
    $qty       = (int) $item['qty'];
    $harga     = (float) $item['price'];
    $catatan   = mysqli_real_escape_string($conn, $item['note']);
    $subtotal  = $harga * $qty;

    mysqli_query($conn, "INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah, harga_satuan, catatan_custom, subtotal)
                         VALUES ($id_pesanan, $id_produk, $qty, $harga, '$catatan', $subtotal)");
    mysqli_query($conn, "UPDATE produk SET stok = GREATEST(0, stok - $qty) WHERE id_produk = $id_produk");
}

echo json_encode(['status' => 'success', 'invoice' => $invoice]);
?>