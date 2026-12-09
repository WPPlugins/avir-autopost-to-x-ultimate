<?php
/** Local weighted length estimate based on twitter-text v3 rules. */
if (!defined('ABSPATH')) { exit; }

class Avir_AutoPost_X_Text {
    // Recognize common web URLs, emoji sequences and individual Unicode code points.
    // This is not the full twitter-text URL/TLD or emoji entity parser.
    private const PATTERN = '~(?<url>(?<![\p{L}\p{N}_@])(?:(?:https?://|www\.)[^\s<>"\x{201C}\x{201D}]+|(?:[\p{L}\p{N}](?:[\p{L}\p{N}-]*[\p{L}\p{N}])?\.)+[a-z]{2,63}(?![\p{L}\p{N}_-])(?::[0-9]+)?(?:[/?\#][^\s<>"\x{201C}\x{201D}]*)?))|(?<emoji>[0-9#*]\x{FE0F}?\x{20E3}|\p{Regional_Indicator}{2}|(?:\p{Emoji_Presentation}|\p{Extended_Pictographic}\x{FE0F})\x{FE0F}?\p{Emoji_Modifier}?(?:[\x{E0020}-\x{E007E}]+\x{E007F})?(?:\x{200D}\p{Extended_Pictographic}\x{FE0F}?\p{Emoji_Modifier}?)* )|(?<char>.)~uisx';

    public static function normalize($text) {
        $text = str_replace(array("\r\n", "\r"), "\n", (string) $text);
        if (class_exists('Normalizer')) {
            $normalized = Normalizer::normalize($text, Normalizer::FORM_C);
            if (is_string($normalized)) { $text = $normalized; }
        }
        return $text;
    }

    private static function codepoint($char) {
        $a = array_values(unpack('C*', $char));
        if ($a[0] < 128) { return $a[0]; }
        if (count($a) === 2) { return (($a[0] & 31) << 6) | ($a[1] & 63); }
        if (count($a) === 3) { return (($a[0] & 15) << 12) | (($a[1] & 63) << 6) | ($a[2] & 63); }
        return (($a[0] & 7) << 18) | (($a[1] & 63) << 12) | (($a[2] & 63) << 6) | ($a[3] & 63);
    }

    private static function weight($char) {
        $n = self::codepoint($char);
        return ($n <= 4351 || ($n >= 8192 && $n <= 8205) || ($n >= 8208 && $n <= 8223) || ($n >= 8242 && $n <= 8247)) ? 1 : 2;
    }

    private static function tokens($text) {
        $tokens = array();
        $text = self::normalize($text);
        // Older PHP 7.4 PCRE builds may lack modern emoji Unicode properties.
        // Retain URL handling and a conservative emoji-range fallback on those builds.
        $matched = @preg_match_all(self::PATTERN, $text, $matches, PREG_SET_ORDER);
        if ($matched === false) {
            $fallback = str_replace(array('\\p{Regional_Indicator}', '\\p{Emoji_Presentation}', '\\p{Extended_Pictographic}', '\\p{Emoji_Modifier}'), array('[\\x{1F1E6}-\\x{1F1FF}]', '[\\x{1F300}-\\x{1FAFF}]', '[\\x{2600}-\\x{27BF}\\x{1F300}-\\x{1FAFF}]', '[\\x{1F3FB}-\\x{1F3FF}]'), self::PATTERN);
            $matched = preg_match_all($fallback, $text, $matches, PREG_SET_ORDER);
        }
        if ($matched === false) {
            // Never treat an unparseable nonempty string as zero length.
            foreach (str_split($text) as $byte) { $tokens[] = array($byte, 1); }
            return $tokens;
        }
        foreach ($matches as $match) {
            if (!empty($match['url'])) {
                $url = $match['url'];
                $end = '';
                while ($url !== '') {
                    $last = substr($url, -1);
                    $pairs = array(')' => '(', ']' => '[', '}' => '{');
                    if (strpos('.,!?;:', $last) === false && (!isset($pairs[$last]) || substr_count($url, $last) <= substr_count($url, $pairs[$last]))) { break; }
                    $end = $last . $end;
                    $url = substr($url, 0, -1);
                }
                $tokens[] = array($url, 23);
                foreach (str_split($end) as $char) { $tokens[] = array($char, 1); }
            } elseif (!empty($match['emoji'])) {
                $tokens[] = array($match['emoji'], 2);
            } else {
                $tokens[] = array($match[0], self::weight($match[0]));
            }
        }
        return $tokens;
    }

    public static function length($text) {
        return array_sum(array_column(self::tokens($text), 1));
    }

    public static function trim_to($text, $budget) {
        $text = trim(self::normalize($text));
        if ($budget <= 0) { return ''; }
        if (self::length($text) <= $budget) { return $text; }
        $suffix = $budget >= 4 ? '...' : '';
        $remaining = $budget - strlen($suffix);
        $result = '';
        foreach (self::tokens($text) as $token) {
            if ($token[1] > $remaining) {
                if (preg_match('/\S$/u', $result) && preg_match('/^\S/u', $token[0])) {
                    $whole = preg_replace('/\s+\S+$/u', '', $result);
                    if ($whole !== '') { $result = $whole; }
                }
                break;
            }
            $result .= $token[0];
            $remaining -= $token[1];
        }
        return trim($result) === '' ? '' : rtrim($result) . $suffix;
    }
}
