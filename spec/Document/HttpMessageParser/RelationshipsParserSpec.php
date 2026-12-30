<?php

/**
 * This file is part of slick/json-api package
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace spec\Slick\JSONAPI\Document\HttpMessageParser;

use Slick\JSONAPI\Document\HttpMessageParser\RelationshipsParser;
use PhpSpec\ObjectBehavior;
use Slick\JSONAPI\Exception\InvalidResourceProperty;
use Slick\JSONAPI\Object\Relationships;
use Slick\JSONAPI\Object\ResourceObject;

/**
 * RelationshipsParserSpec specs
 *
 * @package spec\Slick\JSONAPI\Document\HttpMessageParser
 */
class RelationshipsParserSpec extends ObjectBehavior
{

    private $relationshipData;

    function let()
    {
        $file = dirname(__DIR__).'/example.json';
        $this->relationshipData = json_decode(file_get_contents($file))->data->relationships;
        $this->beConstructedWith($this->relationshipData);
    }

    function it_is_initializable()
    {
        $this->shouldHaveType(RelationshipsParser::class);
    }

    function it_parses_relationships()
    {
        $relationShips = $this->parse();
        $relationShips->shouldBeAnInstanceOf(Relationships::class);
        $relationship = $relationShips->get('group');
        $relationship->shouldBeAnInstanceOf(Relationships\ToOneRelationship::class);
        $relationship->data()->shouldBeAnInstanceOf(ResourceObject::class);

    }

    function it_parses_a_relationship_without_a_resource()
    {
        $this->beConstructedWith(json_decode('{"project": {"data": null, "meta": {"foo": "bar"}}}'));
        $relationship = $this->parse()->get('project');
        $relationship->shouldBeAnInstanceOf(Relationships\ToOneRelationship::class);
        $relationship->data()->shouldBe(null);
    }

    function it_parses_an_empty_list_of_resources()
    {
        $this->beConstructedWith(json_decode('{"roles": {"data": []}}'));
        $relationship = $this->parse()->get('roles');
        $relationship->shouldBeAnInstanceOf(Relationships\ToManyRelationship::class);
        $relationship->data()->isEmpty()->shouldBe(true);
        $relationship->data()->type()->shouldBe('roles');
    }

    function it_points_to_what_is_malformed()
    {
        $malformed = [
            '{"project": null}' => '/data/relationships/project',
            '{"project": []}' => '/data/relationships/project',
            '{"project": {}}' => '/data/relationships/project',
            '{"project": {"data": 5}}' => '/data/relationships/project/data',
            '{"project": {"data": {"id": "1"}}}' => '/data/relationships/project/data',
            '{"project": {"data": {"type": 5, "id": "1"}}}' => '/data/relationships/project/data',
            '{"project": {"data": [{"type": "projects", "id": "1"}, "2"]}}' => '/data/relationships/project/data/1',
        ];

        foreach ($malformed as $json => $pointer) {
            $this->shouldRefuse($json, $pointer);
        }
    }

    function getMatchers(): array
    {
        return [
            'refuse' => function ($subject, string $json, string $pointer): bool {
                try {
                    (new RelationshipsParser(json_decode($json)))->parse();
                } catch (InvalidResourceProperty $exception) {
                    return $exception->pointer() === $pointer;
                }
                return false;
            }
        ];
    }
}
