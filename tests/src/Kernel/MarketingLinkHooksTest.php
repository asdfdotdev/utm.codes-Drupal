<?php

namespace Drupal\Tests\utm_dot_codes\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\utm_dot_codes\Entity\MarketingLink;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel tests for MarketingLinks entity.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_kernel')]
#[RunTestsInSeparateProcesses]
class MarketingLinkHooksTest extends KernelTestBase {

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
   * Test marketing link presave filter alphanumeric.
   */
  public function testMarketingLinkPresaveAlphanumeric(): void {
    $config = $this->config('utm_dot_codes.settings');
    $config->set('filter.alphanumeric', FALSE)->save();

    $marketingLink = MarketingLink::create([
      'utm_link' => 'https://utm.codes',
      'utm_source' => 'filter~!@#$%^&*()_+`-={}|[]\:";\'<>?,./1-source',
      'utm_medium' => 'filter~!@#$%^&*()_+`-={}|[]\:";\'<>?,./1-medium',
      'utm_campaign' => 'filter~!@#$%^&*()_+`-={}|[]\:";\'<>?,./1-campaign',
      'utm_term' => 'filter~!@#$%^&*()_+`-={}|[]\:";\'<>?,./1-term',
      'utm_content' => 'filter~!@#$%^&*()_+`-={}|[]\:";\'<>?,./1-content',
    ]);
    $marketingLink->save();
    $marketingLinkId = $marketingLink->id();

    $this->assertEquals($marketingLinkId, $marketingLink->id());
    $this->assertEquals('https://utm.codes', $marketingLink->get('utm_link')->uri);
    $this->assertEquals('filter~!@#$%^&*()_+`-={}|[]\:";\'<>?,./1-source', $marketingLink->get('utm_source')->value);
    $this->assertEquals('filter~!@#$%^&*()_+`-={}|[]\:";\'<>?,./1-medium', $marketingLink->get('utm_medium')->value);
    $this->assertEquals('filter~!@#$%^&*()_+`-={}|[]\:";\'<>?,./1-campaign', $marketingLink->get('utm_campaign')->value);
    $this->assertEquals('filter~!@#$%^&*()_+`-={}|[]\:";\'<>?,./1-term', $marketingLink->get('utm_term')->value);
    $this->assertEquals('filter~!@#$%^&*()_+`-={}|[]\:";\'<>?,./1-content', $marketingLink->get('utm_content')->value);

    $config->set('filter.alphanumeric', TRUE)->save();

    $marketingLink->set('utm_link', 'https://utm.codes/alphanumeric')->save();

    $this->assertEquals('https://utm.codes/alphanumeric', $marketingLink->get('utm_link')->uri);
    $this->assertEquals('filter-1-source', $marketingLink->get('utm_source')->value);
    $this->assertEquals('filter-1-medium', $marketingLink->get('utm_medium')->value);
    $this->assertEquals('filter-1-campaign', $marketingLink->get('utm_campaign')->value);
    $this->assertEquals('filter-1-term', $marketingLink->get('utm_term')->value);
    $this->assertEquals('filter-1-content', $marketingLink->get('utm_content')->value);
  }

  /**
   * Test marketing link presave filter nospaces.
   */
  public function testMarketingLinkPresaveNospaces(): void {
    $config = $this->config('utm_dot_codes.settings');
    $config->set('filter.nospaces', FALSE)->save();

    $marketingLink = MarketingLink::create([
      'utm_link' => 'https://utm.codes',
      'utm_source' => 'filter 1  source',
      'utm_medium' => 'filter 1  medium',
      'utm_campaign' => 'filter 1  campaign',
      'utm_term' => 'filter 1  term',
      'utm_content' => 'filter 1  content',
    ]);
    $marketingLink->save();
    $marketingLinkId = $marketingLink->id();

    $this->assertEquals($marketingLinkId, $marketingLink->id());
    $this->assertEquals('https://utm.codes', $marketingLink->get('utm_link')->uri);
    $this->assertEquals('filter 1  source', $marketingLink->get('utm_source')->value);
    $this->assertEquals('filter 1  medium', $marketingLink->get('utm_medium')->value);
    $this->assertEquals('filter 1  campaign', $marketingLink->get('utm_campaign')->value);
    $this->assertEquals('filter 1  term', $marketingLink->get('utm_term')->value);
    $this->assertEquals('filter 1  content', $marketingLink->get('utm_content')->value);

    $config->set('filter.nospaces', TRUE)->save();

    $marketingLink->set('utm_link', 'https://utm.codes/nospaces')->save();

    $this->assertEquals('https://utm.codes/nospaces', $marketingLink->get('utm_link')->uri);
    $this->assertEquals('filter-1-source', $marketingLink->get('utm_source')->value);
    $this->assertEquals('filter-1-medium', $marketingLink->get('utm_medium')->value);
    $this->assertEquals('filter-1-campaign', $marketingLink->get('utm_campaign')->value);
    $this->assertEquals('filter-1-term', $marketingLink->get('utm_term')->value);
    $this->assertEquals('filter-1-content', $marketingLink->get('utm_content')->value);
  }

  /**
   * Test marketing link presave filter nospaces.
   */
  public function testMarketingLinkPresaveLowercase(): void {
    $config = $this->config('utm_dot_codes.settings');
    $config->set('filter.lowercase', FALSE)->save();

    $marketingLink = MarketingLink::create([
      'utm_link' => 'https://utm.codes',
      'utm_source' => 'FiLtER-SOURCE',
      'utm_medium' => 'FiLtER-MEDIUM',
      'utm_campaign' => 'FiLtER-CAMPAIGN',
      'utm_term' => 'FiLtER-TERM',
      'utm_content' => 'FiLtER-CONTENT',
    ]);
    $marketingLink->save();
    $marketingLinkId = $marketingLink->id();

    $this->assertEquals($marketingLinkId, $marketingLink->id());
    $this->assertEquals('https://utm.codes', $marketingLink->get('utm_link')->uri);
    $this->assertEquals('FiLtER-SOURCE', $marketingLink->get('utm_source')->value);
    $this->assertEquals('FiLtER-MEDIUM', $marketingLink->get('utm_medium')->value);
    $this->assertEquals('FiLtER-CAMPAIGN', $marketingLink->get('utm_campaign')->value);
    $this->assertEquals('FiLtER-TERM', $marketingLink->get('utm_term')->value);
    $this->assertEquals('FiLtER-CONTENT', $marketingLink->get('utm_content')->value);

    $config->set('filter.lowercase', TRUE)->save();

    $marketingLink->set('utm_link', 'https://utm.codes/lowercase')->save();

    $this->assertEquals('https://utm.codes/lowercase', $marketingLink->get('utm_link')->uri);
    $this->assertEquals('filter-source', $marketingLink->get('utm_source')->value);
    $this->assertEquals('filter-medium', $marketingLink->get('utm_medium')->value);
    $this->assertEquals('filter-campaign', $marketingLink->get('utm_campaign')->value);
    $this->assertEquals('filter-term', $marketingLink->get('utm_term')->value);
    $this->assertEquals('filter-content', $marketingLink->get('utm_content')->value);
  }

}
