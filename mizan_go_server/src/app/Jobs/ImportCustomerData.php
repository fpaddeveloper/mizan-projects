<?php

namespace App\Jobs;

use App\Customers\CustomerDataImporter;
use App\Models\CustomerUpload;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Reads an uploaded customer data file in the queue, since it can hold many thousands of rows. */
class ImportCustomerData implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 1800;

    public function __construct(public int $uploadId) {}

    public function handle(CustomerDataImporter $importer): void
    {
        $upload = CustomerUpload::find($this->uploadId);
        if ($upload && $upload->status === CustomerUpload::QUEUED) {
            $importer->run($upload);
        }
    }
}
