<?php

namespace Drupal\utm_dot_codes\Plugin\Field\FieldWidget;

use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Plugin implementation of the 'utm_dot_codes_url_check' widget.
 */
#[FieldWidget(
  id: 'utm_dot_codes_url_check',
  label: new TranslatableMarkup('URL input with response code check.'),
  field_types: ['link'],
)]
class UrlCheckWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state) {
    return $element + [
      '#type' => 'utm_dot_codes_url_check',
      '#title' => $this->fieldDefinition->getLabel(),
      '#default_value' => [
        'uri' => $items[$delta]->uri ?? '',
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function massageFormValues(array $values, array $form, FormStateInterface $form_state) {
    foreach ($values as $delta => $value) {
      $uri_value = $value['url_check']['uri'] ?? ($value['uri'] ?? '');

      if (!empty($uri_value)) {
        $values[$delta] = ['uri' => $uri_value];
      }
      else {
        unset($values[$delta]);
      }
    }

    return $values;
  }

}
