<?php
/**
 * Plugin Name: Surat Bebas Pustaka
 * Plugin URI: https://github.com/Razitardung/slims-surat-bebas-pustaka
 * Description: Plugin untuk menyeleksi siswa/anggota tanpa tanggungan pinjaman aktif dan mencetak Surat Keterangan Bebas Pustaka (PDF).
 * Version: 3.0.0
 * Author: Drajat Hasan
 * Author URI: https://github.com/drajathasan
 */
use SLiMS\Plugins;

$plugin = Plugins::getInstance();

$plugin->registerAutoload(__DIR__);
$plugin->registerMenu(
    'circulation',
    'Surat Bebas Pustaka',
    __DIR__ . '/pages/bebas_pustaka.php',
    'Cetak Surat Keterangan Bebas Pustaka bagi siswa/anggota tanpa pinjaman aktif'
);