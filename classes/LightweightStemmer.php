<?php

final class LightweightStemmer
{
    /** @var array<string, true> */
    private array $dictionary = [];

    public function __construct(?string $dictionaryPath = null)
    {
        $path = $dictionaryPath ?? __DIR__ . '/../data/kata-dasar.txt';
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            throw new RuntimeException('Kamus kata dasar tidak dapat dibaca.');
        }
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $this->dictionary[mb_strtolower($line, 'UTF-8')] = true;
        }
    }

    public function stem(string $word): string
    {
        $word = mb_strtolower(trim($word), 'UTF-8');
        if ($word === '' || isset($this->dictionary[$word])) {
            return $word;
        }

        $suffixes = ['nya', 'lah', 'kah', 'pun', 'kan', 'an', 'i', 'ku', 'mu'];
        $prefixes = [
            'memper', 'diper', 'keber', 'berke', 'meny', 'peny', 'keter',
            'meng', 'peng', 'mem', 'pem', 'men', 'pen', 'ber', 'ter', 'per',
            'me', 'pe', 'di', 'ke', 'se', 'be',
        ];

        $forms = [$word];
        foreach ($suffixes as $suffix) {
            if (str_ends_with($word, $suffix)) {
                $base = substr($word, 0, -strlen($suffix));
                if (strlen($base) >= 3) {
                    $forms[] = $base;
                }
            }
        }

        foreach ($forms as $form) {
            if (isset($this->dictionary[$form])) {
                return $form;
            }
        }

        foreach ($forms as $form) {
            foreach ($prefixes as $prefix) {
                if (!str_starts_with($form, $prefix)) {
                    continue;
                }
                $candidate = substr($form, strlen($prefix));
                if (strlen($candidate) < 3) {
                    continue;
                }
                if (isset($this->dictionary[$candidate])) {
                    return $candidate;
                }
                if (in_array($prefix, ['men', 'pen', 'meng', 'peng', 'mem', 'pem', 'meny', 'peny', 'me', 'pe'], true)) {
                    foreach (['t', 's', 'k', 'p'] as $letter) {
                        if (isset($this->dictionary[$letter . $candidate])) {
                            return $letter . $candidate;
                        }
                    }
                }
            }
        }

        return $word;
    }
}
