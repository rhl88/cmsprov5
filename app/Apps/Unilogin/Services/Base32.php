<?php

namespace App\Apps\Unilogin\Services;

class Base32
{
    protected static string $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function decode(string $input): string
    {
        $input = strtoupper(rtrim($input, '='));
        $buffer = 0;
        $bits = 0;
        $output = '';

        for ($i = 0; $i < strlen($input); $i++) {
            $pos = strpos(static::$alphabet, $input[$i]);
            if ($pos === false) {
                continue;
            }
            $buffer = ($buffer << 5) | $pos;
            $bits += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $output .= chr(($buffer >> $bits) & 0xff);
            }
        }

        return $output;
    }

    public static function encode(string $input): string
    {
        $buffer = 0;
        $bits = 0;
        $output = '';

        for ($i = 0; $i < strlen($input); $i++) {
            $buffer = ($buffer << 8) | ord($input[$i]);
            $bits += 8;
            while ($bits >= 5) {
                $bits -= 5;
                $output .= static::$alphabet[($buffer >> $bits) & 0x1f];
            }
        }

        if ($bits > 0) {
            $output .= static::$alphabet[($buffer << (5 - $bits)) & 0x1f];
        }

        $padLen = 8 - (strlen($output) % 8);
        if ($padLen !== 8) {
            $output .= str_repeat('=', $padLen);
        }

        return $output;
    }
}
