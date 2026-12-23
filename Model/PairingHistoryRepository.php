<?php

declare(strict_types=1);

namespace Twint\Magento\Model;

use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Api\SearchResultsFactory;
use Magento\Framework\Api\searchResultsInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\ConnectionException;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Exception\ValidatorException;
use Twint\Magento\Api\PairingHistoryRepositoryInterface;
use Twint\Magento\Model\ResourceModel\Pairing;
use Twint\Magento\Model\ResourceModel\PairingHistory as ResourceModel;
use Twint\Magento\Model\ResourceModel\PairingHistory\Collection;
use Twint\Magento\Model\ResourceModel\PairingHistory\CollectionFactory;

class PairingHistoryRepository implements PairingHistoryRepositoryInterface
{
    private static array $cache = [];

    public function __construct(
        private PairingHistoryFactory $factory,
        private readonly ResourceModel $resourceModel,
        private CollectionFactory $collectionFactory,
        private SearchResultsFactory $searchResultsFactory,
        private readonly ResourceConnection $resource,
        private ?CollectionProcessorInterface $collectionProcessor = null
    ) {
        $this->collectionProcessor = $collectionProcessor ?: ObjectManager::getInstance()->get(
            CollectionProcessorInterface::class
        );
    }

    public function getById($id)
    {
        $entity = $this->factory->create();
        $this->resourceModel->load($entity, $id);
        if (!$entity->getId()) {
            throw new NoSuchEntityException(__("Requested item doesn't exist"));
        }

        return $entity;
    }

    /**
     * @throws NoSuchEntityException
     * @throws CouldNotSaveException
     * @throws AlreadyExistsException
     */
    public function save(PairingHistory $pairing)
    {
        try {
            $this->resourceModel->save($pairing);
        } catch (ConnectionException $exception) {
            throw new CouldNotSaveException(__('Database connection error'), $exception, $exception->getCode());
        } catch (CouldNotSaveException $e) {
            throw new CouldNotSaveException(__('Unable to save item'), $e);
        } catch (ValidatorException $e) {
            throw new CouldNotSaveException(__($e->getMessage()));
        }

        return $this->getById($pairing->getId());
    }

    public function getList(SearchCriteriaInterface $criteria): searchResultsInterface
    {
        /** @var Collection $collection */
        $collection = $this->collectionFactory->create();

        $this->collectionProcessor->process($criteria, $collection);

        /** @var searchResultsInterface $results */
        $results = $this->searchResultsFactory->create();
        $results->setSearchCriteria($criteria);
        $results->setTotalCount($collection->getSize());
        $results->setItems($collection->getData());

        return $results;
    }

    public function updateOrderId(string $orderId, int|string $quoteId): void
    {
        // Get the connection
        $connection = $this->resource->getConnection();

        // Define the table name
        $tableName = $this->resource->getTableName(ResourceModel::TABLE_NAME);

        // Write the SQL update query
        $sql = "UPDATE {$tableName} SET order_id = :order_id WHERE quote_id = :quote_id and status <> ''";

        // Bind parameters
        $bind = [
            'order_id' => $orderId,
            'quote_id' => $quoteId,
        ];

        // Execute the query
        $connection->query($sql, $bind);
    }

    public function getParentIdsByOrderId(string|int $orderId): array
    {
        if (isset(static::$cache[$orderId])) {
            return static::$cache[$orderId];
        }

        $connection = $this->resource->getConnection();

        $select = $connection->select()
            ->from([
                'a' => $this->resource->getTableName(Pairing::TABLE_NAME),
            ], ['id'])
            ->join([
                'b' => $this->resource->getTableName('sales_order'),
            ], 'a.order_id = b.increment_id', [])
            ->where('b.entity_id = ?', (int) $orderId);

        static::$cache[$orderId] = $connection->fetchCol($select);

        return static::$cache[$orderId];
    }
}
