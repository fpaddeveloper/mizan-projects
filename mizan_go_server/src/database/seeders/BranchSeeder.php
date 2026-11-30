<?php

namespace Database\Seeders;

use App\Branches\BranchCodes;
use App\Models\Area;
use App\Models\Branch;
use App\Services\UserDirectory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Branch master data from the bank's branch list (Branch BMS: new_br, new_brname, new_area), names written the
 * way Mizan already did. Old codes that the list replaced are merged into the new one. Safe to run again.
 */
class BranchSeeder extends Seeder
{
    private const AREAS = ['NON REGION', 'AREA 1', 'AREA 2', 'AREA 3', 'AREA 4', 'AREA 5'];

    /** [code, name, area] */
    private const BRANCHES = [
        ['10001', 'HEAD OFFICE', 'NON REGION'],
        ['10002', 'HEAD OFFICE-KPO', 'NON REGION'],
        ['20000', 'KCU Jakarta MMS', 'AREA 1'],
        ['20001', 'KCP Jakarta MBM', 'AREA 1'],
        ['20002', 'KCP Surabaya Semut', 'AREA 3'],
        ['20003', 'KCP Bandung Gatot Subroto', 'AREA 2'],
        ['20004', 'KC Semarang', 'AREA 2'],
        ['20005', 'KC Kediri', 'AREA 3'],
        ['20007', 'KC Bogor', 'AREA 2'],
        ['20008', 'KC Lampung', 'AREA 4'],
        ['20009', 'KC Medan', 'AREA 4'],
        ['20011', 'KC Serang', 'AREA 4'],
        ['20012', 'KC Yogyakarta', 'AREA 3'],
        ['20014', 'KC Solo', 'AREA 3'],
        ['20015', 'KC Padang', 'AREA 4'],
        ['20016', 'KC Purwokerto', 'AREA 2'],
        ['20017', 'KC Pontianak', 'AREA 5'],
        ['20018', 'KC Samarinda', 'AREA 5'],
        ['20019', 'KC Pekanbaru', 'AREA 4'],
        ['20020', 'KC Malang', 'AREA 3'],
        ['20023', 'KC Cirebon', 'AREA 2'],
        ['20024', 'KCP Jember', 'AREA 3'],
        ['20025', 'KC Denpasar', 'AREA 5'],
        ['20026', 'KC Palu', 'AREA 5'],
        ['20027', 'KC Aceh', 'AREA 4'],
        ['20031', 'KC Mataram', 'AREA 5'],
        ['20035', 'KC Kendari', 'AREA 5'],
        ['30001', 'KCP Ciputat', 'AREA 4'],
        ['30002', 'KCP Jakarta Panglima Polim', 'AREA 1'],
        ['30003', 'KCP Jakarta Rawamangun', 'AREA 1'],
        ['30006', 'KCP Jakarta Kebon Jeruk', 'AREA 1'],
        ['30007', 'KCP Surabaya Darmo', 'AREA 3'],
        ['30008', 'KCP Tangerang City', 'AREA 4'],
        ['30009', 'KCP Bintaro', 'AREA 4'],
        ['30012', 'KCP Puri Kencana', 'AREA 1'],
        ['30048', 'KCP Bekasi', 'AREA 2'],
        ['30076', 'KC Arteri Pondok Indah', 'AREA 1'],
        ['30124', 'KCP Depok', 'AREA 2'],
        ['30130', 'KCP Kemang', 'AREA 1'],
        ['30131', 'KCP Jakarta Tanjung Karang', 'AREA 1'],
        ['30141', 'KC Bandung Pasir Kaliki', 'AREA 2'],
        ['30169', 'KC Palembang Transmart', 'AREA 4'],
        ['30193', 'KC Balikpapan', 'AREA 5'],
        ['30206', 'KCP Kelapa Gading', 'AREA 1'],
        ['30207', 'HEAD OFFICE-SPC', 'NON REGION'],
        ['30208', 'KCP Rembang', 'AREA 3'],
        ['30227', 'KCP Karawang', 'AREA 2'],
        ['30290', 'KCP Bengkulu', 'AREA 4'],
        ['30297', 'KC Banjarmasin', 'AREA 5'],
        ['30314', 'KC Makassar', 'AREA 5'],
        ['30350', 'KCP Cibubur Trans Studio Mall', 'AREA 2'],
        ['30351', 'KC Trans Icon Surabaya', 'AREA 3'],
        ['30352', 'KF Masjid Istiqlal', 'AREA 1'],
        ['40004', 'KF RS ISLAM SURABAYA', 'AREA 3'],
        ['40005', 'KF DELI SERDANG', 'AREA 4'],
        ['40006', 'KF RS Islam Jemursari', 'AREA 3'],
        ['40007', 'KF RSI Nyai Ageng Pinatih', 'AREA 3'],
        ['50051', 'KF Kemenag Jakarta Timur', 'AREA 1'],
        ['50052', 'KF Kemenag Kab. Bogor', 'AREA 2'],
        ['50053', 'KF Kemenag Kab. Pandeglang', 'AREA 4'],
        ['50054', 'KF Kemenag Kab. Bandung Barat', 'AREA 2'],
        ['50055', 'KF Kemenag Kab. Karawang', 'AREA 2'],
        ['50056', 'KF Kemenag Kab. Indramayu', 'AREA 2'],
        ['50057', 'KF Kemenag Kab. Lebak', 'AREA 4'],
        ['50058', 'KF Kemenag Kab. Demak', 'AREA 2'],
        ['50059', 'KF Kemenag Kab. Blora', 'AREA 3'],
        ['50060', 'KF Kemenag Kab. Rembang', 'AREA 3'],
        ['50061', 'KF Kemenag Kab. Grobogan', 'AREA 2'],
        ['50062', 'KF Kemenag Kota Pasuruan', 'AREA 3'],
        ['50063', 'KF Kemenag Kab. Lombok Timur', 'AREA 5'],
        ['50064', 'KF Kemenag Kab. Sumenep', 'AREA 3'],
        ['50065', 'KF Kemenag Kab. Lombok Tengah', 'AREA 5'],
        ['50066', 'KF Kemenag Kab. Sidoarjo', 'AREA 3'],
        ['50067', 'KF Kemenag Kab. Bangkalan', 'AREA 3'],
        ['50068', 'KF Kemenag Kab. Pamekasan', 'AREA 3'],
        ['50069', 'KF Kemenag Kab. Probolinggo', 'AREA 3'],
        ['50070', 'KF Kemenag Kab. Malang', 'AREA 3'],
        ['50071', 'KF Kemenag Kab. Jombang', 'AREA 3'],
        ['50072', 'KF Kemenag Kab. Mojokerto', 'AREA 3'],
        ['50073', 'KF Kemenag Kab. Gowa', 'AREA 5'],
        ['50074', 'KF Kemenag Kab. Tegal', 'AREA 2'],
    ];

