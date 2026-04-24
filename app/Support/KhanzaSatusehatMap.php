<?php

namespace App\Support;

use InvalidArgumentException;

class KhanzaSatusehatMap
{
    public static function all(): array
    {
        return config('khanza_satusehat.resources', []);
    }

    public static function order(): array
    {
        return config('khanza_satusehat.resource_order', []);
    }

    public static function defaults(): array
    {
        return config('khanza_satusehat.defaults', []);
    }

    public static function resource(string $key): array
    {
        $resource = config("khanza_satusehat.resources.{$key}");

        if (!is_array($resource)) {
            throw new InvalidArgumentException("Mapping resource [{$key}] tidak ditemukan.");
        }

        return $resource;
    }

    public static function variant(string $resourceKey, string $variantKey): array
    {
        $variant = config("khanza_satusehat.resources.{$resourceKey}.variants.{$variantKey}");

        if (!is_array($variant)) {
            throw new InvalidArgumentException("Mapping variant [{$resourceKey}.{$variantKey}] tidak ditemukan.");
        }

        return $variant;
    }
}
