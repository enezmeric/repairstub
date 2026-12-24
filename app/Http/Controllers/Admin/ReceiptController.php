<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Repair;
use App\Repairs\QrCode;
use App\Repairs\TrackingLink;
use App\Support\Locales;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The receipt of a job, printed with the browser. The paper is in the customer's language,
 * the buttons around it stay in the panel's. The lock code and the internal note are never on it.
 */
class ReceiptController extends Controller
{
    private const PAPERS = ['a4', '80'];

    /** Longer texts are cut, so that both copies stay on one sheet. */
    private const FAULT_LENGTH = 300;

    private const ACCESSORIES_LENGTH = 160;

    public function __invoke(Request $request, Repair $repair, QrCode $qr): View
    {
        $paper = $request->query('paper');
        $paper = in_array($paper, self::PAPERS, true) ? $paper : (string) setting('receipt_paper', 'a4');
        $language = $request->query('lang');
        $language = in_array($language, Locales::codes(), true) ? $language : $repair->locale;
        $panel = app()->getLocale();

        $repair->load(['customer', 'device']);

        // From here on texts, dates, amounts and the shop's settings follow the paper.
        app()->setLocale($language);
        Carbon::setLocale($language);

        $link = TrackingLink::for($repair, $language);
        $fault = Str::squish($repair->fault);
        $terms = trim((string) preg_replace('/\R\s*\R+/u', "\n", (string) setting('receipt_terms')));

        return view('admin.receipt.show', [
            'repair' => $repair,
            'paper' => $paper,
            'language' => $language,
            'panel' => $panel,
            'link' => $link,
            'qr' => $qr->dataUri($link),
            'fault' => Str::limit($fault, self::FAULT_LENGTH),
            'shortened' => mb_strlen($fault) > self::FAULT_LENGTH,
            'accessories' => Str::limit(Str::squish((string) $repair->accessories), self::ACCESSORIES_LENGTH),
            // The page with the code field; the code itself is printed beside it.
            'address' => Str::of($link)->after('://')->beforeLast('/')->value(),
            'terms' => $terms,
        ]);
    }
}
