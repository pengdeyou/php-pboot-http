<?php

declare(strict_types=1);

namespace PbootHttp;

/**
 * 一组**查询参数** ✓（P03/P04 ✓）。
 */
final class Param
{
    /** @var string */
    public string $key;
    /** @var string */
    public string $value;

    /** 造参数 ✓。 */
    public function __construct(string $key, string $value)
    {
        $this->key = $key;
        $this->value = $value;
    }
}
