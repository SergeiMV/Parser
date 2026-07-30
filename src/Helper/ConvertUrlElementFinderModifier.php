<?php

declare(strict_types=1);

namespace Xparse\Parser\Helper;

use DOMElement;
use DOMNodeList;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use InvalidArgumentException;
use Xparse\ElementFinder\DomNodeListAction\DomNodeListActionInterface;

/**
 * @internal
 * @author Ivan Shcherbak <alotofall@gmail.com>
 */
class ConvertUrlElementFinderModifier implements DomNodeListActionInterface
{
    public function __construct(
        private readonly string $affectedUrl,
        private readonly string $baseUrl
    ) {
    }

    final public function execute(DOMNodeList $nodeList): void
    {
        $affected = new Uri($this->affectedUrl);
        foreach ($nodeList as $element) {
            assert($element instanceof DOMElement);
            $attribute = $this->attributeName($element);
            $relative = trim($element->getAttribute($attribute));
            try {
                $relativeUri = new Uri($relative);
            } catch (InvalidArgumentException) {
                continue;
            }
            if (! preg_match('!^\s*javascript\s*:\s*!', $relative)) {
                if ($this->baseUrl !== '' && ! preg_match('!^(/|http)!i', $relativeUri->getScheme())) {
                    $relativeUri = UriResolver::resolve(new Uri($this->baseUrl), $relativeUri);
                }
                $url = UriResolver::resolve($affected, $relativeUri)->__toString();
                $element->setAttribute($attribute, $url);
            }
        }
    }

    private function attributeName(DOMElement $element): string
    {
        $name = 'href';
        if ($element->tagName === 'form' && $element->hasAttribute('action') === true) {
            $name = 'action';
        } elseif ($element->hasAttribute('src') === true) {
            $name = 'src';
        }
        return $name;
    }
}
