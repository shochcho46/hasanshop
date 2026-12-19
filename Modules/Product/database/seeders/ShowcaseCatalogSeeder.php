<?php

namespace Modules\Product\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Category\Models\Category;
use Modules\Category\Services\CategoryService;
use Modules\Product\Models\Product;
use Modules\Product\Services\ProductService;
use RuntimeException;
use Throwable;

/**
 * Showcase catalog: 2 categories x 5 products with real photos (Unsplash License, see
 * images/CREDITS.md), full descriptions, prices, stock and a main image + 2 gallery images each.
 *
 * Everything is created through CategoryService / ProductService, so the initial stock movements
 * and media conversions happen exactly as for admin-created products. Images are read from
 * images/<category-slug>/ next to this file (no network at seed time). Idempotent: a category or
 * product whose slug already exists (including soft-deleted rows) is skipped.
 *
 * Bangla i18n: new rows get the Bangla texts from ShowcaseBanglaSeeder::content(), and that seeder
 * runs at the end to fill the Bangla fields of rows seeded earlier (only fields that are empty).
 *
 * Not called by any other seeder; run it explicitly:
 *   php artisan db:seed --class="Modules\Product\Database\Seeders\ShowcaseCatalogSeeder"
 * then `php artisan queue:work --stop-when-empty` to generate the queued webp conversions.
 */
class ShowcaseCatalogSeeder extends Seeder
{
    /** @var array<int, string> temp copies to clean up */
    private array $temporary = [];

