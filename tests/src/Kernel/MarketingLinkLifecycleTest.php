<?php

namespace Drupal\Tests\utm_dot_codes\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\taxonomy\Entity\Term;
use Drupal\utm_dot_codes\Entity\MarketingLink;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel tests for MarketingLinks entity.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_kernel')]
#[RunTestsInSeparateProcesses]
class MarketingLinkLifecycleTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'filter',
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
   * Create test label term.
   */
  protected function createTestTerm(): Term {
    $term = Term::create([
      'vid' => 'utm_dot_codes_label',
      'name' => 'testing',
      'langcode' => 'en',
    ]);
    $term->save();
    return $term;
  }

  /**
   * Test creating a marketing link.
   */
  public function testCreateMarketingLink(): void {
    $marketingLink = MarketingLink::create([
      'utm_link' => 'https://utm.codes',
      'utm_source' => 'some-source',
      'utm_medium' => 'some-medium',
      'utm_campaign' => 'some-campaign',
      'utm_term' => 'some-term',
      'utm_content' => 'some-content',
      'shorturl' => 'https://shrt.tld/asdf',
      'notes' => 'Create Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Aenean commodo ligula eget dolor.',
    ]);
    $marketingLink->save();

    $violations = $marketingLink->validate();
    $this->assertLessThanOrEqual(0, count($violations), 'Marketing link has one or more save errors.');

    $this->assertTrue($marketingLink->hasField('label'));
    $this->assertTrue($marketingLink->hasField('utm_link'));
    $this->assertTrue($marketingLink->hasField('utm_source'));
    $this->assertTrue($marketingLink->hasField('utm_medium'));
    $this->assertTrue($marketingLink->hasField('utm_campaign'));
    $this->assertTrue($marketingLink->hasField('utm_term'));
    $this->assertTrue($marketingLink->hasField('shorturl'));
    $this->assertTrue($marketingLink->hasField('notes'));

    $this->assertEquals(
      $marketingLink->label(),
      'https://utm.codes?utm_source=some-source&utm_medium=some-medium&utm_campaign=some-campaign&utm_term=some-term&utm_content=some-content'
    );
  }

  /**
   * Test creating a marketing link with a label.
   */
  public function testCreateMarketingLinkWithLabel(): void {
    $term = $this->createTestTerm();

    $marketingLink = MarketingLink::create([
      'utm_link' => 'https://utm.codes/labels',
      'utm_source' => 'label-source',
      'labels' => [$term->id()],
    ]);
    $marketingLink->save();

    $savedMarketingLink = MarketingLink::load($marketingLink->id());
    $this->assertEquals($term->id(), $savedMarketingLink->get('labels')->referencedEntities()[0]->id());
  }

  /**
   * Tests reading a marketing link by ID.
   */
  public function testReadMarketingLink(): void {
    $marketingLink = MarketingLink::create([
      'utm_link' => 'https://utm.codes',
      'utm_source' => 'read-source',
      'utm_medium' => 'read-medium',
      'utm_campaign' => 'read-campaign',
      'utm_term' => 'read-term',
      'utm_content' => 'read-content',
      'shorturl' => 'https://shrt.tld/xyz',
      'notes' => 'Read Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Aenean commodo ligula eget dolor.',
    ]);
    $marketingLink->save();
    $marketingLinkId = $marketingLink->id();

    \Drupal::entityTypeManager()->getStorage('utm_dot_codes_marketing_link')->resetCache();

    $savedMarketingLink = MarketingLink::load($marketingLinkId);

    $this->assertNotNull($savedMarketingLink);
    $this->assertEquals(
      'https://utm.codes?utm_source=read-source&utm_medium=read-medium&utm_campaign=read-campaign&utm_term=read-term&utm_content=read-content',
      $savedMarketingLink->label(),
    );

    $this->assertEquals($marketingLinkId, $savedMarketingLink->id());
    $this->assertEquals('https://utm.codes', $savedMarketingLink->get('utm_link')->uri);
    $this->assertEquals('read-source', $savedMarketingLink->get('utm_source')->value);
    $this->assertEquals('read-medium', $savedMarketingLink->get('utm_medium')->value);
    $this->assertEquals('read-campaign', $savedMarketingLink->get('utm_campaign')->value);
    $this->assertEquals('read-term', $savedMarketingLink->get('utm_term')->value);
    $this->assertEquals('read-content', $savedMarketingLink->get('utm_content')->value);
    $this->assertEquals('https://shrt.tld/xyz', $savedMarketingLink->get('shorturl')->value);
    $this->assertEquals(
      'Read Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Aenean commodo ligula eget dolor.',
      $savedMarketingLink->get('notes')->value
    );
  }

  /**
   * Tests updating a marketing link.
   */
  public function testUpdateMarketingLink(): void {
    $marketingLink = MarketingLink::create([
      'utm_link' => 'https://utm.codes',
      'utm_source' => 'create-source',
      'utm_medium' => 'create-medium',
      'utm_campaign' => 'create-campaign',
      'utm_term' => 'create-term',
      'utm_content' => 'create-content',
      'shorturl' => 'https://shrt.tld/xyz',
      'notes' => 'Create Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Aenean commodo ligula eget dolor.',
    ]);
    $marketingLink->save();
    $marketingLinkId = $marketingLink->id();

    $marketingLink->set('utm_link', 'https://utm.codes/updated');
    $marketingLink->set('utm_source', 'updated-source');
    $marketingLink->set('utm_medium', 'updated-medium');
    $marketingLink->set('utm_campaign', 'updated-campaign');
    $marketingLink->set('utm_term', 'updated-term');
    $marketingLink->set('utm_content', 'updated-content');
    $marketingLink->set('shorturl', 'https://shrt.tld/abc');
    $marketingLink->set('notes', 'Lorem ipsum dolor sit amet, updated.');
    $marketingLink->save();

    \Drupal::entityTypeManager()->getStorage('utm_dot_codes_marketing_link')->resetCache();

    $updatedMarketingLink = MarketingLink::load($marketingLinkId);

    $this->assertEquals($marketingLinkId, $updatedMarketingLink->id());
    $this->assertEquals(
      'https://utm.codes/updated?utm_source=updated-source&utm_medium=updated-medium&utm_campaign=updated-campaign&utm_term=updated-term&utm_content=updated-content',
      $updatedMarketingLink->label(),
    );
    $this->assertEquals('https://utm.codes/updated', $updatedMarketingLink->get('utm_link')->uri);
    $this->assertEquals('updated-source', $updatedMarketingLink->get('utm_source')->value);
    $this->assertEquals('updated-medium', $updatedMarketingLink->get('utm_medium')->value);
    $this->assertEquals('updated-campaign', $updatedMarketingLink->get('utm_campaign')->value);
    $this->assertEquals('updated-term', $updatedMarketingLink->get('utm_term')->value);
    $this->assertEquals('updated-content', $updatedMarketingLink->get('utm_content')->value);
    $this->assertEquals('https://shrt.tld/abc', $updatedMarketingLink->get('shorturl')->value);
    $this->assertEquals(
      'Lorem ipsum dolor sit amet, updated.',
      $updatedMarketingLink->get('notes')->value
    );
  }

  /**
   * Tests deleting a marketing link.
   */
  public function testDeleteMarketingLink(): void {
    $marketingLink = MarketingLink::create([
      'utm_link' => 'https://utm.codes',
      'utm_source' => 'delete-source',
    ]);
    $marketingLink->save();
    $marketingLinkId = $marketingLink->id();

    $loadedMarketingLink = MarketingLink::load($marketingLinkId);
    $this->assertNotNull($loadedMarketingLink);

    $marketingLink->delete();

    $entity_type_manager = $this->container->get('entity_type.manager');
    $entity_type_manager->getStorage('utm_dot_codes_marketing_link')->resetCache();
    $deletedMarketingLink = MarketingLink::load($marketingLinkId);

    $this->assertNull($deletedMarketingLink);
  }

}
