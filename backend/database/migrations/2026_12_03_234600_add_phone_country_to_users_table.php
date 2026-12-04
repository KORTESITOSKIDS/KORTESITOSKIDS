<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Longest dial codes first, so +593 is not read as another code.
        $countries = DB::table('countries')->get(['id', 'dial_code'])
            ->sortByDesc(fn (object $country) => strlen($country->dial_code));

        // Every phone is checked before the table changes, so an unknown code leaves nothing half done.
        $phones = DB::table('users')->whereNotNull('phone')->get(['id', 'phone'])
            ->map(function (object $user) use ($countries) {
                $phone = preg_replace('/[^\d+]/', '', $user->phone);
                $country = $countries->first(fn (object $country) => str_starts_with($phone, $country->dial_code));

                if (! $country) {
                    throw new RuntimeException("Unknown dial code in the phone of user {$user->id}.");
                }

                return [$user->id, $country->id, substr($phone, strlen($country->dial_code))];
            });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('phone_country_id')->nullable()->constrained('countries')->restrictOnDelete();
        });

        foreach ($phones as [$userId, $countryId, $number]) {
            DB::table('users')->where('id', $userId)->update(['phone_country_id' => $countryId, 'phone' => $number]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 15)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->change();
        });

        $dialCodes = DB::table('countries')->pluck('dial_code', 'id');

        foreach (DB::table('users')->whereNotNull('phone_country_id')->get(['id', 'phone', 'phone_country_id']) as $user) {
            DB::table('users')->where('id', $user->id)->update([
                'phone' => $dialCodes[$user->phone_country_id].$user->phone,
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('phone_country_id');
        });
    }
};
