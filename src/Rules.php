<?php

declare(strict_types=1);

namespace PbootHttp;

/**
 * **纯规则函数** ✓ —— 五语言必须逐字一致 ✓。
 */
final class Rules
{
    private function __construct()
    {
    }

    /** 归一**方法** ✓（P01 ✓）。 */
    public static function normalizeMethod(string $method): string
    {
        return strtoupper(trim($method));
    }

    /** 判**是否标准方法** ✓（P01 ✓）。 */
    public static function isStandardMethod(string $method): bool
    {
        return in_array(self::normalizeMethod($method), Constants::STANDARD_METHODS, true);
    }

    /** 校验 **URL** ✓（P02 ✓）。 */
    public static function validateUrl(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return Code::INVALID_URL;
        }
        $index = strpos($trimmed, '://');
        if ($index === false || $index <= 0) {
            return Code::INVALID_URL;
        }
        $scheme = strtolower(substr($trimmed, 0, $index));
        if ($scheme !== 'http' && $scheme !== 'https') {
            return Code::INVALID_URL;
        }
        $rest = substr($trimmed, $index + 3);
        // 注 ✓：`strcspn` 返回 **0** 表示首字符就是分隔符 ✓ → **host 为空** ✓
        $cut = strcspn($rest, '/?#');
        $host = $cut > 0 ? substr($rest, 0, $cut) : '';
        if ($host === '') {
            return Code::INVALID_URL;
        }

