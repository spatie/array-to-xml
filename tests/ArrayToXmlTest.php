<?php

namespace Spatie\ArrayToXml\Test;

use DOMException;
use Exception;
use Spatie\ArrayToXml\ArrayToXml;
use function Spatie\Snapshots\assertMatchesSnapshot;
use function Spatie\Snapshots\assertMatchesXmlSnapshot;
use Spatie\Snapshots\MatchesSnapshots;

uses(MatchesSnapshots::class);

beforeEach(function () {
    $this->testArray = [
        'Good guy' => [

            'name' => 'Luke Skywalker',
            'weapon' => 'Lightsaber',

        ],
        'Bad guy' => [
            'name' => 'Sauron',
            'weapon' => 'Evil Eye',

        ],
    ];
});

it('can convert an array to xml', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert($this->testArray));
});

it('can handle an empty array', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert([]));
});

it('can receive name for the root element', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert([], 'helloyouluckpeople'));
});

it('can receive name from array for the root element', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert([], [
        'rootElementName' => 'helloyouluckpeople',
    ]));
});

it('can convert attributes to xml for the root element', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert([], [
        '_attributes' => [
            'xmlns' => 'https://github.com/spatie/array-to-xml',
        ],
    ]));
});

test('and root element attributes can also be set in SimpleXMLElement style', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert([], [
        '@attributes' => [
            'xmlns' => 'https://github.com/spatie/array-to-xml',
        ],
    ]));
});

it('throws an exception when converting an array with no keys', function () {
    ArrayToXml::convert(['one', 'two', 'three']);
})->throws(DOMException::class);

it('throws an exception when converting an array with invalid characters key names', function () {
    echo ArrayToXml::convert(['tom & jerry' => 'cartoon characters'], '', false);
})->throws(DOMException::class);

it('will raise an exception when spaces should not be replaced and a key contains a space', function () {
    ArrayToXml::convert($this->testArray, '', false);
})->throws(DOMException::class);

it('can handle values as basic collection', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert([
        'user' => ['one', 'two', 'three'],
    ]));
});

it('can handle zero values in beginning of basic collection', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert([
        'user' => ['0', '1', '0'],
    ]));
});

it('can handle values with namespace as basic collection', function () {
    $root = [
        'rootElementName' => 'root',
        '_attributes' => [
            'xmlns:ns1' => 'https://github.com/spatie/array-to-xml',
        ],
    ];

    assertMatchesXmlSnapshot(ArrayToXml::convert([
        'ns1:user' => ['one', 'two', 'three'],
    ], $root));
});

it('accepts an xml encoding type', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert([], '', false, 'UTF-8'));
});

it('accepts an xml version', function () {
    assertMatchesSnapshot(ArrayToXml::convert([], '', false, null, '1.1'));
});

it('accepts an xml standalone value', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert([], '', false, null, '1.0', [], false));
});

it('accepts an xml declaration value', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert([], '', false, null, '1.0', [], null, false));
});

it('can handle values as collection', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert([
        'user' => [
            [
                'name' => 'een',
                'age' => 10,
            ],
            [
                'name' => 'twee',
                'age' => 12,
            ],
        ],
    ]));
});

it('can handle values with special characters', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert(['name' => 'this & that']));
});

it('can handle values with special control characters', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert(['name' => "i want tothis and \x03 that"]));
});

it('keeps tabs in values', function () {
    $xml = ArrayToXml::convert(['name' => "first\tsecond"]);

    $document = new \DOMDocument();
    $document->loadXML($xml);

    expect($document->getElementsByTagName('name')->item(0)->textContent)->toBe("first\tsecond");
});

it('removes control characters from _value', function () {
    $document = new \DOMDocument();
    $document->loadXML(ArrayToXml::convert(['name' => ['_attributes' => ['lang' => 'en'], '_value' => "this \x03 and\tthat"]]));

    expect($document->getElementsByTagName('name')->item(0)->textContent)->toBe("this  and\tthat");
});

