<?php

namespace KraenzleRitter\EntityRelations\Tests\Unit;

use KraenzleRitter\EntityRelations\Support\TypeRegistry;
use PHPUnit\Framework\TestCase;

/**
 * The relation types the package ships with.
 */
class ConfiguredTypesTest extends TestCase
{
    /** @return array<string, array<string, mixed>> */
    private function types(): array
    {
        return (require __DIR__.'/../../config/entity-relations.php')['types'];
    }

    public function test_every_name_resolves_to_one_type_only(): void
    {
        $seen = [];

        foreach ($this->types() as $name => $config) {
            $names = [$name];
            if (! ($config['symmetric'] ?? false) && isset($config['inverse'])) {
                $names[] = $config['inverse'];
            }

            foreach ($names as $written) {
                $this->assertArrayNotHasKey($written, $seen, "«{$written}» is used by «{$name}» and «".($seen[$written] ?? '')."»");
                $seen[$written] = $name;
            }
        }
    }

    public function test_a_record_bound_into_another_one_reads_from_both_ends(): void
    {
        $registry = new TypeRegistry($this->types());

        $bound = $registry->resolve('hasBoundPart');
        $this->assertNotNull($bound);
        $this->assertSame('isBoundIn', $bound->type->name);
        $this->assertTrue($bound->reversed);
        $this->assertTrue($bound->type->allows('object', 'object'));
        $this->assertFalse($bound->type->allows('object', 'keyword'));
        // Bound in or laid in loosely: the label says neither (anton#929).
        foreach ([
            'de' => ['enthalten in', 'enthält'],
            'en' => ['contained in', 'contains'],
            'fr' => ['contenu dans', 'contient'],
            'it' => ['contenuto in', 'contiene'],
        ] as $locale => [$part, $whole]) {
            $this->assertSame($part, $bound->type->label($locale, false));
            $this->assertSame($whole, $bound->type->label($locale, true));
        }
        $this->assertSame('rico:isOrWasConstituentOf', $bound->type->mapping('rico'));
        $this->assertEquals(['isBoundIn' => 'enthalten in', 'hasBoundPart' => 'enthält'], array_intersect_key(
            $registry->options('object', 'object', 'de'),
            ['isBoundIn' => true, 'hasBoundPart' => true],
        ));
    }
}
