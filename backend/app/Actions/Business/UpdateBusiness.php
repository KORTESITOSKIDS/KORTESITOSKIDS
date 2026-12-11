<?php

namespace App\Actions\Business;

use App\Models\Business;
use App\Models\User;

class UpdateBusiness
{
    /**
     * Saves the business data and records who edited it last.
     */
    public function handle(User $editor, array $data): Business
    {
        $business = Business::current();
        $business->fill($data);
        $business->editor()->associate($editor);
        $business->save();

        return $business;
    }
}
