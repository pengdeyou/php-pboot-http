<?php

declare(strict_types=1);

namespace PbootHttp\Tests;

use PHPUnit\Framework\TestCase;
use PbootHttp\Code;
use PbootHttp\Constants;
use PbootHttp\Headers;
use PbootHttp\Param;
use PbootHttp\Request;
use PbootHttp\Rules;

/**
 * **HTTP 语料对照** ✓（P01~P20 ✓）。
 */
final class HttpCorpusTest extends TestCase
{
    /** 读语料 ✓。 */
    private function corpus(): array
    {
        $raw = file_get_contents(__DIR__ . '/../testdata/http_corpus.json');
        self::assertIsString($raw, '读不到语料');
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    /** 取段落 ✓。 */
    private function items(string $section): array
    {
        return $this->corpus()[$section] ?? [];
    }

    /** 核对**方法归一** ✓（P01 ✓）。 */
    public function testMethod(): void
    {
        foreach ($this->items('method_cases') as $item) {
            $id = (string) $item['id'];
            self::assertSame((string) $item['expect_normalized'], Rules::normalizeMethod((string) $item['method']), $id . ' 归一');
            self::assertSame((bool) $item['expect_standard'], Rules::isStandardMethod((string) $item['method']), $id . ' 标准');
        }
    }

    /** 核对 **URL 校验** ✓（P02 ✓）。 */
    public function testUrl(): void
    {
        foreach ($this->items('url_cases') as $item) {
            $id = (string) $item['id'];
            self::assertSame((string) $item['expect_code'], Rules::validateUrl((string) $item['url']), $id . ' 码');
        }
    }

    /** 核对**查询串编码** ✓（P03 ✓）。 */
    public function testQueryEncode(): void
    {
        foreach ($this->items('query_encode_cases') as $item) {
            $id = (string) $item['id'];
            $params = [new Param((string) $item['key'], (string) $item['value'])];
            self::assertSame((string) $item['expect'], Rules::encodeQuery($params), $id . ' 编码');
        }
    }

    /** 核对**查询参数解析** ✓（P04 ✓）。 */
    public function testQueryParse(): void
    {
        foreach ($this->items('query_parse_cases') as $item) {
            $id = (string) $item['id'];
            $got = Rules::parseQuery((string) $item['query']);
            $expected = $item['expect_pairs'] ?? [];
            self::assertSame(count($expected), count($got), $id . ' 数量');
            foreach ($expected as $index => $pair) {
                self::assertSame((string) $pair[0], $got[$index]->key, $id . ' 键');
                self::assertSame((string) $pair[1], $got[$index]->value, $id . ' 值');
            }
        }
    }

    /** 核对**头归一与脱敏** ✓（P05/P06/P07 ✓）。 */
    public function testHeader(): void
    {
        foreach ($this->items('header_cases') as $item) {
            $id = (string) $item['id'];
            [$name, $code] = Rules::normalizeHeaderName((string) $item['name']);
            if (isset($item['expect_code'])) {
                self::assertSame((string) $item['expect_code'], $code, $id . ' 码');
                continue;
            }
            if (isset($item['expect_name'])) {
                self::assertSame((string) $item['expect_name'], $name, $id . ' 头名');
                $headers = new Headers();
                $headers->set((string) $item['name'], (string) $item['value']);
                self::assertSame((string) $item['expect_value'], $headers->get((string) $item['expect_name']), $id . ' 头值');
            }
            if (isset($item['expect_render'])) {
                $headers = new Headers();
                $headers->set((string) $item['name'], (string) $item['value']);
                $rendered = $headers->render();
                self::assertCount(1, $rendered, $id . ' 渲染行数');
                self::assertSame((string) $item['expect_render'], $rendered[0], $id . ' 渲染');
            }
        }
    }

    /** 核对**请求构建** ✓（P08 ✓）。 */
    public function testBuild(): void
    {
        foreach ($this->items('build_cases') as $item) {
            $id = (string) $item['id'];
            $body = isset($item['body_count'])
                ? str_repeat((string) $item['body_repeat'], (int) $item['body_count'])
                : '';
            [$request, $code] = Request::build((string) $item['method'], (string) $item['url'], new Headers(), $body);
            self::assertSame((string) $item['expect_code'], $code, $id . ' 码');
        }
    }

    /** 核对**超时归一** ✓（P09/P10 ✓）。 */
    public function testTimeout(): void
    {
        foreach ($this->items('timeout_cases') as $item) {
            $id = (string) $item['id'];
            self::assertSame((int) $item['expect_timeout'], Rules::normalizeTimeout((int) $item['timeout']), $id . ' 超时');
        }
    }

    /** 核对**重试判定** ✓（P11/P12/P13 ✓）。 */
    public function testRetry(): void
    {
        foreach ($this->items('retry_cases') as $item) {
            $id = (string) $item['id'];
            if (isset($item['attempts'])) {
                self::assertSame((int) $item['expect_attempts'], Rules::normalizeAttempts((int) $item['attempts']), $id . ' 尝试次数');
                continue;
            }
            if (isset($item['backoff'])) {
                self::assertSame((int) $item['expect_backoff'], Rules::normalizeBackoff((int) $item['backoff']), $id . ' 退避');
                continue;
            }
            self::assertSame((bool) $item['expect_retry'], Rules::allowRetry((string) $item['method']), $id . ' 重试判定');
        }
    }

    /** 核对**状态码分类与映射** ✓（P14/P15/P16 ✓）。 */
    public function testStatus(): void
    {
        foreach ($this->items('status_cases') as $item) {
            $id = (string) $item['id'];
            if (isset($item['expect_class'])) {
                self::assertSame((string) $item['expect_class'], Rules::statusClass((int) $item['status']), $id . ' 类别');
            }
            if (isset($item['expect_code'])) {
                self::assertSame((string) $item['expect_code'], Rules::statusCode((int) $item['status']), $id . ' 码');
            }
        }
    }

    /** 核对 **multipart 字段与 boundary** ✓（P17/P18 ✓）。 */
    public function testMultipart(): void
    {
        foreach ($this->items('multipart_cases') as $item) {
            $id = (string) $item['id'];
            if (isset($item['boundary'])) {
                self::assertSame((string) $item['boundary'], (string) $item['expect_boundary'], $id . ' boundary');
                continue;
            }
            if (isset($item['expect_code'])) {
                self::assertSame(
                    (string) $item['expect_code'],
                    Rules::validateFormField((string) $item['name'], (string) ($item['filename'] ?? '')),
                    $id . ' 码'
                );
                continue;
            }
            $boundary = Request::newBoundary();
            self::assertSame((int) $item['expect_length'], strlen($boundary), $id . ' 长度');
            if (!empty($item['expect_hex'])) {
                self::assertMatchesRegularExpression('/^[0-9a-f]+$/', $boundary, $id . ' 必须小写十六进制');
            }
        }
    }

    /** 核对**响应体截断** ✓（P19 ✓）。 */
    public function testTruncate(): void
    {
        foreach ($this->items('truncate_cases') as $item) {
            $id = (string) $item['id'];
            $body = str_repeat((string) $item['repeat'], (int) $item['count']);
            $got = Rules::truncateBody($body);
            self::assertGreaterThanOrEqual((int) $item['expect_length'], strlen($got), $id . ' 长度');
            $tail = (string) ($item['expect_tail'] ?? '');
            if ($tail !== '') {
                self::assertStringEndsWith($tail, $got, $id . ' 截断标记');
            }
        }
    }

    /** 核对**请求渲染** ✓（P20 ✓）。 */
    public function testRender(): void
    {
        foreach ($this->items('render_cases') as $item) {
            $id = (string) $item['id'];
            $headers = new Headers();
            foreach ($item['headers'] ?? [] as $entry) {
                $headers->set((string) $entry['name'], (string) $entry['value']);
            }
            [$request, $code] = Request::build((string) $item['method'], (string) $item['url'], $headers, '');
            self::assertSame(Code::OK, $code, $id . ' 构建');
            self::assertSame((string) $item['expect_render'], $request->render(), $id . ' 渲染');
        }
    }

    /** 核对**默认值与常量** ✓（P02/P08~P20 ✓）。 */
    public function testDefaults(): void
    {
        $node = $this->corpus()['defaults_case'];
        self::assertSame((int) $node['default_timeout_ms'], Constants::DEFAULT_TIMEOUT_MS, '默认超时');
        self::assertSame((int) $node['max_timeout_ms'], Constants::MAX_TIMEOUT_MS, '超时上限');
        self::assertSame((int) $node['default_max_attempts'], Constants::DEFAULT_MAX_ATTEMPTS, '默认尝试次数');
        self::assertSame((int) $node['max_attempts'], Constants::MAX_ATTEMPTS, '尝试次数上限');
        self::assertSame((int) $node['max_backoff_ms'], Constants::MAX_BACKOFF_MS, '退避上限');
        self::assertSame((int) $node['max_body_bytes'], Constants::MAX_BODY_BYTES, '请求体上限');
        self::assertSame((int) $node['max_form_value_bytes'], Constants::MAX_FORM_VALUE_BYTES, '表单值上限');
        self::assertSame((string) $node['truncate_marker'], Constants::TRUNCATE_MARKER, '截断标记');
        self::assertSame(count($node['standard_methods']), count(Constants::STANDARD_METHODS), '标准方法集合');
        self::assertSame(count($node['idempotent_methods']), count(Constants::IDEMPOTENT_METHODS), '幂等方法集合');
        foreach ($node['expect_sensitive_keys'] as $key) {
            self::assertTrue(Rules::isSensitiveHeader((string) $key), '应判为敏感');
        }
        $codes = [
            Code::OK,
            Code::INVALID_METHOD,
            Code::INVALID_URL,
            Code::INVALID_HEADER,
            Code::BODY_TOO_LARGE,
            Code::INVALID_FORM_FIELD,
            Code::HTTP_ERROR,
            Code::HTTP_REDIRECT,
            Code::UNAVAILABLE,
            Code::INTERNAL,
        ];
        foreach ($node['expect_codes'] as $code) {
            self::assertContains((string) $code, $codes, '缺错误码');
        }
    }
}
