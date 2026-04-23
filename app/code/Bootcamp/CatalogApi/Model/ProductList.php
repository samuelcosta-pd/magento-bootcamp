<?php

namespace Bootcamp\CatalogApi\Model;

use Bootcamp\CatalogApi\Api\ProductListInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Store\Model\StoreManagerInterface;

class ProductList implements ProductListInterface
{
    protected $productRepository;
    protected $searchCriteriaBuilder;
    protected $storeManager;

    public function __construct(
        ProductRepositoryInterface $productRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        StoreManagerInterface $storeManager
    ) {
        $this->productRepository = $productRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->storeManager = $storeManager;
    }

    public function getList()
    {
        $searchCriteria = $this->searchCriteriaBuilder
            ->addFilter('sku', 'BOOT-%', 'like')
            ->create();

        $products = $this->productRepository->getList($searchCriteria);

        $result = [];

        foreach ($products->getItems() as $product) {

            $highlight = $product->getCustomAttribute('bootcamp_highlight');
            $techStack = $product->getCustomAttribute('tech_stack');

            $techStackText = null;

            if ($techStack) {
                $attribute = $product->getResource()->getAttribute('tech_stack');
                if ($attribute && $attribute->usesSource()) {
                    $techStackText = $attribute
                        ->getSource()
                        ->getOptionText($techStack->getValue());
                }
            }

            $result[] = [
                'sku' => $product->getSku(),
                'name' => $product->getName(),
                'price' => (float) $product->getPrice(),
                'type' => $product->getTypeId(),
                'description' => $this->getProductDescription($product),
                'bootcamp_highlight' => $highlight ? (bool) $highlight->getValue() : false,
                'tech_stack' => $techStackText,
                'image_url' => $this->getImageUrl($product)
            ];
        }

        return $result;
    }

    /**
     * Retorna descrição limpa com fallback para short description
     */
    private function getProductDescription($product)
    {
        $description = $product->getDescription();

        if (!$description) {
            $description = $product->getShortDescription();
        }

        return $description
            ? html_entity_decode(trim(strip_tags($description)))
            : null;
    }

    /**
     * Retorna URL completa da imagem do produto
     */
    protected function getImageUrl($product)
    {
        $image = $product->getImage();

        if (!$image || $image === 'no_selection') {
            return null;
        }

        $mediaUrl = $this->storeManager
            ->getStore()
            ->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA);

        return $mediaUrl . 'catalog/product' . $image;
    }
}