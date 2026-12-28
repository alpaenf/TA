<?php

namespace App\Services;

/**
 * Implementasi Native PHP algoritma Isolation Forest (Liu, Ting & Zhou, 2008)
 * untuk deteksi anomali pemakaian air berbasis histori numerik 1D.
 *
 * Berjalan 100% di PHP tanpa Python/FastAPI sehingga aktif secara native di
 * cPanel shared hosting maupun server lokal dengan latensi < 2 ms.
 *
 * Formula utama (Liu et al., 2008):
 *   c(n)    = 2 * H(n - 1) - (2 * (n - 1) / n), dengan H(i) = ln(i) + 0.5772156649
 *   s(x, n) = 2 ^ (-E(h(x)) / c(n))  dalam rentang (0, 1]
 *   - s mendekati 1.0  -> sangat terisolasi (indikasi kuat anomali)
 *   - s <= 0.5         -> berada di tengah distribusi (normal)
 */
class IsolationForestService
{
    private const EULER_MASCHERONI = 0.5772156649;

    private int $numTrees;
    private int $maxSamples;
    private int $seed;
    private int $prngState;

    public function __construct(int $numTrees = 100, int $maxSamples = 256, int $seed = 42)
    {
        $this->numTrees = max(10, $numTrees);
        $this->maxSamples = max(4, $maxSamples);
        $this->seed = $seed;
        $this->prngState = $seed;
    }

    /**
     * Hitung skor anomali Isolation Forest (0.00 - 0.99) untuk satu nilai pemakaian baru
     * terhadap kumpulan riwayat pemakaian pelanggan.
     *
     * @param array<int, float> $historyUsages Riwayat pemakaian historis (m³)
     * @param float $newUsage Nilai pemakaian bulan berjalan yang dievaluasi (m³)
     * @return array{score: float, avg_path_length: float, c_factor: float, n_trees: int, sample_size: int}
     */
    public function score(array $historyUsages, float $newUsage): array
    {
        $dataset = array_values(array_map('floatval', $historyUsages));
        $dataset[] = (float) $newUsage;

        $n = count($dataset);
        $sampleSize = min($n, $this->maxSamples);

        // Jika seluruh nilai (histori + baru) identik, tidak ada anomali sama sekali
        if (min($dataset) === max($dataset)) {
            return [
                'score' => 0.05,
                'avg_path_length' => round($this->averagePathLengthBST($sampleSize), 4),
                'c_factor' => round($this->averagePathLengthBST($sampleSize), 4),
                'n_trees' => $this->numTrees,
                'sample_size' => $sampleSize,
            ];
        }

        // Reset PRNG deterministik agar skor konsisten & reproducible untuk input yang sama
        $this->prngState = $this->seed;

        $maxHeight = (int) ceil(log(max(2, $sampleSize), 2));
        $totalPathLength = 0.0;

        for ($t = 0; $t < $this->numTrees; $t++) {
            $sample = $sampleSize < $n
                ? $this->drawSubsample($dataset, $sampleSize)
                : $dataset;

            $tree = $this->buildTree($sample, 0, $maxHeight);
            $totalPathLength += $this->pathLength($newUsage, $tree, 0);
        }

        $avgPath = $totalPathLength / $this->numTrees;
        $cFactor = $this->averagePathLengthBST($sampleSize);

        $rawScore = $cFactor > 0.0
            ? pow(2.0, -($avgPath / $cFactor))
            : 0.5;

        $clampedScore = max(0.0, min(0.99, round($rawScore, 2)));

        return [
            'score' => $clampedScore,
            'avg_path_length' => round($avgPath, 4),
            'c_factor' => round($cFactor, 4),
            'n_trees' => $this->numTrees,
            'sample_size' => $sampleSize,
        ];
    }

    /**
     * Bangun satu Isolation Tree (iTree) secara rekursif pada data 1D.
     *
     * @param array<int, float> $data
     * @return array<string, mixed>
     */
    private function buildTree(array $data, int $currentHeight, int $maxHeight): array
    {
        $size = count($data);
        if ($currentHeight >= $maxHeight || $size <= 1) {
            return ['leaf' => true, 'size' => $size];
        }

        $minVal = min($data);
        $maxVal = max($data);

        if ($maxVal <= $minVal) {
            return ['leaf' => true, 'size' => $size];
        }

        // Pilih titik potong acak seragam di dalam rentang [min, max]
        $split = $minVal + $this->nextUniform() * ($maxVal - $minVal);

        $left = [];
        $right = [];
        foreach ($data as $val) {
            if ($val < $split) {
                $left[] = $val;
            } else {
                $right[] = $val;
            }
        }

        // Guard jika floating-point edge membuat salah satu sisi kosong
        if (empty($left) || empty($right)) {
            return ['leaf' => true, 'size' => $size];
        }

        return [
            'leaf' => false,
            'split' => $split,
            'left' => $this->buildTree($left, $currentHeight + 1, $maxHeight),
            'right' => $this->buildTree($right, $currentHeight + 1, $maxHeight),
        ];
    }

    /**
     * Hitung panjang lintasan h(x) dari root hingga leaf pada satu iTree.
     *
     * @param array<string, mixed> $node
     */
    private function pathLength(float $x, array $node, int $currentHeight): float
    {
        if (!empty($node['leaf'])) {
            return $currentHeight + $this->averagePathLengthBST((int) $node['size']);
        }

        if ($x < $node['split']) {
            return $this->pathLength($x, $node['left'], $currentHeight + 1);
        }

        return $this->pathLength($x, $node['right'], $currentHeight + 1);
    }

    /**
     * Faktor normalisasi c(n): rata-rata panjang pencarian gagal di Binary Search Tree.
     */
    private function averagePathLengthBST(int $n): float
    {
        if ($n <= 1) {
            return 0.0;
        }
        if ($n === 2) {
            return 1.0;
        }

        $harmonic = log($n - 1) + self::EULER_MASCHERONI;
        return (2.0 * $harmonic) - (2.0 * ($n - 1) / $n);
    }

    /**
     * Ambil subsample acak tanpa pengembalian (Fisher-Yates parsial).
     *
     * @param array<int, float> $dataset
     * @return array<int, float>
     */
    private function drawSubsample(array $dataset, int $sampleSize): array
    {
        $pool = $dataset;
        $n = count($pool);
        $sample = [];

        for ($i = 0; $i < $sampleSize; $i++) {
            $j = $i + (int) floor($this->nextUniform() * ($n - $i));
            $tmp = $pool[$i];
            $pool[$i] = $pool[$j];
            $pool[$j] = $tmp;
            $sample[] = $pool[$i];
        }

        return $sample;
    }

    /**
     * Generator angka acak seragam [0, 1) deterministik (Mulberry32 / Xorshift32).
     * Tidak mengubah global state mt_rand() PHP.
     */
    private function nextUniform(): float
    {
        $x = $this->prngState & 0x7FFFFFFF;
        if ($x === 0) {
            $x = 1;
        }
        // Park-Miller LCG (31-bit, aman di PHP 32-bit maupun 64-bit)
        $x = ($x * 48271) % 2147483647;
        $this->prngState = $x;

        return $x / 2147483647.0;
    }
}
