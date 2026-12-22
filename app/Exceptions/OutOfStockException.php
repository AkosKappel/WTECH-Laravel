<?php

namespace App\Exceptions;

use RuntimeException;

/** An order asks for more than the shop has; the message is written for the customer. */
class OutOfStockException extends RuntimeException {}
