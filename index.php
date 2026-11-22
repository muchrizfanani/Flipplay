<?php

/**
 * ============================================================================
 * FLIPPLAY BACKEND ENGINE PROTOTYPE (CLI SIMULATION)
 * Modul 3: Procedural PHP & OOP PHP
 * ============================================================================
 * 
 * File Entry Point utama untuk menjalankan seluruh simulasi OOP backend engine.
 * Menjalankan 5 skenario yang ditentukan modul:
 * 1. Add media to the library
 * 2. Display a list of available media
 * 3. Search for media by title
 * 4. Display detailed information about the media item
 * 5. Display the user's media collection
 * 
 * Cara Menjalankan di Terminal:
 * $ php index.php
 * ============================================================================
 */

// ----------------------------------------------------------------------------
// 1. AUTOLOADER PSR-4 SEDERHANA
// ----------------------------------------------------------------------------
// Mengotomatiskan pemanggilan file class berdasarkan namespace & direktori,
// sehingga kita tidak perlu menulis puluhan 'require_once'.
spl_autoload_register(function (string $class): void {
    // Prefix namespace yang terdaftar
    $prefix = 'FlipPlay\\';
    $baseDir = __DIR__ . '/src/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    // Mengubah namespace 'FlipPlay\Models\Anime' menjadi path 'src/Models/Anime.php'
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

// Import class yang dibutuhkan menggunakan keyword 'use'
use FlipPlay\Models\Anime;
use FlipPlay\Models\Manga;
use FlipPlay\Models\User;
use FlipPlay\Services\FlipPlayLibrary;

// Helper untuk garis pemisah visual
function printDivider(string $title = ""): void
{
    echo "\n" . str_repeat("=", 75) . "\n";
    if ($title !== "") {
        echo " 🚀 " . strtoupper($title) . "\n";
        echo str_repeat("-", 75) . "\n";
    }
}

// ----------------------------------------------------------------------------
// BANNER PEMBUKA APLIKASI
// ----------------------------------------------------------------------------
echo "\n";
echo "  ███████╗██╗     ██╗██████╗ ██████╗ ██╗      █████╗ ██╗   ██╗\n";
echo "  ██╔════╝██║     ██║██╔══██╗██╔══██╗██║     ██╔══██╗╚██╗ ██╔╝\n";
echo "  █████╗  ██║     ██║██████╔╝██████╔╝██║     ███████║ ╚████╔╝ \n";
echo "  ██╔══╝  ██║     ██║██╔═══╝ ██╔═══╝ ██║     ██╔══██║  ╚██╔╝  \n";
echo "  ██║     ███████╗██║██║     ██║     ███████╗██║  ██║   ██║   \n";
echo "  ╚═╝     ╚══════╝╚═╝╚═╝     ╚═╝     ╚══════╝╚═╝  ╚═╝   ╚═╝   \n";
echo "     FLIPPLAY DIGITAL ENTERTAINMENT - BACKEND OOP ENGINE v2.0\n";
echo "       Informatics Laboratory - University of Muhammadiyah Malang\n";

// Inisialisasi Engine Utama
$library = new FlipPlayLibrary();

// ============================================================================
// SIMULASI 1: ADD MEDIA TO THE LIBRARY
// ============================================================================
printDivider("Simulasi 1: Menambahkan Konten Media ke Library");
echo "Menginstansiasi object dari Class Anime dan Manga, lalu mendaftarkannya ke katalog...\n\n";

// Instansiasi Object Anime (Inheritance dari Media)
$anime1 = new Anime(
    id: "ANM-001",
    title: "Attack on Titan: The Final Season",
    genre: "Action / Dark Fantasy",
    rating: 9.1,
    releaseYear: 2023,
    totalEpisodes: 87,
    studio: "MAPPA"
);

$anime2 = new Anime(
    id: "ANM-002",
    title: "Frieren: Beyond Journey's End",
    genre: "Adventure / Fantasy",
    rating: 9.3,
    releaseYear: 2023,
    totalEpisodes: 28,
    studio: "Madhouse"
);

$anime3 = new Anime(
    id: "ANM-003",
    title: "Steins;Gate",
    genre: "Sci-Fi / Thriller",
    rating: 9.0,
    releaseYear: 2011,
    totalEpisodes: 24,
    studio: "White Fox"
);

// Instansiasi Object Manga (Inheritance dari Media)
$manga1 = new Manga(
    id: "MNG-101",
    title: "One Piece",
    genre: "Adventure / Shounen",
    rating: 9.2,
    releaseYear: 1997,
    totalChapters: 1115,
    author: "Eiichiro Oda"
);

$manga2 = new Manga(
    id: "MNG-102",
    title: "Jujutsu Kaisen",
    genre: "Action / Supernatural",
    rating: 8.6,
    releaseYear: 2018,
    totalChapters: 271,
    author: "Gege Akutami"
);

$manga3 = new Manga(
    id: "MNG-103",
    title: "Spy x Family",
    genre: "Comedy / Action",
    rating: 8.7,
    releaseYear: 2019,
    totalChapters: 105,
    author: "Tatsuya Endo"
);

// Mendaftarkan media ke Library
$library->addMedia($anime1);
$library->addMedia($anime2);
$library->addMedia($anime3);
$library->addMedia($manga1);
$library->addMedia($manga2);
$library->addMedia($manga3);

echo "   [SUCCESS] 3 Judul Anime berhasil didaftarkan ke sistem.\n";
echo "   [SUCCESS] 3 Judul Manga berhasil didaftarkan ke sistem.\n";

// ============================================================================
// SIMULASI 2: DISPLAY A LIST OF AVAILABLE MEDIA
// ============================================================================
printDivider("Simulasi 2: Menampilkan Seluruh Katalog Media Tersedia");
echo "Menampilkan isi katalog platform FlipPlay secara terstruktur:\n\n";

$library->displayCatalog();

// ============================================================================
// SIMULASI 3: SEARCH FOR MEDIA BY TITLE
// ============================================================================
printDivider("Simulasi 3: Pencarian Media Berdasarkan Judul (Unified Search)");
$searchKeyword = "Frieren";
echo "Mencari konten dengan kata kunci: \"{$searchKeyword}\"...\n\n";

$searchResults = $library->searchByTitle($searchKeyword);

if (!empty($searchResults)) {
    echo "Ditemukan " . count($searchResults) . " media yang cocok:\n";
    foreach ($searchResults as $item) {
        echo "   -> [{$item->getId()}] {$item->getTitle()} ({$item->getType()}) - Rating: ⭐ {$item->getRating()}\n";
    }
} else {
    echo "   Tidak ditemukan media dengan judul tersebut.\n";
}

// Uji coba pencarian kedua (case-insensitive)
$searchKeyword2 = "piece";
echo "\nMencari konten dengan kata kunci: \"{$searchKeyword2}\"...\n\n";
$searchResults2 = $library->searchByTitle($searchKeyword2);
foreach ($searchResults2 as $item) {
    echo "   -> [{$item->getId()}] {$item->getTitle()} ({$item->getType()}) - Rating: ⭐ {$item->getRating()}\n";
}

// ============================================================================
// SIMULASI 4: DISPLAY DETAILED INFORMATION ABOUT THE MEDIA ITEM
// ============================================================================
printDivider("Simulasi 4: Menampilkan Informasi Rinci Media (Polymorphism Demo)");
echo "Memanggil method ->getDetails() pada objek Anime dan Manga:\n";
echo "(Memperlihatkan Polymorphism: method sama, namun output disesuaikan tipe konten)\n\n";

echo "--- DETAIL ITEM 1 (ANIME) ---\n";
echo $anime2->getDetails() . "\n\n";

echo "--- DETAIL ITEM 2 (MANGA) ---\n";
echo $manga1->getDetails() . "\n";

// ============================================================================
// SIMULASI 5: DISPLAY THE USER'S MEDIA COLLECTION
// ============================================================================
printDivider("Simulasi 5: Menampilkan Koleksi Pribadi Pengguna (Watchlist / Reading List)");

// Membuat objek User baru
$user = new User(
    userId: "USR-7701",
    username: "Muchamad Rizky Fanani",
    subscriptionTier: "Premium VIP (FlipPlay Pass)"
);

echo "1. Menampilkan Profil Pengguna:\n";
$user->displayProfile();

echo "\n2. Menambahkan Konten ke Koleksi Pengguna...\n";
$user->addMediaToCollection($anime1); // Menambahkan Attack on Titan
$user->addMediaToCollection($anime2); // Menambahkan Frieren
$user->addMediaToCollection($manga1); // Menambahkan One Piece

echo "   • Berhasil menambahkan [{$anime1->getTitle()}] ke Watchlist.\n";
echo "   • Berhasil menambahkan [{$anime2->getTitle()}] ke Watchlist.\n";
echo "   • Berhasil menambahkan [{$manga1->getTitle()}] ke Reading List.\n";

echo "\n3. Menampilkan Seluruh Isi Koleksi Pengguna:\n\n";
$userCollection = $user->getCollection();

printf(
    "   +-----+--------+------------------------------------+--------------------------+---------+\n" .
    "   | %-3s | %-6s | %-34s | %-24s | %-7s |\n" .
    "   +-----+--------+------------------------------------+--------------------------+---------+\n",
    "No", "ID", "Judul Koleksi", "Tipe Media", "Rating"
);

$no = 1;
foreach ($userCollection as $mediaItem) {
    printf(
        "   | %-3d | %-6s | %-34s | %-24s | ⭐ %-4.1f |\n",
        $no++,
        $mediaItem->getId(),
        mb_strimwidth($mediaItem->getTitle(), 0, 34, "..."),
        $mediaItem->getType(),
        $mediaItem->getRating()
    );
}
echo "   +-----+--------+------------------------------------+--------------------------+---------+\n";
echo "   Total Konten Tersimpan: " . count($userCollection) . " item.\n";

// ============================================================================
// PENUTUP SIMULASI
// ============================================================================
printDivider("Simulasi Selesai - Seluruh Ketentuan Modul Terpenuhi");
echo "✅ Minimal 3 Classes: Media (Abstract), Anime, Manga, User, FlipPlayLibrary (Total: 5 Class)\n";
echo "✅ Constructor (__construct) implemented\n";
echo "✅ Properties & Methods with Encapsulation (private, protected, public)\n";
echo "✅ Inheritance & Polymorphism implemented (Media -> Anime & Manga)\n";
echo "✅ Namespaces implemented (FlipPlay\\Models & FlipPlay\\Services)\n";
echo "✅ Type Hinting & Return Type Declarations implemented\n";
echo "✅ Entry point: index.php successfully executed!\n";
echo str_repeat("=", 75) . "\n\n";
