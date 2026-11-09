<?php
/**
 * Project "signatures": a small waveform generated from the project's slug.
 * The wave shape follows the category (square for web, saw for systems, an ECG-like
 * pulse for IoT, smooth blend for AI, decaying noise for research) so every project
 * gets a repeatable, distinct mark without any image files to manage.
 */
declare(strict_types=1);

/** Deterministic pseudo-random sequence from a string seed (xorshift32). */
function seeded_floats(string $seed, int $count): array
{
    $x = crc32($seed) ?: 0x9E3779B9;
    $out = [];
    for ($i = 0; $i < $count; $i++) {
        $x ^= ($x << 13) & 0xFFFFFFFF;
        $x ^= $x >> 17;
        $x ^= ($x << 5) & 0xFFFFFFFF;
        $x &= 0xFFFFFFFF;
        $out[] = $x / 0xFFFFFFFF;
    }
    return $out;
}

function project_signature(string $slug, string $categorySlug, int $w = 240, int $h = 72): string
{
    $n = 60;
    $r = seeded_floats($slug, 8 + $n);
    $f1 = 1.5 + $r[0] * 3.0;
    $f2 = 4 + $r[1] * 5.0;
    $ph = $r[2] * M_PI * 2;
    $pulseAt = 0.18 + $r[3] * 0.5;
    $mid = $h / 2;
    $amp = $h * 0.34;
    $pts = [];

    // Web projects read as a data bus: random levels held for random lengths.
    $bus = [];
    if ($categorySlug === 'web') {
        $rr = seeded_floats($slug . ':bus', $n * 2);
        $level = 0.0;
        $hold = 0;
        for ($i = 0; $i < $n; $i++) {
            if ($hold <= 0) {
                $level = [-0.85, -0.3, 0.25, 0.9, 0.55][(int) floor($rr[$i] * 5)];
                $hold = 2 + (int) floor($rr[$n + $i] * 7);
            }
            $bus[$i] = $level;
            $hold--;
        }
    }

    for ($i = 0; $i < $n; $i++) {
        $t = $i / ($n - 1);
        $noise = ($r[8 + $i] - 0.5);
        $y = match ($categorySlug) {
            'web'      => $bus[$i],
            'systems'  => (fmod($t * $f1 * 1.6 + $r[4], 1.0) * 2 - 1) * (0.7 + $r[5] * 0.3) + $noise * 0.12,
            'iot'      => ecg_sample($t, $pulseAt) + $noise * 0.06,
            'ai'       => 0.55 * sin($t * $f1 * M_PI * 2 + $ph) + 0.35 * sin($t * $f2 * M_PI * 2) + $noise * 0.1,
            default    => (1 - $t * 0.8) * (0.9 * sin($t * $f2 * M_PI * 2 + $ph)) + $noise * 0.25,
        };
        $pts[] = [round($t * $w, 1), round($mid - max(-1.2, min(1.2, $y)) * $amp, 1)];
    }

    $d = 'M' . implode(' L', array_map(static fn($p) => $p[0] . ' ' . $p[1], $pts));

    return '<svg class="sig" viewBox="0 0 ' . $w . ' ' . $h . '" width="' . $w . '" height="' . $h . '" aria-hidden="true" focusable="false">'
        . '<line class="sig__base" x1="0" y1="' . $mid . '" x2="' . $w . '" y2="' . $mid . '"/>'
        . '<path class="sig__ghost" d="' . $d . '"/>'
        . '<path class="sig__line" d="' . $d . '" pathLength="1"/>'
        . '</svg>';
}

/** One ECG-like beat (P wave, QRS spike, T wave) placed at $at in 0..1. */
function ecg_sample(float $t, float $at): float
{
    $x = ($t - $at);
    $bump = static fn(float $c, float $wd, float $a) => $a * exp(-(($x - $c) ** 2) / (2 * $wd * $wd));
    $beat = $bump(-0.06, 0.018, 0.18) + $bump(-0.012, 0.006, -0.25) + $bump(0.0, 0.007, 1.0)
          + $bump(0.014, 0.007, -0.35) + $bump(0.11, 0.03, 0.3);
    // a second, quieter beat so wider cards do not read as a single spike
    $x2 = $t - ($at + 0.42);
    $beat += 0.7 * exp(-($x2 ** 2) / (2 * 0.007 ** 2));
    return $beat;
}
