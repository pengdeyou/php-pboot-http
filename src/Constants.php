<?php

declare(strict_types=1);

namespace PbootHttp;

/**
 * **各类上限与默认值** ✓（P09/P10/P11/P13/P17/P19 ✓）。
 */
final class Constants
{
    /** 默认超时 ✓（P09 ✓）。 */
    public const DEFAULT_TIMEOUT_MS = 30000;
    /** 超时上限 ✓（P10 ✓）。 */
    public const MAX_TIMEOUT_MS = 600000;
    /** 默认**尝试总次数** ✓（P11 ✓）。 */
    public const DEFAULT_MAX_ATTEMPTS = 3;
    /** 尝试总次数上限 ✓（P11 ✓）。 */
    public const MAX_ATTEMPTS = 10;
    /** 退避上限 ✓（P13 ✓）。 */
    public const MAX_BACKOFF_MS = 30000;
    /** 请求体上限 ✓（P08 ✓）。 */
    public const MAX_BODY_BYTES = 1048576;
    /** multipart 字段值上限 ✓（P17 ✓）。 */
    public const MAX_FORM_VALUE_BYTES = 1048576;
    /** 响应体截断标记 ✓（P19 ✓）。 */
    public const TRUNCATE_MARKER = '…[truncated]';
    /** 敏感值的渲染占位 ✓（P07 ✓）。 */
    public const MASK_PLACEHOLDER = '***';

    /** 标准方法集合 ✓（P01 ✓）。 */
    public const STANDARD_METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'];

    /** 幂等方法集合 ✓（P12 ✓）。 */
    public const IDEMPOTENT_METHODS = ['GET', 'HEAD', 'OPTIONS', 'PUT', 'DELETE'];

    /** 敏感键集合 ✓（P07 ✓ —— 判定**不区分大小写** ✓）。 */
    public const SENSITIVE_HEADERS = [
        'authorization',
        'proxy-authorization',
        'cookie',
        'set-cookie',
        'x-api-key',
        'x-auth-token',
    ];

    private function __construct()
    {
    }
}
