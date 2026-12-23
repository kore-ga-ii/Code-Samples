<?php

namespace App\Command;

use App\Retrieve\CJ\GraphRequestQuery;
use App\Retrieve\CJ\GraphQLFetchService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use App\Utility\ProductIdentifiers\GTIN;
use App\Utility\ProductIdentifiers\UPCA;

class FetchCJ extends Command
{
    protected static $defaultName = 'app:retrieve:cj';
    private $query;
    private $service;

    public function __construct(GraphQLFetchService $service, GraphRequestQuery $query)
    {
        $this->query = $query;
        $this->service = $service;

        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setDescription('Fetches current CJ product data.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $gtin = new GTIN();
        $upcA = new UPCA();

        $output->writeln([
            'Performing CJ Fetch',
            ' - Chunk Size: ' . GraphRequestQuery::LIMIT,
        ]);

        do
        {
            $response = $this->service->requestQueryResponse($this->query);

            $responseArray = $response->toArray();

            foreach ($responseArray['data']['shoppingProducts']['resultList'] as &$offer)
            {
                $offerGTIN = $offer['gtin'];

                if (null !== $offerGTIN && '' !== $offerGTIN)
                {
                    $gtin->setGTIN($offerGTIN);
                    $gtin14 = $gtin->toGTIN14();

                    // Try UPC-A conversion...
                    if (null === $gtin14)
                    {
                        $upcA->setUPC($offerGTIN);
                        $gtin14 = $upcA->toGTIN14();
                    }

                    // We get null if attempt to convert to GTIN14 fails. This means - the gtin provided is not a legal gtin or upc...
                    $offer['gtin'] = $gtin14 ?? $offerGTIN;
                }
            }

            if (!isset($requestsRemaining))
            {
                $requestsRemaining = ceil($responseArray['data']['shoppingProducts']['totalCount'] / GraphRequestQuery::LIMIT);
                $progress = new ProgressBar($output, $requestsRemaining);

                $output->writeln("Total Requests Required: {$requestsRemaining}");
            }

            $progress->advance();
        }
        while (--$requestsRemaining > 0);

        $progress->finish();

        return Command::SUCCESS;
    }
}