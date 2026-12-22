<?php

declare(strict_types=1);

namespace PbootHttp;

/**
 * **统一结果码** ✓（P20 ✓ —— 字符串值跨语言完全一致 ✓）。
 */
final class Code
{
    /** 成功 ✓。 */
    public const OK = 'OK';
    /** 方法非法 ✓。 */
    public const INVALID_METHOD = 'INVALID_METHOD';
    /** URL 非法 ✓。 */
    public const INVALID_URL = 'INVALID_URL';
    /** 头非法 ✓。 */
    public const INVALID_HEADER = 'INVALID_HEADER';
    /** 体过大 ✓。 */
    public const BODY_TOO_LARGE = 'BODY_TOO_LARGE';
    /** multipart 字段非法 ✓。 */
    public const INVALID_FORM_FIELD = 'INVALID_FORM_FIELD';
    /** HTTP 4xx / 5xx ✓。 */
    public const HTTP_ERROR = 'HTTP_ERROR';
    /** HTTP 3xx ✓。 */
    public const HTTP_REDIRECT = 'HTTP_REDIRECT';
    /** 网络 / 超时错误 ✓（P16 ✓ —— **不归 INTERNAL** ✓）。 */
    public const UNAVAILABLE = 'UNAVAILABLE';
    /** 内部错误 ✓。 */
    public const INTERNAL = 'INTERNAL';

    private function __construct()
    {
    }
}
