<?php

namespace Drupal\Tests\utm_dot_codes\Functional;

use Drupal\Core\Url;
use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\Tests\utm_dot_codes\Traits\MarketingLinkTestTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Test marketing link list filter form submission.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_functional')]
#[RunTestsInSeparateProcesses]
class MarketingLinkFilterFormTest extends BrowserTestBase {

  use MarketingLinkTestTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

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

    $admin = $this->createUser([], 'admin_' . uniqid(), TRUE);
    $this->drupalLogin($admin);

    $this->createMarketingLink(source: 'custom-source', hasLabel: FALSE);
    $this->createMarketingLink(medium: 'custom-medium', labelName: 'Something');
    $this->createMarketingLink(term: 'custom-term', labelName: 'Something Else');
  }

  /**
   * Test form submission.
   */
  public function testFormSubmit(): void {
    $url = Url::fromRoute('entity.utm_dot_codes_marketing_link.collection')->toString();
    $expectedUrl = base_path() . 'admin/content/marketing-link';
    $this->assertEquals($expectedUrl, $url);

    $this->drupalGet($url);
    $this->assertStringContainsString('/admin/content/marketing-link', $this->getUrl());

    $this->submitForm(
      [
        'search' => 'https://utm.codes/xyz',
        'source' => 'test-source',
        'medium' => 'test-medium',
        'name' => 'test-campaign',
        'term' => 'test-term',
        'content' => 'test-content',
        'label' => '2',
      ],
      'edit-submit',
    );

    $this->assertStringContainsString('search=https%3A//utm.codes/xyz', $this->getUrl());
    $this->assertStringContainsString('source=test-source', $this->getUrl());
    $this->assertStringContainsString('medium=test-medium', $this->getUrl());
    $this->assertStringContainsString('name=test-campaign', $this->getUrl());
    $this->assertStringContainsString('term=test-term', $this->getUrl());
    $this->assertStringContainsString('content=test-content', $this->getUrl());
    $this->assertStringContainsString('label=2', $this->getUrl());
  }

}
