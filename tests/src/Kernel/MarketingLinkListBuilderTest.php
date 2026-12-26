<?php

namespace Drupal\Tests\utm_dot_codes\Kernel;

use Drupal\KernelTests\Core\Entity\EntityKernelTestBase;
use Drupal\Tests\utm_dot_codes\Traits\MarketingLinkTestTrait;
use Drupal\utm_dot_codes\MarketingLinkListBuilder;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Test marketing link list builder.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_kernel')]
#[RunTestsInSeparateProcesses]
class MarketingLinkListBuilderTest extends EntityKernelTestBase {

  use MarketingLinkTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'link',
    'taxonomy',
    'utm_dot_codes',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('utm_dot_codes_marketing_link');
    $this->installEntitySchema('user');
    $this->installEntitySchema('taxonomy_term');

    $this->installConfig(['system']);
    $this->installConfig(['utm_dot_codes']);
  }

  /**
   * Creates list builder for testing.
   *
   * @return \Drupal\utm_dot_codes\MarketingLinkListBuilder
   *   The marketing link list builder.
   */
  private function createMarketingLinkListBuilder() : MarketingLinkListBuilder {
    return MarketingLinkListBuilder::createInstance(
      $this->container,
      $this->entityTypeManager->getDefinition('utm_dot_codes_marketing_link'),
    );
  }

  /**
   * Test list builder header with default config.
   */
  public function testBuildHeader(): void {
    $listBuilder = $this->createMarketingLinkListBuilder();
    $header = $listBuilder->buildHeader();

    $this->assertArrayHasKey('label', $header);
    $this->assertArrayHasKey('source', $header);
    $this->assertArrayHasKey('medium', $header);
    $this->assertArrayHasKey('campaign', $header);
    $this->assertArrayHasKey('term', $header);
    $this->assertArrayHasKey('content', $header);
    $this->assertArrayNotHasKey('notes', $header);
  }

  /**
   * Test list builder header with notes enabled.
   */
  public function testBuildHeaderNotes(): void {
    $this->config('utm_dot_codes.settings')
      ->set('notes.preview', TRUE)
      ->save();

    $listBuilder = $this->createMarketingLinkListBuilder();
    $header = $listBuilder->buildHeader();

    $this->assertArrayHasKey('label', $header);
    $this->assertArrayHasKey('source', $header);
    $this->assertArrayHasKey('medium', $header);
    $this->assertArrayHasKey('campaign', $header);
    $this->assertArrayHasKey('term', $header);
    $this->assertArrayHasKey('content', $header);
    $this->assertArrayHasKey('notes', $header);
  }

  /**
   * Test list builder row with default config.
   */
  public function testBuildRow(): void {
    $marketingLink = $this->createMarketingLink();
    $listBuilder = $this->createMarketingLinkListBuilder();
    $row = $listBuilder->buildRow($marketingLink);

    $this->assertArrayHasKey('label', $row);
    $this->assertArrayHasKey('source', $row);
    $this->assertArrayHasKey('medium', $row);
    $this->assertArrayHasKey('campaign', $row);
    $this->assertArrayHasKey('term', $row);
    $this->assertArrayHasKey('content', $row);
    $this->assertArrayHasKey('copy', $row);
    $this->assertArrayHasKey('labels', $row);
    $this->assertArrayNotHasKey('notes', $row);
  }

  /**
   * Test list builder row with notes enabled.
   */
  public function testBuildRowNotes(): void {
    $marketingLink = $this->createMarketingLink();
    $listBuilder = $this->createMarketingLinkListBuilder();
    $row = $listBuilder->buildRow($marketingLink);

    $this->assertArrayHasKey('label', $row);
    $this->assertArrayHasKey('source', $row);
    $this->assertArrayHasKey('medium', $row);
    $this->assertArrayHasKey('campaign', $row);
    $this->assertArrayHasKey('term', $row);
    $this->assertArrayHasKey('content', $row);
    $this->assertArrayHasKey('copy', $row);
    $this->assertArrayHasKey('labels', $row);
    $this->assertArrayNotHasKey('notes', $row);
  }

  /**
   * Test list builder get entity ids.
   */
  public function testGetEntityIds(): void {
    $marketingLink1 = $this->createMarketingLink(source: 'custom-source', medium: 'custom-medium');
    $marketingLink2 = $this->createMarketingLink(content: 'custom-content', medium: 'custom-medium');
    $listBuilder = $this->createMarketingLinkListBuilder();

    $reflection = new \ReflectionMethod($listBuilder, 'getEntityIds');
    $marketingLinkIds = $reflection->invoke($listBuilder);

    $this->assertCount(2, $marketingLinkIds);
    $this->assertContains($marketingLink1->id(), $marketingLinkIds);
    $this->assertContains($marketingLink2->id(), $marketingLinkIds);
  }

  /**
   * Test list builder get entity ids when filtered.
   */
  public function testGetEntityIdsFiltered(): void {
    $marketingLink1 = $this->createMarketingLink(source: 'custom-source', medium: 'custom-medium');
    $marketingLink2 = $this->createMarketingLink(content: 'custom-content', medium: 'custom-medium');

    $request = $this->container->get('request_stack')->getCurrentRequest();
    $request->query->set('source', 'custom-source');

    $listBuilder = $this->createMarketingLinkListBuilder();

    $reflection = new \ReflectionMethod($listBuilder, 'getEntityIds');
    $marketingLinkIds = $reflection->invoke($listBuilder);

    $this->assertCount(1, $marketingLinkIds);
    $this->assertContains($marketingLink1->id(), $marketingLinkIds);
    $this->assertNotContains($marketingLink2->id(), $marketingLinkIds);
  }

  /**
   * Test list builder render.
   */
  public function testRender(): void {
    $marketingLink1 = $this->createMarketingLink(source: 'custom-source', medium: 'custom-medium');
    $marketingLink2 = $this->createMarketingLink(content: 'custom-content', medium: 'custom-medium');
    $listBuilder = $this->createMarketingLinkListBuilder();

    $render = $listBuilder->render();

    $this->assertIsArray($render);
    $this->assertEquals(['url.query_args:tag'], $render['#cache']['contexts']);
    $this->assertEquals(['utm_dot_codes/list-marketing-links'], $render['#attached']['library']);
    $this->assertEquals('utm_dot_codes_marketing_link_filter_form', $render['filter_form']['#form_id']);
    $this->assertEquals('utm-dot-codes-marketing-link-filter-form', $render['filter_form']['#id']);
    $this->assertEquals('table', $render['table']['table']['#type']);
    $this->assertIsArray($render['table']['table']['#header']);
    $this->assertIsArray($render['table']['table']['#rows']);
    $this->assertCount(2, $render['table']['table']['#rows']);
    $this->assertArrayHasKey($marketingLink1->id(), $render['table']['table']['#rows']);
    $this->assertArrayHasKey($marketingLink2->id(), $render['table']['table']['#rows']);
  }

  /**
   * Test list builder render when filtered.
   */
  public function testRenderFiltered(): void {
    $marketingLink1 = $this->createMarketingLink(source: 'custom-source', medium: 'custom-medium');
    $marketingLink2 = $this->createMarketingLink(content: 'custom-content', medium: 'custom-medium');

    $request = $this->container->get('request_stack')->getCurrentRequest();
    $request->query->set('source', 'custom-source');

    $listBuilder = $this->createMarketingLinkListBuilder();

    $render = $listBuilder->render();

    $this->assertIsArray($render);
    $this->assertEquals(['url.query_args:tag'], $render['#cache']['contexts']);
    $this->assertEquals(['utm_dot_codes/list-marketing-links'], $render['#attached']['library']);
    $this->assertEquals('utm_dot_codes_marketing_link_filter_form', $render['filter_form']['#form_id']);
    $this->assertEquals('utm-dot-codes-marketing-link-filter-form', $render['filter_form']['#id']);
    $this->assertEquals('table', $render['table']['table']['#type']);
    $this->assertIsArray($render['table']['table']['#header']);
    $this->assertIsArray($render['table']['table']['#rows']);
    $this->assertCount(1, $render['table']['table']['#rows']);
    $this->assertArrayHasKey($marketingLink1->id(), $render['table']['table']['#rows']);
    $this->assertArrayNotHasKey($marketingLink2->id(), $render['table']['table']['#rows']);
  }

}
