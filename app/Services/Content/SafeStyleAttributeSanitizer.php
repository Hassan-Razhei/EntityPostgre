<?php

namespace App\Services\Content;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Keeps the small inline-style subset used by the editor and removes CSS
 * vectors that can load resources or execute code.
 */
final class SafeStyleAttributeSanitizer implements AttributeSanitizerInterface
{
    private const SAFE_PROPERTIES = [
        'text-align',
        'color',
        'background-color',
        'font-weight',
        'font-style',
        'text-decoration',
        'font-size',
    ];

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        $safe = [];

        foreach (explode(';', $value) as $declaration) {
            $parts = explode(':', $declaration, 2);

            if (count($parts) !== 2) {
                continue;
            }

            $property = strtolower(trim($parts[0]));
            $propertyValue = trim($parts[1]);

            if (! in_array($property, self::SAFE_PROPERTIES, true) || $propertyValue === '') {
                continue;
            }

            if (preg_match('/url\s*\(|expression\s*\(|javascript:|@import|behavior\s*:/i', $propertyValue)) {
                continue;
            }

            $safe[] = $property.': '.$propertyValue;
        }

        return $safe === [] ? null : implode('; ', $safe);
    }
}
