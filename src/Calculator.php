<?php
declare(strict_types=1);

/**
 * Logika pembagian tagihan listrik kos.
 *
 * Ide dasar:
 *  1. Tiap alat menghasilkan estimasi kWh/bulan = watt x jumlah x jam/hari x hari / 1000.
 *  2. Pemakaian bersama (lampu lorong, pompa air, dll.) dibagi sama rata ke semua kamar.
 *  3. Biaya tetap (mis. beban/administrasi) dibagi sama rata.
 *  4. Sisa tagihan dibagi sebanding dengan kWh tiap kamar.
 *  5. Pembulatan memakai "largest remainder" agar jumlah per kamar = total tagihan, tepat.
 */
final class Calculator
{
    public const MAX_ROOMS = 30;
    public const MAX_ITEMS = 50;
    public const MAX_TOTAL = 1_000_000_000;

    // ---------- Parsing ----------

    public static function toNumber(mixed $v): float
    {
        $s = str_replace(',', '.', trim(is_scalar($v) ? (string) $v : ''));
        return is_numeric($s) ? (float) $s : NAN;
    }

    /** "1.250.000" / "Rp 1250000" -> 1250000 */
    public static function toRupiah(mixed $v): int
    {
        $digits = preg_replace('/\D+/', '', is_scalar($v) ? (string) $v : '') ?? '';
        $digits = substr($digits, 0, 12);
        return $digits === '' ? 0 : (int) $digits;
    }

    private static function str(array $row, string $key, int $max): string
    {
        $v = $row[$key] ?? '';
        return mb_substr(trim(is_scalar($v) ? (string) $v : ''), 0, $max);
    }

    private static function cleanItems(mixed $raw): array
    {
        $out = [];
        if (!is_array($raw)) {
            return $out;
        }
        foreach (array_slice(array_values($raw), 0, self::MAX_ITEMS) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $item = [
                'name'  => self::str($row, 'name', 60),
                'watt'  => self::str($row, 'watt', 10),
                'qty'   => self::str($row, 'qty', 5),
                'hours' => self::str($row, 'hours', 5),
            ];
            if ($item['name'] === '' && $item['watt'] === '' && $item['hours'] === '') {
                continue; // baris kosong diabaikan
            }
            if ($item['qty'] === '') {
                $item['qty'] = '1';
            }
            $out[] = $item;
        }
        return $out;
    }

    /** Menormalkan data form ($_POST) menjadi state yang aman. */
    public static function parseInput(array $post): array
    {
        $rooms = [];
        $rawRooms = is_array($post['rooms'] ?? null) ? array_slice(array_values($post['rooms']), 0, self::MAX_ROOMS) : [];
        foreach ($rawRooms as $i => $r) {
            if (!is_array($r)) {
                continue;
            }
            $name = self::str($r, 'name', 60);
            $rooms[] = [
                'name'  => $name !== '' ? $name : 'Kamar ' . ($i + 1),
                'items' => self::cleanItems($r['items'] ?? []),
            ];
        }
        return [
            'total'  => self::str($post, 'total', 20),
            'fixed'  => self::str($post, 'fixed', 20) === '' ? '0' : self::str($post, 'fixed', 20),
            'days'   => self::str($post, 'days', 3) === '' ? '30' : self::str($post, 'days', 3),
            'shared' => self::cleanItems($post['shared'] ?? []),
            'rooms'  => $rooms,
        ];
    }

    // ---------- Validasi ----------

    /** @return string[] daftar pesan kesalahan (kosong = valid) */
    public static function validate(array $state): array
    {
        $errors = [];

        $total = self::toRupiah($state['total']);
        $fixed = self::toRupiah($state['fixed']);
        $days  = self::toNumber($state['days']);

        if ($total <= 0 || $total > self::MAX_TOTAL) {
            $errors[] = 'Total tagihan harus lebih dari 0 dan paling banyak Rp 1.000.000.000.';
        }
        if ($fixed > $total) {
            $errors[] = 'Biaya tetap tidak boleh lebih besar dari total tagihan.';
        }
        if (is_nan($days) || $days < 1 || $days > 31 || floor($days) !== $days) {
            $errors[] = 'Jumlah hari harus bilangan bulat 1–31.';
        }
        if (count($state['rooms']) < 1) {
            $errors[] = 'Tambahkan minimal satu kamar.';
        }

        foreach ($state['shared'] as $it) {
            array_push($errors, ...self::validateItem($it, 'Pemakaian bersama'));
        }
        foreach ($state['rooms'] as $room) {
            foreach ($room['items'] as $it) {
                array_push($errors, ...self::validateItem($it, $room['name']));
            }
        }
        return $errors;
    }

