<?php

namespace App\Services;

use App\Exceptions\ReviewDisputeException;
use App\Models\Order;
use App\Models\User;

/**
 * Service pengecekan kelayakan pesanan untuk pembuatan ulasan dan pengajuan dispute (PBI-12 / SKF-15).
 *
 * Aturan kelayakan utama:
 * 1. Pesanan harus dimiliki oleh pembeli yang mengajukan.
 * 2. Pesanan belum memiliki ulasan (untuk review) atau belum memiliki dispute (untuk dispute).
 * 3. Status pesanan harus sudah `completed`.
 */
class ReviewDisputeEligibilityService
{
    /**
     * Memastikan pembeli berhak mengirim ulasan untuk pesanan terkait.
     *
     * @throws ReviewDisputeException
     */
    public function ensureCanReview(Order $order, User $buyer): void
    {
        if (! $order->isOwnedBy($buyer)) {
            throw ReviewDisputeException::notOrderOwner();
        }

        if ($order->review()->exists()) {
            throw ReviewDisputeException::reviewAlreadyExists();
        }

        if (! $order->isCompleted()) {
            throw ReviewDisputeException::orderNotCompletedForReview($order->status);
        }
    }

    /**
     * Memastikan pembeli berhak mengajukan dispute untuk pesanan terkait.
     *
     * @throws ReviewDisputeException
     */
    public function ensureCanDispute(Order $order, User $buyer): void
    {
        if (! $order->isOwnedBy($buyer)) {
            throw ReviewDisputeException::notOrderOwner();
        }

        if ($order->dispute()->exists()) {
            throw ReviewDisputeException::disputeAlreadyExists();
        }

        if (! $order->isCompleted()) {
            throw ReviewDisputeException::orderNotCompletedForDispute($order->status);
        }
    }

    /**
     * Mengecek apakah pembeli dapat mengirim ulasan untuk pesanan terkait.
     */
    public function canReview(Order $order, User $buyer): bool
    {
        try {
            $this->ensureCanReview($order, $buyer);

            return true;
        } catch (ReviewDisputeException) {
            return false;
        }
    }

    /**
     * Mengecek apakah pembeli dapat mengajukan dispute untuk pesanan terkait.
     */
    public function canDispute(Order $order, User $buyer): bool
    {
        try {
            $this->ensureCanDispute($order, $buyer);

            return true;
        } catch (ReviewDisputeException) {
            return false;
        }
    }
}
