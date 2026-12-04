<?php

if (!function_exists('cmoney')) {
    /**
     * Money display formatter (owner request 2026-12-04): thousands-grouped,
     * shows up to $max decimals but trims trailing zeros, keeping at least $min.
     *   cmoney(0.54)       => "0.54"
     *   cmoney(0.4456456)  => "0.4456456"
     *   cmoney(1234.5)     => "1,234.50"
     *   cmoney(100)        => "100.00"
     */
    function cmoney($v, $min = 2, $max = 8)
    {
        $v = (float) $v;
        $s = number_format($v, $max, '.', ',');
        if (strpos($s, '.') !== false) {
            $s = rtrim($s, '0');
            $pos = strpos($s, '.');
            $dec = strlen($s) - $pos - 1;
            if ($dec < $min) {
                $s .= str_repeat('0', $min - $dec);
            }
            $s = rtrim($s, '.');
        }
        return $s;
    }
}

if (!function_exists('cnum')) {
    /**
     * Same as cmoney but WITHOUT thousands grouping — safe inside an
     * <input type="number" value="..."> (a comma would break the field).
     */
    function cnum($v, $min = 0, $max = 8)
    {
        $v = (float) $v;
        $s = number_format($v, $max, '.', '');
        if (strpos($s, '.') !== false) {
            $s = rtrim($s, '0');
            $pos = strpos($s, '.');
            $dec = strlen($s) - $pos - 1;
            if ($dec < $min) {
                $s .= str_repeat('0', $min - $dec);
            }
            $s = rtrim($s, '.');
        }
        return $s;
    }
}