it('removes control characters from attribute values', function (string $key) {
    $value = "café & \"中文\"\tfirst\nsecond\rthird";
    $attributes = [$key => ['title' => "\x00\x01\x0B".$value."\x1F\x7F", 'count' => 42, 'empty' => null]];

    $document = new \DOMDocument();

    expect($document->loadXML(ArrayToXml::convert(['name' => $attributes], $attributes)))->toBeTrue();
    foreach ([$document->documentElement, $document->getElementsByTagName('name')->item(0)] as $element) {
        expect($element->getAttribute('title'))->toBe($value);
        expect($element->getAttribute('count'))->toBe('42');
        expect($element->getAttribute('empty'))->toBe('');
    }
})->with(['_attributes', '@attributes']);

it('removes control characters from values in a numeric array', function () {
    $document = new \DOMDocument();
    $document->loadXML(ArrayToXml::convert(['name' => ["first \x03 value", "second\tvalue \x03"]]));

    $values = array_map(fn ($name) => $name->textContent, iterator_to_array($document->getElementsByTagName('name')));

    expect($values)->toBe(['first  value', "second\tvalue "]);
});

it('removes control characters from cdata while preserving markup and whitespace', function (string $key) {
    $controls = "\x00\x01\x02\x03\x04\x05\x06\x07\x08\x0B\x0C\x0E\x0F\x10\x11\x12\x13\x14\x15\x16\x17\x18\x19\x1A\x1B\x1C\x1D\x1E\x1F\x7F";
    $value = "<p>café & 中文 😀\tfirst\nsecond\rthird</p>";
    $converter = new ArrayToXml(['name' => [$key => $controls.$value.$controls]]);

    expect($converter->toDom()->getElementsByTagName('name')->item(0)->textContent)->toBe($value);

    $document = new \DOMDocument();

    expect($document->loadXML($converter->toXml()))->toBeTrue();
    expect($document->getElementsByTagName('name')->item(0)->textContent)->toBe(str_replace("\r", "\n", $value));
})->with(['_cdata', '@cdata']);

it('preserves scalar cdata values', function (string $key, mixed $value, string $expected) {
    $document = new \DOMDocument();

    expect($document->loadXML(ArrayToXml::convert(['name' => [$key => $value]])))->toBeTrue();
    expect($document->getElementsByTagName('name')->item(0)->textContent)->toBe($expected);
})->with(['_cdata', '@cdata'])->with([
    'empty string' => ['', ''],
    'zero' => [0, '0'],
    'integer' => [-12, '-12'],
    'float' => [1.25, '1.25'],
    'true' => [true, '1'],
    'false' => [false, ''],
]);

it('removes the noncharacters that xml does not allow', function (mixed $value, ?string $encoding) {
    $document = new \DOMDocument();

    expect($document->loadXML(ArrayToXml::convert(['name' => $value], xmlEncoding: $encoding)))->toBeTrue();
    expect($document->getElementsByTagName('name')->item(0)->textContent)->toBe("before after \u{FFFD}");
})->with([
    'value' => ["before\u{FFFE} after\u{FFFF} \u{FFFD}"],
    '_value' => [['_value' => "before\u{FFFE} after\u{FFFF} \u{FFFD}"]],
    '@value' => [['@value' => "before\u{FFFE} after\u{FFFF} \u{FFFD}"]],
    '_cdata' => [['_cdata' => "before\u{FFFE} after\u{FFFF} \u{FFFD}"]],
    '@cdata' => [['@cdata' => "before\u{FFFE} after\u{FFFF} \u{FFFD}"]],
    'numeric array' => [["before\u{FFFE} after\u{FFFF} \u{FFFD}"]],
])->with([null, 'UTF-8']);

