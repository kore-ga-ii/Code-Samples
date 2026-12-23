<?php

namespace App\Retrieve\CJ;

use App\GraphQL\QueryAbstract;

class GraphRequestQuery extends QueryAbstract
{
    const ENDPOINT_URL = 'https://ads.api.cj.com/query';
    const HTTP_VERB = 'POST';
    const LIMIT = 1e4;
    const QUERY = <<<QUERY
{
  shoppingProducts(partnerIds:[%s], companyId: 4952637, limit: %d, offset: %d) {
    count
    totalCount
    resultList {
      additionalImageLink
      adId
      adult
      advertiserCountry
      advertiserId
      advertiserName
      ageGroup
      availability
      availabilityDate
      brand
      catalogId
      color
      condition
      customLabel0
      customLabel1
      customLabel2
      customLabel3
      customLabel4
      description
      energyEfficiencyClass
      energyEfficiencyClassMax
      energyEfficiencyClassMin
      expirationDate
      gender
      googleProductCategory {
        id
        name
      }
      gtin
      id
      identifierExists
      imageLink
      installment {
        amount {
          amount
          currency
        }
        months
      }
      isBundle
      isDeleted
      itemGroupId
      itemListId
      itemListName
      lastUpdated
      link
      loyaltyPoints {
        name
        points
        ratio
      }
      material
      maximumHandlingTime
      minimumHandlingTime
      mobileLink
      mpn
      multipack
      pattern
      price {
          amount
          currency
      }
      productType
      salePrice {
          amount
          currency
      }
      salePriceEffectiveDateEnd
      salePriceEffectiveDateStart
      serviceableAreas
      shipping {
        country
        height
        length
        locationGroupName
        locationId
        postalCode
        price {
          amount
          currency
        }
        region
        service
        weight
        width
      }
      size
      sizeSystem
      sizeType
      sourceFeedType
      targetCountry
      tax {
        countryCode
        locationGroupName
        locationId
        postalCode
        rate
        region
        taxShip
      }
      title
      unitPricingBaseMeasure
      unitPricingMeasure
    }
  }
}
QUERY;

    protected array $requestPayload;
    private int $offset = 0;
    private array $partnerIds;

    public function __construct(array $cjPartnerIds, string $cjPersonalAccessToken)
    {
        $this->partnerIds = $cjPartnerIds;
        $this->requestPayload = [
            'headers' => [
                "Authorization: Bearer {$cjPersonalAccessToken}",
            ],
            'body' => $this->generateQueryString(),
        ];
    }

    public function generateQueryString(): string
    {
        $query = sprintf(static::QUERY, implode(',', $this->partnerIds), static::LIMIT, $this->offset);

        $this->offset += static::LIMIT;

        return $query;
    }

    public function resetOffset(): void
    {
        $this->offset = 0;
    }
}