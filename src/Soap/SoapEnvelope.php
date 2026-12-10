<?php

declare(strict_types=1);

namespace SolveBeam\Twinfield\Soap;

use DOMDocument;
use DOMElement;
use LogicException;
use Psr\Http\Message\RequestInterface;
use ReflectionClass;
use SolveBeam\Twinfield\Soap\SoapAction;
use SolveBeam\Twinfield\Soap\SoapArray;
use SolveBeam\Twinfield\Soap\SoapName;

/**
 * SOAP envelope of the classic web services (.asmx).
 *
 * @internal
 */
final readonly class SoapEnvelope implements SoapMessage
{
    private const string SOAP_NS = 'http://schemas.xmlsoap.org/soap/envelope/';
    private const string DEFAULT_NAMESPACE = 'http://www.twinfield.com/';

    public function __construct(
        private object $body,
        private object|null $header = null,
        private string $namespace = self::DEFAULT_NAMESPACE,
    ) {
    }

    public function toXml(): string
    {
        $doc = new DOMDocument('1.0', 'UTF-8');

        $bodyAttr = $this->readRequiredClassAttribute($this->body, SoapName::class);
        $bodyElement = $bodyAttr->name;

        $envelope = $doc->createElementNS(self::SOAP_NS, 'soap:Envelope');
        $doc->appendChild($envelope);
        if ($this->namespace !== '') {
            $envelope->setAttribute('xmlns', $this->namespace);
        }

        if ($this->header !== null) {
            $attr = $this->readRequiredClassAttribute($this->header, SoapName::class);
            $element = $attr->name;

            $soapHeader = $doc->createElementNS(self::SOAP_NS, 'soap:Header');

            $soapHeader->appendChild($this->buildInnerElement($doc, $this->header, $this->namespace, $element));
            $envelope->appendChild($soapHeader);
        }

        $soapBody = $doc->createElementNS(self::SOAP_NS, 'soap:Body');
        $soapBody->appendChild($this->buildInnerElement($doc, $this->body, $this->namespace, $bodyElement));
        $envelope->appendChild($soapBody);

        return (string) $doc->saveXML();
    }

    public function toRequest(
        string $url,
        SoapRequestFactory $factory,
        string $method = 'POST',
    ): RequestInterface {
        $actionAttr = $this->readRequiredClassAttribute($this->body, SoapAction::class);
        $action = $actionAttr->action;

        return $factory->createRequest($method, $url)
            ->withHeader('Content-Type', 'text/xml; charset=utf-8')
            ->withHeader('SOAPAction', $action)
            ->withBody($factory->createStream($this->toXml()));
    }

    private function buildInnerElement(
        DOMDocument $doc,
        object $element,
        ?string $namespace,
        string $elementName,
    ): DOMElement {
        $inner = $doc->createElementNS($namespace, $elementName);
        $reflection = new ReflectionClass($element);

        // SoapArray type: serialize items as child elements
        $soapArrayAttrs = $reflection->getAttributes(SoapArray::class);
        if ($soapArrayAttrs !== []) {
            $soapArray = $soapArrayAttrs[0]->newInstance();

            if (!property_exists($element, 'items') || !is_iterable($element->items)) {
                throw new LogicException(sprintf(
                    'Class "%s" with #[SoapArray] must have an iterable "items" property.',
                    $element::class,
                ));
            }

            foreach ($element->items as $item) {
                if (is_object($item)) {
                    $inner->appendChild($this->buildInnerElement($doc, $item, $namespace, $soapArray->elementName));
                } else {
                    $inner->appendChild(
                        $this->textElement($doc, $namespace, $soapArray->elementName, self::text($item)),
                    );
                }
            }

            return $inner;
        }

        // Regular object: serialize properties
        foreach ($reflection->getProperties() as $prop) {
            $nameAttrs = $prop->getAttributes(SoapName::class);
            $xmlName = $nameAttrs !== []
                ? $nameAttrs[0]->newInstance()->name
                : $prop->getName();

            $value = $prop->getValue($element);

            if ($value === null) {
                continue;
            }

            if (is_object($value)) {
                $inner->appendChild($this->buildInnerElement($doc, $value, $namespace, $xmlName));
            } else {
                $inner->appendChild($this->textElement($doc, $namespace, $xmlName, self::text($value)));
            }
        }

        return $inner;
    }

    /**
     * The value argument of createElementNS() is not escaped (`&` breaks it), so set it as text.
     */
    private static function text(mixed $value): string
    {
        if (!is_scalar($value)) {
            throw new LogicException(sprintf('A SOAP element cannot hold a %s.', get_debug_type($value)));
        }

        return (string) $value;
    }

    private function textElement(DOMDocument $doc, ?string $namespace, string $name, string $value): DOMElement
    {
        $element = $doc->createElementNS($namespace, $name);
        $element->appendChild($doc->createTextNode(XmlText::check($value, '<' . $name . '>')));

        return $element;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $attributeClass
     *
     * @return T|null
     */
    private function readAttribute(object $object, string $attributeClass): ?object
    {
        $attrs = (new ReflectionClass($object))->getAttributes($attributeClass);

        return $attrs !== [] ? $attrs[0]->newInstance() : null;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $attributeClass
     *
     * @return T
     */
    private function readRequiredClassAttribute(object $object, string $attributeClass): object
    {
        $attribute = $this->readAttribute($object, $attributeClass);

        if ($attribute === null) {
            throw new LogicException(sprintf(
                'Class "%s" must be annotated with #[%s].',
                $object::class,
                basename(str_replace('\\', '/', $attributeClass))
            ));
        }

        return $attribute;
    }
}
