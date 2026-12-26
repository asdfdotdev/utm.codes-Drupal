<?php

namespace Drupal\utm_dot_codes\Element;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Attribute\FormElement;
use Drupal\Core\Render\Element\FormElementBase;
use GuzzleHttp\Exception\RequestException;

/**
 * Provides a custom URL input element with a blur-updated indicator.
 */
#[FormElement('utm_dot_codes_url_check')]
class UrlCheck extends FormElementBase {

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getInfo() {
    return [
      '#input' => TRUE,
      '#process' => [
        [UrlCheck::class, 'checkUrl'],
      ],
      '#theme_wrappers' => ['form_element'],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function valueCallback(&$element, $input, FormStateInterface $form_state) {
    if (!empty($input)) {
      return [
        'uri' => $input['container']['uri'] ?? ($input['uri'] ?? ''),
      ];
    }

    return [
      'uri' => $element['#default_value']['uri'] ?? '',
    ];
  }

  /**
   * Processes the composite form element structure.
   *
   * @param array $element
   *   The form element array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current state of the form.
   * @param array $complete_form
   *   The complete form structure array.
   *
   * @return array
   *   The processed form element.
   *
   * @throws \GuzzleHttp\Exception\TransferException
   *   Caught internally if the HTTP check fails.
   */
  public static function checkUrl(&$element, FormStateInterface $form_state, &$complete_form) {
    $wrapperId = 'utm-dot-codes-link--status-wrapper';
    $statusClasses = ['fa-solid', 'fa-circle'];
    $statusTitle = t('Update Link URL to check status.');

    $inputParents = array_merge($element['#parents'], ['url_check', 'uri']);
    $currentUrl = $form_state->getValue($inputParents) ?: ($element['#value']['uri'] ?? '');

    if ($currentUrl !== '' && $form_state->isRebuilding()) {
      if (!self::isValidUrl($currentUrl)) {
        $statusCode = -1;
      }
      else {
        try {
          $response = \Drupal::httpClient()->request(
            'HEAD',
            $currentUrl,
            [
              'timeout' => 4.0,
              'allow_redirects' => TRUE,
              'http_errors' => TRUE,
            ]
          );
          $statusCode = $response->getStatusCode();
        }
        catch (RequestException $exception) {
          $statusCode = $exception->getResponse()->getStatusCode();
        }
      }

      switch ($statusCode) {
        // Valid.
        case 200:
          $statusClasses = ['fa-solid', 'fa-circle-check'];
          $statusTitle = t('Link appears valid.');
          break;

        // Invalid.
        case 400:
        case 401:
        case 403:
        case 404:
        case 500:
        case 502:
          $statusClasses = ['fa-solid', 'fa-circle-xmark'];
          $statusTitle = t('Link appears invalid, please check before saving.');
          break;

        default:
          // Unknown.
          $statusClasses = ['fa-solid', 'fa-circle-question'];
          $statusTitle = t('Unable to validate url, please check manually.');
          break;
      }
    }

    $element['url_check'] = [
      '#tree' => TRUE,
      '#type' => 'container',
      '#attributes' => [
        'class' => ['utm-dot-codes-url-check-wrapper'],
      ],
      'uri' => [
        '#type' => 'url',
        '#title' => $element['#title'] ?? NULL,
        '#title_display' => 'invisible',
        '#default_value' => $element['#value']['uri'] ?? '',
        '#ajax' => [
          'callback' => [UrlCheck::class, 'ajaxCallback'],
          'wrapper' => $wrapperId,
          'event' => 'blur',
          'disable-refocus' => TRUE,
          'progress' => [
            'type' => 'throbber',
            'message' => NULL,
          ],
        ],
      ],
      'status' => [
        '#type' => 'container',
        '#id' => $wrapperId,
        '#attributes' => [
          'class' => ['utm-dot-codes-url-check-status'],
        ],
        'icon' => [
          '#type' => 'html_tag',
          '#tag' => 'i',
          '#attributes' => [
            'class' => $statusClasses,
            'title' => $statusTitle,
          ],
        ],
      ],
    ];

    return $element;
  }

  /**
   * AJAX callback returning only our url check status container.
   */
  public static function ajaxCallback(array &$form, FormStateInterface $form_state) {
    $triggeringElementParents = array_slice($form_state->getTriggeringElement()['#array_parents'], 0, -1);
    return NestedArray::getValue($form, $triggeringElementParents)['status'];
  }

  /**
   * Perform basic validation on a provided URL.
   *
   * Requirements for a valid URL include:
   * - External to Drupal
   * - Valid format
   * - Includes a host
   * - Host does not resolve to a private or reserved IP.
   *
   * @param string $url
   *   The url to validate.
   *
   * @return bool
   *   TRUE if valid, otherwise FALSE.
   */
  private static function isValidUrl($url): bool {
    $urlIsValid = FALSE;

    try {
      if (UrlHelper::isExternal($url) && UrlHelper::isValid($url, TRUE)) {
        $urlHost = parse_url($url, PHP_URL_HOST);

        if (!empty($urlHost)) {
          $records = dns_get_record($urlHost, DNS_A + DNS_AAAA);

          foreach ($records as $record) {
            $recordIp = $record['ip'] ?? $record['ipv6'] ?? NULL;

            if (filter_var(
              $recordIp,
              FILTER_VALIDATE_IP,
              FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            )) {
              $urlIsValid = TRUE;
              break;
            }
          }
        }
      }
    }
    catch (\Exception) {
      \Drupal::logger('utm_dot_codes')->info(
        'Invalid url passed to url check, validation failed for url @url.',
        [
          '@url' => Html::escape($url),
        ]
      );
    }

    return $urlIsValid;
  }

}
