<?php

namespace App\Domain\Klaster\Services;

use InvalidArgumentException;

class PhpKMeansFallbackService
{
    /**
     * Jalankan K-Means dengan normalisasi Z-Score, seleksi K via Elbow + Silhouette, dan proyeksi PCA 2D.
     */
    public function cluster(array $ids, array $features, array $featureNames, ?int $k = null, bool $autoK = true, int $minK = 2, int $maxK = 6): array
    {
        $n = count($features);
        if ($n < 3) {
            throw new InvalidArgumentException('Minimal 3 sampel diperlukan untuk menjalankan klasterisasi.');
        }

        $d = count($features[0]);
        $scaled = $this->zScoreNormalize($features, $n, $d);

        $maxKValid = min($maxK, $n - 1);
        $minKValid = min($minK, $maxKValid);
        if ($maxKValid < 2) {
            throw new InvalidArgumentException('Jumlah sampel tidak mencukupi untuk k >= 2.');
        }

        $elbow = [];
        $bestK = $k ?? $minKValid;
        $bestSil = -2.0;

        if ($autoK || $k === null) {
            for ($candK = $minKValid; $candK <= $maxKValid; $candK++) {
                $res = $this->fitKMeans($scaled, $candK, $n, $d);
                $sil = $this->silhouetteScore($scaled, $res['labels'], $candK);
                $elbow[(string) $candK] = [
                    'inertia' => round($res['inertia'], 4),
                    'silhouette' => round($sil, 4),
                ];
                if ($sil > $bestSil) {
                    $bestSil = $sil;
                    $bestK = $candK;
                }
            }
        } else {
            $bestK = max(2, min($k, $n - 1));
        }

        $final = $this->fitKMeans($scaled, $bestK, $n, $d);
        $silhouette = $this->silhouetteScore($scaled, $final['labels'], $bestK);
        $pcaCoords = $this->pca2D($scaled, $n, $d);

        // Hitung centroid pada skala asli agar mudah diinterpretasikan pengguna
        $sums = array_fill(0, $bestK, array_fill(0, $d, 0.0));
        $counts = array_fill(0, $bestK, 0);
        foreach ($final['labels'] as $i => $c) {
            $counts[$c]++;
            for ($j = 0; $j < $d; $j++) {
                $sums[$c][$j] += (float) $features[$i][$j];
            }
        }

        $centroids = [];
        for ($c = 0; $c < $bestK; $c++) {
            $centroidMap = [];
            for ($j = 0; $j < $d; $j++) {
                $centroidMap[$featureNames[$j]] = $counts[$c] > 0 ? round($sums[$c][$j] / $counts[$c], 4) : 0.0;
            }
            $centroids[] = [
                'klaster_no' => $c,
                'member_count' => $counts[$c],
                'centroid' => $centroidMap,
            ];
        }

        $assignments = [];
        for ($i = 0; $i < $n; $i++) {
            $c = $final['labels'][$i];
            $dist = $this->euclidean($scaled[$i], $final['centers'][$c]);
            $assignments[] = [
                'id' => $ids[$i],
                'klaster_no' => $c,
                'jarak_ke_centroid' => round($dist, 4),
                'pca_x' => round($pcaCoords[$i][0], 4),
                'pca_y' => round($pcaCoords[$i][1], 4),
            ];
        }

        return [
            'engine' => 'php_fallback',
            'k' => $bestK,
            'silhouette' => round($silhouette, 4),
            'inertia' => round($final['inertia'], 4),
            'elbow' => $elbow,
            'centroids' => $centroids,
            'assignments' => $assignments,
        ];
    }

