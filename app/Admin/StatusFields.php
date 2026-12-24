<?php

namespace App\Admin;

use App\Repairs\Stage;

/** The form of a status. */
class StatusFields
{
    /** @return list<Field> */
    public static function all(): array
    {
        $stages = [];

        foreach (Stage::values() as $stage) {
            $stages[$stage] = "admin.stages.{$stage}";
        }

        return [
            Field::translated('name', required: true, max: 60),
            Field::select('stage', $stages, Stage::Received->value),
            Field::swatch('color', '#64748b'),
            Field::translated('customer_text', 'textarea', max: 500),
            Field::translated('message', 'textarea', max: 1000),
            Field::toggle('active'),
        ];
    }
}
