<?php

namespace App\Traits;

use App\Enums\ImportTypeEnum;
use Illuminate\Support\Facades\Log;
use SimpleXMLElement;

trait HasXMLParsing
{
    /**
     * Parse XML content from string
     *
     * @throws \RuntimeException
     */
    protected function parseXMLContent(string $content, ImportTypeEnum $type): SimpleXMLElement
    {
        libxml_use_internal_errors(true);

        $xml = simplexml_load_string($content, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NOENT);

        if ($xml === false) {
            $errors = libxml_get_errors();
            libxml_clear_errors();

            $errorMessages = array_map(
                fn($error) => trim($error->message) . " (line {$error->line})",
                $errors
            );

            Log::error('XML parsing failed', [
                'type' => $type->value,
                'errors' => $errorMessages,
            ]);

            throw new \RuntimeException(
                'Falha ao parsear XML: ' . implode('; ', $errorMessages)
            );
        }

        $expectedRoot = $type->xmlRootElement();
        if ($xml->getName() !== $expectedRoot) {
            throw new \RuntimeException(
                "Elemento raiz inválido: esperado '{$expectedRoot}', encontrado '{$xml->getName()}'"
            );
        }

        return $xml;
    }

    /**
     * Extract child elements from parsed XML
     */
    protected function extractXMLChildren(SimpleXMLElement $xml, ImportTypeEnum $type): array
    {
        $childElement = $type->xmlChildElement();
        $children = [];

        foreach ($xml->{$childElement} as $child) {
            $children[] = $child;
        }

        return $children;
    }

    /**
     * Get attribute value from XML element safely
     */
    protected function xmlAttribute(SimpleXMLElement $element, string $attribute, $default = null): ?string
    {
        $attrs = $element->attributes();
        if (isset($attrs[$attribute])) {
            return (string) $attrs[$attribute];
        }

        return $default;
    }

    /**
     * Get text content from XML element safely
     */
    protected function xmlText(SimpleXMLElement $element): string
    {
        return trim((string) $element);
    }

    /**
     * Get child element value safely
     */
    protected function xmlChild(SimpleXMLElement $element, string $childName, $default = null): ?string
    {
        if (isset($element->{$childName})) {
            return trim((string) $element->{$childName});
        }

        return $default;
    }

    /**
     * Validate required XML attributes exist
     */
    protected function validateXMLAttributes(SimpleXMLElement $element, array $requiredAttributes): array
    {
        $missing = [];
        foreach ($requiredAttributes as $attr) {
            if ($this->xmlAttribute($element, $attr) === null) {
                $missing[] = $attr;
            }
        }

        return $missing;
    }

    /**
     * Read XML file content with size validation
     *
     * @throws \RuntimeException
     */
    protected function readXMLFile(string $filePath, int $maxSizeBytes = 52428800): string
    {
        if (!file_exists($filePath)) {
            throw new \RuntimeException("Arquivo XML não encontrado: {$filePath}");
        }

        $size = filesize($filePath);
        if ($size > $maxSizeBytes) {
            throw new \RuntimeException(
                "Arquivo XML excede o tamanho máximo: " . round($size / 1048576, 2) . "MB (max: " . round($maxSizeBytes / 1048576, 2) . "MB)"
            );
        }

        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new \RuntimeException("Falha ao ler arquivo XML: {$filePath}");
        }

        return $content;
    }
}
