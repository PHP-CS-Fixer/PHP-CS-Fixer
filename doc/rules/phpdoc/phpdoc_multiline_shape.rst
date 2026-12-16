===============================
Rule ``phpdoc_multiline_shape``
===============================

A PHPDoc array, list or object shape must have each item on its own line,
followed by a comma.

Description
-----------

Only shapes in multiline PHPDoc whose type fits on the line of its annotation
are changed.

Warning
-------

This rule is CONFIGURABLE
~~~~~~~~~~~~~~~~~~~~~~~~~

You can configure this rule using the following options:
``minimum_number_of_keys``, ``shapes``, ``tags``.

Configuration
-------------

``minimum_number_of_keys``
~~~~~~~~~~~~~~~~~~~~~~~~~~

Minimum number of keys a shape must have to be split.

Allowed types: ``int``

Default value: ``1``

``shapes``
~~~~~~~~~~

Shapes to split.

Allowed values: a subset of ``['array', 'list', 'object']``

Default value: ``['array', 'list', 'object']``

``tags``
~~~~~~~~

Tags whose shapes should be split; a ``phpstan-`` or ``psalm-`` prefix is
ignored.

Allowed values: a subset of ``['extends', 'implements', 'import-type', 'method', 'param', 'param-out', 'property', 'property-read', 'property-write', 'return', 'throws', 'type', 'var']``

Default value: ``['extends', 'implements', 'import-type', 'method', 'param', 'param-out', 'property', 'property-read', 'property-write', 'return', 'throws', 'type', 'var']``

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
   - * @return array{foo: int, bar: array{baz: string}}
   + * @return array{
   + *     foo: int,
   + *     bar: array{
   + *         baz: string,
   + *     },
   + * }
     */
    function foo() {}

Example #2
~~~~~~~~~~

With configuration: ``['minimum_number_of_keys' => 2]``.

.. code-block:: diff

   --- Original
   +++ New
    <?php
    /**
     * @param array{foo: int} $foo
   - * @param object{bar: int, baz: string} $bar
   + * @param object{
   + *     bar: int,
   + *     baz: string,
   + * } $bar
     */
    function foo($foo, $bar) {}

Example #3
~~~~~~~~~~

With configuration: ``['tags' => ['type']]``.

.. code-block:: diff

   --- Original
   +++ New
    <?php
    /**
   - * @phpstan-type Foo array{bar: int, baz: string}
   + * @phpstan-type Foo array{
   + *     bar: int,
   + *     baz: string,
   + * }
     */
    final class Foo
    {
        /**
         * @param array{bar: int, baz: string} $value
         */
        public function qux(array $value): void {}
    }

References
----------

- Fixer class: `PhpCsFixer\\Fixer\\Phpdoc\\PhpdocMultilineShapeFixer <./../../../src/Fixer/Phpdoc/PhpdocMultilineShapeFixer.php>`_
- Test class: `PhpCsFixer\\Tests\\Fixer\\Phpdoc\\PhpdocMultilineShapeFixerTest <./../../../tests/Fixer/Phpdoc/PhpdocMultilineShapeFixerTest.php>`_

The test class defines officially supported behaviour. Each test case is a part of our backward compatibility promise.
