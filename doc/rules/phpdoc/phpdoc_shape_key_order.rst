===============================
Rule ``phpdoc_shape_key_order``
===============================

The keys of a PHPDoc array shape and the properties of a PHPDoc object shape
must be sorted alphabetically.

Description
-----------

Shapes with an entry without a key, with an integer key, or with a comment, and
shapes that are lists, are not sorted.

Warning
-------

This rule is CONFIGURABLE
~~~~~~~~~~~~~~~~~~~~~~~~~

You can configure this rule using the following option: ``case_sensitive``.

Configuration
-------------

``case_sensitive``
~~~~~~~~~~~~~~~~~~

Whether the sorting should be case sensitive.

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
   - * @param array{foo: int, bar?: string, baz: array{qux: bool, quux: float}} $value
   + * @param array{bar?: string, baz: array{quux: float, qux: bool}, foo: int} $value
     */
    function foo(array $value) {}

    /**
     * @phpstan-type Configuration array{
   - *     syntax: 'long'|'short',
     *     enabled: bool,
   + *     syntax: 'long'|'short',
     * }
     */
    final class Foo {}

Example #2
~~~~~~~~~~

With configuration: ``['case_sensitive' => true]``.

.. code-block:: diff

   --- Original
   +++ New
    <?php
    /**
   - * @param array{Foo: int, bar: string, foo: bool, Bar: float} $value
   + * @param array{Bar: float, Foo: int, bar: string, foo: bool} $value
     */
    function foo(array $value) {}

References
----------

- Fixer class: `PhpCsFixer\\Fixer\\Phpdoc\\PhpdocShapeKeyOrderFixer <./../../../src/Fixer/Phpdoc/PhpdocShapeKeyOrderFixer.php>`_
- Test class: `PhpCsFixer\\Tests\\Fixer\\Phpdoc\\PhpdocShapeKeyOrderFixerTest <./../../../tests/Fixer/Phpdoc/PhpdocShapeKeyOrderFixerTest.php>`_

The test class defines officially supported behaviour. Each test case is a part of our backward compatibility promise.
