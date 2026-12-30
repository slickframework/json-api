<?php

/**
 * This file is part of slick/json-api package
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace spec\Slick\JSONAPI\Object\SchemaDiscover\Attributes;

use Slick\JSONAPI\Object\SchemaDiscover\Attributes\RelationshipIdentifier;
use PhpSpec\ObjectBehavior;
use Slick\JSONAPI\Validator\SchemaDecodeValidator;
use Slick\JSONAPI\Object\ResourceObject;
use Slick\JSONAPI\Object\ResourceIdentifier;
use Slick\JSONAPI\Object\Relationships;
use Prophecy\Argument;
use PhpSpec\Exception\Example\FailureException;

/**
 * RelationshipIdentifierSpec specs
 *
 * @package spec\Slick\JSONAPI\Object\SchemaDiscover\Attributes
 */
class RelationshipIdentifierSpec extends ObjectBehavior
{

    function let()
    {
        $this->beConstructedWith('owner');
    }

    function it_is_initializable()
    {
        $this->shouldHaveType(RelationshipIdentifier::class);
    }

    function it_leaves_the_property_as_it_is_when_there_is_no_related_resource()
    {
        $object = new class {
            public string $ownerId = 'nobody';
        };
        $this->withProperty(new \ReflectionProperty($object, 'ownerId'));

        $this->assignValue($object, self::withoutOwner());

        if ($object->ownerId !== 'nobody') {
            throw new FailureException('The property should not have changed.');
        }
    }

    function it_handles_a_relationship_without_a_resource_as_missing(SchemaDecodeValidator $validator)
    {
        $this->beConstructedWith('owner', null, 'people', true);
        $validator->add(Argument::cetera())->shouldBeCalledOnce();

        $this->validate(self::withoutOwner(), $validator);
    }

    private static function withoutOwner(): ResourceObject
    {
        return (new ResourceObject(new ResourceIdentifier('cars', '1')))->withRelationships(
            new Relationships(['owner' => new Relationships\ToOneRelationship()])
        );
    }
}
