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
 * Shorten marketing links via the Rebrandly API.
 *
 * @see \Drupal\utm_dot_codes\Plugin\LinkShortenerInterface
 * @see \Drupal\utm_dot_codes\Plugin\LinkShortenerBase
 */
#[LinkShortenerAttribute(
  id: 'utm_dot_codes_link_shortener_rebrandly',
  label: 'Rebrandly',
  description: new TranslatableMarkup('Shorten marketing links via the Rebrandly API.'),
  features: [LinkShortenerFeature::Shorten, LinkShortenerFeature::Domains],
  api_url: 'https://api.rebrandly.com/v1',
  endpoints: [
    LinkShortenerFeature::Shorten->value => '/links',
    LinkShortenerFeature::Domains->value => '/domains',
  ],
)]
class Rebrandly extends LinkShortenerBase {

  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getShortUrl(string $url, MarketingLink $marketingLink): string {
    $shortUrl = '';

    try {
      $rebrandlyShortDomainId = $this->configFactory->get('utm_dot_codes.settings')->get('shortener.domain') ?? '';

      $request = $this->httpClient->request(
        method: 'POST',
        uri: sprintf(
          '%s%s',
          $this->getApiUrl(),
          $this->getApiEndpoint(LinkShortenerFeature::Shorten),
        ),
        options: [
          'headers' => [
            'Content-Type' => 'application/json',
            'apikey' => $this->getApiKey(),
          ],
          'body' => Json::encode([
            'destination' => $url,
            'domain' => [
              'id'  => $rebrandlyShortDomainId,
              'ref' => sprintf('/domains/%s', $rebrandlyShortDomainId),
            ],
          ]),
          'timeout' => 30.0,
          'connect_timeout' => 3.0,
          'allow_redirects' => TRUE,
          'http_errors' => TRUE,
          'verify' => TRUE,
        ],
      );
      $response = Json::decode((string) $request->getBody());
      $shortUrl = sprintf(
        '%s://%s',
        $response['domain']['sharing']['protocol']['default'] ?? '',
        $response['shortUrl'] ?? '',
      );

      if ($shortUrl !== '') {
        $shortUrl = UrlHelper::filterBadProtocol($shortUrl);

        if (!UrlHelper::isValid($shortUrl, TRUE)) {
          $shortUrl = '';

          throw new \Exception('Invalid URL format provided by Rebrandly API.');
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

      $rebrandlyError = $this->t(
        'Unable to shorten link. Rebrandly API error (code: @error_code): @error_message',
        [
          '@error_code' => $errorCode,
          '@error_message' => $errorMessage,
        ],
      );

      $this->getLogger('utm_dot_codes')->error($rebrandlyError);
      $this->messenger()->addError($rebrandlyError);
    }

    return $shortUrl;
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getCustomDomains(): array {
    $domains = [
      '' => 'rebrand.ly - (default)',
    ];

    try {
      $request = $this->httpClient->request(
        method: 'GET',
        uri: sprintf(
          '%s%s?%s',
          $this->getApiUrl(),
          $this->getApiEndpoint(LinkShortenerFeature::Domains),
          http_build_query([
            'orderBy' => 'fullName',
            'orderDir' => 'desc',
            'limit' => 50,
            'active' => 'true',
            'type' => 'user',
          ])
        ),
        options: [
          'headers' => [
            'Accept' => 'application/json',
            'apikey' => $this->getApiKey(),
          ],
        ],
      );
      $rebrandlyDomains = Json::decode((string) $request->getBody());
      $customDomains = [];

      foreach ($rebrandlyDomains as $rebrandlyDomain) {
        $isActive = $rebrandlyDomain['active'];
        $isDnsVerified = ($rebrandlyDomain['status']['dns'] === 'verified');

        if ($isActive && $isDnsVerified) {
          $customDomains[$rebrandlyDomain['id']] = sprintf(
            '%s - (%s)',
            $rebrandlyDomain['fullName'],
            $rebrandlyDomain['id'],
          );
        }
      }

      if ($customDomains !== []) {
        $domains = array_merge($customDomains, $domains);
        ksort($domains);
      }
      else {
        throw new \Exception('No custom domains provided by Rebrandly API. Using default domain.');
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

      $rebrandlyError = $this->t(
        'Unable to fetch custom domains. Rebrandly API error (code: @error_code): @error_message',
        [
          '@error_code' => $errorCode,
          '@error_message' => $errorMessage,
        ],
      );

      $this->getLogger('utm_dot_codes')->error($rebrandlyError);
      $this->messenger()->addError($rebrandlyError);
    }

    return $domains;
  }

}
