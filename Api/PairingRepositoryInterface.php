<?php

declare(strict_types=1);

namespace Twint\Magento\Api;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsInterface;
use Twint\Magento\Model\Pairing;

interface PairingRepositoryInterface
{
    public function getById($id);

    public function save(Pairing $pairing): Pairing;

    public function lock(Pairing $pairing);

    public function unlock(Pairing $pairing);

    public function getList(SearchCriteriaInterface $criteria);

    public function getByPairingId(string $id): ?Pairing;

    public function getByOrderId(string $id): ?Pairing;

    public function getByQuoteId(string $id): ?Pairing;

    public function getUnFinishes();

    public function getUnFinishedExpresses(): SearchResultsInterface;

    public function updateOrderId(string $orderId, int|string $quoteId): void;

    public function updateCheckedAt(string $id);

    /**
     * Atomically claim the capture of a pairing.
     *
     * Flips `captured` from 0 to 1 in a single statement and reports whether this call won the claim.
     * Used to ensure only one concurrent monitor process captures the payment and sends the order email.
     *
     * @return bool true when this call set `captured`; false when it was already captured by another process
     */
    public function claimCapture(int|string $id): bool;

    /**
     * Atomically claim the monitoring of a pairing.
     *
     * Sets `checked_at` to now in a single statement, but only when no monitor touched the pairing within
     * the monitoring window, and reports whether this call won the claim. Used to ensure that concurrent
     * status requests start at most one poll process per pairing.
     *
     * @return bool true when this call may start the poll process; false when the pairing is already monitored
     */
    public function claimMonitoring(int|string $id): bool;

    public function markAsOrdering(string $id);

    public function markAsPaid(int $id);

    public function markAsCancelled(int $id);

    public function markAsFailed(int $id);

    public function markAsMerchantCancelled(int $id);
}