it('filters invalid noncharacters from comments without removing valid supplementary characters', function (string $key) {
    $document = new \DOMDocument();

    expect($document->loadXML(ArrayToXml::convert(['name' => [$key => "a\u{FFFE}b\u{FFFF}\u{FFFD}\u{10000}\u{1FFFE}"]])))->toBeTrue();
    expect($document->getElementsByTagName('name')->item(0)->firstChild->nodeValue)->toBe("ab\u{FFFD}\u{10000}\u{1FFFE}");
})->with(['_comment', '@comment']);

it('can group by values when values are in a numeric array', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert(['user' => ['foo', 'bar']]));
});

it('can convert attributes to xml', function () {
    $withAttributes = $this->testArray;
    $withAttributes['Good guy']['_attributes'] = ['nameType' => 1];

    assertMatchesXmlSnapshot(ArrayToXml::convert($withAttributes));
});

it('can handle attributes as collection', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert([
        'user' => [
            [
                '_attributes' => [
                    'name' => 'een',
                    'age' => 10,
                ],
            ],
            [
                '_attributes' => [
                    'name' => 'twee',
                    'age' => 12,
                ],
            ],
        ],
    ]));
});

test('and attributes also can be set in SimpleXMLElement style', function () {
    $withAttributes = $this->testArray;
    $withAttributes['Good guy']['@attributes'] = ['nameType' => 1];

    assertMatchesXmlSnapshot(ArrayToXml::convert($withAttributes));
});

it('can add comments to xml', function () {
    $withAttributes = $this->testArray;
    $withAttributes['Another guy'] = [
        '_comment' => 'The GOAT',
        'name' => 'John Wick',
        '_comment2' => 'famous for',
        'weapon' => 'Pencil',
        '_comment_other' => 'His dog needs an entry',
    ];

    assertMatchesXmlSnapshot(ArrayToXml::convert($withAttributes));
});

it('null and empty comments are ignored', function () {
    $withAttributes = $this->testArray;
    $withAttributes['Another guy'] = [
        '_comment' => null,
        'name' => 'John Wick',
        '_comment2' => '',
        'weapon' => 'Pencil',
        '_comment_deaths' => 0,
        'lives' => 'more than 9 lives',
    ];

    assertMatchesSnapshot(ArrayToXml::convert($withAttributes, domProperties: ['formatOutput' => true]));
});

it('writes comments with hyphens or control characters as well-formed xml', function () {
    $xml = ArrayToXml::convert([
        'name' => [
            '_comment' => 'generated -- do not edit',
            '_comment2' => 'one---two',
            '_comment3' => 'ends with -',
            '_comment4' => "bell \x07 here",
            'first' => 'John',
        ],
    ]);

    $document = new \DOMDocument();

    expect($document->loadXML($xml))->toBeTrue();

    $comments = array_map(fn ($comment) => $comment->data, iterator_to_array((new \DOMXPath($document))->query('//comment()')));

    expect($comments)->toBe(['generated - - do not edit', 'one- - -two', 'ends with - ', 'bell  here']);
});

it('keeps comments that are placed before _value', function (string $key) {
    expect(ArrayToXml::convert(['name' => ['_comment' => 'Our hero', $key => 'Luke & "Leia"', '@comment' => 'After']]))
        ->toContain('<name><!--Our hero-->Luke &amp; "Leia"<!--After--></name>');
})->with(['_value', '@value']);

it('still replaces earlier content and value aliases while preserving comments', function (string $first, string $last) {
    expect(ArrayToXml::convert(['name' => [
        'child' => 'replaced',
        '_cdata' => 'also replaced',
        '_comment' => 'First',
        $first => 'old text',
        '@comment' => 'Second',
        $last => 'new & <text>',
        'after' => 'kept',
    ]]))->toContain('<name><!--First--><!--Second-->new &amp; &lt;text&gt;<after>kept</after></name>');
})->with([['_value', '@value'], ['@value', '_value']]);

