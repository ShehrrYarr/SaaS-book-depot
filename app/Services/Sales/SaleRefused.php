<?php

namespace App\Services\Sales;

use DomainException;

/** A sale, return or order step the shop's rules don't allow; the message is shown to the cashier as it is. */
class SaleRefused extends DomainException {}
