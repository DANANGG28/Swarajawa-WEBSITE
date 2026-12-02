<?php

namespace App\Support;

use App\Models\LevelMateri;
use App\Models\Soal;
use Illuminate\Support\Collection;

/**
 * Sidik (fingerprint) kumpulan soal sebuah topik.
 *
 * Sertifikat hanya berlaku untuk susunan soal saat ia diterbitkan. Bila guru
 * menambah atau menghapus soal pada unit topik tersebut, sidik berubah dan
 * sertifikat lama tidak lagi mewakili capaian terbaru.
 */
final class SidikSoal
{
    /**
     * Sidik dari daftar id soal. Urutan id tidak memengaruhi hasil.
     *
     * @param  Collection<int, string>|array<int, string>|iterable<string>  $soalIds
     */
    public static function dariSoalIds(iterable $soalIds): string
    {
        $ids = $soalIds instanceof Collection ? $soalIds->all() : $soalIds;
        $ids = array_values(array_unique(array_map('strval', is_array($ids) ? $ids : iterator_to_array($ids))));
        sort($ids, SORT_STRING);

        return hash('sha256', implode('|', $ids));
    }

    /**
     * Sidik dari seluruh soal milik unit-unit sebuah topik.
     */
    public static function untukTopik(string $topikId): string
    {
        $soalIds = Soal::query()
            ->whereIn('level_materi_id', LevelMateri::query()
                ->where('topik_id', $topikId)
                ->select('id'))
            ->pluck('id')
            ->all();

        return self::dariSoalIds($soalIds);
    }
}
