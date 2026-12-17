# Working with XML in Survos

## Choose the representation from the data

Keep JSONL for independent rows that need streaming, filtering, appending or retries. Choose XML for an existing XML standard or when order and nesting carry meaning. For example, a direction between two halves of one verse belongs at that position. Use one mixed property so the sequence survives. A catalog of millions of independent records can still use JSONL even when one field links to a structured XML document.

## Before adding a mapping

1. Inspect representative originals from at least two providers when implementing a standard. Record their namespace URIs, attributes, ID conventions, mixed text and exceptional cases. Save provenance and keep the originals unchanged.
2. Look for an existing vocabulary library. Use `Survos\Tei\Reader` for TEI and `Survos\Slugline\Lantern\Lantern` for Lantern. Keep domain rules and provider corrections there. This package owns only generic mapping. Use the `Survos\XmlMapper` namespace for all new mappings.
3. Model the smallest useful subtree. Register the namespace URI and explicit roots. Map child objects with types, use nullable properties for optional fields and mark inline elements explicitly. Constructors are bypassed during hydration. Validate required values before consuming input.
4. For mixed content test punctuation, adjacent inline tags, whitespace-only nodes, Unicode, nested markup and text on both sides. Use `preserveWhitespace: true` where normalization changes meaning. Test `read → write → read` for meaning and `write → read → write` for stable output when authoring.
5. Validate generated output and check references separately. Include a negative fixture. Never infer full conformance or lossless storage from a successful read. Reject or explicitly account for unmapped content. Keep large inputs bounded and disable external resource loading.

## Verifying a shared change

In mono, run the following from the repository root. For external corpus checks set `TEI_FIXTURES` as described in `lib/tei/README.md`.

```sh
vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php \
  lib/xml-mapper/tests lib/tei/tests lib/slugline/tests bu/slugline-bundle/tests
```

Compare the generated Lantern grammar and representative script, cast and staging exports before and after changes. Check whether a formatting change would invalidate hashes used by consumers. Publish the mapper before updating application locks. Never edit installed vendor files to simulate a release.