    private static function validateItem(array $it, string $where): array
    {
        $e = [];
        $label = $where . ', alat "' . ($it['name'] !== '' ? $it['name'] : '(tanpa nama)') . '"';
        $watt  = self::toNumber($it['watt']);
        $qty   = self::toNumber($it['qty']);
        $hours = self::toNumber($it['hours']);

        if ($it['name'] === '') {
            $e[] = "$where: ada alat tanpa nama.";
        }
        if (is_nan($watt) || $watt < 0 || $watt > 10000) {
            $e[] = "$label: daya (watt) harus angka 0–10.000.";
        }
        if (is_nan($qty) || $qty < 1 || $qty > 100 || floor($qty) !== $qty) {
            $e[] = "$label: jumlah harus bilangan bulat 1–100.";
        }
        if (is_nan($hours) || $hours < 0 || $hours > 24) {
            $e[] = "$label: pemakaian per hari harus 0–24 jam.";
        }
        return $e;
    }

    // ---------- Perhitungan ----------

    /** kWh per bulan dari daftar alat */
    public static function kwh(array $items, int $days): float
    {
        $sum = 0.0;
        foreach ($items as $it) {
            $sum += self::toNumber($it['watt']) * self::toNumber($it['qty']) * self::toNumber($it['hours']) / 1000 * $days;
        }
        return $sum;
    }

    /**
     * Membagi bilangan bulat $total ke bobot $raw (float) sehingga jumlahnya tepat $total.
     * @param float[] $raw
     * @return int[]
     */
    public static function largestRemainder(array $raw, int $total): array
    {
        $floors = array_map(static fn(float $x): int => (int) floor($x), $raw);
        $remain = $total - array_sum($floors);
        $order  = array_keys($raw);
        usort($order, static function (int $a, int $b) use ($raw, $floors): int {
            $fa = $raw[$a] - $floors[$a];
            $fb = $raw[$b] - $floors[$b];
            return $fb <=> $fa ?: $a <=> $b;
        });
        $n = count($order);
        for ($k = 0; $k < $remain && $n > 0; $k++) {
            $floors[$order[$k % $n]]++;
        }
        return $floors;
    }

    /** Menghitung pembagian. Panggil hanya setelah validate() kosong. */
    public static function compute(array $state): array
    {
        $days  = (int) self::toNumber($state['days']);
        $total = self::toRupiah($state['total']);
        $fixed = self::toRupiah($state['fixed']);
        $n     = count($state['rooms']);

        $sharedKwh  = self::kwh($state['shared'], $days);
        $sharedEach = $sharedKwh / $n;

        $own = [];
        $eff = [];
        foreach ($state['rooms'] as $i => $room) {
            $own[$i] = self::kwh($room['items'], $days);
            $eff[$i] = $own[$i] + $sharedEach;
        }
        $sumEff   = array_sum($eff);
        $variable = $total - $fixed;

        $raw = [];
        foreach ($eff as $i => $kwh) {
            $weight = $sumEff > 0 ? $kwh / $sumEff : 1 / $n;
            $raw[$i] = $variable * $weight + $fixed / $n;
        }
        $amounts = self::largestRemainder($raw, $total);

        $equal = intdiv($total, $n);
        $rooms = [];
        foreach ($state['rooms'] as $i => $room) {
            $rooms[] = [
                'name'       => $room['name'],
                'own_kwh'    => $own[$i],
                'shared_kwh' => $sharedEach,
                'total_kwh'  => $eff[$i],
                'amount'     => $amounts[$i],
                'percent'    => $total > 0 ? $amounts[$i] / $total * 100 : 0.0,
                'vs_equal'   => $amounts[$i] - $equal,
            ];
        }

        return [
            'total'      => $total,
            'fixed'      => $fixed,
            'days'       => $days,
            'total_kwh'  => $sumEff,
            'shared_kwh' => $sharedKwh,
            'tariff'     => $sumEff > 0 ? $variable / $sumEff : 0.0,
            'equal'      => $equal,
            'rooms'      => $rooms,
        ];
    }

    /** Ringkasan teks siap ditempel ke grup WhatsApp penghuni. */
    public static function summaryText(array $result): string
    {
        $fmt = static fn(int $n): string => 'Rp ' . number_format($n, 0, ',', '.');
        $lines = ['Pembagian listrik kos — total tagihan ' . $fmt($result['total']), ''];
        foreach ($result['rooms'] as $r) {
            $lines[] = '• ' . $r['name'] . ': ' . $fmt($r['amount'])
                . ' (' . number_format($r['total_kwh'], 1, ',', '.') . ' kWh)';
        }
        $lines[] = '';
        $lines[] = 'Dihitung dari estimasi pemakaian alat (watt × jam × hari). Area bersama dan biaya tetap dibagi rata.';
        return implode("\n", $lines);
    }
}
