<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Converted before touching the table: a phone it can't read stops the migration without changes.
        $phones = DB::table('businesses')->pluck('phone', 'id')->map(fn (string $phone) => $this->parse($phone));

        Schema::table('businesses', function (Blueprint $table) {
            $table->foreignId('phone_country_id')->nullable()->constrained('countries')->restrictOnDelete();
        });

        foreach ($phones as $id => [$countryId, $number]) {
            DB::table('businesses')->where('id', $id)->update(['phone_country_id' => $countryId, 'phone' => $number]);
        }

        Schema::table('businesses', function (Blueprint $table) {
            $table->unsignedBigInteger('phone_country_id')->nullable(false)->change();
            $table->string('phone', 15)->change();
        });
    }

    public function down(): void
    {
        $phones = DB::table('businesses')
            ->join('countries', 'countries.id', '=', 'businesses.phone_country_id')
            ->get(['businesses.id', 'businesses.phone', 'countries.iso_code', 'countries.dial_code']);

        Schema::table('businesses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('phone_country_id');
            $table->string('phone', 20)->change();
        });

        foreach ($phones as $row) {
            DB::table('businesses')->where('id', $row->id)->update(['phone' => $this->freeText($row)]);
        }
    }

    // "304 450 5010" -> Colombia + "3044505010"; "+58 412 123 4567" -> Venezuela + "4121234567".
    private function parse(string $phone): array
    {
        $countries = DB::table('countries')->get(['id', 'iso_code', 'dial_code', 'min_digits', 'max_digits']);
        $international = preg_match('/^\s*(\+|00)/', $phone) === 1;
        $digits = preg_replace('/\D/', '', preg_replace('/^\s*00/', '', $phone));
        $code = fn ($country) => ltrim($country->dial_code, '+');

        // Without "+" or "00" the number is from Colombia, where the business is.
        $options = $international
            ? $countries->filter(fn ($country) => str_starts_with($digits, $code($country)))
                ->map(fn ($country) => [$country, substr($digits, strlen($code($country)))])
            : $countries->where('iso_code', 'CO')->map(fn ($country) => [$country, $digits]);

        $match = $options->first(fn ($option) => strlen($option[1]) >= $option[0]->min_digits && strlen($option[1]) <= $option[0]->max_digits);

        if (! $match) {
            throw new RuntimeException("No se entiende el teléfono del negocio («{$phone}»). Corrígelo y vuelve a migrar.");
        }

        return [$match[0]->id, $match[1]];
    }

    // Back to the free text it was: "304 450 5010" in Colombia, "+58 4121234567" elsewhere.
    private function freeText(object $row): string
    {
        return $row->iso_code === 'CO' && strlen($row->phone) === 10
            ? substr($row->phone, 0, 3).' '.substr($row->phone, 3, 3).' '.substr($row->phone, 6)
            : "{$row->dial_code} {$row->phone}";
    }
};
