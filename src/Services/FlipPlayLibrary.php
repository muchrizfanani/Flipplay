<?php

namespace FlipPlay\Services;

use FlipPlay\Models\Media;

/**
 * Class FlipPlayLibrary
 * 
 * Engine layanan utama FlipPlay untuk mengelola katalog,
 * melakukan pencarian judul, dan filtering konten.
 */
class FlipPlayLibrary
{
    /**
     * @var Media[] Menyimpan daftar seluruh media yang ada di platform.
     */
    private array $catalog = [];

    /**
     * Menambahkan item media ke dalam katalog perpustakaan.
     */
    public function addMedia(Media $media): void
    {
        $this->catalog[$media->getId()] = $media;
    }

    /**
     * Mengambil seluruh media dalam katalog.
     * @return Media[]
     */
    public function getAllMedia(): array
    {
        return array_values($this->catalog);
    }

    /**
     * Mencari media berdasarkan judul (Unified Search - case-insensitive).
     * @return Media[]
     */
    public function searchByTitle(string $keyword): array
    {
        $keyword = strtolower(trim($keyword));
        if ($keyword === '') {
            return [];
        }

        // Menggunakan array_filter (Built-in array method)
        return array_filter($this->catalog, function (Media $media) use ($keyword): bool {
            return str_contains(strtolower($media->getTitle()), $keyword);
        });
    }

    /**
     * Mencari media spesifik berdasarkan ID media.
     */
    public function findById(string $id): ?Media
    {
        return $this->catalog[$id] ?? null;
    }

    /**
     * Menyaring media berdasarkan Genre / Vibe tertentu.
     * @return Media[]
     */
    public function filterByGenre(string $genre): array
    {
        $genre = strtolower(trim($genre));
        return array_filter($this->catalog, function (Media $media) use ($genre): bool {
            return str_contains(strtolower($media->getGenre()), $genre);
        });
    }

    /**
     * Menampilkan daftar ringkas katalog ke terminal dalam format tabel teks rapi.
     */
    public function displayCatalog(): void
    {
        if (empty($this->catalog)) {
            echo "   (Katalog masih kosong)\n";
            return;
        }

        printf(
            "   +--------+------------------------------------+--------------------------+---------+--------+\n" .
            "   | %-6s | %-34s | %-24s | %-7s | %-6s |\n" .
            "   +--------+------------------------------------+--------------------------+---------+--------+\n",
            "ID", "Judul Media", "Kategori", "Genre", "Rating"
        );

        foreach ($this->catalog as $media) {
            printf(
                "   | %-6s | %-34s | %-24s | %-7s | ⭐ %-4.1f |\n",
                $media->getId(),
                mb_strimwidth($media->getTitle(), 0, 34, "..."),
                $media->getType(),
                mb_strimwidth($media->getGenre(), 0, 7, ""),
                $media->getRating()
            );
        }

        echo "   +--------+------------------------------------+--------------------------+---------+--------+\n";
        echo "   Total Media Terdaftar: " . count($this->catalog) . " judul.\n";
    }
}
