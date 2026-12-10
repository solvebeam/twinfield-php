<?php

declare(strict_types=1);

namespace SolveBeam\Twinfield\Soap;

use DOMElement;
use LogicException;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use SolveBeam\Twinfield\Soap\SoapArray;
use SolveBeam\Twinfield\Soap\SoapName;
use SolveBeam\Twinfield\UnexpectedResponseException;

/**
 * Maps a SOAP response element onto a response class.
 *
 * @internal
 */
final class SoapResponseMapper
{
    /**
     * @template T of object
     *
     * @param class-string<T> $responseClass
     *
     * @return T
     */
    public function mapFromResponseElement(string $responseClass, DOMElement $element): object
    {
        if (!class_exists($responseClass)) {
            throw new LogicException(sprintf('Response class "%s" does not exist.', $responseClass));
        }

        $reflection = new ReflectionClass($responseClass);
        $attrs = $reflection->getAttributes(SoapName::class);

        if ($attrs === []) {
            throw new LogicException(sprintf(
                'Class "%s" must be annotated with #[SoapName].',
                $responseClass
            ));
        }

        $responseAttr = $attrs[0]->newInstance();
        $responseElement = $this->findFirstElementByLocalName($element, $responseAttr->name);
        if (!$responseElement instanceof DOMElement) {
            throw new UnexpectedResponseException(sprintf(
                'Response element "%s" not found in SOAP response.',
                $responseAttr->name
            ));
        }

        $response = $this->mapObject($responseClass, $responseElement);

        if (!$response instanceof $responseClass) {
            throw new LogicException(sprintf('Mapped response is not a "%s".', $responseClass));
        }

        return $response;
    }

    private function mapObject(string $className, DOMElement $element): object
    {
        if (!class_exists($className)) {
            throw new LogicException(sprintf('Class "%s" does not exist.', $className));
        }

        $reflection = new ReflectionClass($className);

        // Check if this class is a SoapArray type
        $soapArrayAttrs = $reflection->getAttributes(SoapArray::class);
        if ($soapArrayAttrs !== []) {
            return $this->mapSoapArray($reflection, $soapArrayAttrs[0]->newInstance(), $element);
        }

        $constructor = $reflection->getConstructor();

        if ($constructor === null) {
            // No constructor, create empty instance
            return $reflection->newInstance();
        }

        $constructorArgs = [];
        foreach ($constructor->getParameters() as $param) {
            $paramName = $param->getName();
            $value = $this->findMapForParameter($param, $element);
            $constructorArgs[$paramName] = $value;
        }

        return $reflection->newInstanceArgs(array_values($constructorArgs));
    }

    private function findMapForParameter(ReflectionParameter $param, DOMElement $element): mixed
    {
        $type = $param->getType();
        if (!$type instanceof ReflectionNamedType) {
            return null;
        }

        $xmlElementName = $this->getXmlElementName($param);  // Will throw if not defined
        $childElement = $this->findFirstElementByLocalName($element, $xmlElementName);

        // If it's a class type (not builtin), recursively map
        if (!$type->isBuiltin()) {
            if ($childElement === null && $param->isDefaultValueAvailable()) {
                return $param->getDefaultValue();
            }

            if ($childElement === null) {
                if ($type->allowsNull()) {
                    return null;
                }

                throw new UnexpectedResponseException(sprintf(
                    'Required element "%s" not found for parameter "%s" in XML.',
                    $xmlElementName,
                    $param->getName()
                ));
            }

            return $this->mapObject($type->getName(), $childElement);
        }

        // Primitive type
        if ($childElement === null) {
            if ($param->isDefaultValueAvailable()) {
                return $param->getDefaultValue();
            }

            if ($type->allowsNull()) {
                return null;
            }

            throw new UnexpectedResponseException(sprintf(
                'Required element "%s" not found for parameter "%s" in XML.',
                $xmlElementName,
                $param->getName()
            ));
        }

        $value = trim($childElement->textContent);

        return $this->coerceValue($value, $type);
    }

    /**
     * @param ReflectionClass<object> $reflection
     */
    private function mapSoapArray(ReflectionClass $reflection, SoapArray $soapArray, DOMElement $element): object
    {
        $items = [];
        foreach ($element->childNodes as $child) {
            if (!$child instanceof DOMElement || $child->localName !== $soapArray->elementName) {
                continue;
            }

            $items[] = $this->isBuiltinType($soapArray->type)
                ? $this->coerceValue(trim($child->textContent), $soapArray->type)
                : $this->mapObject($soapArray->type, $child);
        }

        return $reflection->newInstance($items);
    }

    private function isBuiltinType(string $type): bool
    {
        return in_array($type, ['string', 'int', 'float', 'bool'], true);
    }

    private function getXmlElementName(ReflectionParameter $param): string
    {
        // SoapName attribute is REQUIRED
        $attrs = $param->getAttributes(SoapName::class);
        if ($attrs === []) {
            throw new LogicException(sprintf(
                'Parameter "%s" must be annotated with #[SoapName(...)] to map SOAP response elements explicitly.',
                $param->getName()
            ));
        }

        return $attrs[0]->newInstance()->name;
    }

    private function findFirstElementByLocalName(DOMElement $parent, string $localName): ?DOMElement
    {
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $localName) {
                return $child;
            }
        }

        return null;
    }

    private function coerceValue(string $value, ReflectionNamedType|string $type): mixed
    {
        $typeName = $type instanceof ReflectionNamedType ? $type->getName() : $type;

        $invalid = static fn (): UnexpectedResponseException => new UnexpectedResponseException(sprintf(
            'Expected %s in SOAP response, got "%s".',
            $typeName,
            $value,
        ));

        return match ($typeName) {
            'int' => preg_match('~^-?\d+$~', $value) === 1 ? (int) $value : throw $invalid(),
            'float' => is_numeric($value) ? (float) $value : throw $invalid(),
            'bool' => match (strtolower($value)) {
                'true', '1' => true,
                'false', '0' => false,
                default => throw $invalid(),
            },
            default => $value,
        };
    }
}
