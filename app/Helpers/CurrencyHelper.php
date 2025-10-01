<?php

namespace App\Helpers;

/**
 * Currency Helper
 * Manages currency symbols and formatting
 */
class CurrencyHelper
{
  /**
   * Get currency symbol based on currency code
   */
  public static function getSymbol($currencyCode)
  {
    $symbols = [
      'USD' => '$',
      'EUR' => '€',
      'GBP' => '£',
      'JPY' => '¥',
      'CNY' => '¥',
      'INR' => '₹',
      'AUD' => 'A$',
      'CAD' => 'C$',
      'CHF' => 'CHF',
      'SEK' => 'kr',
      'NZD' => 'NZ$',
      'MXN' => 'MX$',
      'SGD' => 'S$',
      'HKD' => 'HK$',
      'NOK' => 'kr',
      'KRW' => '₩',
      'TRY' => '₺',
      'RUB' => '₽',
      'BRL' => 'R$',
      'ZAR' => 'R',
    ];

    return $symbols[$currencyCode] ?? '$';
  }

  /**
   * Get currency name based on currency code
   */
  public static function getName($currencyCode)
  {
    $names = [
      'USD' => 'US Dollar',
      'EUR' => 'Euro',
      'GBP' => 'British Pound',
      'JPY' => 'Japanese Yen',
      'CNY' => 'Chinese Yuan',
      'INR' => 'Indian Rupee',
      'AUD' => 'Australian Dollar',
      'CAD' => 'Canadian Dollar',
      'CHF' => 'Swiss Franc',
      'SEK' => 'Swedish Krona',
      'NZD' => 'New Zealand Dollar',
      'MXN' => 'Mexican Peso',
      'SGD' => 'Singapore Dollar',
      'HKD' => 'Hong Kong Dollar',
      'NOK' => 'Norwegian Krone',
      'KRW' => 'South Korean Won',
      'TRY' => 'Turkish Lira',
      'RUB' => 'Russian Ruble',
      'BRL' => 'Brazilian Real',
      'ZAR' => 'South African Rand',
    ];

    return $names[$currencyCode] ?? 'US Dollar';
  }

  /**
   * Format price with currency symbol
   */
  public static function format($amount, $currencyCode = 'USD', $decimals = 2)
  {
    $symbol = self::getSymbol($currencyCode);
    $formattedAmount = number_format($amount, $decimals);

    // For currencies where symbol goes after (like Turkish Lira)
    $symbolAfter = ['TRY', 'SEK', 'NOK'];

    if (in_array($currencyCode, $symbolAfter)) {
      return $formattedAmount . ' ' . $symbol;
    }

    return $symbol . $formattedAmount;
  }

  /**
   * Get all available currencies
   */
  public static function getAllCurrencies()
  {
    return [
      'USD' => ['name' => 'US Dollar', 'symbol' => '$'],
      'EUR' => ['name' => 'Euro', 'symbol' => '€'],
      'GBP' => ['name' => 'British Pound', 'symbol' => '£'],
      'JPY' => ['name' => 'Japanese Yen', 'symbol' => '¥'],
      'CNY' => ['name' => 'Chinese Yuan', 'symbol' => '¥'],
      'INR' => ['name' => 'Indian Rupee', 'symbol' => '₹'],
      'AUD' => ['name' => 'Australian Dollar', 'symbol' => 'A$'],
      'CAD' => ['name' => 'Canadian Dollar', 'symbol' => 'C$'],
      'CHF' => ['name' => 'Swiss Franc', 'symbol' => 'CHF'],
      'SEK' => ['name' => 'Swedish Krona', 'symbol' => 'kr'],
    ];
  }
}
