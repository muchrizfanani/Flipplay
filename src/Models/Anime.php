<?php

namespace FlipPlay\Models;

/**
 * Class Anime (Child Class / Subclass)
 * 
 * Merepresentasikan media serial animasi video di platform FlipPlay.
 * Mewarisi sifat dan perilaku dari class Media (Inheritance).
 */
class Anime extends Media
{
    // Properti spesifik Anime dideklarasikan private untuk menjaga prinsip Encapsulation
    private int $totalEpisodes;
    private string $studio;

    /**
     * Constructor Anime
     * Memanggil constructor parent class Media menggunakan keyword parent::__construct()
     */
    public function __construct(
        string $id,
        string $title,
        string $genre,
        float $rating,
        int $releaseYear,
        int $totalEpisodes,
        string $studio
    ) {
        // Meneruskan data umum ke constructor parent
        parent::__construct($id, $title, $genre, $rating, $releaseYear);
        
        // Mengisi properti khusus Anime
        $this->totalEpisodes = $totalEpisodes;
        $this->studio = $studio;
    }

    public function getTotalEpisodes(): int
    {
        return $this->totalEpisodes;
    }

    public function getStudio(): string
    {
        return $this->studio;
    }

    public function getType(): string
    {
        return "Anime (Streaming Video)";
    }

    /**
     * Meng-override abstract method getDetails() dari parent class Media (Polymorphism).
     * Menampilkan detail informasi lengkap khusus konten Anime.
     */
    public function getDetails(): string
    {
        return sprintf(
            "[%s] %s (%d)\n" .
            "   • ID Media      : %s\n" .
            "   • Genre         : %s\n" .
            "   • Rating        : ⭐ %.1f/10\n" .
            "   • Studio        : %s\n" .
            "   • Total Episode : %d Episode",
            $this->getType(),
            $this->title,
            $this->releaseYear,
            $this->id,
            $this->genre,
            $this->rating,
            $this->studio,
            $this->totalEpisodes
        );
    }
}
