<?php

namespace App\Invoices;

use RuntimeException;

/** El modelo no ha podido leer la factura. El mensaje se enseña tal cual a quien la subió. */
class ExtractionFailed extends RuntimeException {}