it('preserves comments before a null value without keeping preceding children', function (string $key) {
    $document = new \DOMDocument();
    $document->loadXML(ArrayToXml::convert(
        ['name' => ['child' => 'replaced', '_comment' => 'kept', $key => null]],
        options: ['convertNullToXsiNil' => true]
    ));

    $name = $document->getElementsByTagName('name')->item(0);

    expect($name->getAttribute('xsi:nil'))->toBe('true');
    expect($name->getElementsByTagName('*')->length)->toBe(0);
    expect($name->firstChild->nodeValue)->toBe('kept');
})->with(['_value', '@value']);

test('and a comment also can be set in SimpleXMLElement style', function () {
    $withAttributes = $this->testArray;
    $withAttributes['Good guy']['@comment'] = 'Very short list';

    assertMatchesXmlSnapshot(ArrayToXml::convert($withAttributes));
});

it('can handle values set with attributes with special characters', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert([
        'movie' => [
            [
                'title' => [
                    '_attributes' => ['category' => 'SF'],
                    '_value' => 'STAR WARS',
                ],
            ],
            [
                'title' => [
                    '_attributes' => ['category' => 'Children'],
                    '_value' => 'tom & jerry',
                ],
            ],
            [
                'title' => [
                    '_attributes' => ['category' => 'Action'],
                    '_value' => 300,
                ],
            ],
        ],
    ]));
});

test('and value also can be set in SimpleXMLElement style', function () {
    assertMatchesXmlSnapshot(ArrayToXml::convert([
        'movie' => [
            [
                'title' => [
                    '@attributes' => ['category' => 'SF'],
                    '@value' => 'STAR WARS',
                ],
            ],
            [
                'title' => [
                    '@attributes' => ['category' => 'Children'],
                    '@value' => 'tom & jerry',
                ],
            ],
        ],
    ]));
});

it('treats null in _value, _cdata and _mixed as an empty value', function (string $key) {
    $document = new \DOMDocument();
    $document->loadXML(ArrayToXml::convert(['name' => ['_attributes' => ['lang' => 'en'], $key => null]]));

    $name = $document->getElementsByTagName('name')->item(0);

    expect($name->getAttribute('lang'))->toBe('en');
    expect($name->textContent)->toBe('');
    expect($name->getElementsByTagName('*')->length)->toBe(0);
})->with(['_value', '@value', '_cdata', '@cdata', '_mixed', '@mixed']);

it('does not merge a null value with the next item in a numeric array', function (string $key) {
    $document = new \DOMDocument();
    $document->loadXML(ArrayToXml::convert(['name' => [[$key => null], 'two']]));

    $values = array_map(fn ($name) => $name->textContent, iterator_to_array($document->getElementsByTagName('name')));

    expect($values)->toBe(['', 'two']);
})->with(['_value', '@value', '_cdata', '@cdata', '_mixed', '@mixed']);

it('adds xsi:nil to the parent when _value is null and the option is set', function (string $key) {
    $xml = ArrayToXml::convert(
        ['name' => ['_attributes' => ['lang' => 'en'], 'child' => 'replaced', $key => null]],
        options: ['convertNullToXsiNil' => true]
    );

    $document = new \DOMDocument();
    $document->loadXML($xml);
    $name = $document->getElementsByTagName('name')->item(0);

    expect($name->getAttribute('xsi:nil'))->toBe('true');
    expect($name->childNodes->length)->toBe(0);
})->with(['_value', '@value']);

it('keeps preceding children when cdata or mixed is null', function (string $key) {
    expect(ArrayToXml::convert(['name' => ['child' => 'kept', $key => null]]))
        ->toContain('<name><child>kept</child></name>');
})->with(['_cdata', '@cdata', '_mixed', '@mixed']);

it('converts a boolean _value when the option is set', function (string $key) {
    $xml = ArrayToXml::convert(
        ['yes' => [$key => true], 'no' => ['_attributes' => ['id' => 1], $key => false]],
        options: ['convertBoolToString' => true]
    );

    expect($xml)->toContain('<yes>true</yes><no id="1">false</no>');
})->with(['_value', '@value']);

