<?php

namespace FlipPlay\Models;

/**
 * Class User
 * 
 * Merepresentasikan akun pengguna di platform FlipPlay.
 * Memiliki daftar koleksi pribadi / watchlist (aggregation terhadap objek Media).
 */
class User
{
    private string $userId;
    private string $username;
    private string $subscriptionTier; // Contoh: "Free", "Premium VIP", "Ultimate"
    
    /**
     * Menyimpan daftar koleksi media milik user (array of Media objects).
     * Dideklarasikan private untuk menjaga Encapsulation.
     */
    private array $collection = [];

    public function __construct(string $userId, string $username, string $subscriptionTier = "Free")
    {
        $this->userId = $userId;
        $this->username = $username;
        $this->subscriptionTier = $subscriptionTier;
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getSubscriptionTier(): string
    {
        return $this->subscriptionTier;
    }

    /**
     * Menambahkan media ke koleksi/watchlist pengguna.
     * Menggunakan Type Hinting Media untuk memastikan hanya objek Media yang dapat ditambahkan.
     */
    public function addMediaToCollection(Media $media): bool
    {
        // Cek apakah media sudah ada di koleksi
        foreach ($this->collection as $item) {
            if ($item->getId() === $media->getId()) {
                return false; // Sudah ada di koleksi
            }
        }

        $this->collection[] = $media;
        return true;
    }

    /**
     * Mengembalikan seluruh koleksi media pengguna.
     * @return Media[]
     */
    public function getCollection(): array
    {
        return $this->collection;
    }

    /**
     * Menampilkan informasi profil dan daftar koleksi pengguna ke terminal.
     */
    public function displayProfile(): void
    {
        echo "👤 PROFIL PENGGUNA FLIPPLAY\n";
        echo "   • ID User        : " . $this->userId . "\n";
        echo "   • Nama           : " . $this->username . "\n";
        echo "   • Paket Langganan: " . $this->subscriptionTier . "\n";
        echo "   • Jumlah Koleksi : " . count($this->collection) . " Judul\n";
    }
}
