<?php
// app/Helpers/NumberHelper.php

if (!function_exists('format_quantity')) {
    function format_quantity($value, $unit = '')
    {
        // Jika angka bulat, tampilkan tanpa desimal
        if ($value == floor($value)) {
            $formatted = number_format($value, 0, ',', '.');
        } else {
            $formatted = number_format($value, 2, ',', '.');
        }

        return $unit ? $formatted . ' ' . $unit : $formatted;
    }
}
