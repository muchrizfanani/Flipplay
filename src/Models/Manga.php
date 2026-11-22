<?php

namespace FlipPlay\Models;

/**
 * Class Manga (Child Class / Subclass)
 * 
 * Merepresentasikan media komik digital / bacaan di platform FlipPlay.
 * Mewarisi sifat dan perilaku dari class Media (Inheritance).
 */
class Manga extends Media
{
    // Properti khusus Manga dideklarasikan private (Encapsulation)
    private int $totalChapters;
    private string $author;

    /**
     * Constructor Manga
     * Menggunakan constructor parent class untuk properti dasar
     */
    public function __construct(
        string $id,
        string $title,
        string $genre,
        float $rating,
        int $releaseYear,
        int $totalChapters,
        string $author
    ) {
        parent::__construct($id, $title, $genre, $rating, $releaseYear);
        $this->totalChapters = $totalChapters;
        $this->author = $author;
    }

    public function getTotalChapters(): int
    {
        return $this->totalChapters;
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function getType(): string
    {
        return "Manga (Digital Reading)";
    }

    /**
     * Meng-override abstract method getDetails() dari parent class Media (Polymorphism).
     * Memberikan output informasi yang disesuaikan dengan format komik/manga.
     */
    public function getDetails(): string
    {
        return sprintf(
            "[%s] %s (%d)\n" .
            "   • ID Media      : %s\n" .
            "   • Genre         : %s\n" .
            "   • Rating        : ⭐ %.1f/10\n" .
            "   • Mangaka/Penulis: %s\n" .
            "   • Total Chapter : %d Bab/Chapter",
            $this->getType(),
            $this->title,
            $this->releaseYear,
            $this->id,
            $this->genre,
            $this->rating,
            $this->author,
            $this->totalChapters
        );
    }
}
