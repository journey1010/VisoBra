<?php

namespace Tests\Support;

class Fixtures
{
    public static function load(string $name): array
    {
        $path = __DIR__ . '/../Fixtures/upstream/' . $name . '.json';

        return json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    /** First upstream record of a fixture (obras_list => Data[0], geobra => features[0].attributes, lists => [0]). */
    public static function record(string $name): array
    {
        $data = self::load($name);

        return match ($name) {
            'obras_list' => $data['Data'][0],
            'geobra' => $data['features'][0]['attributes'],
            default => $data[0],
        };
    }

    /** Same fixture with $key removed from its first record. */
    public static function withoutKey(string $name, string $key): array
    {
        $data = self::load($name);

        match ($name) {
            'obras_list' => $data['Data'][0] = array_diff_key($data['Data'][0], [$key => 1]),
            'geobra' => $data['features'][0]['attributes'] = array_diff_key($data['features'][0]['attributes'], [$key => 1]),
            default => $data[0] = array_diff_key($data[0], [$key => 1]),
        };

        return $data;
    }
}
