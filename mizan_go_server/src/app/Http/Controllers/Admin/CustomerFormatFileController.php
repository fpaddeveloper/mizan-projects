<?php

namespace App\Http\Controllers\Admin;

use App\Customers\CustomerFormats;
use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** The current customer data format as an .xlsx file, to send to whoever exports the data. */
class CustomerFormatFileController extends Controller
{
    public function __invoke(CustomerFormats $formats): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'fmt');
        $formats->writeFormatFile($path);

        return response()->download($path, 'format-data-nasabah.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }
}