    public function run(): void
    {
        $categories = app(CategoryService::class);
        $products = app(ProductService::class);

        $this->assertMediaDiskUsable();

        // Bangla i18n: optional Bangla name / short description / description, keyed by slug.
        $bangla = ShowcaseBanglaSeeder::content();

        try {
            foreach (self::catalog() as $sort => $definition) {
                $slug = Str::slug($definition['name']);

                $category = Category::withTrashed()->where('slug', $slug)->first();

                if (! $category) {
                    $category = $categories->create([
                        'name' => $definition['name'],
                        'slug' => $slug,
                        'description' => $definition['description'],
                        ...($bangla['categories'][$slug] ?? []),
                        'is_active' => true,
                        'sort_order' => $sort + 1,
                    ], $this->upload($slug, 'category.jpg'));
                }

                foreach ($definition['products'] as $item) {
                    $productSlug = Str::slug($item['name']);

                    if (Product::withTrashed()->where('slug', $productSlug)->exists()) {
                        continue;
                    }

                    $products->create(
                        [
                            'category_id' => $category->id,
                            'name' => $item['name'],
                            'slug' => $productSlug,
                            'sku' => $item['sku'],
                            'short_description' => $item['short'],
                            'description' => implode("\n\n", $item['description']),
                            'regular_price' => $item['regular'],
                            'selling_price' => $item['selling'],
                            'cost_price' => $item['cost'],
                            'track_stock' => true,
                            'stock_quantity' => $item['stock'],
                            'is_active' => true,
                            'is_featured' => $item['featured'],
                            ...($bangla['products'][$productSlug] ?? []),
                        ],
                        $this->upload($slug, "{$productSlug}-main.jpg"),
                        [
                            $this->upload($slug, "{$productSlug}-1.jpg"),
                            $this->upload($slug, "{$productSlug}-2.jpg"),
                        ],
                    );
                }
            }
        } finally {
            foreach ($this->temporary as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        }

        // Rows seeded before the Bangla columns existed get their (still empty) Bangla fields filled.
        $this->call(ShowcaseBanglaSeeder::class);
    }

    /**
     * Fail before writing any row when the media-library disk cannot be used (for example
     * MEDIA_DISK=s3 without the S3 Flysystem adapter installed), so a run never leaves half a catalog.
     */
    private function assertMediaDiskUsable(): void
    {
        $disk = (string) config('media-library.disk_name');

        try {
            Storage::disk($disk);
        } catch (Throwable $e) {
            throw new RuntimeException("The media-library disk [{$disk}] is not usable ({$e->getMessage()}). Set MEDIA_DISK=public in .env (the project's media disk) and run the seeder again.", previous: $e);
        }
    }

    /**
     * Copy the bundled image to a temp file (the media library moves its source) and wrap it as an upload.
     */
    private function upload(string $categorySlug, string $file): UploadedFile
    {
        $source = self::imagePath($categorySlug.'/'.$file);

        if (! is_file($source)) {
            throw new RuntimeException("Showcase image missing: {$source}");
        }

        $copy = tempnam(sys_get_temp_dir(), 'showcase_');

        if ($copy === false || ! copy($source, $copy)) {
            throw new RuntimeException("Could not copy showcase image: {$source}");
        }

        $this->temporary[] = $copy;

        return new UploadedFile($copy, $file, 'image/jpeg', null, true);
    }

    public static function imagePath(string $relative = ''): string
    {
        return __DIR__.'/images'.($relative !== '' ? '/'.$relative : '');
    }

    /**
     * @return array<int, array{name: string, description: string, products: array<int, array<string, mixed>>}>
     */
    public static function catalog(): array
    {
        return [
            [
                'name' => 'Smart Gadgets',
                'description' => 'Everyday tech that makes life smoother: true-wireless earbuds, smartwatches, power banks, portable speakers and keyboards. Every gadget is checked before dispatch and comes with a 7-day replacement warranty.',
                'products' => [
                    [
                        'name' => 'Aurora Buds Pro ANC Wireless Earbuds',
                        'sku' => 'SG-001',
                        'regular' => '4500.00', 'selling' => '3490.00', 'cost' => '2300.00',
                        'stock' => 42, 'featured' => true,
                        'short' => 'Active noise cancelling true-wireless earbuds with Bluetooth 5.3, 30-hour total battery and a pocket-size charging case.',
                        'description' => [
                            'Aurora Buds Pro block out the noise of a busy Dhaka street, a crowded bus or the office AC with hybrid active noise cancellation (up to 35 dB). Switch to transparency mode with a long-press when you need to hear an announcement or talk to someone, without taking the buds out.',
                            'Each bud has a 10 mm dynamic driver tuned for clear vocals and punchy bass. Bluetooth 5.3 keeps the connection stable and low-latency for videos and casual gaming, and the buds pair automatically as soon as you open the case.',
                            'You get about 7 hours of playback per charge and 30 hours in total with the case. Ten minutes of charging over USB-C gives roughly 2 hours of music. The buds are IPX4 sweat and splash resistant, so they are safe for the gym and light rain.',
                            'In the box: earbuds, charging case, USB-C cable, three sizes of silicone ear tips (S/M/L) and a user guide. Warranty: 7-day replacement for manufacturing defects.',
                        ],
                    ],
                    [
                        'name' => 'Pulse Fit Smartwatch S2',
                        'sku' => 'SG-002',
                        'regular' => '6500.00', 'selling' => '5290.00', 'cost' => '3600.00',
                        'stock' => 18, 'featured' => true,
                        'short' => '1.9-inch AMOLED smartwatch with Bluetooth calling, heart-rate and SpO2 tracking, 100+ sport modes and up to 7 days of battery.',
                        'description' => [
                            'The Pulse Fit S2 puts a bright 1.9-inch AMOLED display on your wrist that stays readable in direct sunlight. Choose from more than 150 watch faces in the companion app, or set your own photo as the background.',
                            'Take and make calls straight from the watch over Bluetooth with the built-in mic and speaker, and see notifications from WhatsApp, Messenger, SMS and your calendar at a glance. Quick replies and music controls work with both Android and iPhone.',
                            'Health tracking covers 24-hour heart rate, blood oxygen (SpO2), sleep stages, stress and steps, with more than 100 sport modes for walking, running, cycling and cricket. The watch is IP68 dust and water resistant for workouts and handwashing.',
                            'A full charge takes about 2 hours on the magnetic charger and lasts up to 7 days of typical use (3 days with heavy calling). In the box: watch, silicone strap, magnetic charging cable and a user guide.',
                        ],
                    ],
                    [
                        'name' => 'VoltMax 20000mAh Power Bank',
                        'sku' => 'SG-003',
                        'regular' => '2800.00', 'selling' => '2800.00', 'cost' => '1650.00',
                        'stock' => 60, 'featured' => false,
                        'short' => '20000mAh power bank with 22.5W fast charging, USB-C PD input/output and two USB-A ports: charge three devices at once.',
                        'description' => [
                            'VoltMax keeps your phone alive through load-shedding, long trips and back-to-back days. Its 20000mAh lithium-polymer cells charge a typical smartphone four to five times, or a tablet about twice.',
                            'The USB-C port supports Power Delivery up to 20W and the two USB-A ports support Quick Charge up to 22.5W, so a compatible phone reaches around 50% in 30 minutes. You can charge three devices at the same time.',
                            'The power bank itself recharges in about 5 hours through the USB-C port with an 18W or faster charger. Four LED dots show the remaining charge, and built-in protection guards against over-charge, over-current, short circuit and overheating.',
                            'Slim aluminium-alloy body, airline-safe capacity for carry-on luggage. In the box: power bank and a USB-A to USB-C cable.',
                        ],
                    ],
                    [
                        'name' => 'BassDrum Portable Bluetooth Speaker',
                        'sku' => 'SG-004',
                        'regular' => '3900.00', 'selling' => '3250.00', 'cost' => '2150.00',
                        'stock' => 4, 'featured' => false,
                        'short' => 'Waterproof IPX7 portable speaker with deep 20W stereo sound, 12-hour battery and a strap for carrying anywhere.',
                        'description' => [
                            'BassDrum packs two full-range drivers and a passive bass radiator into a rugged cylinder the size of a water bottle, for 20W of room-filling stereo sound with a surprisingly deep low end.',
                            'It is IPX7 waterproof, so rooftop parties, picnics and the occasional rain shower are no problem. The fabric grille and rubber end caps protect it from bumps, and the built-in strap hooks onto a bag or bike handle.',
                            'Bluetooth 5.3 connects from up to 10 metres away, and you can pair two BassDrum speakers for true stereo. The built-in microphone also works as a hands-free speakerphone for calls.',
                            'Up to 12 hours of playback at medium volume; recharge in about 3 hours over USB-C. In the box: speaker, USB-C charging cable and a user guide.',
                        ],
                    ],
                    [
                        'name' => 'KeyForge 75% Mechanical Keyboard',
                        'sku' => 'SG-005',
                        'regular' => '7200.00', 'selling' => '6490.00', 'cost' => '4500.00',
                        'stock' => 12, 'featured' => false,
                        'short' => 'Compact 75% hot-swappable mechanical keyboard with tactile brown switches, PBT keycaps, white backlight and Bluetooth + wired modes.',
                        'description' => [
                            'KeyForge fits a full set of arrow and function keys into a compact 75% layout, freeing up desk space for your mouse while keeping every key you need for coding, writing and gaming.',
                            'Tactile brown switches give a satisfying bump without the loud click, and the hot-swap sockets let you change switches later without soldering. Double-shot PBT keycaps resist shine and the printed legends never wear off.',
                            'Connect over Bluetooth 5.1 to up to three devices (laptop, tablet, phone) and switch between them with a key combination, or plug in the USB-C cable for a lag-free wired connection. It works with Windows, macOS and Android.',
                            'A 4000mAh battery lasts around two weeks with the backlight off. In the box: keyboard, braided USB-C cable, keycap and switch puller, and a user guide.',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Urban Fashion',
                'description' => 'Street-ready essentials for everyday style: denim, sneakers, bags, sunglasses and hoodies. Easy exchange within 7 days if the size is not right.',
                'products' => [
                    [
                        'name' => 'Raw Indigo Denim Jacket',
                        'sku' => 'UF-001',
                        'regular' => '3800.00', 'selling' => '2990.00', 'cost' => '1700.00',
                        'stock' => 25, 'featured' => true,
                        'short' => 'Classic trucker-style denim jacket in deep indigo, 100% cotton 13oz denim with a soft corduroy collar.',
                        'description' => [
                            'A wardrobe staple that only gets better with age. This trucker jacket is cut from 13oz 100% cotton denim in a deep raw indigo that fades naturally with wear, so every jacket ends up uniquely yours.',
                            'Details include a brown corduroy collar, two chest flap pockets, two side hand pockets, metal shank buttons and adjustable button tabs at the waist. The regular fit leaves room for a hoodie underneath in winter.',
                            'Available in M, L, XL and XXL. Size guide (chest): M 40 in, L 42 in, XL 44 in, XXL 46 in. If you are between sizes, choose the larger one for layering.',
                            'Care: wash inside-out in cold water with similar colours and dry in the shade. The first few washes may release some indigo dye; this is normal for raw denim.',
                        ],
                    ],
                    [
                        'name' => 'Cloudstep White Leather Sneakers',
                        'sku' => 'UF-002',
                        'regular' => '4200.00', 'selling' => '4200.00', 'cost' => '2500.00',
                        'stock' => 30, 'featured' => false,
                        'short' => 'Clean all-white low-top sneakers with a synthetic-leather upper, cushioned insole and a non-slip rubber sole.',
                        'description' => [
                            'Cloudstep is the white sneaker that goes with everything: jeans, chinos, joggers or a panjabi on a casual day. The minimal low-top design has perforated side panels for airflow and a padded collar for comfort around the ankle.',
                            'The upper is made of easy-clean synthetic leather that wipes clean with a damp cloth. Inside, a removable memory-foam insole cushions every step, so they are comfortable for a full day on your feet.',
                            'A stitched rubber cupsole gives a solid grip on wet floors and pavements and lasts much longer than glued soles.',
                            'Available in sizes 39 to 44 (EU). They run true to size; if you have wide feet, take one size up. Exchange within 7 days if unworn.',
                        ],
                    ],
                    [
                        'name' => 'Heritage Leather Backpack',
                        'sku' => 'UF-003',
                        'regular' => '5500.00', 'selling' => '4690.00', 'cost' => '2900.00',
                        'stock' => 9, 'featured' => false,
                        'short' => 'Full-grain brown leather backpack with a padded 15.6-inch laptop sleeve and plenty of pockets for daily commuting.',
                        'description' => [
                            'Handmade from full-grain cowhide leather, the Heritage backpack develops a rich patina over the years. It looks just as right at the office as it does on a weekend trip to Sylhet or Cox\'s Bazar.',
                            'The main compartment holds a padded sleeve for laptops up to 15.6 inches, plus room for a jacket, lunch box and documents. A zipped front pocket keeps your phone, keys and charger organised, and two side pockets fit a water bottle or umbrella.',
                            'Padded, adjustable shoulder straps and a padded back panel keep heavier loads comfortable. Solid brass zips and riveted stress points are built to last.',
                            'Dimensions: 42 x 30 x 14 cm, capacity about 18 litres, weight 1.3 kg. Natural leather can show small marks and colour variation; these are signs of genuine leather, not defects.',
                        ],
                    ],
                    [
                        'name' => 'Classic Polarized Wayfarer Sunglasses',
                        'sku' => 'UF-004',
                        'regular' => '1800.00', 'selling' => '1290.00', 'cost' => '550.00',
                        'stock' => 48, 'featured' => false,
                        'short' => 'Timeless black wayfarer sunglasses with polarized UV400 lenses that cut glare on the road and by the water.',
                        'description' => [
                            'The wayfarer shape suits almost every face, and this classic black frame works with both casual and formal outfits. It is a reliable everyday pair for riding, driving or a day at the beach.',
                            'Polarized lenses cut glare from roads, car windscreens and water, and UV400 protection blocks 100% of UVA and UVB rays to protect your eyes in the strong Bangladeshi sun.',
                            'The lightweight acetate frame and reinforced metal hinges are comfortable for all-day wear and hold their shape over time.',
                            'Lens width 52 mm, bridge 18 mm, temple length 145 mm. In the box: sunglasses, hard protective case and a microfibre cleaning cloth.',
                        ],
                    ],
                    [
                        'name' => 'Essential Fleece Pullover Hoodie',
                        'sku' => 'UF-005',
                        'regular' => '2200.00', 'selling' => '2200.00', 'cost' => '1100.00',
                        'stock' => 35, 'featured' => false,
                        'short' => 'Soft heather-grey pullover hoodie in brushed cotton fleece with a lined hood and front kangaroo pocket.',
                        'description' => [
                            'The Essential hoodie is the one you will reach for every winter evening. It is made from a 320 GSM cotton-polyester fleece that is brushed on the inside for warmth without bulk.',
                            'Features include a double-layer hood with flat drawcords, a roomy kangaroo pocket, and ribbed cuffs and hem that keep their shape wash after wash.',
                            'Relaxed, unisex fit. Sizes M to XXL (chest): M 42 in, L 44 in, XL 46 in, XXL 48 in. Choose your usual size for a relaxed fit, or one size down for a closer fit.',
                            'Care: machine wash cold inside-out, do not bleach, tumble dry low or dry in the shade. Pre-shrunk fabric keeps its size after washing.',
                        ],
                    ],
                ],
            ],
        ];
    }
}
