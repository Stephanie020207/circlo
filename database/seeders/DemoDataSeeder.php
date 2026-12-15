<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ItemListing;
use App\Models\ListingPhoto;
use App\Models\ListingType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Mock data for Circlo. Safe to rerun; seeded placeholder photos are upgraded without replacing uploads.
 *
 *   php artisan db:seed --class=DemoDataSeeder
 *
 * Every demo account uses the password: password123
 */
class DemoDataSeeder extends Seeder
{
    // Set to false if saving the bytea photos gives an error; listings are then created without photos.
    private bool $withPhotos = true;

    // Tiny solid-colour PNGs used as placeholder photos (the UI stretches them to fill the card).
    private array $photoColors = [
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGNIbjkCAAL5AayHWMGvAAAAAElFTkSuQmCC',
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGOIW7UAAAMSAamdrRLYAAAAAElFTkSuQmCC',
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGN4sCoAAARIAduOlm1vAAAAAElFTkSuQmCC',
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGM4l9cEAAPMAb8MuzKMAAAAAElFTkSuQmCC',
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGOYVnECAAN+AdcpgjGUAAAAAElFTkSuQmCC',
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGPI21IBAAMuAZv4+ZJNAAAAAElFTkSuQmCC',
    ];

    public function run(): void
    {
        $this->seedLookups();

        $password = Hash::make('password123');

        $users = [
            // email => [name, student_id, role]
            'admin@circlo.test' => ['Rina Admin', null, 'admin'],
            'alya@student.test' => ['Alya Putri', '5026240001', 'student'],
            'budi@student.test' => ['Budi Santoso', '5026240002', 'student'],
            'dewi@student.test' => ['Dewi Lestari', '5026240003', 'student'],
            'rizky@student.test' => ['Rizky Aditya', '5026240004', 'student'],
            'sari@student.test' => ['Sari Maharani', '5026240005', 'student'],
            'andi@student.test' => ['Andi Pratama', '5026240006', 'student'],
            'tono@student.test' => ['Tono Wijaya', '5026240007', 'student'],
        ];

        $ids = [];
        foreach ($users as $email => [$name, $studentId, $role]) {
            $user = User::where('email', $email)->first() ?? User::forceCreate([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'student_id' => $studentId,
                'role' => $role,
                'campus_pickup_point' => 'Campus Library',
                'about' => $role === 'student' ? 'Happy to lend things out to fellow students.' : null,
            ]);
            $ids[$email] = $user->id;
        }

        // owner email, item name, category, type, condition, price per day, pickup, availability, description, photo file
        $items = [
            ['budi@student.test',  'Macbook Air M1', 'Electronics', 'Renting', 'Like new', 50000, 'Campus Library', 'Available', '8GB RAM, 256GB SSD. Comes with charger and sleeve. Great for design and coding classes.', 'macbook-air-m1.jpg'],
            ['dewi@student.test',  'Textbook Calculus', 'Books', 'Lending', 'Good', 0, 'Faculty of Mathematics lobby', 'Available', 'Calculus textbook, 8th edition. A few pencil notes inside, nothing that gets in the way.', 'textbook-calculus.jpg'],
            ['rizky@student.test', 'Canon EOS Camera', 'Electronics', 'Renting', 'Good', 75000, 'Department building lobby', 'Booked', 'DSLR with 18-55mm lens, battery, and a camera bag. Please handle with care.', 'canon-eos-camera.jpg'],
            ['sari@student.test',  'Camping Tent (4 persons)', 'Equipment', 'Renting', 'Good', 40000, 'Dormitory gate', 'Available', 'Waterproof dome tent, easy to set up. Poles and pegs included.', 'camping-tent.jpg'],
            ['andi@student.test',  'Jacket Hoodie', 'Fashion', 'Sharing', 'Like new', 0, 'Student center', 'Available', 'Size L hoodie, warm and clean. Free to borrow for events or cold lab days.', 'jacket-hoodie.jpg'],
            ['tono@student.test',  'Road Bike', 'Sports', 'Renting', 'Fair', 60000, 'Sports hall parking', 'Booked', '21-speed road bike. Brakes recently serviced. Helmet not included.', 'road-bike.jpg'],
            ['dewi@student.test',  'Scientific Calculator Casio fx-991', 'Electronics', 'Lending', 'Good', 0, 'Campus Library', 'Available', 'Allowed in most exams. Batteries are fresh.', 'casio-calculator.jpg'],
            ['sari@student.test',  'Formal Blazer (size M)', 'Fashion', 'Renting', 'Like new', 25000, 'Student center', 'Available', 'Black blazer, perfect for presentations, interviews, and formal events.', 'formal-blazer.jpg'],
            ['andi@student.test',  'Badminton Racket Set', 'Sports', 'Lending', 'Good', 0, 'Sports hall', 'Available', 'Two rackets and three shuttlecocks.', 'badminton-racket-set.jpg'],
            ['budi@student.test',  'Data Structures Textbook', 'Books', 'Sharing', 'Good', 0, 'Faculty lobby', 'Available', 'Free to borrow. Please return it before the semester ends.', 'data-structures-textbook.jpg'],
            ['rizky@student.test', 'Portable Projector', 'Electronics', 'Renting', 'Like new', 80000, 'Department office', 'Available', 'Mini HDMI projector with a small tripod. Handy for group presentations.', 'portable-projector.jpg'],
            ['alya@student.test',  'Phone Tripod', 'Equipment', 'Lending', 'Like new', 0, 'Campus Library', 'Available', 'Adjustable tripod with a Bluetooth shutter remote.', 'phone-tripod.jpg'],
            ['alya@student.test',  'Yoga Mat', 'Sports', 'Sharing', 'New', 0, 'Campus Library', 'Available', 'Never used. Free to borrow.', 'yoga-mat.jpg'],
        ];

        foreach ($items as $i => [$email, $name, $category, $type, $condition, $price, $pickup, $availability, $description, $photoFile]) {
            $listing = ItemListing::where('owner_id', $ids[$email])->where('item_name', $name)->first()
                ?? ItemListing::forceCreate([
                    'owner_id' => $ids[$email],
                    'category_id' => Category::where('category_name', $category)->value('id'),
                    'listing_type_id' => ListingType::where('type_name', $type)->value('id'),
                    'item_name' => $name,
                    'description' => $description,
                    'condition' => $condition,
                    'price_per_day' => $price,
                    'pickup_location' => $pickup,
                    'availability' => $availability,
                    'listing_status' => 'Published',
                ]);

            if ($this->withPhotos) {
                $photoPath = database_path('seeders/demo-photos/'.$photoFile);
                $existingPhotos = $listing->photos()->get();

                if ($existingPhotos->isEmpty()) {
                    $photoBytes = is_file($photoPath)
                        ? $this->loadPhoto($photoPath)
                        : $this->placeholderPhotoBytes($i);

                    $this->addPhoto($listing, $photoBytes);
                } elseif (is_file($photoPath) && $existingPhotos->every(function (ListingPhoto $photo): bool {
                    $photoBytes = $this->readStoredPhoto($photo->photo);

                    return $photoBytes !== null && $this->isPlaceholderPhoto($photoBytes);
                })) {
                    $photoBytes = $this->loadPhoto($photoPath);

                    DB::transaction(function () use ($listing, $photoBytes): void {
                        $listing->photos()->delete();
                        $this->addPhoto($listing, $photoBytes);
                    });
                }
            }
        }
    }