    public function run(UserDirectory $directory): void
    {
        $areaIds = collect(self::AREAS)->mapWithKeys(fn ($name) => [$name => Area::firstOrCreate(['name' => $name])->id]);

        foreach (self::BRANCHES as [$code, $name, $area]) {
            Branch::updateOrCreate(['code' => $code], ['name' => $name, 'area_id' => $areaIds[$area], 'is_active' => true]);
        }

        $moved = $this->mergeOldCodes();
        if ($moved !== []) {
            // Their Keycloak "branch" attribute still has the old code
            rescue(fn () => $directory->syncBranchUsers($moved));
        }
    }

    /**
     * Moves everything on an old code to its new branch, then removes the old one.
     *
     * @return array<int> the branches that got users
     */
    private function mergeOldCodes(): array
    {
        $withUsers = [];
        foreach (BranchCodes::MERGED as $old => $new) {
            $from = Branch::where('code', $old)->first();
            $to = Branch::where('code', $new)->first();
            if (! $from || ! $to) {
                continue;
            }
            DB::transaction(function () use ($from, $to, &$withUsers) {
                if (DB::table('users')->where('branch_id', $from->id)->update(['branch_id' => $to->id]) > 0) {
                    $withUsers[] = $to->id;
                }
                DB::table('customers')->where('branch_id', $from->id)->update(['branch_id' => $to->id]);
                $from->delete();
            });
        }

        return array_values(array_unique($withUsers));
    }
}
