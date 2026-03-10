<?php
// app/Helpers/LocationHelper.php

namespace App\Helpers;

class LocationHelper
{
    /**
     * Format alamat agar tidak terlalu panjang
     */
    public static function formatAddress($address, $maxLength = 250)
    {
        if (empty($address)) {
            return null;
        }

        // Jika sudah pendek, kembalikan apa adanya
        if (strlen($address) <= $maxLength) {
            return $address;
        }

        // Ambil bagian penting dari alamat (kota, provinsi, negara)
        $parts = explode(',', $address);

        // Jika ada lebih dari 3 bagian, ambil 3 terakhir
        if (count($parts) > 3) {
            $importantParts = array_slice($parts, -3);
            $shortAddress = trim(implode(',', $importantParts));

            if (strlen($shortAddress) <= $maxLength) {
                return $shortAddress;
            }
        }

        // Potong biasa
        return substr($address, 0, $maxLength - 3) . '...';
    }

    /**
     * Ekstrak kota dari alamat lengkap
     */
    public static function extractCity($address)
    {
        if (empty($address)) {
            return null;
        }

        $parts = explode(',', $address);

        // Biasanya kota ada di posisi kedua atau ketiga dari belakang
        if (count($parts) >= 2) {
            return trim($parts[count($parts) - 2]);
        }

        return trim($parts[0]);
    }
}
