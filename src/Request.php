<?php

declare(strict_types=1);

namespace PbootHttp;

/**
 * **请求描述** ✓（P08 ✓）。
 */
final class Request
{
    /** @var string */
    private string $method;
    /** @var string */
    private string $url;
    /** @var Headers */
    private Headers $headers;
    /** @var string */
    private string $body;

    private function __construct(string $method, string $url, Headers $headers, string $body)
    {
        $this->method = $method;
        $this->url = $url;
        $this->headers = $headers;
        $this->body = $body;
    }

    /**
     * 构建**请求** ✓（P08 ✓ —— 统一校验 ✓）。
     *
     * @return array{0: Request|null, 1: string} 请求与结果码 ✓
     */
    public static function build(string $method, string $url, ?Headers $headers, string $body): array
    {
        $normalized = Rules::normalizeMethod($method);
        if ($normalized === '') {
            return [null, Code::INVALID_METHOD];
        }
        $urlCode = Rules::validateUrl($url);
        if ($urlCode !== Code::OK) {
            return [null, $urlCode];
        }
        $target = $headers ?? new Headers();
        foreach ($target->names() as $name) {
            // 注 ✓：解构**第二个**元素才是错误码 ✓（第一个是归一后的头名 ✓）
            [, $nameCode] = Rules::normalizeHeaderName((string) $name);
            if ($nameCode !== Code::OK) {
                return [null, $nameCode];
            }
        }
        if (strlen($body) > Constants::MAX_BODY_BYTES) {
            return [null, Code::BODY_TOO_LARGE];
        }

        return [new Request($normalized, trim($url), $target, $body), Code::OK];
    }

    /** 归一后的方法 ✓。 */
    public function method(): string
    {
        return $this->method;
    }

    /** URL ✓。 */
    public function url(): string
    {
        return $this->url;
    }

    /** 头集合 ✓。 */
    public function headers(): Headers
    {
        return $this->headers;
    }

    /** 请求体 ✓。 */
    public function body(): string
    {
        return $this->body;
    }

    /** 超时（毫秒 ✓）✓。 */
    public function timeoutMs(): int
    {
        return Constants::DEFAULT_TIMEOUT_MS;
    }

    /** 尝试总次数 ✓。 */
    public function maxAttempts(): int
    {
        return Constants::DEFAULT_MAX_ATTEMPTS;
    }

    /** 退避间隔（毫秒 ✓）✓。 */
    public function backoffMs(): int
    {
        return 0;
    }

    /** 渲染**请求** ✓（P20 ✓ —— 首行 `METHOD URL` ✓ —— 逐行头 ✓ —— **不渲染体** ✓）。 */
    public function render(): string
    {
        $lines = array_merge([$this->method . ' ' . self::maskUrl($this->url)], $this->headers->render());

        return implode("\n", $lines);
    }

    /** 对 URL 的**敏感查询参数**脱敏 ✓（P20 ✓ —— 同一敏感集合 ✓）。 */
    public static function maskUrl(string $raw): string
    {
        $index = strpos($raw, '?');
        if ($index === false) {
            return $raw;
        }
        $base = substr($raw, 0, $index);
        $segments = explode('&', substr($raw, $index + 1));
        $out = [];
        foreach ($segments as $segment) {
            if ($segment === '') {
                continue;
            }
            $key = $segment;
            $cut = strpos($segment, '=');
            if ($cut !== false) {
                $key = substr($segment, 0, $cut);
            }
            if (Rules::isSensitiveHeader(Rules::decodeComponent($key))) {
                $out[] = $key . '=***';
            } else {
                $out[] = $segment;
            }
        }

        return $base . '?' . implode('&', $out);
    }

    /**
     * 生成 **multipart boundary** ✓（P18 ✓ —— 32 位小写十六进制 ✓）。
     */
    public static function newBoundary(): string
    {
        return bin2hex(random_bytes(16));
    }
}
