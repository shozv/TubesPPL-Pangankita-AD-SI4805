<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Checkout ditolak dengan alasan yang ditulis untuk pembeli (keranjang kosong, stok kurang, kedaluwarsa).
 * Error lain, misalnya dari database, tidak memakai kelas ini supaya pesannya tidak tampil ke pembeli.
 */
class CheckoutException extends RuntimeException
{
}