    private function zScoreNormalize(array $features, int $n, int $d): array
    {
        $means = array_fill(0, $d, 0.0);
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $d; $j++) {
                $means[$j] += (float) $features[$i][$j];
            }
        }
        for ($j = 0; $j < $d; $j++) {
            $means[$j] /= $n;
        }

        $stds = array_fill(0, $d, 0.0);
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $d; $j++) {
                $diff = (float) $features[$i][$j] - $means[$j];
                $stds[$j] += $diff * $diff;
            }
        }
        for ($j = 0; $j < $d; $j++) {
            $stds[$j] = sqrt($stds[$j] / $n);
            if ($stds[$j] < 1e-9) {
                $stds[$j] = 1.0;
            }
        }

        $scaled = [];
        for ($i = 0; $i < $n; $i++) {
            $row = [];
            for ($j = 0; $j < $d; $j++) {
                $row[] = ((float) $features[$i][$j] - $means[$j]) / $stds[$j];
            }
            $scaled[] = $row;
        }

        return $scaled;
    }

    private function fitKMeans(array $data, int $k, int $n, int $d): array
    {
        // Inisialisasi K-Means++ deterministik
        $centers = [$data[0]];
        for ($c = 1; $c < $k; $c++) {
            $maxDist = -1.0;
            $nextIdx = $c;
            for ($i = 0; $i < $n; $i++) {
                $minD = INF;
                foreach ($centers as $center) {
                    $dist = $this->sqEuclidean($data[$i], $center);
                    if ($dist < $minD) {
                        $minD = $dist;
                    }
                }
                if ($minD > $maxDist) {
                    $maxDist = $minD;
                    $nextIdx = $i;
                }
            }
            $centers[] = $data[$nextIdx];
        }

        $labels = array_fill(0, $n, 0);
        $inertia = 0.0;

        for ($iter = 0; $iter < 40; $iter++) {
            $changed = false;
            $inertia = 0.0;

            for ($i = 0; $i < $n; $i++) {
                $bestC = 0;
                $bestDist = INF;
                for ($c = 0; $c < $k; $c++) {
                    $dist = $this->sqEuclidean($data[$i], $centers[$c]);
                    if ($dist < $bestDist) {
                        $bestDist = $dist;
                        $bestC = $c;
                    }
                }
                if ($labels[$i] !== $bestC) {
                    $labels[$i] = $bestC;
                    $changed = true;
                }
                $inertia += $bestDist;
            }

            if (! $changed && $iter > 0) {
                break;
            }

            $newCenters = array_fill(0, $k, array_fill(0, $d, 0.0));
            $counts = array_fill(0, $k, 0);
            for ($i = 0; $i < $n; $i++) {
                $c = $labels[$i];
                $counts[$c]++;
                for ($j = 0; $j < $d; $j++) {
                    $newCenters[$c][$j] += $data[$i][$j];
                }
            }

            for ($c = 0; $c < $k; $c++) {
                if ($counts[$c] > 0) {
                    for ($j = 0; $j < $d; $j++) {
                        $newCenters[$c][$j] /= $counts[$c];
                    }
                    $centers[$c] = $newCenters[$c];
                }
            }
        }

        return ['labels' => $labels, 'centers' => $centers, 'inertia' => $inertia];
    }

    private function silhouetteScore(array $data, array $labels, int $k): float
    {
        $n = count($data);
        if ($k < 2 || $n <= $k) {
            return 0.0;
        }

        // Ambil sub-sampel hingga 300 titik bila dataset besar agar evaluasi tetap < 200ms
        $indices = range(0, $n - 1);
        if ($n > 300) {
            $step = $n / 300.0;
            $sampled = [];
            for ($s = 0; $s < 300; $s++) {
                $sampled[] = (int) floor($s * $step);
            }
            $indices = array_values(array_unique($sampled));
        }

        $totalSil = 0.0;
        $validCount = 0;

        foreach ($indices as $i) {
            $ci = $labels[$i];
            $clusterDist = array_fill(0, $k, 0.0);
            $clusterCount = array_fill(0, $k, 0);

            foreach ($indices as $j) {
                if ($i === $j) {
                    continue;
                }
                $cj = $labels[$j];
                $clusterDist[$cj] += $this->euclidean($data[$i], $data[$j]);
                $clusterCount[$cj]++;
            }

            $a = $clusterCount[$ci] > 0 ? ($clusterDist[$ci] / $clusterCount[$ci]) : 0.0;
            $b = INF;
            for ($c = 0; $c < $k; $c++) {
                if ($c !== $ci && $clusterCount[$c] > 0) {
                    $avg = $clusterDist[$c] / $clusterCount[$c];
                    if ($avg < $b) {
                        $b = $avg;
                    }
                }
            }

            if ($b === INF) {
                continue;
            }

            $denom = max($a, $b);
            $totalSil += $denom > 0 ? (($b - $a) / $denom) : 0.0;
            $validCount++;
        }

        return $validCount > 0 ? ($totalSil / $validCount) : 0.0;
    }

    private function pca2D(array $data, int $n, int $d): array
    {
        if ($d === 1) {
            return array_map(fn ($row) => [$row[0], 0.0], $data);
        }

        // Matriks kovarians D x D
        $cov = array_fill(0, $d, array_fill(0, $d, 0.0));
        for ($i = 0; $i < $n; $i++) {
            for ($a = 0; $a < $d; $a++) {
                for ($b = $a; $b < $d; $b++) {
                    $cov[$a][$b] += $data[$i][$a] * $data[$i][$b];
                }
            }
        }
        $denom = max(1, $n - 1);
        for ($a = 0; $a < $d; $a++) {
            for ($b = $a; $b < $d; $b++) {
                $cov[$a][$b] /= $denom;
                $cov[$b][$a] = $cov[$a][$b];
            }
        }

        $v1 = $this->powerIteration($cov, $d);
        $lambda1 = $this->rayleigh($cov, $v1, $d);

        // Deflasi untuk eigenvector kedua
        $cov2 = $cov;
        for ($a = 0; $a < $d; $a++) {
            for ($b = 0; $b < $d; $b++) {
                $cov2[$a][$b] -= $lambda1 * $v1[$a] * $v1[$b];
            }
        }
        $v2 = $this->powerIteration($cov2, $d, 1);

        $coords = [];
        for ($i = 0; $i < $n; $i++) {
            $x = 0.0;
            $y = 0.0;
            for ($j = 0; $j < $d; $j++) {
                $x += $data[$i][$j] * $v1[$j];
                $y += $data[$i][$j] * $v2[$j];
            }
            $coords[] = [$x, $y];
        }

        return $coords;
    }

    private function powerIteration(array $matrix, int $d, int $seedShift = 0): array
    {
        $v = [];
        for ($i = 0; $i < $d; $i++) {
            $v[] = (($i + $seedShift) % 2 === 0) ? 1.0 : 0.5;
        }
        $v = $this->normalizeVec($v);

        for ($iter = 0; $iter < 50; $iter++) {
            $next = array_fill(0, $d, 0.0);
            for ($i = 0; $i < $d; $i++) {
                for ($j = 0; $j < $d; $j++) {
                    $next[$i] += $matrix[$i][$j] * $v[$j];
                }
            }
            $v = $this->normalizeVec($next);
        }

        return $v;
    }

    private function rayleigh(array $matrix, array $v, int $d): float
    {
        $sum = 0.0;
        for ($i = 0; $i < $d; $i++) {
            $rowDot = 0.0;
            for ($j = 0; $j < $d; $j++) {
                $rowDot += $matrix[$i][$j] * $v[$j];
            }
            $sum += $v[$i] * $rowDot;
        }

        return $sum;
    }

    private function normalizeVec(array $v): array
    {
        $norm = sqrt(array_sum(array_map(fn ($x) => $x * $x, $v)));
        if ($norm < 1e-12) {
            $v[0] = 1.0;

            return $v;
        }

        return array_map(fn ($x) => $x / $norm, $v);
    }

    private function sqEuclidean(array $a, array $b): float
    {
        $sum = 0.0;
        foreach ($a as $idx => $val) {
            $diff = $val - $b[$idx];
            $sum += $diff * $diff;
        }

        return $sum;
    }

    private function euclidean(array $a, array $b): float
    {
        return sqrt($this->sqEuclidean($a, $b));
    }
}
