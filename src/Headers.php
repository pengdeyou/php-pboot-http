<?php

declare(strict_types=1);

namespace PbootHttp;

/**
 * **有序头集合** ✓（P05 ✓ —— 同名合并 ✓ —— 顺序保持 ✓）。
 */
final class Headers
{
    /** @var array<string, string> */
    private array $values = [];

    /** 写一个头 ✓（P05 ✓ —— 同名用 `, ` 连接 ✓）。 */
    public function set(string $name, string $value): string
    {
        [$normalized, $code] = Rules::normalizeHeaderName($name);
        if ($code !== Code::OK) {
            return $code;
        }
        $trimmed = Rules::normalizeHeaderValue($value);
        $existing = $this->values[$normalized] ?? null;
        $this->values[$normalized] = $existing === null ? $trimmed : $existing . ', ' . $trimmed;

        return Code::OK;
    }

    /** 取一个头 ✓（P05 ✓ —— 不存在返回空串 ✓）。 */
    public function get(string $name): string
    {
        [$normalized, $code] = Rules::normalizeHeaderName($name);
        if ($code !== Code::OK) {
            return '';
        }

        return $this->values[$normalized] ?? '';
    }

    /**
     * 取**全部头名** ✓（按写入顺序 ✓）。
     *
     * @return array<int, string> 头名列表 ✓
     */
    public function names(): array
    {
        return array_keys($this->values);
    }

    /**
     * 渲染**头** ✓（P07/P20 ✓ —— 按**名字典序** ✓ —— 敏感值打码 ✓）。
     *
     * @return array<int, string> 每行一个 `name: value` ✓
     */
    public function render(): array
    {
        $sorted = $this->values;
        ksort($sorted, SORT_STRING);
        $out = [];
        foreach ($sorted as $name => $value) {
            if (Rules::isSensitiveHeader((string) $name)) {
                $value = Constants::MASK_PLACEHOLDER;
            }
            $out[] = $name . ': ' . $value;
        }

        return $out;
    }
}
