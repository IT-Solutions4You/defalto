<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/**
 * Cleans template HTML (PDF Maker and EMAIL Maker body, header, footer) written through the template webservice
 * operations: removes active content with a DOM parser and serializes the cleaned DOM itself, so template variables
 * ($VAR$, %VAR%, #BLOCK#, ##PAGE##) in text and attributes are kept unchanged.
 */
class Core_TemplateHtml_Helper
{
    /** Elements removed together with their content. */
    public const DROP_ELEMENTS = [
        'script', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'base', 'meta', 'link', 'noscript',
        'template', 'portal', 'set', 'animate', 'animatemotion', 'animatetransform', 'animatecolor', 'handler',
        'listener', 'foreignobject',
    ];

    /** Elements replaced by their content. */
    public const UNWRAP_ELEMENTS = ['form', 'button', 'textarea', 'select'];

    /** Attributes holding URLs or values evaluated like URLs. */
    public const URL_ATTRIBUTES = [
        'href', 'src', 'xlink:href', 'action', 'background', 'to', 'values', 'from', 'by', 'poster', 'data', 'srcset',
        'lowsrc', 'dynsrc', 'codebase', 'archive', 'longdesc', 'cite', 'ping', 'usemap', 'attributename',
    ];

    /** Attributes removed whatever their value. */
    public const DROP_ATTRIBUTES = ['srcdoc', 'formaction'];

    /** HTML void elements, serialized without an end tag. */
    public const VOID_ELEMENTS = [
        'area', 'br', 'col', 'embed', 'hr', 'img', 'input', 'keygen', 'param', 'source', 'track', 'wbr', 'basefont',
        'frame', 'isindex', 'spacer',
    ];

    /** Elements whose text is written without escaping. */
    public const RAW_TEXT_ELEMENTS = ['style'];

    /** Largest accepted HTML part in bytes. */
    public const MAX_BYTES = 1000000;

    /** @var string[] descriptions of what was removed */
    protected array $removed = [];

    protected string $part = 'body';

    /**
     * Cleans one HTML part.
     *
     * @param string $html    HTML fragment or document
     * @param string $part    name of the part used in the removed list (body, header, footer)
     * @param array  $removed list the descriptions of removed content are appended to
     * @return string cleaned HTML
     */
    public static function clean(string $html, string $part, array &$removed): string
    {
        $helper = new self();
        $helper->part = $part;
        $cleaned = $helper->cleanHtml($html);
        array_push($removed, ...$helper->removed);

        return $cleaned;
    }

    /**
     * Parses, cleans and serializes the HTML.
     *
     * @param string $html HTML fragment or document
     * @return string
     */
    public function cleanHtml(string $html): string
    {
        if ('' === trim($html)) {
            return $html;
        }

        $isDocument = 1 === preg_match('/<\s*(html|body)[\s>]/i', $html);
        $document = new DOMDocument('1.0', 'UTF-8');
        $source = $isDocument ? $html : '<!DOCTYPE html><html><head></head><body>' . $html . '</body></html>';
        // The charset is declared before the content so that libxml reads UTF-8; the meta element is not serialized.
        $source = preg_replace('/^(\s*(<!DOCTYPE[^>]*>)?)/i', '$1<meta http-equiv="Content-Type" content="text/html; charset=utf-8">', $source, 1);
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML($source, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->documentElement;

        if (!$root) {
            return '';
        }

        if ($isDocument) {
            $this->removeCharsetMeta($root);
            $this->cleanChildren($root);

            return $this->serializeNode($root);
        }

        $body = $document->getElementsByTagName('body')->item(0);

        if (!$body) {
            return '';
        }

        $this->cleanChildren($body);

        return $this->serializeChildren($body);
    }

    /**
     * Removes the charset meta element added before parsing.
     *
     * @param DOMElement $root document element
     * @return void
     */
    protected function removeCharsetMeta(DOMElement $root): void
    {
        foreach ($root->getElementsByTagName('meta') as $meta) {
            if ('content-type' === strtolower($meta->getAttribute('http-equiv'))) {
                $meta->parentNode->removeChild($meta);

                return;
            }
        }
    }

    /**
     * Cleans the children of a node, depth first.
     *
     * @param DOMNode $node parent node
     * @return void
     */
    protected function cleanChildren(DOMNode $node): void
    {
        $children = [];

        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            $this->cleanNode($child);
        }
    }

