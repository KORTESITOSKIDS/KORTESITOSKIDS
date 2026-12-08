<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('address');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('google_place_id')->nullable();
            $table->text('hours');
            $table->string('phone', 20);
            $table->string('whatsapp', 20);
            $table->string('instagram', 50)->nullable();
            $table->string('tiktok', 50)->nullable();
            $table->string('facebook_url')->nullable();
            $table->text('description');
            $table->text('mission');
            $table->text('vision');
            $table->boolean('assets')->default(true);
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        // Single row: the owner still has to confirm the description, mission, vision and holiday hours.
        DB::table('businesses')->insert([
            'address' => 'Cra. 80 #10a-10, Cali, Valle del Cauca',
            'latitude' => 3.386705,
            'longitude' => -76.5405061,
            'google_place_id' => 'ChIJT9dRqV2hMI4Rm1NtmoBK7JM',
            'hours' => "Lunes a sábado: 9:00 am a 7:00 pm\nDomingos: 9:00 am a 5:00 pm\nFestivos: por confirmar",
            'phone' => '304 450 5010',
            'whatsapp' => '573044505010',
            'instagram' => 'kortesitoskidspeluqueria',
            'tiktok' => 'kortesitoskids1',
            'facebook_url' => 'https://www.facebook.com/profile.php?id=100078459033698',
            'description' => 'Peluquería para niños con servicios también para adultos. Un lugar alegre donde los más pequeños disfrutan su corte.',
            'mission' => 'Brindar cortes y cuidado del cabello a niños y adultos en un espacio alegre y seguro, con paciencia, puntualidad y precios claros, para que cada visita sea una experiencia feliz para toda la familia.',
            'vision' => 'Ser la peluquería infantil de referencia en Cali, reconocida por la confianza de las familias, la calidad de su equipo y una atención cercana y moderna.',
            'assets' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
