<?php

namespace Service\BestDealFinder;

use Factory\Admin\Tools\RewriterFactoryInterface;
use Model\ProductCatalog\Api\BestDealFinderDeal;
use Model\ProductCatalog\SD\BestDealFinder\BestDealFinderClaim;
use Model\ProductCatalog\SD\BestDealFinder\BestDealFinderNewPost;
use Model\ProductCatalog\SD\BestDealFinder\ClaimState\ClaimedState;
use Repository\BestDealFinder\PostingRelationshipRepository;
use Service\ProductCatalog\BestDealFinderClaimService;
use Service\ProductCatalog\BestDealFinderDealAliasService;
use Service\ProductCatalog\Client\Interaction\BestDealFinderDealInteraction;
use Service\ProductCatalog\Client\ProductCatalogApiClient;
use Service\ProductCatalog\Mapper\BestDealFinderPostRewriterService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Throwable;
use vB_Registry;

/**
 * Acts as a helpful intermediary between the best deal finder admin page and post a deal page.
 */
class PostingService
{
    private const EMPTY_BDF_ID = 0;
    private int $bestDealFinderDealId = self::EMPTY_BDF_ID;

    private BestDealFinderClaimService $claimService;
    private BestDealFinderDealInteraction $dealInteraction;
    private BestDealFinderPostRewriterService $postRewriterService;
    private BestDealFinderDealAliasService $bdfDealAliasService;
    private RewriterFactoryInterface $rewriterFactory;
    private PostingRelationshipRepository $repo;
    private ProductCatalogApiClient $apiClient;
    private vB_Registry $vb;

    public function __construct(
        BestDealFinderClaimService $claimService,
        BestDealFinderDealInteraction $dealInteraction,
        BestDealFinderPostRewriterService $postRewriterService,
        BestDealFinderDealAliasService $bdfDealAliasService,
        RewriterFactoryInterface $rewriterFactory,
        PostingRelationshipRepository $repo,
        ProductCatalogApiClient $apiClient,
        vB_Registry $vb
    ) {
        $this->claimService = $claimService;
        $this->dealInteraction = $dealInteraction;
        $this->postRewriterService = $postRewriterService;
        $this->bdfDealAliasService = $bdfDealAliasService;
        $this->rewriterFactory = $rewriterFactory;
        $this->repo = $repo;
        $this->apiClient = $apiClient;
        $this->vb = $vb;
    }

    /**
     * Instead of using URL to hold all the things update GPC directly.
     *
     * @throws HttpExceptionInterface
     * @throws TransportExceptionInterface
     * @throws Throwable
     */
    public function updateTwigContext(array $inputContext, array $params): array
    {
        if (!$this->isClaimableThenClaimBdfDeal($params))
        {
            return $inputContext;
        }

        $deal = new BestDealFinderDeal();

        $deal = $this->getBestDealFinderDealFromApi($deal);

        if (null === $deal)
        {
            return $inputContext;
        }

        $postContext = $this->buildBdfNewPostFromDeal($deal, $inputContext['merchantName']);

        return array_merge($inputContext, $postContext);
    }

    /**
     * Writes bestDealFinderDealId <-> threadid relationship.
     */
    public function linkBdfToThreadAndClaim(int $threadId, int $postId, int $bestDealFinderDealId): void
    {
        if (false === $this->isClaimableThenClaimBdfDeal(['bestDealFinderDealId' => $bestDealFinderDealId]))
        {
            return;
        }

        $this->repo->writeRelationshipEntry(
            $this->bestDealFinderDealId,
            $this->vb->userinfo['userid'],
            $threadId,
            $postId
        );
    }

    /**
     * Checks for bestDealFinderDealId and sets a claim.
     */
    private function isClaimableThenClaimBdfDeal(array $params): bool
    {
        $this->setBestDealFinderId($params);

        if ($this->bestDealFinderDealId > 0)
        {
            $this->performClaim();

            return true;
        }

        return false;
    }

    private function setBestDealFinderId(array $params): void
    {
        $this->bestDealFinderDealId = $params['bestDealFinderDealId'] ?? self::EMPTY_BDF_ID;
    }

    /**
     * Set claim to current actor. The action supported by this service overrides any prior claim.
     */
    private function performClaim(): void
    {
        $claim = new BestDealFinderClaim();
        $desiredState = new ClaimedState($this->claimService);

        $claim->setBestDealFinderDealId($this->bestDealFinderDealId);
        $claim->setUserId($this->vb->userinfo['userid']);
        $claim->setUserName($this->vb->userinfo['username']);
        $claim->setState($desiredState);
        $claim->setClaimState($desiredState->getStateName());

        $this->claimService->claimDeal($claim);
    }

    private function getBestDealFinderDealAlias(BestDealFinderDeal $deal): string
    {
        $alias = $this->bdfDealAliasService->getDealAlias($deal->getItemId());

        return $alias ?? $deal->getOfferName();
    }

    /**
     * @throws HttpExceptionInterface
     * @throws TransportExceptionInterface
     * @throws Throwable
     */
    private function getBestDealFinderDealFromApi(BestDealFinderDeal $deal): ?BestDealFinderDeal
    {
        $deal->setId($this->bestDealFinderDealId);

        $this->dealInteraction->setAction(Request::METHOD_GET);
        $this->dealInteraction->attachEntity($deal);

        $this->apiClient->attachApiResponse($this->dealInteraction);

        $result = $this->dealInteraction->executeInteraction();
        if ($result instanceof BestDealFinderDeal)
        {
            return $result;
        }

        return null;
    }

    private function buildBdfNewPostFromDeal(BestDealFinderDeal $deal, string $merchantName): array
    {
        $post = new BestDealFinderNewPost($deal);
        $post->setMerchantName($merchantName);
        $post->setTitle($this->getBestDealFinderDealAlias($deal));

        $this->postRewriterService->setRewriter($this->rewriterFactory->factoryRewriter($post->getDealUrl()));
        $this->postRewriterService->rewrite($post);

        return $post->toArray();
    }
}
