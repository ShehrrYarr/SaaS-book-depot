<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Services\Catalog\ImportTemplate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Downloads the Excel template for importing items (permission: products.import). */
final class ImportTemplateController extends Controller
{
    public function __invoke(ImportTemplate $template): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'bookdepot-template-');
        $template->write($path);

        return response()->download($path, 'bookdepot-items-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }
}