    /**
     * Cleans one node: removes, unwraps or keeps it and cleans its attributes and children.
     *
     * @param DOMNode $node node
     * @return void
     */
    protected function cleanNode(DOMNode $node): void
    {
        if ($node instanceof DOMComment) {
            if ($this->isCodeComment($node->data)) {
                $this->addRemoved('comment with code');
                $node->parentNode->removeChild($node);
            }

            return;
        }

        if ($node instanceof DOMProcessingInstruction) {
            $this->addRemoved('processing instruction');
            $node->parentNode->removeChild($node);

            return;
        }

        if (!$node instanceof DOMElement) {
            return;
        }

        $name = $this->getLocalName($node);

        if (in_array($name, self::DROP_ELEMENTS, true)) {
            $this->addRemoved(sprintf('<%s> element', $name));
            $node->parentNode->removeChild($node);

            return;
        }

        if ('style' === $name && ($this->hasForeignAncestor($node) || str_contains($node->textContent, '<') || !$this->isSafeCss($node->textContent))) {
            // Browsers parse <style> inside SVG or MathML as markup, not as raw text like libxml does.
            $this->addRemoved('<style> element with unsafe CSS or markup');
            $node->parentNode->removeChild($node);

            return;
        }

        $this->cleanAttributes($node, $name);
        $this->cleanChildren($node);

        if (in_array($name, self::UNWRAP_ELEMENTS, true)) {
            $this->addRemoved(sprintf('<%s> element (content kept)', $name));
            $this->unwrapElement($node);
        }
    }

