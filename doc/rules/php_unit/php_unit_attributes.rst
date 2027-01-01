============================
Rule ``php_unit_attributes``
============================

PHPUnit attributes must be used over their respective PHPDoc-based annotations.

Warnings
--------

This rule is RISKY
~~~~~~~~~~~~~~~~~~

Risky because even a single attribute on a class or method makes PHPUnit ignore
all annotations there. Careful if some annotations are not converted to
attributes.

This rule is CONFIGURABLE
~~~~~~~~~~~~~~~~~~~~~~~~~

You can configure this rule using the following option: ``keep_annotations``.

Configuration
-------------

``keep_annotations``
~~~~~~~~~~~~~~~~~~~~

Whether to keep annotations or not. This may be helpful for projects that
support PHP before version 8 or PHPUnit before version 10.

Allowed types: ``bool``

Default value: ``false``

Examples
--------

Example #1
~~~~~~~~~~

*Default* configuration.

.. code-block:: diff

   --- Original
   +++ New
    <?php
    /**
   - * @covers \VendorName\Foo
     * @internal
     */
   +#[\PHPUnit\Framework\Attributes\CoversClass(\VendorName\Foo::class)]
    final class FooTest extends TestCase {
        /**
         * @param int $expected
         * @param int $actual
   -     * @dataProvider giveMeSomeData
   -     * @requires PHP 8.0
         */
   +    #[\PHPUnit\Framework\Attributes\DataProvider('giveMeSomeData')]
   +    #[\PHPUnit\Framework\Attributes\RequiresPhp('>= 8.0')]
        public function testSomething($expected, $actual) {}
    }

Example #2
~~~~~~~~~~

With configuration: ``['keep_annotations' => true]``.

.. code-block:: diff

   --- Original
   +++ New
    <?php
    /**
     * @covers \VendorName\Foo
     * @internal
     */
   +#[\PHPUnit\Framework\Attributes\CoversClass(\VendorName\Foo::class)]
    final class FooTest extends TestCase {
        /**
         * @param int $expected
         * @param int $actual
         * @dataProvider giveMeSomeData
         * @requires PHP 8.0
         */
   +    #[\PHPUnit\Framework\Attributes\DataProvider('giveMeSomeData')]
   +    #[\PHPUnit\Framework\Attributes\RequiresPhp('>= 8.0')]
        public function testSomething($expected, $actual) {}
    }

Rule sets
---------

The rule is part of the following rule sets:

- `@PHPUnit10x0Migration:risky <./../../ruleSets/PHPUnit10x0MigrationRisky.rst>`_ with config:

  ``['keep_annotations' => true]``

- `@PHPUnit11x0Migration:risky <./../../ruleSets/PHPUnit11x0MigrationRisky.rst>`_ with config:

  ``['keep_annotations' => true]``

- `@PHPUnit12x0Migration:risky <./../../ruleSets/PHPUnit12x0MigrationRisky.rst>`_ with config:

  ``['keep_annotations' => false]``

- `@PHPUnit13x0Migration:risky <./../../ruleSets/PHPUnit13x0MigrationRisky.rst>`_ with config:

  ``['keep_annotations' => false]``

- `@PHPUnit100Migration:risky <./../../ruleSets/PHPUnit100MigrationRisky.rst>`_ *(deprecated)* with config:

  ``['keep_annotations' => true]``

References
----------

- Fixer class: `PhpCsFixer\\Fixer\\PhpUnit\\PhpUnitAttributesFixer <./../../../src/Fixer/PhpUnit/PhpUnitAttributesFixer.php>`_
- Test class: `PhpCsFixer\\Tests\\Fixer\\PhpUnit\\PhpUnitAttributesFixerTest <./../../../tests/Fixer/PhpUnit/PhpUnitAttributesFixerTest.php>`_

The test class defines officially supported behaviour. Each test case is a part of our backward compatibility promise.
