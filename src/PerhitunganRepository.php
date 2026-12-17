<?php
declare(strict_types=1);

/** Akses data riwayat perhitungan di database. */
final class PerhitunganRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** Menyimpan satu perhitungan beserta hasil per kamar. Mengembalikan id perhitungan. */
    public function save(array $state, array $result): int
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO perhitungan
                    (total, biaya_tetap, hari, total_kwh, kwh_bersama, tarif, rata_rata, input_json)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $result['total'],
                $result['fixed'],
                $result['days'],
                round($result['total_kwh'], 4),
                round($result['shared_kwh'], 4),
                round($result['tariff'], 4),
                $result['equal'],
                json_encode($state, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ]);
            $id = (int) $this->pdo->lastInsertId();

            $ins = $this->pdo->prepare(
                'INSERT INTO hasil_kamar
                    (perhitungan_id, nama_kamar, kwh_sendiri, kwh_bersama, kwh_total, bayar, persen, selisih_rata)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($result['rooms'] as $r) {
                $ins->execute([
                    $id,
                    $r['name'],
                    round($r['own_kwh'], 4),
                    round($r['shared_kwh'], 4),
                    round($r['total_kwh'], 4),
                    $r['amount'],
                    round($r['percent'], 3),
                    $r['vs_equal'],
                ]);
            }
            $this->pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** Riwayat terbaru (ringkas). */
    public function latest(int $limit = 10): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, total, hari, dibuat_pada FROM perhitungan ORDER BY id DESC LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Mengambil satu perhitungan lengkap: input form (state) dan hasil (result). */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM perhitungan WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            'SELECT * FROM hasil_kamar WHERE perhitungan_id = ? ORDER BY id'
        );
        $stmt->execute([$id]);
        $rooms = [];
        foreach ($stmt->fetchAll() as $r) {
            $rooms[] = [
                'name'       => $r['nama_kamar'],
                'own_kwh'    => (float) $r['kwh_sendiri'],
                'shared_kwh' => (float) $r['kwh_bersama'],
                'total_kwh'  => (float) $r['kwh_total'],
                'amount'     => (int) $r['bayar'],
                'percent'    => (float) $r['persen'],
                'vs_equal'   => (int) $r['selisih_rata'],
            ];
        }

        $state = json_decode((string) $row['input_json'], true);
        if (!is_array($state)) {
            return null;
        }

        return [
            'id'          => (int) $row['id'],
            'dibuat_pada' => (string) $row['dibuat_pada'],
            'state'       => $state,
            'result'      => [
                'total'      => (int) $row['total'],
                'fixed'      => (int) $row['biaya_tetap'],
                'days'       => (int) $row['hari'],
                'total_kwh'  => (float) $row['total_kwh'],
                'shared_kwh' => (float) $row['kwh_bersama'],
                'tariff'     => (float) $row['tarif'],
                'equal'      => (int) $row['rata_rata'],
                'rooms'      => $rooms,
            ],
        ];
    }
}
