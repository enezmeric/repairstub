<?php

namespace App\Http\Controllers;

use App\Models\Status;
use App\Support\Color;
use Illuminate\Http\Response;

/** The shop's colours as a small stylesheet, because inline styles are not allowed. */
class ThemeController extends Controller
{
    public function __invoke(): Response
    {
        $brand = setting('brand_color');
        $brand = Color::isHex($brand) ? $brand : '#1f5f4a';

        $css = sprintf(
            ":root { --brand: %s; --brand-strong: %s; --brand-wash: %s; }\n",
            $brand,
            Color::mix($brand, '#000000', .3),
            Color::mix($brand, '#ffffff', .92),
        );

        foreach (Status::query()->ordered()->get(['id', 'color']) as $status) {
            if (Color::isHex($status->color)) {
                $css .= ".status-{$status->id} { --status: {$status->color}; }\n";
            }
        }

        return response($css)->withHeaders(['Content-Type' => 'text/css; charset=UTF-8', 'Cache-Control' => 'no-cache']);
    }
}
