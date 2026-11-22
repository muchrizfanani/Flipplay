<?php

namespace FlipPlay\Models;

/**
 * Class Media (Abstract Base Class)
 * 
 * Kelas induk yang merepresentasikan entitas dasar media di platform FlipPlay.
 * Dideklarasikan sebagai abstract class agar tidak dapat di-instansiasi secara langsung,
 * melainkan harus diturunkan oleh class spesifik seperti Anime atau Manga.
 */
abstract class Media
{
    // Menggunakan protected agar properti dapat diwariskan dan diakses oleh child class (Anime & Manga),
    // namun tetap terlindungi dari akses langsung dari luar class (Encapsulation).
    protected string $id;
    protected string $title;
    protected string $genre;
    protected float $rating;
    protected int $releaseYear;

    /**
     * Constructor untuk inisialisasi atribut dasar media.
     * Menggunakan Type Hinting pada setiap parameter.
     */
    public function __construct(
        string $id,
        string $title,
        string $genre,
        float $rating,
        int $releaseYear
    ) {
        $this->id = $id;
        $this->title = $title;
        $this->genre = $genre;
        $this->rating = $rating;
        $this->releaseYear = $releaseYear;
    }

    // --- Getter Methods dengan Return Type Declarations ---

    public function getId(): string
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getGenre(): string
    {
        return $this->genre;
    }

    public function getRating(): float
    {
        return $this->rating;
    }

    public function getReleaseYear(): int
    {
        return $this->releaseYear;
    }

    /**
     * Abstract Method untuk menampilkan informasi detail media.
     * Wajib di-implementasikan dan di-override oleh class turunan (Polymorphism).
     */
    abstract public function getDetails(): string;

    /**
     * Mendapatkan kategori media (Anime / Manga).
     */
    abstract public function getType(): string;
}
