<?php

namespace App\Exceptions;

use RuntimeException;

/** An order would cost something else than the cart last showed; the message is written for the customer. */
class TotalChangedException extends RuntimeException {}
