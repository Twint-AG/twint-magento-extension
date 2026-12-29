<?php

declare(strict_types=1);

namespace Twint\Magento\Service\Express;

use Magento\Catalog\Model\Product;
use Magento\Checkout\Model\Cart\RequestInfoFilterInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\ShipmentEstimationInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\AddressFactory;
use Magento\Quote\Model\QuoteRepository;
use Magento\Quote\Model\ResourceModel\Quote\Address as AddressModel;
use Magento\Quote\Model\ResourceModel\Quote as ResourceModel;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Throwable;
use Twint\Magento\Builder\ClientBuilder;
use Twint\Magento\Constant\TwintConstant;
use Twint\Magento\Exception\CheckoutException;
use Twint\Magento\Model\Api\ApiResponse;
use Twint\Magento\Service\ApiService;
use Twint\Magento\Service\MonitorService;
use Twint\Magento\Service\PairingService;
use Twint\Sdk\Value\CustomerDataScopes;
use Twint\Sdk\Value\Money;
use Twint\Sdk\Value\ShippingMethod;
use Twint\Sdk\Value\ShippingMethodId;
use Twint\Sdk\Value\ShippingMethods;
use Twint\Sdk\Value\Version;

class CheckoutService
{
    public function __construct(
        private QuoteService $cartService,
        private readonly ClientBuilder $connector,
        private ApiService $api,
        private ShipmentEstimationInterface $shipmentEstimation,
        private AddressFactory $addressFactory,
        private PairingService $pairingService,
        private MonitorService $monitor,
        private ResourceModel $quoteModel,
        private QuoteRepository $quoteRepository,
        private AddressModel $addresResourceModel,
        private readonly RequestInfoFilterInterface $requestInfoFilter,
    ) {
    }

    /**
     * @throws NoSuchEntityException
     * @throws LocalizedException
     * @throws Throwable
     */
    public function checkout(Product|bool|null $product = null, $request = null)
    {
        /** @var Quote $quote */
        list($currentQuote, $quote) = $this->cartService->clone();

        if ($product instanceof Product) {
            // Filter the buy request before adding the product, mirroring the regular
            // cart (Magento\Checkout\Model\Cart::addProduct). addProduct wraps/rejects a
            // non-DataObject request, so the guard covers every request that can carry data.
            if ($request instanceof DataObject) {
                $this->requestInfoFilter->filter($request);
                $request->unsetData('custom_price');
            }
            $result = $quote->addProduct($product, $request);
            if (is_string($result)) {
                throw new CheckoutException($result);
            }
            $this->quoteModel->save($quote);
        }
        $quote = $this->quoteRepository->get($quote->getId());

        list($methods, $amount) = $this->getRequestParams($quote);
        $res = $this->callApi($quote, $methods, $amount);

        list($pairing) = $this->pairingService->createForExpress($res, $quote, $currentQuote, $amount);
        $this->monitor->status($pairing);

        return $pairing;
    }

    /**
     * @throws Throwable
     */
    private function callApi(Quote $quote, ShippingMethods $methods, float $amount): ApiResponse
    {
        $client = $this->connector->build($quote->getStoreId(), Version::LATEST);
        return $this->api->call(
            $client,
            'requestFastCheckOutCheckIn',
            [Money::CHF($amount), new CustomerDataScopes(...CustomerDataScopes::all()), $methods]
        );
    }

    protected function getRequestParams(Quote $quote): array
    {
        $quote->setTotalsCollectedFlag(false);
        $quote->collectTotals();
        // TWINT rejects an amount with more than two decimals ("Invalid amount").
        $baseAmount = round((float) $quote->getGrandTotal(), 2);

        $options = [];

        $address = $this->addressFactory->create();
        $address->setCountryId('CH');
        $shippingMethods = $this->shipmentEstimation->estimateByExtendedAddress($quote->getId(), $address);

        foreach ($shippingMethods as $method) {
            $shipping = $quote->getShippingAddress();
            if (!$shipping) {
                $shipping = clone $address;
                $shipping->setSameAsBilling(1);
                $shipping->setQuoteId($quote->getId());
            }
            $shipping->setShippingMethod("{$method->getCarrierCode()}_{$method->getMethodCode()}");

            $this->addresResourceModel->save($shipping);

            $quote = $this->quoteRepository->get($quote->getId());

            $quote->setTotalsCollectedFlag(false);
            $quote->collectTotals();

            $amount = round((float) $quote->getGrandTotal(), 2);

            $separator = TwintConstant::SHIPPING_METHOD_SEPARATOR;

            $options[] = new ShippingMethod(
                new ShippingMethodId("{$method->getCarrierCode()}{$separator}{$method->getMethodCode()}"),
                "{$method->getMethodTitle()}-{$method->getCarrierTitle()}",
                // A difference of two floats: 74.1 - 74 is 0.099999999999994, not 0.1.
                Money::CHF(max(0.0, round($amount - $baseAmount, 2)))
            );
        }

        if (isset($shipping) && $shipping instanceof Quote\Address) {
            $shipping->setShippingMethod((string) null);
            $this->addresResourceModel->save($shipping);
        }

        return [new ShippingMethods(...$options), $baseAmount];
    }

    private function sanitizeString(string $string): string
    {
        $slugger = new AsciiSlugger();
        // Transliterate non-Latin characters to ASCII
        $sanitized = $slugger->slug($string, ' '); // Use space as separator

        return $sanitized->toString();
    }
}
