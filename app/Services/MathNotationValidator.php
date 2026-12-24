<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

/**
 * Server-side validation for plain / plain_math fields (Rules R75-R78).
 * Does not normalize Unicode or run external TeX/Node.
 */
class MathNotationValidator
{
    public function normalizeNewlines(string $text): string
    {
        return str_replace(["\r\n", "\r"], "\n", $text);
    }

    public function validateFormat(string $format, string $field = 'format'): void
    {
        if (! in_array($format, ['plain', 'plain_math'], true)) {
            throw ValidationException::withMessages([
                $field => 'Format teks harus plain atau plain_math.',
            ]);
        }
    }

    /**
     * Validate authoring content structure & safety bounds for plain_math.
     * Student essays are NOT blocked by syntax/segment errors (R78).
     */
    public function validateAuthoringMath(string $text, string $format, string $field, int $maxCodePoints): void
    {
        $this->validateFormat($format, $field . '_format');

        if (mb_strlen($text, 'UTF-8') > $maxCodePoints) {
            throw ValidationException::withMessages([
                $field => "Panjang teks melebihi batas {$maxCodePoints} karakter.",
            ]);
        }

        if ($format !== 'plain_math' || $text === '') {
            return;
        }

        $segments = $this->extractSegments($text, $field);
        $maxSegments = (int) config('exams.math_max_segments_per_field', 20);
        $maxSegChars = (int) config('exams.math_max_chars_per_segment', 2000);
        $maxDepth = (int) config('exams.math_max_nesting_depth', 32);

        if (count($segments) > $maxSegments) {
            throw ValidationException::withMessages([
                $field => "Jumlah segmen rumus melebihi batas {$maxSegments} per kolom.",
            ]);
        }

        foreach ($segments as $index => $segment) {
            if (mb_strlen($segment, 'UTF-8') > $maxSegChars) {
                throw ValidationException::withMessages([
                    $field => "Rumus ke-" . ($index + 1) . " melebihi batas {$maxSegChars} karakter.",
                ]);
            }

            if ($this->maxNestingDepth($segment) > $maxDepth) {
                throw ValidationException::withMessages([
                    $field => "Kedalaman kurung/delimiter pada rumus ke-" . ($index + 1) . " melebihi batas {$maxDepth}.",
                ]);
            }
        }
    }

    /**
     * @return list<string>
     */
    public function extractSegments(string $text, string $field = 'body_text'): array
    {
        $segments = [];
        $len = strlen($text);
        $i = 0;

        while ($i < $len) {
            if ($text[$i] === '\\' && $i + 1 < $len) {
                $next = $text[$i + 1];
                if ($next === '(' || $next === '[') {
                    $close = $next === '(' ? '\\)' : '\\]';
                    $start = $i + 2;
                    $end = $this->findClosingDelimiter($text, $start, $close);
                    if ($end === null) {
                        throw ValidationException::withMessages([
                            $field => 'Delimiter rumus tidak berpasangan (missing ' . $close . ').',
                        ]);
                    }
                    $segments[] = substr($text, $start, $end - $start);
                    $i = $end + 2;
                    continue;
                }
                $i += 2;
                continue;
            }
            $i++;
        }

        return $segments;
    }

    private function findClosingDelimiter(string $text, int $offset, string $close): ?int
    {
        $len = strlen($text);
        for ($i = $offset; $i < $len - 1; $i++) {
            if ($text[$i] === '\\' && $i + 1 < $len) {
                $pair = $text[$i] . $text[$i + 1];
                if ($pair === $close) {
                    return $i;
                }
                if ($text[$i + 1] === '\\') {
                    $i++;
                }
            }
        }

        return null;
    }

    private function maxNestingDepth(string $latex): int
    {
        $depth = 0;
        $max = 0;
        $len = strlen($latex);

        for ($i = 0; $i < $len; $i++) {
            $ch = $latex[$i];
            if ($ch === '\\' && $i + 1 < $len) {
                $i++;
                continue;
            }
            if ($ch === '{' || $ch === '(' || $ch === '[') {
                $depth++;
                if ($depth > $max) {
                    $max = $depth;
                }
            } elseif ($ch === '}' || $ch === ')' || $ch === ']') {
                $depth = max(0, $depth - 1);
            }
        }

        return $max;
    }
}
