<?php

declare(strict_types=1);

namespace Survos\XmlMapper\Tests;

use PHPUnit\Framework\TestCase;
use Survos\XmlMapper\Mapper;
use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Children;
use Survos\XmlMapper\Mapping\Element;
use Survos\XmlMapper\Mapping\MixedContent;
use Survos\XmlMapper\Mapping\Ref;
use Survos\XmlMapper\Mapping\Text;

#[Element('book')]
final class Book
{
    #[Attr] public bool $published;
    #[Children([Paragraph::class], required: true)] public array $paragraphs;
}

#[Element('p')]
final class Paragraph
{
    #[Attr, Ref('author')] public ?string $by = null;
    #[MixedContent([Emphasis::class], preserveWhitespace: true)] public array $content;
}

#[Element('em', inline: true)]
final class Emphasis
{
    #[Text] public string $text;
}

final class MapperTest extends TestCase
{
    public function testMixedContentRoundTripAndReferences(): void
    {
        $mapper = new Mapper('urn:book', [Book::class]);
        $xml = "<book xmlns=\"urn:book\" published=\"yes\"><p by=\"a\">  One  <em>two</em>\n three  </p></book>";
        $book = $mapper->read($xml);
        self::assertInstanceOf(Book::class, $book);
        self::assertTrue($book->published);
        self::assertSame('two', $book->paragraphs[0]->content[1]->text);
        $written = $mapper->write($book);
        self::assertStringContainsString("  One  <em>two</em>\n three  ", $written);
        self::assertSame($written, $mapper->write($mapper->read($written)));
        self::assertSame(['book: author:a is not in the index'], $mapper->unresolved($book, []));
        self::assertSame([], $mapper->unresolved($book, ['author' => ['a' => true]]));
        $doc = new \DOMDocument();
        self::assertTrue($doc->loadXML($written, LIBXML_NONET));
        self::assertTrue($doc->relaxNGValidateSource($mapper->relaxNg()));
    }

    public function testXmlBooleanVocabulary(): void
    {
        $mapper = new Mapper('urn:book', [Book::class], xmlBooleans: true);
        $xml = '<book xmlns="urn:book" published="1"><p>text</p></book>';
        $book = $mapper->read($xml);
        self::assertTrue($book->published);
        self::assertStringContainsString('published="true"', $mapper->write($book));
        self::assertStringContainsString('<data type="boolean"/>', $mapper->relaxNg());
        self::assertFalse($mapper->read(str_replace('"1"', '"false"', $xml))->published);
        $this->expectException(\InvalidArgumentException::class);
        $mapper->read(str_replace('"1"', '"maybe"', $xml));
    }
}