it('converts boolean attributes when the option is set', function (string $key) {
    $xml = ArrayToXml::convert(
        ['user' => [$key => ['active' => true, 'admin' => false, 'id' => 1], '_value' => 'Bob']],
        ['rootElementName' => 'users', $key => ['complete' => false]],
        options: ['convertBoolToString' => true]
    );

    expect($xml)->toContain('<users complete="false"><user active="true" admin="false" id="1">Bob</user></users>');
})->with(['_attributes', '@attributes']);

it('keeps boolean attributes as they are without the option', function () {
    expect(ArrayToXml::convert(['user' => ['_attributes' => ['active' => true, 'admin' => false]]]))
        ->toContain('<user active="1" admin=""/>');
});

it('can handle values set as cdata', function () {
    assertMatchesSnapshot(ArrayToXml::convert([
        'movie' => [
            [
                'title' => [
                    '_attributes' => ['category' => 'SF'],
                    '_cdata' => '<p>STAR WARS</p>',
                ],
            ],
            [
                'title' => [
                    '_attributes' => ['category' => 'Children'],
                    '_cdata' => '<p>tom & jerry</p>',
                ],
            ],
        ],
    ]));
});

test('and cdata values can also be set in SimpleXMLElement style', function () {
    assertMatchesSnapshot(ArrayToXml::convert([
        'movie' => [
            [
                'title' => [
                    '@attributes' => ['category' => 'SF'],
                    '@cdata' => '<p>STAR WARS</p>',
                ],
            ],
            [
                'title' => [
                    '@attributes' => ['category' => 'Children'],
                    '@cdata' => '<p>tom & jerry</p>',
                ],
            ],
        ],
    ]));
});

it('keeps empty values in a numeric array', function (mixed $firstValue) {
    $document = new \DOMDocument();
    $document->loadXML(ArrayToXml::convert(['tag' => [$firstValue, '', 'b', null, 'd', false]]));

    $values = array_map(fn ($tag) => $tag->textContent, iterator_to_array($document->getElementsByTagName('tag')));

    expect($values)->toBe(['', '', 'b', '', 'd', '']);
})->with([
    'empty string' => [''],
    'null' => [null],
    'false' => [false],
]);

it('keeps an empty value followed by a collection in a numeric array', function () {
    $document = new \DOMDocument();
    $document->loadXML(ArrayToXml::convert(['tag' => ['', ['name' => 'b']]]));

    $tags = $document->getElementsByTagName('tag');

    expect($tags->length)->toBe(2);
    expect($tags->item(0)->childNodes->length)->toBe(0);
    expect($tags->item(1)->getElementsByTagName('name')->item(0)->textContent)->toBe('b');
});

it('keeps an empty array in a numeric array', function (array $entries, array $expected) {
    $document = new \DOMDocument();
    $document->loadXML(ArrayToXml::convert(['tag' => $entries]));

    $tags = $document->getElementsByTagName('tag');

    expect(array_map(fn ($tag) => $tag->textContent, iterator_to_array($tags)))->toBe($expected);
})->with([
    'first and last' => [[[], ['name' => 'b'], []], ['', 'b', '']],
    'between scalars' => [['a', [], 'b'], ['a', '', 'b']],
    'between arrays' => [[['name' => 'a'], [], ['name' => 'b']], ['a', '', 'b']],
    'consecutive' => [[[], [], [], 'b'], ['', '', '', 'b']],
]);

it('does not add a value to an element with only attributes in a numeric array', function () {
    $document = new \DOMDocument();
    $document->loadXML(ArrayToXml::convert(['tag' => [['_attributes' => ['id' => 1]], 'b', 'c']]));

    $tags = $document->getElementsByTagName('tag');

    expect($tags->length)->toBe(3);
    expect($tags->item(0)->getAttribute('id'))->toBe('1');
    expect($tags->item(0)->textContent)->toBe('');
    expect($tags->item(1)->hasAttributes())->toBeFalse();
    expect($tags->item(1)->textContent)->toBe('b');
});