    private function seedLookups(): void
    {
        DB::table('listing_types')->updateOrInsert(['type_name' => 'Sharing'], ['is_free' => true]);
        DB::table('listing_types')->updateOrInsert(['type_name' => 'Lending'], ['max_loan_days' => 14]);
        DB::table('listing_types')->updateOrInsert(['type_name' => 'Renting'], ['min_rental_days' => 1]);

        foreach (['Books', 'Electronics', 'Fashion', 'Sports', 'Equipment'] as $category) {
            DB::table('categories')->updateOrInsert(['category_name' => $category], ['description' => null]);
        }
    }

    private function addPhoto(ItemListing $listing, string $photoBytes): void
    {
        $stream = fopen('php://memory', 'r+b');

        if ($stream === false) {
            throw new RuntimeException('Unable to create an image stream for a demo listing.');
        }

        try {
            if (fwrite($stream, $photoBytes) !== strlen($photoBytes) || ! rewind($stream)) {
                throw new RuntimeException('Unable to prepare image bytes for a demo listing.');
            }

            $listing->photos()->create(['photo' => $stream]);
        } finally {
            fclose($stream);
        }
    }

    private function loadPhoto(string $path): string
    {
        $photoBytes = file_get_contents($path);

        if ($photoBytes === false || $photoBytes === '') {
            throw new RuntimeException("Unable to read demo photo: {$path}");
        }

        return $photoBytes;
    }

    private function placeholderPhotoBytes(int $index): string
    {
        return $this->decodePlaceholderPhoto($this->photoColors[$index % count($this->photoColors)]);
    }

    private function isPlaceholderPhoto(string $photoBytes): bool
    {
        if (strlen($photoBytes) >= 1024) {
            return false;
        }

        foreach ($this->photoColors as $photoColor) {
            if (hash_equals($this->decodePlaceholderPhoto($photoColor), $photoBytes)) {
                return true;
            }
        }

        return false;
    }

    private function decodePlaceholderPhoto(string $base64): string
    {
        $photoBytes = base64_decode($base64, true);

        if ($photoBytes === false) {
            throw new RuntimeException('Unable to decode a demo placeholder image.');
        }

        return $photoBytes;
    }

    private function readStoredPhoto(mixed $photo): ?string
    {
        if (is_string($photo)) {
            return $photo;
        }

        if (! is_resource($photo)) {
            return null;
        }

        if (! rewind($photo)) {
            throw new RuntimeException('Unable to read an existing listing photo stream.');
        }

        $photoBytes = stream_get_contents($photo);

        if ($photoBytes === false) {
            throw new RuntimeException('Unable to read an existing listing photo stream.');
        }

        return $photoBytes;
    }
}
