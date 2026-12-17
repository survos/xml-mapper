# survos/xml-mapper

Map a known XML vocabulary to typed PHP 8.4+ objects, write XML and generate a Relax NG grammar from the same classes. Built on [sabre/xml](https://github.com/sabre-io/xml). No Symfony application or domain library is required.

```sh
composer require survos/xml-mapper
```

## A small document

```php
use Survos\XmlMapper\Mapper;
use Survos\XmlMapper\Mapping\{Attr, Element, MixedContent, Text};

#[Element('em', inline: true)]
final class Emphasis
{
    #[Text] public string $text;
}

#[Element('p')]
final class Paragraph
{
    #[Attr] public ?string $lang = null;
    #[MixedContent([Emphasis::class], preserveWhitespace: true)]
    public array $content = [];
}

$mapper = new Mapper('urn:example', [Paragraph::class]);
$p = $mapper->read('<p xmlns="urn:example" lang="en">An <em>old</em> map.</p>');
echo $p->content[1]->text;  // old
$xml = $mapper->write($p);
$grammar = $mapper->relaxNg();
```

Reading creates a typed object. Validate separately when accepting documents. For example, with ext-dom and a trusted grammar generated from your own classes, check both return values.

```php
$doc = new DOMDocument();
if (!$doc->loadXML($xml, LIBXML_NONET) || !$doc->relaxNGValidateSource($grammar)) {
    throw new InvalidArgumentException('Document does not match the mapped vocabulary.');
}
```

For an existing standard, use its published schema for conformance. A grammar generated from a partial mapping describes only that subset.

## Mapping reference

| Attribute | Meaning |
| --- | --- |
| `#[Element('p')]` | Class representing an element. `inline: true` keeps adjacent spaces in a normalized parent. `oneLine: true` disables sentence splitting for this element. |
| `#[Attr]` | Attribute named after a typed property. Set a name explicitly for a different spelling. Nullable means optional. Use strings for identifiers with leading zeros. |
| `#[Attr(list: true)]` | Space-separated values on an array property. |
| `#[AttrMap(MyEnum::class)]` | Integer-valued attributes keyed by a string-backed enum. |
| `#[Text]` / `#[TextChild('title')]` | Plain text of the current element or a named child. Both normalize whitespace. |
| `#[Child]` / `#[Children([Entry::class])]` | One typed child or an ordered list. Set `required: true` on Children to require at least one in the schema. |
| `#[MixedContent([Emphasis::class])]` | Interleaved strings and objects in document order. Set `preserveWhitespace: true` to retain the surrounding text runs on this property. |
| `#[Ref('author')]` | Add to an attribute to check its key against an external index. Without a kind, the value supplies `kind:key`. |

Reuse one mapper per vocabulary and root context. Each element name has one meaning per mapper. Separate mappers can map the same local name to different types. Pass root class names to `relaxNg(...)` when more than the first registered root is allowed. `refs($document)` reports kind, key and nearest ID. `unresolved($document, ['author' => ['a1' => true]])` checks that targets exist.

## Boundaries

- The default writer normalizes spaces and formats blocks. Opt in to whitespace preservation on **each** mixed property where it matters. Keep the original file for comments, prefixes, entity spelling, unmodeled extensions and archival fidelity.
- Booleans default to `yes` and `no`. Use `new Mapper($ns, $roots, xmlBooleans: true)` for XML boolean values. The default float writer rounds to three decimal places and the generated decimal schema expects nonnegative values. Use strings for exact decimal text.
- The object tree is materialized. For a large collection, stream bounded records first. Never select PHP classes from untrusted XML.
- See the [agent guide](AGENTS.md) and [executable tests](tests/MapperTest.php). Domain examples include [TEI](https://github.com/survos/tei) and [Lantern](https://github.com/survos/slugline).

## Tests

Run `composer install` and `vendor/bin/phpunit tests` in the standalone checkout.