it('doesnt pollute attributes in collection and sequential nodes', function () {
    assertMatchesSnapshot(ArrayToXml::convert([
        'books' => [
            'book' => [
                ['name' => 'A', '@attributes' => ['z' => 1]],
                ['name' => 'B'],
                ['name' => 'C'],
            ],
        ],
    ]));
});

it('can convert array to dom', function () {
    $resultDom = (new ArrayToXml($this->testArray))->toDom();

    expect($resultDom->getElementsByTagName('name')->item(0)->nodeValue)->toBe('Luke Skywalker');
    expect($resultDom->getElementsByTagName('name')->item(1)->nodeValue)->toBe('Sauron');
    expect($resultDom->getElementsByTagName('weapon')->item(0)->nodeValue)->toBe('Lightsaber');
    expect($resultDom->getElementsByTagName('weapon')->item(1)->nodeValue)->toBe('Evil Eye');
});

it('can handle values set as mixed', function () {
    assertMatchesSnapshot(ArrayToXml::convert([
        'movie' => [
            [
                'title' => [
                    '@attributes' => ['category' => 'SF'],
                    '_mixed' => 'STAR WARS <xref ref-type="fig" rid="f1">Figure 1</xref>',
                ],
            ],
            [
                'title' => [
                    '@attributes' => ['category' => 'Action'],
                    '_mixed' => 'ROBOCOP <xref ref-type="fig" rid="f2">Figure 2</xref>',
                ],
            ],
        ],
    ]));
});

it('can handle closure values', function () {
    $users = [
        [
            'name' => 'one',
            'age' => 10,
        ],
        [
            'name' => 'two',
            'age' => 12,
        ],
    ];

    assertMatchesXmlSnapshot(ArrayToXml::convert([
        'users' => function () use ($users) {
            $new_users = [];
            foreach ($users as $user) {
                $new_users[] = array_merge(
                    $user,
                    [
                        'double_age' => $user['age'] * 2,
                    ]
                );
            }

            return $new_users;
        },
    ]));
});

it('can handle closure values in a numeric array', function () {
    $calls = 0;
    $value = function () use (&$calls) {
        $calls++;

        return 'one';
    };

    expect(ArrayToXml::convert(['user' => [$value, fn () => ['name' => 'two'], 'three']]))
        ->toContain('<root><user>one</user><user><name>two</name></user><user>three</user></root>');
    expect($calls)->toBe(1);
});

it('can handle closure values for special keys', function (string $prefix) {
    expect(ArrayToXml::convert(['user' => [$prefix.'attributes' => fn () => ['id' => 1], $prefix.'value' => fn () => 'one']]))
        ->toContain('<root><user id="1">one</user></root>');

    expect(ArrayToXml::convert(['user' => [$prefix.'cdata' => fn () => '<b>']]))
        ->toContain('<root><user><![CDATA[<b>]]></user></root>');

    expect(ArrayToXml::convert(['user' => [$prefix.'mixed' => fn () => '<b>two</b>', $prefix.'comment' => fn () => 'note']]))
        ->toContain('<root><user><b>two</b><!--note--></user></root>');

    expect(ArrayToXml::convert(['__numeric' => fn () => [7 => fn () => 'seven']]))
        ->toContain('<root><numeric_7>seven</numeric_7></root>');
})->with(['_', '@']);

it('applies the null and bool options to the result of a closure', function () {
    $xml = ArrayToXml::convert(
        ['empty' => fn () => null, 'yes' => fn () => true],
        options: ['convertNullToXsiNil' => true, 'convertBoolToString' => true]
    );

    $document = new \DOMDocument();
    $document->loadXML($xml);

    expect($document->getElementsByTagName('empty')->item(0)->getAttribute('xsi:nil'))->toBe('true');
    expect($document->getElementsByTagName('yes')->item(0)->textContent)->toBe('true');
});

