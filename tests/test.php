<?php
declare(strict_types=1);

require __DIR__ . '/../src/Calculator.php';

$passed = 0;
$failed = 0;

function check(string $name, bool $ok): void
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        echo "  ok   $name\n";
    } else {
        $failed++;
        echo "  GAGAL $name\n";
    }
}

function room(string $name, array $items = []): array
{
    return ['name' => $name, 'items' => $items];
}
function item(string $name, string $watt, string $qty, string $hours): array
{
    return ['name' => $name, 'watt' => $watt, 'qty' => $qty, 'hours' => $hours];
}
function state(array $rooms, string $total = '100000', string $fixed = '0', array $shared = [], string $days = '30'): array
{
    return ['total' => $total, 'fixed' => $fixed, 'days' => $days, 'shared' => $shared, 'rooms' => $rooms];
}

echo "Data contoh\n";
$sample = require __DIR__ . '/../data/sample.php';
check('data contoh valid', Calculator::validate($sample) === []);
$res = Calculator::compute($sample);
check('jumlah per kamar = total tagihan', array_sum(array_column($res['rooms'], 'amount')) === 520000);
check('kamar ber-AC membayar paling besar', $res['rooms'][1]['amount'] === max(array_column($res['rooms'], 'amount')));

echo "Pembagian\n";
$res = Calculator::compute(state([room('A', [item('AC', '400', '1', '8')]), room('B', [item('Kipas', '40', '1', '8')])]));
check('kamar boros membayar lebih', $res['rooms'][0]['amount'] > $res['rooms'][1]['amount']);

$res = Calculator::compute(state([room('A'), room('B'), room('C')], '100000'));
check('tanpa pemakaian -> dibagi rata & tepat total', array_sum(array_column($res['rooms'], 'amount')) === 100000
    && max(array_column($res['rooms'], 'amount')) - min(array_column($res['rooms'], 'amount')) <= 1);

$res = Calculator::compute(state([room('A', [item('X', '100', '1', '10')]), room('B', [item('X', '100', '1', '10')])], '100001', '5001'));
check('total ganjil + biaya tetap tetap pas', array_sum(array_column($res['rooms'], 'amount')) === 100001);

$res = Calculator::compute(state([room('A'), room('B')], '100000', '0', [item('Pompa', '250', '1', '4')]));
check('area bersama dibagi sama rata', $res['rooms'][0]['amount'] === $res['rooms'][1]['amount']);

$res = Calculator::compute(state([room('A', [item('X', '1000', '1', '1')])], '123457'));
check('satu kamar menanggung seluruh tagihan', $res['rooms'][0]['amount'] === 123457);

echo "Validasi & parsing\n";
check('watt negatif ditolak', Calculator::validate(state([room('A', [item('X', '-5', '1', '1')])])) !== []);
check('jam > 24 ditolak', Calculator::validate(state([room('A', [item('X', '10', '1', '25')])])) !== []);
check('biaya tetap > total ditolak', Calculator::validate(state([room('A')], '1000', '2000')) !== []);
check('total 0 ditolak', Calculator::validate(state([room('A')], '0')) !== []);
check('tanpa kamar ditolak', Calculator::validate(state([])) !== []);
check('hari 0 ditolak', Calculator::validate(state([room('A')], '1000', '0', [], '0')) !== []);
check('format rupiah "1.250.000"', Calculator::toRupiah('Rp 1.250.000') === 1250000);
check('desimal koma "0,5"', Calculator::toNumber('0,5') === 0.5);

$parsed = Calculator::parseInput(['total' => '1.000', 'rooms' => [['name' => '', 'items' => [['name' => '', 'watt' => '', 'qty' => '', 'hours' => '']]]], 'shared' => 'bukan-array']);
check('baris alat kosong diabaikan', $parsed['rooms'][0]['items'] === []);
check('nama kamar kosong diberi nama default', $parsed['rooms'][0]['name'] === 'Kamar 1');
check('input shared non-array tidak error', $parsed['shared'] === []);

echo "\n$passed lulus, $failed gagal\n";
exit($failed === 0 ? 0 : 1);