        return Code::OK;
    }

    /**
     * **percent-encoding** ✓（P03 ✓ —— 空格 → `+` ✓ —— 十六进制**大写** ✓）。
     *
     * <p>注 ✓：**不用** {@code urlencode} ✓ —— 各语言库保留字符集不一致 ✓。</p>
     */
    public static function encodeComponent(string $raw): string
    {
        $out = '';
        $length = strlen($raw);
        for ($index = 0; $index < $length; $index++) {
            $char = $raw[$index];
            $ord = ord($char);
            $unreserved = ($ord >= 0x41 && $ord <= 0x5A) || ($ord >= 0x61 && $ord <= 0x7A)
                || ($ord >= 0x30 && $ord <= 0x39) || $ord === 0x2D || $ord === 0x5F
                || $ord === 0x2E || $ord === 0x7E;
            if ($unreserved) {
                $out .= $char;
            } elseif ($ord === 0x20) {
                $out .= '+';
            } else {
                $out .= '%' . strtoupper(str_pad(dechex($ord), 2, '0', STR_PAD_LEFT));
            }
        }

        return $out;
    }

    /** 解 **percent-encoding** ✓（P04 ✓ —— `+` → 空格 ✓）。 */
    public static function decodeComponent(string $raw): string
    {
        if (!str_contains($raw, '%') && !str_contains($raw, '+')) {
            return $raw;
        }
        $out = '';
        $length = strlen($raw);
        for ($index = 0; $index < $length; $index++) {
            $char = $raw[$index];
            if ($char === '+') {
                $out .= ' ';
            } elseif ($char === '%' && $index + 2 < $length) {
                $hex = strtoupper(substr($raw, $index + 1, 2));
                if (ctype_xdigit($hex)) {
                    $out .= chr((int) hexdec($hex));
                    $index += 2;
                } else {
                    $out .= $char;
                }
            } else {
                $out .= $char;
            }
        }

        return $out;
    }

    /**
     * 编码**一组查询参数** ✓（P03 ✓）。
     *
     * @param array<int, Param> $params 参数列表 ✓
     */
    public static function encodeQuery(array $params): string
    {
        $parts = [];
        foreach ($params as $item) {
            $parts[] = self::encodeComponent($item->key) . '=' . self::encodeComponent($item->value);
        }

        return implode('&', $parts);
    }

    /**
     * 解析**查询串** ✓（P04 ✓ —— 重复键保留多值 ✓ —— 空段忽略 ✓）。
     *
     * @return array<int, Param> 参数列表 ✓
     */
    public static function parseQuery(string $query): array
    {
        $out = [];
        if ($query === '') {
            return $out;
        }
        foreach (explode('&', $query) as $segment) {
            if ($segment === '') {
                continue;
            }
            $key = $segment;
            $value = '';
            $index = strpos($segment, '=');
            if ($index !== false) {
                $key = substr($segment, 0, $index);
                $value = substr($segment, $index + 1);
            }
            $out[] = new Param(self::decodeComponent($key), self::decodeComponent($value));
        }

        return $out;
    }

    /** 归一**头名** ✓（P05 ✓）。 */
    public static function normalizeHeaderName(string $name): array
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            return ['', Code::INVALID_HEADER];
        }

        return [strtolower($trimmed), Code::OK];
    }

    /** 裁剪**头值** ✓（P06 ✓）。 */
    public static function normalizeHeaderValue(string $value): string
    {
        return trim($value);
    }

    /** 判**是否敏感键** ✓（P07 ✓）。 */
    public static function isSensitiveHeader(string $name): bool
    {
        return in_array(strtolower(trim($name)), Constants::SENSITIVE_HEADERS, true);
    }

    /** 归一**超时** ✓（P09/P10 ✓）。 */
    public static function normalizeTimeout(int $timeoutMs): int
    {
        if ($timeoutMs <= 0) {
            return Constants::DEFAULT_TIMEOUT_MS;
        }

        return min($timeoutMs, Constants::MAX_TIMEOUT_MS);
    }

    /** 归一**尝试总次数** ✓（P11 ✓）。 */
    public static function normalizeAttempts(int $attempts): int
    {
        if ($attempts === 0) {
            return Constants::DEFAULT_MAX_ATTEMPTS;
        }
        if ($attempts < 0) {
            return 1;
        }

        return min($attempts, Constants::MAX_ATTEMPTS);
    }

    /** 归一**退避间隔** ✓（P13 ✓）。 */
    public static function normalizeBackoff(int $backoffMs): int
    {
        if ($backoffMs < 0) {
            return 0;
        }

        return min($backoffMs, Constants::MAX_BACKOFF_MS);
    }

    /** 判**是否允许重试** ✓（P12 ✓）。 */
    public static function allowRetry(string $method): bool
    {
        return in_array(self::normalizeMethod($method), Constants::IDEMPOTENT_METHODS, true);
    }

    /** 判**状态码类别** ✓（P14 ✓）。 */
    public static function statusClass(int $status): string
    {
        if ($status >= 100 && $status < 200) {
            return 'informational';
        }
        if ($status >= 200 && $status < 300) {
            return 'success';
        }
        if ($status >= 300 && $status < 400) {
            return 'redirect';
        }
        if ($status >= 400 && $status < 500) {
            return 'client_error';
        }
        if ($status >= 500 && $status < 600) {
            return 'server_error';
        }

        return 'unknown';
    }

    /** 把**状态码**映射成错误码 ✓（P15/P16 ✓）。 */
    public static function statusCode(int $status): string
    {
        if ($status === 0) {
            return Code::UNAVAILABLE;
        }
        $category = self::statusClass($status);
        if ($category === 'success' || $category === 'informational') {
            return Code::OK;
        }
        if ($category === 'redirect') {
            return Code::HTTP_REDIRECT;
        }

        return Code::HTTP_ERROR;
    }

    /** 校验 **multipart 字段** ✓（P17 ✓）。 */
    public static function validateFormField(string $name, string $filename): string
    {
        if (trim($name) === '') {
            return Code::INVALID_FORM_FIELD;
        }
        if ($filename !== '' && trim($filename) === '') {
            return Code::INVALID_FORM_FIELD;
        }

        return Code::OK;
    }

    /** 截断**响应体** ✓（P19 ✓）。 */
    public static function truncateBody(string $body): string
    {
        if (strlen($body) <= Constants::MAX_BODY_BYTES) {
            return $body;
        }
        $end = Constants::MAX_BODY_BYTES;
        while ($end > 0 && (ord($body[$end]) & 0xC0) === 0x80) {
            $end--;
        }

        return substr($body, 0, $end) . Constants::TRUNCATE_MARKER;
    }
}