test('and mixed values can also be set in SimpleXMLElement style', function () {
    assertMatchesSnapshot(ArrayToXml::convert([
        'movie' => [
            [
                'title' => [
                    '@attributes' => ['category' => 'SF'],
                    '@mixed' => 'STAR WARS <xref ref-type="fig" rid="f1">Figure 1</xref>',
                ],
            ],
            [
                'title' => [
                    '@attributes' => ['category' => 'Action'],
                    '@mixed' => 'ROBOCOP <xref ref-type="fig" rid="f2">Figure 2</xref>',
                ],
            ],
        ],
    ]));
});

it('can handle numeric keys', function () {
    assertMatchesSnapshot(ArrayToXml::convert([
        '__numeric' => [
            16 => [
                'parent' => 'aaa',
                'numLinks' => 3,
                'child' => [
                    16 => [
                        'parent' => 'abc',
                        'numLinks' => 3,
                    ],
                ],
            ],
            17 => [
                'parent' => 'bb',
                'numLinks' => 3,
                'child' => [
                    16 => [
                        'parent' => 'abb',
                        'numLinks' => 3,
                        'child' => [
                            16 => [
                                'parent' => 'abc',
                                'numLinks' => 3,
                            ],
                        ],
                    ],
                    17 => [
                        'parent' => 'acb',
                        'numLinks' => 3,
                    ],
                ],
            ],
        ],
    ]));
});

it('can handle custom keys', function () {
    assertMatchesSnapshot(ArrayToXml::convert([
        '__custom:custom-key:01' => [
            'parent' => 'aaa',
            'numLinks' => 3,
            'child' => [
                16 => [
                    'parent' => 'abc',
                    'numLinks' => 3,
                ],
            ],
        ],
        '__custom:custom-key:02' => [
            'parent' => 'bb',
            'numLinks' => 3,
            'child' => [
                '__custom:custom-subkey:01' => [
                    'parent' => 'abb',
                    'numLinks' => 3,
                    'child' => [
                        '__custom:custom-subsubkey:01' => [
                            'parent' => 'abc',
                            'numLinks' => 3,
                        ],
                    ],
                ],
                '__custom:custom-subkey:02' => [
                    'parent' => 'acb',
                    'numLinks' => 3,
                ],
            ],
        ],
    ]));
});

it('can handle custom keys containing colon character', function () {
    assertMatchesSnapshot(ArrayToXml::convert([
        '__custom:custom\:key:01' => [
            'parent' => 'aaa',
            'numLinks' => 3,
            'child' => [
                16 => [
                    'parent' => 'abc',
                    'numLinks' => 3,
                ],
            ],
        ],
        '__custom:custom\:key:02' => [
            'parent' => 'bb',
            'numLinks' => 3,
            'child' => [
                '__custom:custom\:subkey:01' => [
                    'parent' => 'abb',
                    'numLinks' => 3,
                    'child' => [
                        '__custom:custom\:subsubkey:01' => [
                            'parent' => 'abc',
                            'numLinks' => 3,
                        ],
                    ],
                ],
                '__custom:custom\:subkey:02' => [
                    'parent' => 'acb',
                    'numLinks' => 3,
                ],
            ],
        ],
    ]));
});

test('Setting invalid properties will result in an exception', function () {
    $xml2Array = new ArrayToXml($this->testArray);
    $xml2Array->setDomProperties(['foo' => 'bar']);
})->throws(Exception::class);

it('can set dom properties', function () {
    $xml2Array = new ArrayToXml($this->testArray);
    $xml2Array->setDomProperties([
        'formatOutput' => true,
        'version' => '1234567',
    ]);

    $dom = $xml2Array->toDom();
    expect($dom->formatOutput)->toBeTrue();
    expect($dom->version)->toBe('1234567');
});

