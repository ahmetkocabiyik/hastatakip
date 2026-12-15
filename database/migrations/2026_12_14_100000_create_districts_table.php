<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });

        $this->seedTurkishDistricts();
    }

    /**
     * Türkiye'nin 81 ili ve 973 ilçesini ekler.
     * Mevcut şehirler isimle eşleştirilir, olmayan iller oluşturulur.
     */
    private function seedTurkishDistricts(): void
    {
        $data = json_decode(file_get_contents(database_path('data/turkiye_il_ilce.json')), true);

        // Eski kayıtlarda kısaltılmış isimle tutulan iller
        $aliases = ['AFYON' => 'AFYONKARAHİSAR'];

        $normalize = fn (string $name): string => mb_strtoupper(
            str_replace(['i', 'ı'], ['İ', 'I'], trim($name)),
            'UTF-8'
        );

        $existing = [];
        foreach (DB::table('cities')->get(['id', 'name']) as $city) {
            $name = $normalize($city->name);
            $existing[$aliases[$name] ?? $name] ??= $city->id;
        }

        $now = now();

        foreach ($data as $province => $districts) {
            $cityId = $existing[$province] ?? DB::table('cities')->insertGetId([
                'name' => $province,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('districts')->insert(array_map(fn (string $district) => [
                'city_id' => $cityId,
                'name' => $district,
                'created_at' => $now,
                'updated_at' => $now,
            ], $districts));
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('districts');
    }
};
