<?php

/**
 * This file is part of slick/json-api package
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Slick\JSONAPI\Document\HttpMessageParser;

use Slick\JSONAPI\Document\HttpMessageParser\Relationships\ToManyRelationshipParser;
use Slick\JSONAPI\Document\HttpMessageParser\Relationships\ToOneRelationshipParser;
use Slick\JSONAPI\Exception\InvalidResourceProperty;
use Slick\JSONAPI\Object\Relationship;
use Slick\JSONAPI\Object\Relationships;

/**
 * RelationshipsParser
 *
 * @package Slick\JSONAPI\Document\HttpMessageParser
 */
final class RelationshipsParser
{
    /**
     * @var object
     */
    private $relationshipsData;

    /**
     * Creates a RelationshipsParser
     *
     * @param object $relationshipsData
     */
    public function __construct(object $relationshipsData)
    {
        $this->relationshipsData = $relationshipsData;
    }

    /**
     * Parses data relationships
     *
     * A "data" member with null is a to-one relationship without a resource.
     *
     * @return Relationships
     *
     * @throws InvalidResourceProperty when a relationship isn't an object, or its data isn't null,
     *  a resource or a list of resources
     */
    public function parse(): Relationships
    {
        $relationships = new Relationships();
        foreach ($this->relationshipsData as $name => $relationshipDatum) {
            $prefix = "/data/relationships/{$name}";
            if (!is_object($relationshipDatum)) {
                throw InvalidResourceProperty::error(
                    "Invalid relationship",
                    "The relationship '{$name}' must be an object.",
                    $prefix
                );
            }

            $relationships->add($name, $this->parseRelationship($relationshipDatum, $prefix));
        }
        return $relationships;
    }

    /**
     * Parses a relationship as to-many when its data is a list, and as to-one otherwise
     *
     * @param object $relationshipDatum
     * @param string $prefix
     * @return Relationship
     */
    private function parseRelationship(object $relationshipDatum, string $prefix): Relationship
    {
        return is_array(DocumentParser::getProperty($relationshipDatum, 'data'))
            ? (new ToManyRelationshipParser($relationshipDatum, $prefix))->parse()
            : (new ToOneRelationshipParser($relationshipDatum, $prefix))->parse();
    }
}