it('can drop xml declaration', function () {
    $root = [
        'rootElementName' => 'soap:Envelope',
        '_attributes' => [
            'xmlns:soap' => 'http://www.w3.org/2003/05/soap-envelope/',
        ],
    ];
    $array = [
        'soap:Header' => [],
        'soap:Body' => [
            'soap:key' => 'soap:value',
        ],
    ];
    $arrayToXml = new ArrayToXml($array, $root);

    assertMatchesSnapshot($arrayToXml->dropXmlDeclaration()->toXml());
});

it('can convert an array with empty string and null value to xml with option', function () {
    $arr = [
        'testString' => '',
        'testNull' => null,
    ];

    assertMatchesXmlSnapshot(ArrayToXml::convert($arr, '', true, null, '1.0', [], null, true, ['convertNullToXsiNil' => true]));
});

it('can convert boolean values to xml representation', function () {
    $arr = [
        'testFalse' => false,
        'testTrue' => true,
    ];

    assertMatchesXmlSnapshot(ArrayToXml::convert($arr, '', true, null, '1.0', [], null, true, ['convertBoolToString' => true]));
});

it('applies null and boolean options independently in numeric arrays', function (array $options, array $firstValues, array $nilPositions) {
    $xml = ArrayToXml::convert(
        ['first' => [null, true, false], 'second' => ['a', null, '', 0, null]],
        options: $options
    );

    $document = new \DOMDocument();
    $document->loadXML($xml);
    $first = $document->getElementsByTagName('first');
    $second = $document->getElementsByTagName('second');

    expect(array_map(fn ($node) => $node->textContent, iterator_to_array($first)))->toBe($firstValues);
    expect(array_map(fn ($node) => $node->textContent, iterator_to_array($second)))->toBe(['a', '', '', '0', '']);

    $nil = [];

    foreach (array_merge(iterator_to_array($first), iterator_to_array($second)) as $index => $node) {
        if ($node->hasAttribute('xsi:nil')) {
            expect($node->getAttribute('xsi:nil'))->toBe('true');
            $nil[] = $index;
        }
    }

    expect($nil)->toBe($nilPositions);
})->with([
    'defaults' => [[], ['', '1', ''], []],
    'null only' => [['convertNullToXsiNil' => true], ['', '1', ''], [0, 4, 7]],
    'bool only' => [['convertBoolToString' => true], ['', 'true', 'false'], []],
    'both' => [['convertNullToXsiNil' => true, 'convertBoolToString' => true], ['', 'true', 'false'], [0, 4, 7]],
]);

it('can not convert boolean values to xml representation', function () {
    $arr = [
        'testFalse' => false,
        'testTrue' => true,
    ];

    assertMatchesXmlSnapshot(ArrayToXml::convert($arr));
});

it('can convert an array with empty string and null value to xml', function () {
    $arr = [
        'testString' => '',
        'testNull' => null,
    ];

    assertMatchesXmlSnapshot(ArrayToXml::convert($arr));
});

it('can add processing instructions', function () {
    $arrayToXml = new ArrayToXml($this->testArray);
    $arrayToXml->addProcessingInstruction('xml-stylesheet', 'type="text/xsl" href="base.xsl"');

    assertMatchesSnapshot($arrayToXml->toXml());
});

it('keeps processing instructions when the xml declaration is dropped', function () {
    $arrayToXml = new ArrayToXml($this->testArray);
    $arrayToXml->addProcessingInstruction('xml-stylesheet', 'type="text/xsl" href="base.xsl"');
    $arrayToXml->dropXmlDeclaration();

    $xml = $arrayToXml->toXml();

    expect($xml)
        ->not->toContain('<?xml version')
        ->toContain('<?xml-stylesheet type="text/xsl" href="base.xsl"?>')
        ->toContain('<root>');
});
