<?php

namespace Drupal\utm_dot_codes\Plugin\LinkShortener;

use Drupal\Component\Serialization\Json;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\utm_dot_codes\Entity\MarketingLink;
use Drupal\utm_dot_codes\Plugin\LinkShortenerBase;
use Drupal\utm_dot_codes\Attribute\LinkShortenerAttribute;
use Drupal\utm_dot_codes\Enum\LinkShortenerFeature;

/**
 * Shorten marketing links via the Bitly API.
 *
 * @see \Drupal\utm_dot_codes\Plugin\LinkShortenerInterface
 * @see \Drupal\utm_dot_codes\Plugin\LinkShortenerBase
 */
#[LinkShortenerAttribute(
  id: 'utm_dot_codes_link_shortener_bitly',
  label: 'Bitly',
  description: new TranslatableMarkup('Shorten marketing links via the Bitly API.'),
  features: [LinkShortenerFeature::Shorten],
  api_url: 'https://api-ssl.bitly.com/v4',
  endpoints: [
    LinkShortenerFeature::Shorten->value => '/shorten',
  ],
)]
class Bitly extends LinkShortenerBase {

  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getShortUrl(string $url, MarketingLink $marketingLink): string {
    $shortUrl = '';

    try {
      $request = $this->httpClient->request(
        method: 'POST',
        uri: sprintf(
          '%s%s',
          $this->getApiUrl(),
          $this->getApiEndpoint(LinkShortenerFeature::Shorten),
        ),
        options: [
          'headers' => [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->getApiKey(),
          ],
          'body' => Json::encode([
            'long_url' => $url,
          ]),
        ],
      );
      $response = Json::decode((string) $request->getBody());
      $shortUrl = $response["link"] ?? '';

      if ($shortUrl !== '') {
        $shortUrl = UrlHelper::filterBadProtocol($shortUrl);

        if (!UrlHelper::isValid($shortUrl, TRUE)) {
          $shortUrl = '';

          throw new \Exception('Invalid URL format provided by Bitly API.');
        }
      }
    }
    catch (\Exception $exception) {
      $errorCode = $exception->getCode();

      if (method_exists($exception, 'getResponse')) {
        $response = $exception->getResponse();
        $errorMessage = (string) $response->getBody()->getContents();
      }
      else {
        $errorMessage = $exception->getMessage();
      }

      $bitlyError = $this->t(
        'Unable to shorten link. Bitly API error (code: @error_code): @error_message',
        [
          '@error_code' => $errorCode,
          '@error_message' => $errorMessage,
        ],
      );

      $this->getLogger('utm_dot_codes')->error($bitlyError);
      $this->messenger()->addError($bitlyError);
    }

    return $shortUrl;
  }

}
