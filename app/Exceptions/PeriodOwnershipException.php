<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Menandakan operasi periode menyasar data yang bukan milik user saat ini.
 */
class PeriodOwnershipException extends RuntimeException
{
    //
}
