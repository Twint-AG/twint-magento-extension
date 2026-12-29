<?php

declare(strict_types=1);

namespace Twint\Magento\Service;

use Magento\Checkout\Model\Session;
use Twint\Magento\Model\Pairing;

class PairingAccessGuard
{
    public function __construct(
        private readonly Session $checkoutSession,
    ) {
    }

    /**
     * A storefront caller may act on a pairing only when it belongs to their own checkout
     * session: a Regular pairing is tied to the session's last placed order, an Express
     * pairing to the session's original quote. Ownership is never taken from the request,
     * only from session state the shopper's own checkout already set.
     */
    public function isOwnedBySession(Pairing $pairing): bool
    {
        if ($pairing->isExpress()) {
            $quoteId = (int) $this->checkoutSession->getQuoteId();

            return $quoteId > 0 && $quoteId === $pairing->getOriginalQuoteId();
        }

        $lastOrderId = (string) $this->checkoutSession->getLastRealOrderId();

        return $lastOrderId !== '' && $lastOrderId === (string) $pairing->getOrderId();
    }
}