    /**
     * Tells whether an element is inside an SVG or MathML element.
     *
     * @param DOMNode $node node
     * @return bool
     */
    protected function hasForeignAncestor(DOMNode $node): bool
    {
        for ($parent = $node->parentNode; $parent instanceof DOMElement; $parent = $parent->parentNode) {
            if (in_array($this->getLocalName($parent), ['svg', 'math'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns what the template renderers would turn into active markup. PDF Maker and EMAIL Maker decode HTML entities
     * of the whole template before rendering (EMAIL Maker twice), so encoded markup such as &lt;img onerror=…&gt; in
     * text, attributes, comments or styles becomes real markup. The cleaned HTML is decoded up to three times and each
     * result is cleaned again; anything that cleaning would remove is reported.
     *
     * @param string $html cleaned HTML
     * @param string $part name of the part
     * @return string[] descriptions of the problems, empty when the decoded HTML is safe
     */
    public static function getRenderProblems(string $html, string $part): array
    {
        $problems = [];
        $decoded = $html;

        for ($i = 0; $i < 3; $i++) {
            $next = html_entity_decode($decoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');

            if ($next === $decoded) {
                break;
            }

            $decoded = $next;
            $removed = [];
            self::clean($decoded, $part, $removed);

            foreach ($removed as $description) {
                $problems[$description] = $description . ' (written with HTML entities)';
            }
        }

        return array_values($problems);
    }

    /**
     * Returns the content after the entity decoding of the renderers, for the variable check.
     *
     * @param string $content template part
     * @return string
     */
    public static function getRenderedText(string $content): string
    {
        for ($i = 0; $i < 3; $i++) {
            $next = html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8');

            if ($next === $content) {
                break;
            }

            $content = $next;
        }

        return $content;
    }

    /**
     * Removes event handlers, invalid names and unsafe URL or CSS values from the attributes of an element.
     *
     * @param DOMElement $element element
     * @param string     $name    lower-case local name of the element
     * @return void
     */
    protected function cleanAttributes(DOMElement $element, string $name): void
    {
        $attributes = [];

        foreach ($element->attributes as $attribute) {
            $attributes[] = $attribute;
        }

        foreach ($attributes as $attribute) {
            $attributeName = strtolower($attribute->nodeName);
            $reason = $this->getAttributeRemoveReason($attributeName, (string)$attribute->value);

            if (null !== $reason) {
                $this->addRemoved(sprintf('%s on <%s>', $reason, $name));
                $element->removeAttributeNode($attribute);
            }
        }
    }

    /**
     * Tells why an attribute must be removed.
     *
     * @param string $name  lower-case attribute name
     * @param string $value attribute value
     * @return string|null reason, null to keep the attribute
     */
    public function getAttributeRemoveReason(string $name, string $value): ?string
    {
        if (1 !== preg_match('/^[a-z][a-z0-9_.:-]*$/', $name)) {
            return 'invalid attribute';
        }

        $localName = str_contains($name, ':') && 'xlink:href' !== $name ? substr($name, strrpos($name, ':') + 1) : $name;

        if (str_starts_with($localName, 'on') || in_array($localName, self::DROP_ATTRIBUTES, true)) {
            return sprintf('%s attribute', $name);
        }

        if ((in_array($name, self::URL_ATTRIBUTES, true) || in_array($localName, self::URL_ATTRIBUTES, true)) && !$this->isSafeUrl($value)) {
            return sprintf('unsafe URL in %s', $name);
        }

        if ('style' === $localName && !$this->isSafeCss($value)) {
            return 'unsafe CSS in style';
        }

        return null;
    }

    /**
     * Tells whether a URL value has no script scheme and no data URL other than a raster image.
     *
     * @param string $value attribute value
     * @return bool
     */
    public function isSafeUrl(string $value): bool
    {
        $normalized = $this->normalizeValue($value);

        return !$this->hasUnsafeScheme($normalized);
    }

    /**
     * Tells whether CSS has no script URL, expression, binding, behavior or import.
     *
     * @param string $css CSS text
     * @return bool
     */
    public function isSafeCss(string $css): bool
    {
        $normalized = $this->normalizeValue($css);
        $normalized = preg_replace('#/\*.*?(\*/|$)#s', '', $normalized);

        foreach (['expression(', '-moz-binding', 'behavior:', '@import'] as $needle) {
            if (str_contains($normalized, $needle)) {
                return false;
            }
        }

        return !$this->hasUnsafeScheme($normalized);
    }

    /**
     * Tells whether a normalized value contains a script scheme or a data URL that is not a raster image.
     *
     * @param string $normalized value from normalizeValue()
     * @return bool
     */
    protected function hasUnsafeScheme(string $normalized): bool
    {
        foreach (['javascript:', 'vbscript:', 'livescript:', 'mocha:'] as $scheme) {
            if (str_contains($normalized, $scheme)) {
                return true;
            }
        }

        $offset = 0;

        while (false !== ($position = strpos($normalized, 'data:', $offset))) {
            if (1 !== preg_match('#^data:image/(png|jpe?g|gif|webp|bmp)[;,]#', substr($normalized, $position))) {
                return true;
            }

            $offset = $position + 5;
        }

        return false;
    }

    /**
     * Decodes HTML entities (also without a semicolon) and CSS escapes repeatedly, removes whitespace, control and
     * invisible characters and lower-cases the value, so that hidden schemes become visible.
     *
     * @param string $value value
     * @return string
     */
    public function normalizeValue(string $value): string
    {
        for ($i = 0; $i < 5; $i++) {
            $previous = $value;
            $value = preg_replace_callback('/&#(x[0-9a-f]+|[0-9]+);?/i', [$this, 'decodeNumericEntity'], $value);
            $value = preg_replace_callback('/&(colon|tab|newline|lpar|rpar|sol|bsol|period|comma|semi|lt|gt|quot|apos|amp|nbsp)(?![a-z0-9]);?/i', [$this, 'decodeNamedEntity'], $value);
            $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $value = preg_replace_callback('/\\\\([0-9a-f]{1,6})\s?/i', [$this, 'decodeCssEscape'], $value);
            $value = preg_replace('/\\\\(.)/su', '$1', $value);

            if ($previous === $value) {
                break;
            }
        }

        $value = preg_replace('/[\x00-\x20\x7f]|[\x{0080}-\x{009f}\x{00a0}\x{00ad}\x{1680}\x{180e}\x{2000}-\x{200f}\x{2028}-\x{202f}\x{205f}-\x{206f}\x{3000}\x{feff}]/u', '', $value) ?? '';

        return mb_strtolower($value, 'UTF-8');
    }

    /**
     * Decodes a numeric entity match.
     *
     * @param array $match preg match
     * @return string
     */
    protected function decodeNumericEntity(array $match): string
    {
        $code = 'x' === strtolower($match[1][0]) ? hexdec(substr($match[1], 1)) : (int)$match[1];

        return $this->getCharacter((int)$code);
    }

    /**
     * Decodes a named entity match that browsers accept without a semicolon.
     *
     * @param array $match preg match
     * @return string
     */
    protected function decodeNamedEntity(array $match): string
    {
        $characters = [
            'colon' => ':', 'tab' => "\t", 'newline' => "\n", 'lpar' => '(', 'rpar' => ')', 'sol' => '/', 'bsol' => '\\',
            'period' => '.', 'comma' => ',', 'semi' => ';', 'lt' => '<', 'gt' => '>', 'quot' => '"', 'apos' => "'",
            'amp' => '&', 'nbsp' => ' ',
        ];

        return $characters[strtolower($match[1])] ?? $match[0];
    }

    /**
     * Decodes a CSS hexadecimal escape match.
     *
     * @param array $match preg match
     * @return string
     */
    protected function decodeCssEscape(array $match): string
    {
        return $this->getCharacter((int)hexdec($match[1]));
    }

    /**
     * Returns the UTF-8 character of a code point; invalid code points become an empty string.
     *
     * @param int $code code point
     * @return string
     */
    protected function getCharacter(int $code): string
    {
        if (0 > $code || 0x10FFFF < $code || (0xD800 <= $code && 0xDFFF >= $code)) {
            return '';
        }

        return (string)mb_chr($code, 'UTF-8');
    }

    /**
     * Tells whether a comment contains markup or conditional code.
     *
     * @param string $comment comment text
     * @return bool
     */
    protected function isCodeComment(string $comment): bool
    {
        return 1 === preg_match('/[<>]|\[\s*if|endif|--|script|javascript:/i', $comment);
    }

    /**
     * Replaces an element by its children.
     *
     * @param DOMElement $element element
     * @return void
     */
    protected function unwrapElement(DOMElement $element): void
    {
        $parent = $element->parentNode;

        while ($element->firstChild) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }

    /**
     * Returns the lower-case element name without a namespace prefix.
     *
     * @param DOMElement $element element
     * @return string
     */
    protected function getLocalName(DOMElement $element): string
    {
        $name = strtolower($element->nodeName);

        return str_contains($name, ':') ? substr($name, strrpos($name, ':') + 1) : $name;
    }

    /**
     * Records a removed item.
     *
     * @param string $description what was removed
     * @return void
     */
    protected function addRemoved(string $description): void
    {
        $this->removed[] = sprintf('%s: %s', $this->part, $description);
    }

    /**
     * Serializes the children of a node.
     *
     * @param DOMNode $node node
     * @return string
     */
    public function serializeChildren(DOMNode $node): string
    {
        $html = '';

        foreach ($node->childNodes as $child) {
            $html .= $this->serializeNode($child);
        }

        return $html;
    }

    /**
     * Serializes a node without URL-escaping attribute values (libxml saveHTML() would encode $VARIABLE$ in href/src).
     *
     * @param DOMNode $node node
     * @return string
     */
    public function serializeNode(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            $parent = $node->parentNode;

            if ($parent instanceof DOMElement && in_array(strtolower($parent->nodeName), self::RAW_TEXT_ELEMENTS, true)) {
                return str_ireplace('</style', '<\/style', $node->data);
            }

            return $this->escapeText($node->data);
        }

        if ($node instanceof DOMComment) {
            return '<!--' . $node->data . '-->';
        }

        if (!$node instanceof DOMElement) {
            return '';
        }

        $name = strtolower($node->nodeName);
        $html = '<' . $name;

        foreach ($node->attributes as $attribute) {
            $html .= ' ' . strtolower($attribute->nodeName) . '="' . $this->escapeAttribute((string)$attribute->value) . '"';
        }

        $html .= '>';

        if (in_array($name, self::VOID_ELEMENTS, true)) {
            return $html;
        }

        return $html . $this->serializeChildren($node) . '</' . $name . '>';
    }

    /**
     * Escapes text content.
     *
     * @param string $text text
     * @return string
     */
    protected function escapeText(string $text): string
    {
        return str_replace(['&', '<', '>', "\u{00A0}"], ['&amp;', '&lt;', '&gt;', '&nbsp;'], $text);
    }

    /**
     * Escapes an attribute value written in double quotes.
     *
     * @param string $value value
     * @return string
     */
    protected function escapeAttribute(string $value): string
    {
        return str_replace(['&', '"', '<', '>', "\u{00A0}"], ['&amp;', '&quot;', '&lt;', '&gt;', '&nbsp;'], $value);
    }
}
