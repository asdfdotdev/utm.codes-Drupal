<?php

namespace Drupal\Tests\utm_dot_codes\Kernel\Element;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\utm_dot_codes\Element\UrlCheck;
use GuzzleHttp\Handler\MockHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

/**
 * Tests the custom form element configuration.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_kernel')]
#[RunTestsInSeparateProcesses]
class UrlCheckElementTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'utm_dot_codes',
  ];

  /**
   * Test that url check is registered and returns default properties.
   */
  public function testElementExists(): void {
    $info = $this->container->get('plugin.manager.element_info')->getInfo('utm_dot_codes_url_check');

    $this->assertIsArray($info);
    $this->assertTrue($info['#input']);

    $this->assertArrayHasKey('#process', $info);
    $this->assertIsArray($info['#process']);

    $this->assertArrayHasKey('#theme_wrappers', $info);
    $this->assertIsArray($info['#theme_wrappers']);
  }

  /**
   * Test valueCallback for various element input/value combinations.
   */
  #[DataProvider('providerValueCallbackElements')]
  public function testUrlCheckValueCallback(mixed $input, array $defaultValue, array $expectedValue): void {
    $element = [
      '#parents' => ['utm_dot_codes_url_check'],
      '#default_value' => $defaultValue,
    ];

    $returnedValue = UrlCheck::valueCallback($element, $input, new FormState());

    $this->assertEquals($expectedValue, $returnedValue);
  }

  /**
   * Test process callback for url check element.
   */
  #[DataProvider('providerProcessCallbackElements')]
  public function testUrlCheckProcessCallback(
    array $parents,
    array $submittedInput,
    int $mockStatusCode,
    array $expectedStatusClasses,
    string $expectedStatusTitle,
  ): void {

    $mockHandler = new MockHandler([
      new Response($mockStatusCode, [], 'Mock response for testing.'),
    ]);
    $handlerStack = HandlerStack::create($mockHandler);
    $mockClient = new Client(['handler' => $handlerStack]);

    $this->container->set('http_client', $mockClient);

    $form_state = new FormState();
    $form_state->setRebuild(TRUE);
    $form_state->setValues($submittedInput);
    $completedForm = [];

    $element = [
      '#parents' => $parents,
      '#value' => $submittedInput[$parents[0]] ?? [],
    ];

    $processedElement = UrlCheck::checkUrl($element, $form_state, $completedForm);

    $this->assertEquals(
      $processedElement['url_check']['status']['icon']['#attributes']['class'],
      $expectedStatusClasses,
    );
    $this->assertEquals(
      $processedElement['url_check']['status']['icon']['#attributes']['title']->render(),
      $expectedStatusTitle,
    );
  }

  /**
   * Tests that the AJAX slice logic isolates the correct sub-element.
   */
  public function testAjaxCallbackSubtreeReturn(): void {
    $form = [
      'url_check' => [
        'status' => ['#markup' => 'test status'],
        'trigger' => [
          '#array_parents' => ['url_check', 'uri'],
        ],
      ],
    ];

    $form_state = (new FormState())->setTriggeringElement($form['url_check']['trigger']);
    $ajaxResult = UrlCheck::ajaxCallback($form, $form_state);

    $this->assertEquals('test status', $ajaxResult['#markup']);
  }

  /**
   * Data provider to test element value callback.
   */
  public static function providerValueCallbackElements(): array {
    return [
      'No input, false' => [
        'input' => FALSE,
        'defaultValue' => ['uri' => 'https://default.tld'],
        'expectedValue' => ['uri' => 'https://default.tld'],
      ],
      'No input, null' => [
        'input' => NULL,
        'defaultValue' => ['uri' => 'https://default.tld'],
        'expectedValue' => ['uri' => 'https://default.tld'],
      ],
      'No input, empty array' => [
        'input' => [],
        'defaultValue' => ['uri' => 'https://default.tld'],
        'expectedValue' => ['uri' => 'https://default.tld'],
      ],
      'Invalid input, wrong key container' => [
        'input' => [
          'container' => ['not_uri' => 'https://testing.tld'],
        ],
        'defaultValue' => ['uri' => 'https://default.tld'],
        'expectedValue' => ['uri' => ''],
      ],
      'Invalid input, wrong key value' => [
        'input' => [
          'not_uri' => 'https://testing.tld',
        ],
        'defaultValue' => ['uri' => 'https://default.tld'],
        'expectedValue' => ['uri' => ''],
      ],
      'Valid input, container' => [
        'input' => [
          'container' => ['uri' => 'https://testing.tld'],
        ],
        'defaultValue' => ['uri' => 'https://default.tld'],
        'expectedValue' => ['uri' => 'https://testing.tld'],
      ],
      'Valid input, uri' => [
        'input' => [
          'uri' => 'https://testing.tld',
        ],
        'defaultValue' => ['uri' => 'https://default.tld'],
        'expectedValue' => ['uri' => 'https://testing.tld'],
      ],
    ];
  }

  /**
   * Data provider to test element process callback.
   */
  public static function providerProcessCallbackElements(): array {
    return [
      'No input, container' => [
        'parents' => ['container'],
        'submittedInput' => [
          'container' => ['uri' => ''],
        ],
        'mockStatusCode' => 500,
        'expectedStatusClasses' => ['fa-solid', 'fa-circle'],
        'expectedStatusTitle' => 'Update Link URL to check status.',
      ],
      'No input, direct value' => [
        'parents' => ['value'],
        'submittedInput' => [
          'value' => ['uri' => ''],
        ],
        'mockStatusCode' => 500,
        'expectedStatusClasses' => ['fa-solid', 'fa-circle'],
        'expectedStatusTitle' => 'Update Link URL to check status.',
      ],
      '200 response input, container' => [
        'parents' => ['container'],
        'submittedInput' => [
          'container' => ['uri' => 'https://utm.codes'],
        ],
        'mockStatusCode' => 200,
        'expectedStatusClasses' => ['fa-solid', 'fa-circle-check'],
        'expectedStatusTitle' => 'Link appears valid.',
      ],
      '200 response input, direct value' => [
        'parents' => ['value'],
        'submittedInput' => [
          'value' => ['uri' => 'https://utm.codes'],
        ],
        'mockStatusCode' => 200,
        'expectedStatusClasses' => ['fa-solid', 'fa-circle-check'],
        'expectedStatusTitle' => 'Link appears valid.',
      ],
      '404 response input, container' => [
        'parents' => ['container'],
        'submittedInput' => [
          'container' => ['uri' => 'https://utm.codes/404'],
        ],
        'mockStatusCode' => 404,
        'expectedStatusClasses' => ['fa-solid', 'fa-circle-xmark'],
        'expectedStatusTitle' => 'Link appears invalid, please check before saving.',
      ],
      '404 response input, direct value' => [
        'parents' => ['value'],
        'submittedInput' => [
          'value' => ['uri' => 'https://utm.codes/404'],
        ],
        'mockStatusCode' => 404,
        'expectedStatusClasses' => ['fa-solid', 'fa-circle-xmark'],
        'expectedStatusTitle' => 'Link appears invalid, please check before saving.',
      ],
      'Invalid uri input script, container' => [
        'parents' => ['container'],
        'submittedInput' => [
          'container' => ['uri' => 'data:text/html,<script>alert("bad")</script>'],
        ],
        'mockStatusCode' => 200,
        'expectedStatusClasses' => ['fa-solid', 'fa-circle-question'],
        'expectedStatusTitle' => 'Unable to validate url, please check manually.',
      ],
      'Invalid uri input script, direct value' => [
        'parents' => ['value'],
        'submittedInput' => [
          'value' => ['uri' => 'data:text/html,<script>alert("bad")</script>'],
        ],
        'mockStatusCode' => 404,
        'expectedStatusClasses' => ['fa-solid', 'fa-circle-question'],
        'expectedStatusTitle' => 'Unable to validate url, please check manually.',
      ],
      'Invalid uri input localhost, container' => [
        'parents' => ['container'],
        'submittedInput' => [
          'container' => ['uri' => 'http://localhost'],
        ],
        'mockStatusCode' => 200,
        'expectedStatusClasses' => ['fa-solid', 'fa-circle-question'],
        'expectedStatusTitle' => 'Unable to validate url, please check manually.',
      ],
      'Invalid uri input localhost, direct value' => [
        'parents' => ['value'],
        'submittedInput' => [
          'value' => ['uri' => 'http://localhost'],
        ],
        'mockStatusCode' => 404,
        'expectedStatusClasses' => ['fa-solid', 'fa-circle-question'],
        'expectedStatusTitle' => 'Unable to validate url, please check manually.',
      ],
      'Invalid uri input reserved, container' => [
        'parents' => ['container'],
        'submittedInput' => [
          'container' => ['uri' => 'http://169.254.169.254'],
        ],
        'mockStatusCode' => 200,
        'expectedStatusClasses' => ['fa-solid', 'fa-circle-question'],
        'expectedStatusTitle' => 'Unable to validate url, please check manually.',
      ],
      'Invalid uri input reserved, direct value' => [
        'parents' => ['value'],
        'submittedInput' => [
          'value' => ['uri' => 'http://169.254.169.254'],
        ],
        'mockStatusCode' => 404,
        'expectedStatusClasses' => ['fa-solid', 'fa-circle-question'],
        'expectedStatusTitle' => 'Unable to validate url, please check manually.',
      ],
    ];
  }

}
